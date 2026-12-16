<?php
defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

// ---------- مقدارهای فعلی (همان پیش‌فرض‌های قبلی) ----------
$kp_phone_mode = kando_get_option('phone-accept-mode', 'home');
$kp_phone_mode = in_array($kp_phone_mode, ['all', 'selected'], true) ? $kp_phone_mode : 'home';

$kp_enum_mode = kando_get_option('auth-enumeration-mode', 'balanced');
$kp_enum_mode = ($kp_enum_mode === 'strict') ? 'strict' : 'balanced';

$kp_email_method = kando_get_option('auth-email-method', 'code');
$kp_email_method = in_array($kp_email_method, ['link', 'both'], true) ? $kp_email_method : 'code';

$kp_pass_mode = kando_get_option('register-password-mode', 'required');
$kp_pass_mode = ($kp_pass_mode === 'optional') ? 'optional' : 'required';

$kp_rest_type  = kando_get_option('rest-password-type', 'active-code');
$kp_strength   = kando_get_option('password-strength-level', 'medium');
$kp_login_page = kando_get_option('samyar-login-page', 0);
$kp_reg_page   = kando_get_option('samyar-register-page', 0);

// کشورها برای حالت «فقط کشورهای انتخابی»
$sms_ctrl          = \samyar\smsController::getInstance();
$allowed_countries = (array)kando_get_option('phone-allowed-countries', []);
$country_names     = [];
foreach ($sms_ctrl->get_countries() as $country_iso => $country_data) {
    $country_names[$country_iso] = $sms_ctrl->get_country_name($country_iso);
}
asort($country_names, SORT_LOCALE_STRING);

// صفحه‌های منتشرشده برای انتخاب صفحه ورود/ثبت‌نام سفارشی
$kp_pages        = kando_get_published_pages();
$kp_page_choices = ['' => __('Please select an item.', SAMYAR_TEXT_DOMAIN)];
foreach ($kp_pages as $kp_page) {
    $kp_page_choices[$kp_page->ID] = $kp_page->post_title;
}

// تصاویر صفحه ورود
$login_background = kando_fix_theme_image(kando_get_option('login-background', SAMYAR_DIR_IMG . '/auth/auth-bg.webp'), SAMYAR_DIR_IMG . '/auth/auth-bg.webp');
if (!empty($login_background) && is_numeric($login_background)) {
    $login_background = wp_get_attachment_url($login_background);
}
$login_item_pic = kando_fix_theme_image(kando_get_option('login-item-pic', SAMYAR_DIR_IMG . '/auth/auth-screens.webp'), SAMYAR_DIR_IMG . '/auth/auth-screens.webp');
if (!empty($login_item_pic) && is_numeric($login_item_pic)) {
    $login_item_pic = wp_get_attachment_url($login_item_pic);
}

