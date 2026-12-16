<?php
defined('ABSPATH') || exit('No Access!');

// متغیرهای $redirect, $google_captcha_enable, $siteKey از login-register.php می‌آیند
$sms_enabled       = kando_get_option('enable-sms', 0) == 1;
$email_reg_enabled = kando_get_option('disable-email-registration', 0) != 1;
$forget_page       = add_query_arg(['action' => $sms_enabled ? 'forget-password-mobile' : 'forget-password-email'], home_url('/login/'));
$phone_mode        = \samyar\smsController::getInstance()->get_phone_mode();

$identifier_hint = ($phone_mode === 'all')
	? __('Email or mobile number (international numbers start with +, e.g. +4915123456789)', SAMYAR_TEXT_DOMAIN)
	: __('Email or mobile number', SAMYAR_TEXT_DOMAIN);

$password_hints = [
	'low'    => __('Use 6 or more characters.', SAMYAR_TEXT_DOMAIN),
	'medium' => __('Use 8 or more characters with a mix of uppercase, lowercase letters, and numbers.', SAMYAR_TEXT_DOMAIN),
	'high'   => __('Use 12 or more characters with a mix of uppercase, lowercase letters, numbers, and symbols.', SAMYAR_TEXT_DOMAIN),
];
$password_hint = $password_hints[kando_get_option('password-strength-level', 'medium')] ?? $password_hints['medium'];

$sms_ctrl = \samyar\smsController::getInstance();
$home     = $sms_ctrl->get_home_country();
$picker   = [];

if ($phone_mode !== 'home') {
    $allowed_iso = ($phone_mode === 'selected') ? (array) kando_get_option('phone-allowed-countries', []) : null;
    foreach ($sms_ctrl->get_countries() as $iso => $country) {
        if ($allowed_iso !== null && $iso !== $home['code'] && !in_array($iso, $allowed_iso, true)) {
            continue;
        }
        $picker[] = ['iso' => $iso, 'name' => $sms_ctrl->get_country_name($iso), 'dial' => explode(',', $country[1])[0]];
    }
    usort($picker, function ($a, $b) {
        return strcasecmp($a['name'], $b['name']);
    });
}

