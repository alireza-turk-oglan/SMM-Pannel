<?php
/**
 * پیام ملایم «ایمیل خود را اضافه کنید» برای کاربرانی که ایمیل ندارند
 * (فقط وقتی فرم یکپارچه ورود فعال است)
 */
defined('ABSPATH') || exit('No Access!');

function kando_email_prompt_active()
{
	return is_user_logged_in()
	       && (int) kando_get_option('unified-auth-enable', 0) === 1
	       && kando_get_option('disable-email-registration', 0) != 1;
}

function kando_email_prompt_needed()
{
	if (!kando_email_prompt_active()) {
		return false;
	}

	$user = wp_get_current_user();
	if (!empty($user->user_email)) {
		return false;
	}

	return (int) get_user_meta($user->ID, 'kando_email_prompt_until', true) < time();
}

function kando_email_prompt_guard()
{
	if (!kando_email_prompt_active() || !check_ajax_referer('kando_email_prompt', 'nonce', false)) {
		wp_send_json_error(esc_html__('Invalid nonce', SAMYAR_TEXT_DOMAIN));
	}

	// فقط برای کاربرانی که هنوز ایمیل ندارند (تغییر ایمیل حساب از مسیر پروفایل است)
	if (!empty(wp_get_current_user()->user_email)) {
		wp_send_json_error(esc_html__('An error occurred', SAMYAR_TEXT_DOMAIN));
	}
}

function kando_email_prompt_send()
{
	kando_email_prompt_guard();

	$user  = wp_get_current_user();
	$email = sanitize_email(wp_unslash($_POST['email'] ?? ''));

	if (!is_email($email)) {
		wp_send_json_error(esc_html__('Please enter a valid email address', SAMYAR_TEXT_DOMAIN));
	}
	if (email_exists($email)) {
		wp_send_json_error(esc_html__('This email address is already used.', SAMYAR_TEXT_DOMAIN));
	}
	if (\kandopanel\authController::getInstance()->auth_is_disposable_email($email)) {
		wp_send_json_error(esc_html__('Temporary email addresses are not allowed. Please use a permanent email address.', SAMYAR_TEXT_DOMAIN));
	}

	$last = (int) get_user_meta($user->ID, 'kando_email_prompt_last', true);
	if ($last && (time() - $last) < 60) {
		wp_send_json_error(sprintf(esc_html__('You can submit your new request in %s seconds.', SAMYAR_TEXT_DOMAIN), 60 - (time() - $last)));
	}

	$daily_key = 'kando_email_prompt_daily_' . $user->ID;
	$daily     = (int) get_transient($daily_key);
	if ($daily >= 5) {
		wp_send_json_error(esc_html__('Too many requests. Please try again later.', SAMYAR_TEXT_DOMAIN));
	}

	$code = (string) random_int(100000, 999999);
	$body = '<html><body><div dir="' . (is_rtl() ? 'rtl' : 'ltr') . '" style="font-family: Tahoma,Arial,sans-serif; max-width: 600px; margin: 0 auto; line-height: 1.6;">'
	        . '<p>' . esc_html__('Please use the following verification code:', SAMYAR_TEXT_DOMAIN) . '</p>'
	        . '<div style="background:#f5f5f5;padding:20px;text-align:center;font-size:24px;font-weight:bold;margin:20px 0;letter-spacing:2px;">' . esc_html($code) . '</div>'
	        . '<ul><li>' . esc_html__('This code will expire in 15 minutes.', SAMYAR_TEXT_DOMAIN) . '</li>'
	        . '<li>' . esc_html__('Do not share this code with anyone.', SAMYAR_TEXT_DOMAIN) . '</li></ul></div></body></html>';

	if (!wp_mail($email, __('Your Verification Code', SAMYAR_TEXT_DOMAIN), $body, ['Content-Type: text/html; charset=UTF-8'])) {
		wp_send_json_error(esc_html__('An error occurred while sending the code', SAMYAR_TEXT_DOMAIN));
	}

	set_transient('kando_email_prompt_' . $user->ID, [
		'email'     => $email,
		'code_hash' => hash_hmac('sha256', $code, wp_salt('auth')),
		'attempts'  => 0,
		'expires'   => time() + 15 * MINUTE_IN_SECONDS,
	], 15 * MINUTE_IN_SECONDS);
	update_user_meta($user->ID, 'kando_email_prompt_last', time());
	set_transient($daily_key, $daily + 1, DAY_IN_SECONDS);

	wp_send_json_success();
}

function kando_email_prompt_verify()
{
	kando_email_prompt_guard();

	$user    = wp_get_current_user();
	$key     = 'kando_email_prompt_' . $user->ID;
	$data    = get_transient($key);
	$generic = esc_html__('The code is invalid or has expired. Please request a new code.', SAMYAR_TEXT_DOMAIN);

	if (!is_array($data)) {
		wp_send_json_error($generic);
	}
	if ((int) $data['attempts'] >= 5) {
		delete_transient($key);
		wp_send_json_error($generic);
	}

	$code = preg_replace('/\D/', '', \samyar\smsController::getInstance()->EnglishNumberMobile(sanitize_text_field(wp_unslash($_POST['code'] ?? ''))));

	if ($code === '' || !hash_equals($data['code_hash'], hash_hmac('sha256', $code, wp_salt('auth')))) {
		$data['attempts'] = (int) $data['attempts'] + 1;
		set_transient($key, $data, max(1, (int) $data['expires'] - time()));
		wp_send_json_error($generic);
	}

	if (email_exists($data['email'])) {
		delete_transient($key);
		wp_send_json_error(esc_html__('This email address is already used.', SAMYAR_TEXT_DOMAIN));
	}

	add_filter('send_email_change_email', '__return_false');
	$result = wp_update_user(['ID' => $user->ID, 'user_email' => $data['email']]);
	remove_filter('send_email_change_email', '__return_false');

	if (is_wp_error($result)) {
		wp_send_json_error(esc_html__('An error occurred', SAMYAR_TEXT_DOMAIN));
	}

	delete_transient($key);
	update_user_meta($user->ID, 'kando_email_verified', 1);

	wp_send_json_success(['message' => esc_html__('Your email address was added successfully.', SAMYAR_TEXT_DOMAIN)]);
}