$kp_recommended = __('Recommended', SAMYAR_TEXT_DOMAIN);
?>
<div class="samyar-settings-area samyar-settings-auth kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="user"></span></span>
        <strong><?php _e('auth', SAMYAR_TEXT_DOMAIN); ?></strong>
    </h3>

    <div class="kp-search-box">
        <span uk-icon="search"></span>
        <input type="search" class="uk-input" data-kp-search
               placeholder="<?php echo esc_attr(__('Search in these settings...', SAMYAR_TEXT_DOMAIN)); ?>">
    </div>
    <div class="kp-no-result" hidden><?php echo esc_html(__('No setting found.', SAMYAR_TEXT_DOMAIN)); ?></div>

    <ul uk-tab class="kp-tabs">
        <li class="uk-active"><a href="#"><?php echo esc_html(__('Registration', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Login', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(_x('Verification', 'settings page', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Password', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Pages & redirects', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Security & limits', SAMYAR_TEXT_DOMAIN)); ?></a></li>
        <li><a href="#"><?php echo esc_html(__('Appearance', SAMYAR_TEXT_DOMAIN)); ?></a></li>
    </ul>

    <ul class="uk-switcher kp-panes">

        <!-- ===================== ۱) ثبت‌نام ===================== -->
        <li>
            <?php
            kp_card_open(__('Registration access', SAMYAR_TEXT_DOMAIN));
            kp_switch('disable-registration', 0,
                __('Disable user registration', SAMYAR_TEXT_DOMAIN),
                __('By activating this option, the registration form will be disabled, links will be hidden, and API requests for registration will be blocked.', SAMYAR_TEXT_DOMAIN));
            kp_card_close();

            kp_card_open(__('Registration form', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-custom-username', 0,
                __('Username instead of mobile number', SAMYAR_TEXT_DOMAIN),
                __('Use username instead of mobile number during registration (by default, the mobile number is used as the username. If you enable this feature, the mobile number field will be removed from the registration form and replaced with a username field)', SAMYAR_TEXT_DOMAIN));
            kp_switch('disable-email-registration', 0,
                __('Remove email field from registration', SAMYAR_TEXT_DOMAIN),
                __('Active (Hide email field and make it optional)', SAMYAR_TEXT_DOMAIN));
            kp_card_close();

            kp_card_open(__('Mobile numbers', SAMYAR_TEXT_DOMAIN));
            kp_select('phone-accept-mode', [
                'home'     => __('Only the site country (Iran, or Afghanistan if enabled in SMS settings)', SAMYAR_TEXT_DOMAIN),
                'selected' => __('Selected countries only', SAMYAR_TEXT_DOMAIN),
                'all'      => __('Mobile numbers from any country', SAMYAR_TEXT_DOMAIN),
            ], $kp_phone_mode,
                __('Accepted mobile numbers', SAMYAR_TEXT_DOMAIN),
                __('Existing users keep working in both modes. Numbers from other countries are stored in international format (+...).', SAMYAR_TEXT_DOMAIN));

            kp_row_open(
                __('Allowed countries', SAMYAR_TEXT_DOMAIN),
                __('Hold Ctrl (Cmd on Mac) to select several countries. Selecting the United States also allows other +1 countries because they share the same dial code.', SAMYAR_TEXT_DOMAIN),
                ['stack' => true, 'depends' => 'phone-accept-mode:selected']
            );
            ?>
            <select name="phone-allowed-countries[]" class="uk-select" multiple size="8" style="height:auto">
                <?php foreach ($country_names as $country_iso => $country_name): ?>
                    <option value="<?php echo esc_attr($country_iso); ?>" <?php selected(in_array($country_iso, $allowed_countries, true)); ?>>
                        <?php echo esc_html($country_name . ' (+' . explode(',', $sms_ctrl->get_countries()[$country_iso][1])[0] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php
            kp_row_close();

            kp_switch('register-foreign-email-only', 0,
                __('Foreign numbers register by email only', SAMYAR_TEXT_DOMAIN),
                __('Users who already have an account can still log in with their number.', SAMYAR_TEXT_DOMAIN));
            kp_switch('lock_mobile_change', 0,
                __('Lock mobile number change', SAMYAR_TEXT_DOMAIN),
                __('By activating this option, the "Change Mobile" button will be removed from the user panel and requests will be blocked.', SAMYAR_TEXT_DOMAIN));
            kp_card_close();

            kp_card_open(__('Email addresses', SAMYAR_TEXT_DOMAIN));
            kp_switch('register-block-disposable', 1,
                __('Block disposable emails', SAMYAR_TEXT_DOMAIN),
                __('Block temporary (disposable) email addresses at registration', SAMYAR_TEXT_DOMAIN),
                ['badge' => $kp_recommended]);
            kp_textarea('register-disposable-domains', kando_get_option('register-disposable-domains', ''),
                __('Extra blocked domains', SAMYAR_TEXT_DOMAIN),
                __('Extra blocked email domains (separated by comma or new line)', SAMYAR_TEXT_DOMAIN),
                'samyar-register-disposable-domains');
            kp_card_close();
            ?>
            <div class="kp-extra"><?php do_action('kando_auth_settings'); ?></div>
        </li>

        <!-- ===================== ۲) ورود ===================== -->
        <li>
            <?php
            kp_card_open(__('Login form', SAMYAR_TEXT_DOMAIN));
            kp_switch('unified-auth-enable', 0,
                __('Unified login and registration form', SAMYAR_TEXT_DOMAIN),
                __('The user enters email or mobile number first; the form then shows login or registration. Not available when custom usernames are enabled.', SAMYAR_TEXT_DOMAIN));
            kp_select('auth-enumeration-mode', [
                'balanced' => __('Balanced: tell the user if the account exists (best experience)', SAMYAR_TEXT_DOMAIN),
                'strict'   => __('Strict: never reveal if an account exists (always verifies by code)', SAMYAR_TEXT_DOMAIN),
            ], $kp_enum_mode, __('Account existence privacy', SAMYAR_TEXT_DOMAIN));
            kp_switch('auth-email-login-code', 1,
                __('Login with email code', SAMYAR_TEXT_DOMAIN),
                __('Allow login with a code sent by email', SAMYAR_TEXT_DOMAIN));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۳) تأیید هویت ===================== -->
        <li>
            <?php
            kp_card_open(__('Mobile verification', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-otp-register', 1,
                __('Verification code at registration and login', SAMYAR_TEXT_DOMAIN),
                __('Send verification code and validate mobile number during registration and login', SAMYAR_TEXT_DOMAIN));
            kp_switch('register-verify-mobile', 1,
                __('Verify mobile before creating account', SAMYAR_TEXT_DOMAIN),
                __('Verify mobile number before creating an account', SAMYAR_TEXT_DOMAIN),
                ['badge' => $kp_recommended]);
            kp_card_close();

            kp_card_open(__('Email verification', SAMYAR_TEXT_DOMAIN));
            kp_switch('register-verify-email', 1,
                __('Verify email before creating account', SAMYAR_TEXT_DOMAIN),
                __('Verify email before creating an account', SAMYAR_TEXT_DOMAIN),
                ['badge' => $kp_recommended]);
            kp_select('auth-email-method', [
                'code' => __('One-time code', SAMYAR_TEXT_DOMAIN),
                'link' => __('Activation link', SAMYAR_TEXT_DOMAIN),
                'both' => __('Both code and link in the same email', SAMYAR_TEXT_DOMAIN),
            ], $kp_email_method, __('Email verification method', SAMYAR_TEXT_DOMAIN));
            kp_card_close();

            kp_card_open(__('When submitting an order', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-otp-order', 1,
                __('Verification code at order submission', SAMYAR_TEXT_DOMAIN),
                __('Send verification code and validate mobile number during order submission', SAMYAR_TEXT_DOMAIN));
            kp_switch('enable-email-verification', 0,
                __('Email instead of mobile for guest orders', SAMYAR_TEXT_DOMAIN),
                __('Use email instead of mobile number for guest user', SAMYAR_TEXT_DOMAIN));
            kp_switch('allow-guest-existing-account-order', 0,
                    __('Allow guest orders on existing accounts (without verification code)', SAMYAR_TEXT_DOMAIN),
                    esc_html__('When the verification code is off and a guest enters a mobile number or email that already belongs to an account, the order is placed on that account.', SAMYAR_TEXT_DOMAIN)
                    . '<br><b>' . esc_html__('Warning: without a verification code, nobody can prove the number belongs to them. Anyone can place orders on another person\'s account by typing their number, and that person will see these orders and receive their notifications. Keep this off unless you accept this risk.', SAMYAR_TEXT_DOMAIN) . '</b>',
                    ['depends' => 'enable-otp-order:0']);
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۴) رمز عبور ===================== -->
        <li>
            <?php
            kp_card_open(__('Password rules', SAMYAR_TEXT_DOMAIN));
            kp_select('register-password-mode', [
                'required' => __('Required', SAMYAR_TEXT_DOMAIN),
                'optional' => __('Optional (users can log in with a code)', SAMYAR_TEXT_DOMAIN),
            ], $kp_pass_mode, __('Password at registration', SAMYAR_TEXT_DOMAIN));
            kp_select('password-strength-level', [
                'low'    => __('Low( 6 characters)', SAMYAR_TEXT_DOMAIN),
                'medium' => __('Medium(8 characters, at least one uppercase letter, one lowercase letter, and one)', SAMYAR_TEXT_DOMAIN),
                'high'   => __('High(12 characters, at least one uppercase letter, one lowercase letter, one number, and one special character.)', SAMYAR_TEXT_DOMAIN),
            ], $kp_strength, __('Password Strength', SAMYAR_TEXT_DOMAIN));
            kp_card_close();

            kp_card_open(__('Password recovery', SAMYAR_TEXT_DOMAIN));
            kp_select('rest-password-type', [
                'active-code' => __('Send verification code to mobile or email and allow the customer to set a custom password', SAMYAR_TEXT_DOMAIN),
                'random-pass' => __('Send a random password to the user\'s mobile or email', SAMYAR_TEXT_DOMAIN),
            ], $kp_rest_type, __('Password recovery type', SAMYAR_TEXT_DOMAIN));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۵) صفحه‌ها و مسیرها ===================== -->
        <li>
            <?php
            kp_card_open(__('Redirects', SAMYAR_TEXT_DOMAIN),
                __('Where the user is sent after each action.', SAMYAR_TEXT_DOMAIN));
            kp_text('redirect-register', kando_get_option('redirect-register', home_url('dashboard')),
                __('After registration', SAMYAR_TEXT_DOMAIN),
                __('The link you want the user to be redirected to after registration', SAMYAR_TEXT_DOMAIN),
                'samyar-redirect-register');
            kp_text('redirect-login', kando_get_option('redirect-login', home_url('dashboard')),
                __('After login', SAMYAR_TEXT_DOMAIN),
                __('The link you want the user to be redirected to after login', SAMYAR_TEXT_DOMAIN),
                'samyar-redirect-login');
            kp_text('redirect-logout', kando_get_option('redirect-logout', home_url('login')),
                __('After logout', SAMYAR_TEXT_DOMAIN),
                __('The link you want the user to be redirected to after logout', SAMYAR_TEXT_DOMAIN),
                'samyar-redirect-logout');
            kp_card_close();

            kp_card_open(__('Custom login & register pages', SAMYAR_TEXT_DOMAIN),
                esc_html__("This section is for when you want to replace the default Condopanel login and registration with your own custom login and registration (for example, using the Digits plugin).", SAMYAR_TEXT_DOMAIN));
            kp_select('samyar-login-page', $kp_page_choices, $kp_login_page, __('Select Login Page', SAMYAR_TEXT_DOMAIN));
            kp_select('samyar-register-page', $kp_page_choices, $kp_reg_page, __('Select Register Page', SAMYAR_TEXT_DOMAIN));
            kp_card_close();
            ?>
        </li>

        <!-- ===================== ۶) امنیت و محدودیت‌ها ===================== -->
        <li>
            <?php
            kp_card_open(__('Failed attempts (per user)', SAMYAR_TEXT_DOMAIN));
            kp_text('times_can_attempt_log_in', kando_get_option('times_can_attempt_log_in', 5),
                __('Login attempts', SAMYAR_TEXT_DOMAIN),
                __('How many times can the user attempt to log in?', SAMYAR_TEXT_DOMAIN),
                'samyar-times_can_attempt_log_in', ['unit' => __('times', 'samyar')]);
            kp_text('how_minutes_blocked', kando_get_option('how_minutes_blocked', 15),
                __('Block duration (minutes)', SAMYAR_TEXT_DOMAIN),
                __('After unsuccessful attempts, how many minutes will it remain blocked?', SAMYAR_TEXT_DOMAIN),
                'samyar-how_minutes_blocked', ['unit' => __('minutes', 'samyar')]);
            kp_text('times_can_attempt_otp', kando_get_option('times_can_attempt_otp', 5),
                __('Wrong code attempts', SAMYAR_TEXT_DOMAIN),
                __('How many times can the user attempt to enter the one-time code incorrectly?', SAMYAR_TEXT_DOMAIN),
                'samyar-times_can_attempt_otp', ['unit' => __('times', 'samyar')]);
            kp_card_close();

            $kp_captcha_desc = '<b>' . esc_html__('What is Google Captcha?', SAMYAR_TEXT_DOMAIN) . ':</b> '
                . esc_html__('To prevent bots from repeatedly submitting forms to find user or admin passwords, Google has designed a form checker. By enabling this, you can prevent such activities and ensure the security of user login and registration. We highly recommend enabling this feature.', SAMYAR_TEXT_DOMAIN)
                . '<br><b>' . esc_html__('To get Google Captcha, first turn on your VPN and then click the link below:', SAMYAR_TEXT_DOMAIN) . '</b> '
                . '<a href="https://www.google.com/recaptcha/admin" target="_blank">' . esc_html__('Create Google Captcha', SAMYAR_TEXT_DOMAIN) . '</a>'
                . '<br><b>' . esc_html__('Note: You must select version 2.', SAMYAR_TEXT_DOMAIN) . '</b>';
            kp_card_open('Google reCAPTCHA', $kp_captcha_desc);
            kp_switch('google-captcha-enable', 0,
                _x('Enable Google Captcha', 'settings page', SAMYAR_TEXT_DOMAIN),
                '', ['badge' => $kp_recommended]);
            kp_text('google-captcha-key', kando_get_option('google-captcha-key', ''),
                __('Site key', SAMYAR_TEXT_DOMAIN), '', 'google-captcha-key',
                ['depends' => 'google-captcha-enable:1']);
            kp_text('google-captcha-secret-key', kando_get_option('google-captcha-secret-key', ''),
                __('Secret key', SAMYAR_TEXT_DOMAIN), '', 'google-captcha-secret-key',
                ['depends' => 'google-captcha-enable:1']);
            kp_card_close();
            ?>

            <details class="kp-advanced">
                <summary><?php echo esc_html(__('Advanced: IP rate limits', SAMYAR_TEXT_DOMAIN)); ?></summary>
                <?php
                kp_card_open(__('Unified form (check email / mobile)', SAMYAR_TEXT_DOMAIN));
                kp_text('ip_identify_attempt_limit', kando_get_option('ip_identify_attempt_limit', 40),
                    __('Checks per hour', SAMYAR_TEXT_DOMAIN),
                    __('Keep this value fairly high: many users can share one IP address (mobile internet).', SAMYAR_TEXT_DOMAIN),
                    'samyar-ip_identify_attempt_limit', ['unit' => __('times', 'samyar')]);
                kp_text('ip_identify_block_duration', kando_get_option('ip_identify_block_duration', 30),
                    __('Block duration (minutes)', SAMYAR_TEXT_DOMAIN),
                    __('How many minutes should the IP be blocked after reaching that limit?', SAMYAR_TEXT_DOMAIN),
                    'samyar-ip_identify_block_duration', ['unit' => __('minutes', 'samyar')]);
                kp_card_close();

                kp_card_open(__('Resend code / forgot password', SAMYAR_TEXT_DOMAIN),
                    esc_html__('These settings are crucial for preventing SMS/Email bombing attacks on "Resend Code" and "Forgot Password" forms.', SAMYAR_TEXT_DOMAIN));
                kp_text('ip_resend_attempt_limit', kando_get_option('ip_resend_attempt_limit', 10),
                    __('Requests per hour', SAMYAR_TEXT_DOMAIN),
                    __('How many times can an IP request "Resend Code"? (Per Hour)', SAMYAR_TEXT_DOMAIN),
                    'samyar-ip_resend_attempt_limit', ['unit' => __('times', 'samyar')]);
                kp_text('ip_resend_block_duration', kando_get_option('ip_resend_block_duration', 60),
                    __('Block duration (minutes)', SAMYAR_TEXT_DOMAIN),
                    __('How many minutes should the IP be blocked after reaching the limit?', SAMYAR_TEXT_DOMAIN),
                    'samyar-ip_resend_block_duration', ['unit' => __('minutes', 'samyar')]);
                kp_card_close();

                kp_card_open(__('Registration', SAMYAR_TEXT_DOMAIN),
                    esc_html__('Settings to prevent mass registration from a single IP.', SAMYAR_TEXT_DOMAIN));
                kp_text('ip_register_attempt_limit', kando_get_option('ip_register_attempt_limit', 5),
                    __('Registrations per hour', SAMYAR_TEXT_DOMAIN),
                    __('How many times can an IP attempt to register? (Per Hour)', SAMYAR_TEXT_DOMAIN),
                    'samyar-ip_register_attempt_limit', ['unit' => __('times', 'samyar')]);
                kp_text('ip_register_block_duration', kando_get_option('ip_register_block_duration', 60),
                    __('Block duration (minutes)', SAMYAR_TEXT_DOMAIN),
                    __('How many minutes should the IP be blocked after reaching the registration limit?', SAMYAR_TEXT_DOMAIN),
                    'samyar-ip_register_block_duration', ['unit' => __('minutes', 'samyar')]);
                kp_card_close();
                ?>
            </details>
        </li>

        <!-- ===================== ۷) ظاهر ===================== -->
        <li>
            <?php
            kp_card_open(__('Login page images', SAMYAR_TEXT_DOMAIN));
            kp_upload('login-background', $login_background, __('Login background image', SAMYAR_TEXT_DOMAIN), 'samyar-login-background');
            kp_upload('login-item-pic', $login_item_pic, __('Login item image', SAMYAR_TEXT_DOMAIN), 'samyar-login-item-pic');
            kp_card_close();
            ?>
        </li>

    </ul>
</div>