$kando_unified_langs = [
	'enter_identifier'      => __('Please enter your email or mobile number', SAMYAR_TEXT_DOMAIN),
	'enter_full_name'       => __('Please enter your full name', SAMYAR_TEXT_DOMAIN),
	'enter_phone'           => __('Please enter your mobile number', SAMYAR_TEXT_DOMAIN),
	'enter_email'           => __('Please enter your email address', SAMYAR_TEXT_DOMAIN),
	'accept_toc'            => __('Please accept the rules and regulations of the site', SAMYAR_TEXT_DOMAIN),
	'registration_disabled' => __('Registration is currently disabled.', SAMYAR_TEXT_DOMAIN),
	'email_registration'    => $email_reg_enabled,
    'picker'                => $picker,
    'home_iso'              => $home['code'],
	'password_optional'     => kando_get_option('register-password-mode', 'required') === 'optional',
	'enter_code'            => __('Please enter the verification code', SAMYAR_TEXT_DOMAIN),
	'code_sent'             => __('Enter the verification code we sent to', SAMYAR_TEXT_DOMAIN),
	'link_sent'             => __('We sent a verification link to', SAMYAR_TEXT_DOMAIN),
	'resend_in'             => __('Resend code in %s seconds', SAMYAR_TEXT_DOMAIN),
	'welcome_title'         => __('Welcome back', SAMYAR_TEXT_DOMAIN),
	'continue_title'        => __('Continue', SAMYAR_TEXT_DOMAIN),
];
?>
<div id="kt_unified_auth" class="w-100">
	<script>window.kandoUnifiedAuth = <?php echo wp_json_encode($kando_unified_langs); ?>;</script>

	<!-- مرحله ۱: ایمیل یا موبایل -->
	<div data-step="identify">
		<form class="form w-100" id="kt_auth_identify_form" method="post" novalidate="novalidate" action="">
			<?php wp_nonce_field('auth_identify_nonce', 'auth_identify_nonce', false); ?>
			<div class="text-center mb-11">
				<h1 class="text-dark fw-bolder mb-3"><?php _e('Login or Register', SAMYAR_TEXT_DOMAIN); ?></h1>
				<div class="text-gray-500 fw-semibold fs-6"><?php _e('Enter your email or mobile number to continue', SAMYAR_TEXT_DOMAIN); ?></div>
			</div>
			<div class="fv-row mb-8">
				<div class="d-flex gap-2">
					<select name="country" class="form-select bg-transparent js-country d-none" style="max-width: 45%;"
					        aria-label="<?php esc_attr_e('Country', SAMYAR_TEXT_DOMAIN); ?>"></select>
					<input type="text" name="identifier" dir="ltr" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false"
					       placeholder="<?php echo esc_attr($identifier_hint); ?>" class="form-control bg-transparent ltr"/>
				</div>
			</div>
			<div class="d-grid mb-5">
				<button type="submit" class="btn btn-primary">
					<span class="indicator-label"><?php _e('Continue', SAMYAR_TEXT_DOMAIN); ?></span>
					<span class="indicator-progress"><?php _e('Please wait ...', SAMYAR_TEXT_DOMAIN); ?><span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
				</button>
			</div>
		</form>
	</div>

	<!-- مرحله ۲-الف: عضو است ← رمز عبور یا کد یکبار مصرف -->
	<div data-step="password" class="d-none">
		<form class="form w-100" id="kt_auth_password_form" method="post" novalidate="novalidate" action="">
			<?php wp_nonce_field('user_login_nonce', 'user_login_nonce', false); ?>
			<input type="hidden" name="action" value="kandopanel_user_login">
			<input type="hidden" name="redirect" value="<?php echo esc_attr($redirect); ?>">
			<input type="hidden" name="log" value="">
			<div class="text-center mb-11">
				<h1 class="text-dark fw-bolder mb-3"><?php _e('Welcome back', SAMYAR_TEXT_DOMAIN); ?></h1>
				<div class="text-gray-500 fw-semibold fs-6">
					<span class="js-identifier ltr d-inline-block"></span>
					<a href="#" class="link-primary js-change ms-2"><?php _e('Change', SAMYAR_TEXT_DOMAIN); ?></a>
				</div>
			</div>
			<div class="fv-row mb-3">
				<input type="password" name="pwd" autocomplete="current-password" placeholder="<?php esc_attr_e('Password', SAMYAR_TEXT_DOMAIN); ?>" class="form-control bg-transparent ltr"/>
			</div>
			<div class="fv-row mb-3">
				<?php if ($google_captcha_enable): ?>
					<div style="margin:10px auto" class="g-recaptcha" data-sitekey="<?php echo $siteKey; ?>"></div>
				<?php endif; ?>
			</div>
			<div class="d-flex flex-stack flex-wrap gap-3 fs-base fw-semibold mb-8">
				<div></div>
				<a href="<?php echo esc_url($forget_page); ?>" class="link-primary"><?php _e('Forgot your password?', SAMYAR_TEXT_DOMAIN); ?></a>
			</div>
			<div class="d-grid mb-5">
				<button type="submit" class="btn btn-primary js-login">
					<span class="indicator-label"><?php _e('Login', SAMYAR_TEXT_DOMAIN); ?></span>
					<span class="indicator-progress"><?php _e('Please wait ...', SAMYAR_TEXT_DOMAIN); ?><span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
				</button>
			</div>
			<div class="d-grid mb-10 js-otp d-none">
				<button type="button" class="btn btn-light-primary js-otp-btn">
					<span class="indicator-label"><?php _e('Login By Otp', SAMYAR_TEXT_DOMAIN); ?></span>
					<span class="indicator-progress"><?php _e('Please wait ...', SAMYAR_TEXT_DOMAIN); ?><span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
				</button>
			</div>
		</form>
	</div>

	<!-- مرحله ۲-ب: عضو نیست ← ابتدا تأیید شناسه -->
	<div data-step="regstart" class="d-none">
		<form class="form w-100" id="kt_auth_regstart_form" method="post" novalidate="novalidate" action="">
			<div class="text-center mb-11">
				<h1 class="text-dark fw-bolder mb-3"><?php _e('Create your account', SAMYAR_TEXT_DOMAIN); ?></h1>
				<div class="text-gray-500 fw-semibold fs-6">
					<?php _e('No account found for', SAMYAR_TEXT_DOMAIN); ?>
					<span class="js-identifier ltr d-inline-block"></span>
					<a href="#" class="link-primary js-change ms-2"><?php _e('Change', SAMYAR_TEXT_DOMAIN); ?></a>
				</div>
				<div class="text-gray-500 fs-7 mt-3"><?php _e('We will first verify it, then you can complete your registration.', SAMYAR_TEXT_DOMAIN); ?></div>
			</div>
			<div class="fv-row mb-3">
				<?php if ($google_captcha_enable): ?>
					<div style="margin:10px auto" class="g-recaptcha" data-sitekey="<?php echo $siteKey; ?>"></div>
				<?php endif; ?>
			</div>
			<div class="d-grid mb-10">
				<button type="button" class="btn btn-primary js-regstart-btn">
					<span class="indicator-label"><?php _e('Continue', SAMYAR_TEXT_DOMAIN); ?></span>
					<span class="indicator-progress"><?php _e('Please wait ...', SAMYAR_TEXT_DOMAIN); ?><span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
				</button>
			</div>
		</form>
	</div>

	<!-- مرحله ۳: وارد کردن کد -->
	<div data-step="code" class="d-none">
		<form class="form w-100" id="kt_auth_code_form" method="post" novalidate="novalidate" action="">
			<div class="text-center mb-11">
				<h1 class="text-dark fw-bolder mb-3"><?php _e('Verification', SAMYAR_TEXT_DOMAIN); ?></h1>
				<div class="text-gray-500 fw-semibold fs-6">
					<span class="js-code-help"></span>
					<span class="js-code-target ltr d-inline-block"></span>
					<a href="#" class="link-primary js-change ms-2"><?php _e('Change', SAMYAR_TEXT_DOMAIN); ?></a>
				</div>
			</div>
			<div class="fv-row mb-8 js-code-input">
				<input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" dir="ltr"
				       placeholder="<?php esc_attr_e('Verification code', SAMYAR_TEXT_DOMAIN); ?>" class="form-control bg-transparent ltr text-center"/>
			</div>
			<div class="d-grid mb-5 js-code-input">
				<button type="submit" class="btn btn-primary js-verify">
					<span class="indicator-label"><?php _e('Verify', SAMYAR_TEXT_DOMAIN); ?></span>
					<span class="indicator-progress"><?php _e('Please wait ...', SAMYAR_TEXT_DOMAIN); ?><span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
				</button>
			</div>
			<div class="text-center fs-6 text-gray-500 mb-10">
				<span class="js-resend-wait"></span>
				<a href="#" class="link-primary js-resend d-none"><?php _e('Resend code', SAMYAR_TEXT_DOMAIN); ?></a>
			</div>
		</form>
	</div>

	<!-- مرحله ۴: تکمیل مشخصات (فقط بعد از تأیید) -->
	<div data-step="details" class="d-none">
		<form class="form w-100" id="kt_auth_register_form" method="post" novalidate="novalidate" action="">
			<?php wp_nonce_field('user_registration_nonce', 'user_registration_nonce', false); ?>
			<div style="display: none !important; position: absolute; left: -9999px;">
				<input type="text" name="kando_honey_check" value="" tabindex="-1" autocomplete="off">
			</div>
			<input type="hidden" name="action" value="kandopanel_auth_register_complete">
			<input type="hidden" name="token" value="">
			<input type="hidden" name="redirect" value="<?php echo esc_attr($redirect); ?>">
			<div class="text-center mb-11">
				<h1 class="text-dark fw-bolder mb-3"><?php _e('Complete your registration', SAMYAR_TEXT_DOMAIN); ?></h1>
			</div>
			<div class="fv-row mb-8">
				<input type="text" name="full_name" autocomplete="name" placeholder="<?php esc_attr_e('full name', SAMYAR_TEXT_DOMAIN); ?>" class="form-control bg-transparent"/>
			</div>
			<div class="fv-row mb-8 js-phone-row">
				<input type="tel" name="phone_number" dir="ltr" readonly placeholder="<?php esc_attr_e('phone number', SAMYAR_TEXT_DOMAIN); ?>" class="form-control bg-transparent ltr"/>
			</div>
			<div class="fv-row mb-8 js-email-row">
				<input type="email" name="email" dir="ltr" autocomplete="email" placeholder="<?php esc_attr_e('email', SAMYAR_TEXT_DOMAIN); ?>" class="form-control bg-transparent ltr"/>
			</div>
			<div class="fv-row mb-8">
				<input type="password" name="password" autocomplete="new-password"
				       placeholder="<?php echo esc_attr(kando_get_option('register-password-mode', 'required') === 'optional' ? __('password (optional)', SAMYAR_TEXT_DOMAIN) : __('password', SAMYAR_TEXT_DOMAIN)); ?>"
				       class="form-control bg-transparent ltr"/>
				<div class="text-muted mt-2"><?php echo esc_html($password_hint); ?></div>
			</div>
			<div class="fv-row mb-8">
				<label class="form-check form-check-inline">
					<input class="form-check-input" type="checkbox" name="toc" value="1"/>
					<span class="form-check-label fw-semibold text-gray-700 fs-base ms-1"><?php _e('I accept the rules and regulations of the site', SAMYAR_TEXT_DOMAIN); ?></span>
				</label>
			</div>
			<div class="d-grid mb-10">
				<button type="submit" class="btn btn-primary js-register" disabled>
					<span class="indicator-label"><?php _e('Register', SAMYAR_TEXT_DOMAIN); ?></span>
					<span class="indicator-progress"><?php _e('Please wait ...', SAMYAR_TEXT_DOMAIN); ?><span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
				</button>
			</div>
		</form>
	</div>
</div>