function kando_email_prompt_dismiss()
{
	if (!is_user_logged_in() || !check_ajax_referer('kando_email_prompt', 'nonce', false)) {
		wp_send_json_error();
	}

	update_user_meta(get_current_user_id(), 'kando_email_prompt_until', time() + 7 * DAY_IN_SECONDS);
	wp_send_json_success();
}

add_action('wp_ajax_kando_email_prompt_send', 'kando_email_prompt_send');
add_action('wp_ajax_kando_email_prompt_verify', 'kando_email_prompt_verify');
add_action('wp_ajax_kando_email_prompt_dismiss', 'kando_email_prompt_dismiss');

function kando_email_prompt_render()
{
	if (!is_page('dashboard') || !kando_email_prompt_needed()) {
		return;
	}

	$cfg = [
		'ajaxurl' => admin_url('admin-ajax.php'),
		'nonce'   => wp_create_nonce('kando_email_prompt'),
		'error'   => __('An error occurred', SAMYAR_TEXT_DOMAIN),
	];
	$btn = 'border:0;border-radius:8px;padding:8px 14px;cursor:pointer;font-size:13px;';
	?>
	<div id="kando-email-prompt" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>"
	     style="position:fixed;bottom:20px;inset-inline-end:20px;z-index:99999;max-width:340px;width:calc(100% - 40px);background:#fff;color:#222;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,.18);padding:18px;font-size:14px;line-height:1.7;">
		<strong style="display:block;font-size:15px;margin-bottom:4px;"><?php _e('Add your email address', SAMYAR_TEXT_DOMAIN); ?></strong>
		<p style="margin:0 0 10px;"><?php _e('Add your email to recover your account and receive important updates.', SAMYAR_TEXT_DOMAIN); ?></p>

		<div data-step="email">
			<input type="email" name="email" dir="ltr" placeholder="<?php esc_attr_e('Your email address', SAMYAR_TEXT_DOMAIN); ?>"
			       style="width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #ccd0d4;border-radius:8px;margin-bottom:8px;">
			<button type="button" class="js-send" style="<?php echo $btn; ?>background:#2271b1;color:#fff;"><?php _e('Send code', SAMYAR_TEXT_DOMAIN); ?></button>
		</div>

		<div data-step="code" style="display:none;">
			<p style="margin:0 0 6px;"><?php _e('Enter the code we sent to your email', SAMYAR_TEXT_DOMAIN); ?></p>
			<input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" placeholder="<?php esc_attr_e('Verification code', SAMYAR_TEXT_DOMAIN); ?>"
			       style="width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #ccd0d4;border-radius:8px;margin-bottom:8px;">
			<button type="button" class="js-verify" style="<?php echo $btn; ?>background:#2271b1;color:#fff;"><?php _e('Verify', SAMYAR_TEXT_DOMAIN); ?></button>
		</div>

		<button type="button" class="js-later" style="<?php echo $btn; ?>background:#f0f0f1;color:#444;margin-top:8px;"><?php _e('Later', SAMYAR_TEXT_DOMAIN); ?></button>
		<div class="js-msg" style="margin-top:8px;font-size:13px;"></div>
	</div>
	<script>
        jQuery(function ($) {
            var cfg = <?php echo wp_json_encode($cfg); ?>;
            var $box = $('#kando-email-prompt');

            function msg(text, ok) {
                $box.find('.js-msg').css('color', ok ? '#1a7f37' : '#b3261e').text(text || '');
            }

            function call(action, data, done) {
                $.post(cfg.ajaxurl, $.extend({action: action, nonce: cfg.nonce}, data), function (res) {
                    done(res && res.success, res && res.data);
                }, 'json').fail(function () {
                    done(false, cfg.error);
                });
            }

            $box.on('click', '.js-send', function () {
                var $btn = $(this).prop('disabled', true);
                call('kando_email_prompt_send', {email: $.trim($box.find('[name=email]').val())}, function (ok, data) {
                    $btn.prop('disabled', false);
                    if (!ok) { msg(typeof data === 'string' ? data : cfg.error); return; }
                    msg('');
                    $box.find('[data-step=email]').hide();
                    $box.find('[data-step=code]').show();
                });
            });

            $box.on('click', '.js-verify', function () {
                var $btn = $(this).prop('disabled', true);
                call('kando_email_prompt_verify', {code: $.trim($box.find('[name=code]').val())}, function (ok, data) {
                    $btn.prop('disabled', false);
                    if (!ok) { msg(typeof data === 'string' ? data : cfg.error); return; }
                    msg(data.message, true);
                    setTimeout(function () { $box.fadeOut(300, function () { $box.remove(); }); }, 1500);
                });
            });
            var lastCode = '';
            $box.on('input', '[name=code]', function () {
                var digits = this.value.replace(/\D/g, '');
                if (digits !== this.value) { this.value = digits; }
                if (digits.length !== 6) { lastCode = ''; return; }
                if (digits === lastCode) { return; }
                lastCode = digits;
                $box.find('.js-verify').trigger('click');
            });
            $box.on('click', '.js-later', function () {
                call('kando_email_prompt_dismiss', {}, function () {});
                $box.remove();
            });
        });
	</script>
	<?php
}

add_action('wp_footer', 'kando_email_prompt_render', 30);