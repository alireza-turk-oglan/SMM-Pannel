<?php

use kandopanel\currencyController;
use samyar\userController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// کش یکپارچه متاهای کاربر و تنظیمات (جلوگیری از فراخوانی پراکنده دیتابیس)
// ======================================================================

$userController      = new userController();
if ( is_user_logged_in() ):

	// ۱. کش کاربر و تمام متاهای مورد نیاز در یک‌جا
	$user = wp_get_current_user();
	$current_user_id = $user->ID;

	$mobile           = get_user_meta( $current_user_id, 'mobile', true );
	$user_token       = get_user_meta( $current_user_id, "api_token", true );
	$your_domain      = get_user_meta( $current_user_id, "your_domain", true );
	$shahkar_verified = (bool) get_user_meta( $current_user_id, 'shahkar_verified', true );
	$webhook_url      = get_user_meta( $current_user_id, 'webhook_url', true );
	$webhook_token    = get_user_meta( $current_user_id, 'webhook_token', true );
	$ips_allowed      = get_user_meta( $current_user_id, 'ip_allowed', true );
	$twofa_enabled    = get_user_meta( $current_user_id, '2fa_enabled', true );
	$current_language = get_user_meta( $current_user_id, 'user_language', true );
	$ticket_signature = get_user_meta( $current_user_id, 'ticket_signature', true );
	$credit_threshold = get_user_meta( $current_user_id, 'credit_threshold', true );

	// ۲. کش توابع کاپبیلیتی و تنظیمات
	$is_admin              = samyar_is_admin();
	$global_lock_mobile    = kando_get_option( 'lock_mobile_change', 0 );
	$enable_avatar         = kando_get_option( 'enable-avatar-upload', 1 );
	$google_captcha_enable = kando_get_option( 'google-captcha-enable', 0 );
	$google_captcha_key    = kando_get_option( 'google-captcha-key' );

	// ۳. کش توابع پردازشی تکراری
	$hidden_api_key      = kando_hide_api_key( $user_token );
	$verification_method = \kandopanel\tfaController::getInstance()->getVerificationMethod( $current_user_id );

	// پردازش متغیرها
	if ( ! is_array( $ips_allowed ) ) {
		$ips_allowed = [];
	}
	$clean_ips = array_map( 'trim', $ips_allowed );
	if ( empty( $credit_threshold ) ) {
		$credit_threshold = 0;
	}
	if ( ! $current_language ) {
		$current_language = 'fa_IR';
	}

	// منطق شاهکار و تغییر موبایل
	$can_change_mobile = ( $global_lock_mobile != 1 );
	$custom_message    = '';
	if ( function_exists( 'kando_shahkar_get_option' ) ) {
		$prevent_change_enabled = (bool) kando_shahkar_get_option( 'prevent-mobile-change-after-auth', 0 );
		$can_change_mobile      = $can_change_mobile && ! ( $prevent_change_enabled && $shahkar_verified );
		if ( ! $can_change_mobile && $global_lock_mobile != 1 ) {
			$custom_message = kando_shahkar_get_option( 'prevent-mobile-change-message', __( 'You have completed your authentication and cannot change your mobile number.', SAMYAR_TEXT_DOMAIN ) );
		}
	}
	if ( ! $can_change_mobile && $global_lock_mobile == 1 ) {
		$custom_message = __( 'Changing mobile number is disabled. Please contact support.', SAMYAR_TEXT_DOMAIN );
	}

	$method = $verification_method; // استفاده از متغیر کش شده
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12">
			<?php kando_show_alerts( 'profile' ); ?>
        </div>
    </div>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-6">
			<?php if ( $enable_avatar == 1 ): ?>
                <div class="dashboard-posts-box dashboard-tickets-box">
                    <div class="dashboard-posts-title-holder">
                        <i class="elegant-icon icon_profile"></i>
                        <h5 class="dashboard-posts-title"><?php _e( "Profile picture", SAMYAR_TEXT_DOMAIN ); ?></h5>
                    </div>
                    <div class="dashboard-posts-list">
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <div class="new-api-form-outer">
                                    <form class="samyar-form kando-avatar-form" id="kando-avatar-form"
                                          enctype="multipart/form-data" action="" method="POST" autocomplete="off">
                                        <input type="hidden" name="action" value="kando-change-avatar">
                                        <input type="hidden" name="kando_avatar_nonce"
                                               value="<?php echo wp_create_nonce( 'kando_avatar_nonce' ); ?>">
                                        <div class="new-ticket-form-errors"></div>
                                        <div class="new-ticket-form-loading"></div>
                                        <div class="my_account_info">
                                            <a href="<?php echo esc_url( home_url( 'dashboard' ) ); ?>"
                                               class="myacc_gravatar" id="avatar-wrapper"
                                               title="<?php echo esc_attr( $user->display_name ); ?>">
												<?php echo kando_get_user_avatar_display( $current_user_id, 90 ); ?>
                                            </a>
                                        </div>
                                        <div class="my_account_info">
                                            <input type="file" name="kando-upload-avatar" id="kando-upload-avatar"
                                                   oninput="avatar.src=window.URL.createObjectURL(this.files[0])"
                                                   accept="image/gif, image/jpeg, image/png">
                                            <label for="kando-upload-avatar"
                                                   class="button button-blue"><?php _e( "Select image", SAMYAR_TEXT_DOMAIN ); ?></label>
                                            <p style="margin-top: 15px;"><input type="submit"
                                                                                class="woocommerce-Button button button-default"
                                                                                name="save_avatar"
                                                                                value="<?php _e( "Avatar update", SAMYAR_TEXT_DOMAIN ); ?>">
                                            </p>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
			<?php endif; ?>
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_mobile"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "Change mobile", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
					<?php if ( $userController->exist_mobile() && ! $userController->approved_mobile() ): ?>
                        <div class="kt-row">
                            <div class="column kt-col-xs-12">
                                <div class="alert alert-warning" role="alert"
                                     style="font-size: 14px;text-align: center">
									<?php _e( "Unfortunately, you have not confirmed your mobile number, please confirm your mobile number first.", SAMYAR_TEXT_DOMAIN ); ?>
                                </div>
                            </div>
                        </div>
					<?php endif; ?>
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-12">
                            <div class="new-api-form-outer">
                                <p class="woocommerce-form-row form-row edit-mobile-step1">
                                    <label for="name"><?php _e( "mobile number", SAMYAR_TEXT_DOMAIN ); ?></label>
                                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text"
                                           dir="ltr" disabled name="mobile" id="name"
                                           value="<?php echo esc_attr( $mobile ); ?>">

									<?php if ( $can_change_mobile ) : ?>
                                        <a href="" class="button button-gray kt-ajax-button samyar-verify-change-number"
                                           style="margin-top:20px"><?php _e( "change number", SAMYAR_TEXT_DOMAIN ); ?></a>
									<?php else : ?>
                                <div class="alert alert-info" role="alert"
                                     style="font-size: 14px; text-align: center; margin-top: 20px;">
									<?php echo esc_html( $custom_message ); ?>
                                </div>
								<?php endif; ?>

								<?php if ( $userController->enable_sms() && $userController->exist_mobile() && ! $userController->approved_mobile() ): ?>
                                    <a href="" class="button button-green kt-ajax-button samyar-profile-verify-number"
                                       data-nonce="<?php echo wp_create_nonce( 'profile_approve_mobile_nonce' ); ?>"
                                       style="margin-top:20px"><?php _e( "Confirmation number", SAMYAR_TEXT_DOMAIN ); ?></a>
								<?php endif; ?>
                                </p>

                                <form class="samyar-form edit-mobile-step2" action="" method="POST" autocomplete="off"
                                      style="display:none">
                                    <input type="hidden" name="action" value="samyar_send_approve_code">
                                    <input type="hidden" name="kando_save_mobile_nonce"
                                           value="<?php echo wp_create_nonce( 'kando_save_mobile_nonce' ); ?>">
                                    <div class="samyar-form-loading"></div>
                                    <p class="woocommerce-form-row form-row">
                                        <label for="name"><?php _e( "Enter your new mobile number", SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <input type="text" class="woocommerce-Input woocommerce-Input--text input-text"
                                               dir="ltr" name="mobile" id="mobile" value="">
                                    </p>
									<?php if ( $google_captcha_enable == 1 ): ?>
                                        <div class="g-recaptcha"
                                             data-sitekey="<?php echo esc_attr( $google_captcha_key ); ?>"
                                             style="margin-bottom: 15px;"></div>
									<?php endif; ?>
                                    <p><input type="submit" class="woocommerce-Button button button-default"
                                              name="save_account_details"
                                              value="<?php _e( "Send verification code", SAMYAR_TEXT_DOMAIN ); ?>"></p>
                                </form>
                                <form class="samyar-verify-form edit-mobile-step3" action="" method="post"
                                      style="display: none">
                                    <input type="hidden" name="action" value="samyar_process_verify_code">
                                    <input type="hidden" name="process_verify_code_nonce"
                                           value="<?php echo wp_create_nonce( 'process_verify_code_nonce' ); ?>">
                                    <input type="text" class="kt-verify-code" name="verify-code"
                                           placeholder="کد فعالسازی">
                                    <button class="button button-green kt-ajax-button samyar-verify-submit"
                                            style="margin-top:20px"
                                            name="kt_verify_submit"><?php _e( "Mobile number verification", SAMYAR_TEXT_DOMAIN ); ?></button>
                                    <a href="#" class="button button-blue kt-ajax-button samyar-verify-send-again"
                                       style="margin-top:20px;width: 49%;"><?php _e( "Resend", SAMYAR_TEXT_DOMAIN ); ?></a>
                                    <a href="#" class="button button-gray kt-ajax-button samyar-verify-change-number"
                                       style="margin-top:20px;width: 49%;"><?php _e( "change number", SAMYAR_TEXT_DOMAIN ); ?></a>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_link"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "API key", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-12">
                            <div class="new-api-form-outer">
                                <form class="samyar-form create-api-key-form" action="" method="POST"
                                      autocomplete="off">
                                    <input type="hidden" name="action" value="samyar_create_api_key">
                                    <input type="hidden" name="samyar_create_api_nonce"
                                           value="<?php echo wp_create_nonce( 'samyar_create_api_nonce' ); ?>">
                                    <div class="samyar-form-loading"></div>
                                    <p class="woocommerce-form-row form-row form-row-first">
                                        <label for="name"><?php _e( "api link", SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <input type="text" readonly
                                               class="woocommerce-Input woocommerce-Input--text input-text" disabled
                                               dir="ltr" name="api-url" id="api-url"
                                               value="<?php echo esc_url( get_rest_url( '', 'api/v1' ) ); ?>">
                                    </p>
                                    <p class="woocommerce-form-row form-row form-row-first">
                                        <label for="name"><?php _e( "Key", SAMYAR_TEXT_DOMAIN ); ?></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-append">
                                            <span class="input-group-text"><a class="CopyToClipBoard2"
                                                                              href="<?php echo esc_attr( $hidden_api_key ); ?>"><i
                                                            class="fal fa-copy"></i></a></span>
                                        </div>
                                        <input type="text" class="form-control" dir="ltr"
                                               placeholder="<?php _e( "Api key", SAMYAR_TEXT_DOMAIN ); ?>" id="api-key"
                                               name="api-key" value="<?php echo esc_attr( $hidden_api_key ); ?>">
                                    </div>
                                    </p>
                                    <p><input type="submit" class="woocommerce-Button button button-default"
                                              name="save_account_details"
                                              value="<?php _e( "Generate New", SAMYAR_TEXT_DOMAIN ); ?>"></p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_cogs"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "Webhook Settings (For Resellers)", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-12">
                            <div class="new-api-form-outer">
                                <div class="alert alert-info" role="alert" style="font-size: 14px;">
									<?php _e( "If you are a reseller, enter your panel's webhook URL and token here. Our system will notify your site instantly as soon as an order status changes.", SAMYAR_TEXT_DOMAIN ); ?>
                                </div>
                                <?php $kando_wh_docs = kando_webhook_docs_url(); ?>
                                <?php if ( $kando_wh_docs ) : ?>
                                    <p style="margin: 0 0 12px;">
                                        <?php
                                        echo wp_kses(
                                                sprintf(
                                                        __( 'Need help setting this up? Read the <a href="%s" target="_blank" rel="noopener">webhook documentation</a>.', SAMYAR_TEXT_DOMAIN ),
                                                        esc_url( $kando_wh_docs )
                                                ),
                                                [ 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ] ]
                                        );
                                        ?>
                                    </p>
                                <?php endif; ?>
                                <form class="samyar-form kando-webhook-form" data-reload="1" action="" method="POST"
                                      autocomplete="off">
                                    <input type="hidden" name="action" value="save_webhook_settings">
									<?php wp_nonce_field( 'samyar_webhook_settings_nonce', 'samyar_webhook_nonce' ); ?>
                                    <div class="samyar-form-loading"></div>
                                    <p class="woocommerce-form-row form-row form-row-wide">
                                        <label><?php _e( "Webhook URL", SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <input type="url" class="woocommerce-Input input-text" dir="ltr"
                                               name="webhook_url"
                                               placeholder="https://yoursite.com/wp-json/api/v1/webhook?provider_id=12"
                                               value="<?php echo esc_attr( $webhook_url ); ?>">
                                    </p>
                                    <p class="woocommerce-form-row form-row form-row-wide">
                                        <label><?php _e( "Secret Token", SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <input type="text" class="woocommerce-Input input-text" dir="ltr"
                                               name="webhook_token"
                                               placeholder="<?php esc_attr_e( "Your panel's secret token", SAMYAR_TEXT_DOMAIN ); ?>"
                                               value="<?php echo esc_attr( $webhook_token ); ?>">
                                    </p>
                                    <div class="clear"></div>
                                    <p style="margin-top:10px;">
                                        <input type="submit" class="woocommerce-Button button button-default"
                                               value="<?php _e( "Save Settings", SAMYAR_TEXT_DOMAIN ); ?>">
                                    </p>
                                </form>

                                <?php
                                $wh = kando_webhook_user_status( $current_user_id );
                                if ( $wh['configured'] ) :
                                    $wh_labels = [
                                            'active'      => [ 'success', __( 'Active', SAMYAR_TEXT_DOMAIN ) ],
                                            'untested'    => [ 'warning', __( 'Not tested yet', SAMYAR_TEXT_DOMAIN ) ],
                                            'paused'      => [ 'warning', __( 'Paused', SAMYAR_TEXT_DOMAIN ) ],
                                            'auto_paused' => [ 'danger', __( 'Paused automatically (deliveries kept failing)', SAMYAR_TEXT_DOMAIN ) ],
                                            'admin_disabled' => [ 'danger', __( 'Disabled by the administrator', SAMYAR_TEXT_DOMAIN ) ],
                                    ];
                                    $wh_state = $wh['state'];
                                    $wh_label = $wh_labels[ $wh_state ] ?? [ 'info', $wh_state ];
                                    $wh_nonce = wp_create_nonce( 'samyar_webhook_settings_nonce' );
                                    ?>
                                    <hr style="margin:20px 0;">
                                    <div class="alert alert-<?php echo esc_attr( $wh_label[0] ); ?>" role="alert" style="font-size: 14px;">
                                        <strong><?php _e( "Status:", SAMYAR_TEXT_DOMAIN ); ?></strong> <?php echo esc_html( $wh_label[1] ); ?>
                                        <?php if ( $wh_state === 'auto_paused' && $wh['pause_reason'] !== '' ) : ?>
                                            <br><?php echo esc_html( $wh['pause_reason'] ); ?>
                                        <?php endif; ?>
                                        <br>
                                        <?php if ( $wh['last_success'] ) : ?>
                                            <?php _e( "Last successful delivery:", SAMYAR_TEXT_DOMAIN ); ?>
                                            <span dir="ltr"><?php echo esc_html( wp_date( 'Y-m-d H:i', $wh['last_success'] ) ); ?></span>
                                            <br>
                                        <?php endif; ?>
                                        <?php _e( "Waiting to be sent:", SAMYAR_TEXT_DOMAIN ); ?> <?php echo (int) $wh['counts']['pending']; ?>
                                        &nbsp;|&nbsp;
                                        <?php _e( "Failed:", SAMYAR_TEXT_DOMAIN ); ?> <?php echo (int) $wh['counts']['dead']; ?>
                                    </div>

                                    <div style="margin-bottom:15px;">
                                        <form class="samyar-form kando-webhook-form" data-reload="1" action="" method="POST" style="display:inline-block;">
                                            <input type="hidden" name="action" value="test_webhook_settings">
                                            <input type="hidden" name="samyar_webhook_nonce" value="<?php echo esc_attr( $wh_nonce ); ?>">
                                            <div class="samyar-form-loading"></div>
                                            <input type="submit" class="woocommerce-Button button button-green"
                                                   value="<?php esc_attr_e( "Test connection", SAMYAR_TEXT_DOMAIN ); ?>">
                                        </form>
                                        <?php if ( in_array( $wh_state, [ 'active', 'paused' ], true ) ) : ?>
                                            <form class="samyar-form kando-webhook-form" data-reload="1" action="" method="POST" style="display:inline-block;">
                                                <input type="hidden" name="action" value="webhook_toggle_pause">
                                                <input type="hidden" name="samyar_webhook_nonce" value="<?php echo esc_attr( $wh_nonce ); ?>">
                                                <div class="samyar-form-loading"></div>
                                                <input type="submit" class="woocommerce-Button button button-gray"
                                                       value="<?php echo esc_attr( $wh_state === 'paused' ? __( 'Resume', SAMYAR_TEXT_DOMAIN ) : __( 'Pause', SAMYAR_TEXT_DOMAIN ) ); ?>">
                                            </form>
                                        <?php endif; ?>
                                        <?php if ( $wh_state === 'active' && ( $wh['counts']['dead'] > 0 || $wh['counts']['pending'] > 0 ) ) : ?>
                                            <form class="samyar-form kando-webhook-form" data-reload="1" action="" method="POST" style="display:inline-block;">
                                                <input type="hidden" name="action" value="webhook_resend_failed">
                                                <input type="hidden" name="samyar_webhook_nonce" value="<?php echo esc_attr( $wh_nonce ); ?>">
                                                <div class="samyar-form-loading"></div>
                                                <input type="submit" class="woocommerce-Button button button-blue"
                                                       value="<?php esc_attr_e( "Resend now", SAMYAR_TEXT_DOMAIN ); ?>">
                                            </form>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ( ! empty( $wh['logs'] ) ) : ?>
                                    <h6><?php _e( "Last deliveries", SAMYAR_TEXT_DOMAIN ); ?></h6>
                                    <div style="overflow-x:auto;">
                                        <table style="width:100%; font-size:13px; border-collapse:collapse;">
                                            <thead>
                                            <tr>
                                                <th style="text-align:start; padding:4px;"><?php _e( "Date", SAMYAR_TEXT_DOMAIN ); ?></th>
                                                <th style="text-align:start; padding:4px;"><?php _e( "Orders", SAMYAR_TEXT_DOMAIN ); ?></th>
                                                <th style="text-align:start; padding:4px;"><?php _e( "Result", SAMYAR_TEXT_DOMAIN ); ?></th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php foreach ( $wh['logs'] as $wh_log ) : ?>
                                                <tr>
                                                    <td style="padding:4px;" dir="ltr"><?php echo esc_html( $wh_log['time'] ); ?></td>
                                                    <td style="padding:4px;"><?php echo (int) $wh_log['orders']; ?></td>
                                                    <td style="padding:4px;">
                                                        <?php echo $wh_log['ok'] ? esc_html__( 'Delivered', SAMYAR_TEXT_DOMAIN ) : esc_html( $wh_log['error'] ); ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                                <?php endif; ?>
                                <script>
                                    jQuery(function ($) {
                                        $('.kando-webhook-form').on('submit', function () {
                                            var $f = $(this);
                                            if ($f.hasClass('is-loading')) {
                                                return false;
                                            }
                                            $f.addClass('is-loading').find('.samyar-form-loading').fadeIn(200);
                                            $.ajax({
                                                url: kando_data.ajaxurl,
                                                type: 'post',
                                                data: $f.serialize(),
                                                success: function (r) {
                                                    var ok = !!(r && r.success);
                                                    Swal.fire({
                                                        icon: ok ? 'success' : 'error',
                                                        title: ok ? '' : kando_data.langs.an_error,
                                                        html: (r && r.data) ? r.data : '',
                                                        showCloseButton: true,
                                                        confirmButtonText: kando_data.langs.ok
                                                    }).then(function () {
                                                        if (ok && $f.data('reload')) {
                                                            window.location.reload();
                                                        }
                                                    });
                                                },
                                                error: function () {
                                                    Swal.fire({
                                                        icon: 'error',
                                                        title: kando_data.langs.an_error,
                                                        confirmButtonText: kando_data.langs.ok
                                                    });
                                                },
                                                complete: function () {
                                                    $f.removeClass('is-loading').find('.samyar-form-loading').fadeOut(200);
                                                }
                                            });
                                            return false;
                                        });
                                    });
                                </script>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_link"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "IP Allowed", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-12">
                            <div class="new-api-form-outer">
                                <div class="alert alert-warning" role="alert" style="font-size: 14px;">
									<?php _e( "In this section, you can add your host or server IP to prevent misuse of your API key.", SAMYAR_TEXT_DOMAIN ); ?>
                                </div>
                                <form class="samyar-form update-profile-settings-form" action="" method="POST"
                                      autocomplete="off">
                                    <input type="hidden" name="action" value="save_ip_allowed">
                                    <input type="hidden" name="samyar_ip_allowed_nonce"
                                           value="<?php echo wp_create_nonce( 'samyar_ip_allowed_nonce' ); ?>">
                                    <div class="samyar-form-loading"></div>
                                    <p class="woocommerce-form-row form-row form-row-first">
                                        <label for="ip_allowed"><?php _e( "IP Allowed", SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <textarea dir="ltr" class="new-ticket-form-text" name="ip_allowed"
                                                  placeholder="<?php _e( "Enter one IP per line\nExample:\n192.168.1.1\n192.168.1.2", SAMYAR_TEXT_DOMAIN ); ?>"
                                                  rows="5"><?php echo esc_textarea( implode( "\n", $clean_ips ) ); ?></textarea>
                                    </p>
                                    <p style="margin-top:10px">
                                        <input type="submit" class="woocommerce-Button button button-default"
                                               name="save_ticket_settings"
                                               value="<?php _e( "Save", SAMYAR_TEXT_DOMAIN ); ?>">
                                    </p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_link"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "Two-factor authentication", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-12">
                            <div class="new-api-form-outer">
								<?php
								$tfa_btn       = $twofa_enabled ? __( 'Disable', SAMYAR_TEXT_DOMAIN ) : __( 'Enable', SAMYAR_TEXT_DOMAIN );
								$tfa_btn_color = $twofa_enabled ? 'button-default' : 'button-green';
								?>
                                <form class="samyar-form" id="2fa-generate-form" method="POST" autocomplete="off"
                                      style="">
                                    <input type="hidden" name="action" value="kando_2fa_generate">
                                    <input type="hidden" name="enabled"
                                           value="<?php echo $twofa_enabled ? '0' : '1'; ?>">
									<?php wp_nonce_field( '2fa_generate_nonce', '2fa_generate_nonce' ); ?>
                                    <div class="samyar-form-loading"></div>
                                    <div class="alert alert-warning" role="alert" style="font-size: 14px;">
										<?php _e( 'Two-factor authentication adds an extra layer of protection to your account. When signing in, you’ll need to enter a verification code sent to your email or mobile number. Please make sure you have at least one of them registered.', SAMYAR_TEXT_DOMAIN ); ?>
                                    </div>
                                    <p style="margin-top:10px">
                                        <input type="submit"
                                               class="woocommerce-Button button <?php echo esc_attr( $tfa_btn_color ); ?>"
                                               name="save_ticket_settings" value="<?php echo esc_attr( $tfa_btn ); ?>">
                                    </p>
                                </form>

                                <form class="samyar-form" id="2fa-approve-form" method="POST" autocomplete="off"
                                      style="display: none;">
                                    <input type="hidden" name="action" value="kando_2fa_approve">
                                    <input type="hidden" name="enabled"
                                           value="<?php echo $twofa_enabled ? '0' : '1'; ?>">
									<?php wp_nonce_field( '2fa_approve_nonce', '2fa_approve_nonce' ); ?>
                                    <div class="samyar-form-loading"></div>
                                    <div class="alert alert-warning" role="alert" style="font-size: 14px;">
										<?php if ( $method === 'email' ) { ?>
											<?php _e( 'Please check your email and enter the verification code.', SAMYAR_TEXT_DOMAIN ); ?>
										<?php } elseif ( $method === 'sms' ) { ?>
											<?php _e( 'Please check your SMS messages and enter the verification code.', SAMYAR_TEXT_DOMAIN ); ?>
										<?php } ?>
                                    </div>
                                    <label for="code"><?php _e( 'Code', SAMYAR_TEXT_DOMAIN ); ?></label>
                                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text"
                                           dir="ltr" id="code" name="code" value="">
                                    <div style="<?php echo $twofa_enabled ? 'display: none;' : 'display: block;'; ?>">
                                        <label for="code"><?php _e( 'Method', SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <select class="regular-text" id="tfa_verification_method"
                                                name="tfa_verification_method">
                                            <option value="email" <?php selected( $verification_method, 'email' ); ?>><?php _e( 'Email', SAMYAR_TEXT_DOMAIN ) ?></option>
                                            <option value="sms" <?php selected( $verification_method, 'sms' ); ?>><?php _e( 'SMS', SAMYAR_TEXT_DOMAIN ) ?></option>
                                        </select>
                                    </div>
                                    <p style="margin-top:10px">
                                        <input type="submit"
                                               class="woocommerce-Button button <?php echo esc_attr( $tfa_btn_color ); ?>"
                                               name="save_ticket_settings" id="2fa-approve-form-btn"
                                               value="<?php echo esc_attr( $tfa_btn ); ?>">
                                        <input type="submit" class="woocommerce-Button button button-red"
                                               name="save_ticket_settings" id="resend-2fa-approve-form-btn"
                                               value="<?php esc_attr_e( 'Resend', SAMYAR_TEXT_DOMAIN ) ?>">
                                    </p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="column kt-col-xs-12 kt-col-md-6">
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_id"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "Basic information", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-12">
                            <div class="new-api-form-outer">
                                <form class="samyar-form edit-profile-form" action="" method="POST" autocomplete="off">
                                    <input type="hidden" name="action" value="samyar_edit_profile">
                                    <input type="hidden" name="samyar_edit_profile_nonce"
                                           value="<?php echo wp_create_nonce( 'samyar_edit_profile_nonce' ); ?>">
                                    <div class="samyar-form-loading"></div>
                                    <p class="woocommerce-form-row form-row form-row-one-half form-row-first">
                                        <label for="name"><?php _e( "Name and lastname", SAMYAR_TEXT_DOMAIN ); ?><span
                                                    class="required">*</span></label>
                                        <input type="text" class="woocommerce-Input woocommerce-Input--text input-text"
                                               name="name" id="name"
                                               value="<?php echo esc_attr( $user->display_name ); ?>">
                                    </p>
                                    <p class="woocommerce-form-row form-row form-row-one-half">
                                        <label for="account_email"><?php _e( "Email address", SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <input type="email"
                                               class="woocommerce-Input woocommerce-Input--email input-text" dir="ltr"
                                               name="email" autocomplete="false" id="email"
                                               value="<?php echo esc_attr( $user->user_email ); ?>">
                                    </p>
                                    <p class="woocommerce-form-row form-row form-row-one-half">
                                        <label for="yourDomain"><?php _e( "Your site address", SAMYAR_TEXT_DOMAIN ); ?></label>
                                        <input type="text" class="woocommerce-Input woocommerce-Input--email input-text"
                                               dir="ltr" name="your_domain" autocomplete="false" id="your_domain"
                                               value="<?php echo esc_attr( $your_domain ?: '' ); ?>">
                                    </p>
                                    <fieldset class="clearfix">
                                        <p class="woocommerce-form-row form-row form-row-wide">
                                            <label for="current_password"><?php _e( "Current password", SAMYAR_TEXT_DOMAIN ); ?>
                                                <span class="required">*</span></label>
                                            <input type="password"
                                                   class="woocommerce-Input woocommerce-Input--password input-text"
                                                   name="current_password" id="current_password" autocomplete="off">
                                            <span class="required"><?php _e( "To change your email or password, you must enter your current password.", SAMYAR_TEXT_DOMAIN ); ?></span>
                                        </p>
                                        <p class="woocommerce-form-row form-row form-row-wide form-row-one-half form-row-first">
                                            <label for="password_1"><?php _e( "New password", SAMYAR_TEXT_DOMAIN ); ?></label>
                                            <input type="password"
                                                   class="woocommerce-Input woocommerce-Input--password input-text"
                                                   name="newPassword" id="newPassword">
                                            <span class="required"><?php _e( "If you do not intend to change, leave it blank", SAMYAR_TEXT_DOMAIN ); ?></span>
                                        </p>
                                        <p class="woocommerce-form-row form-row form-row-wide form-row-one-half">
                                            <label for="password_2"><?php _e( "Repeat the new password", SAMYAR_TEXT_DOMAIN ); ?></label>
                                            <input type="password"
                                                   class="woocommerce-Input woocommerce-Input--password input-text"
                                                   name="newPasswordVerify" id="newPasswordVerify">
                                        </p>
                                    </fieldset>
                                    <div class="clear"></div>
                                    <p><input type="submit" class="woocommerce-Button button button-default"
                                              name="save_account_details"
                                              value="<?php _e( "Save changes", SAMYAR_TEXT_DOMAIN ); ?>"></p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            if ( kando_user_panel_choice_enabled() ) :
                $selectable_panels = kando_get_user_selectable_panels();
                if ( count( $selectable_panels ) > 1 ) :
                    $active_panel_slug = kando_get_active_panel();
                    ?>
                    <div class="dashboard-posts-box dashboard-tickets-box">
                        <div class="dashboard-posts-title-holder">
                            <i class="elegant-icon icon_desktop"></i>
                            <h5 class="dashboard-posts-title"><?php _e( "Dashboard panel", SAMYAR_TEXT_DOMAIN ); ?></h5>
                        </div>
                        <div class="dashboard-posts-list">
                            <div class="kt-row">
                                <div class="column kt-col-xs-12 kt-col-md-12">
                                    <select class="regular-text" id="kando-panel-choice" onchange="if (this.value) { window.location.href = this.value; }">
                                        <?php foreach ( $selectable_panels as $panel_slug => $panel_label ) : ?>
                                            <option value="<?php echo esc_url( kando_panel_switch_url( $panel_slug ) ); ?>" <?php selected( $active_panel_slug, $panel_slug ); ?>><?php echo esc_html( $panel_label ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
			<?php do_action( 'kando_add_profile' ) ?>

			<?php
			$enable_switch_language = settingsController::getInstance()->get_option( 'enable-switch-language', 0 );
			if ( $enable_switch_language == '1' ) {
				$languages = kando_get_available_languages();
				?>
                <div class="dashboard-posts-box dashboard-tickets-box">
                    <div class="dashboard-posts-title-holder">
                        <i class="elegant-icon icon_globe"></i>
                        <h5 class="dashboard-posts-title"><?php _e( "Language settings", SAMYAR_TEXT_DOMAIN ); ?></h5>
                    </div>
                    <div class="dashboard-posts-list">
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <div class="new-api-form-outer">
                                    <form class="samyar-form update-profile-settings-form" action="" method="POST"
                                          autocomplete="off">
                                        <input type="hidden" name="action" value="kando_change_language">
										<?php wp_nonce_field( 'change_language_nonce', 'change_language_nonce' ); ?>
                                        <div class="samyar-form-loading"></div>
                                        <select class="regular-text" id="language" name="language">
											<?php foreach ( $languages as $lang_code => $lang_name ) :
												$selected = ( $lang_code == $current_language ) ? 'selected' : '';
												?>
                                                <option value="<?php echo esc_attr( $lang_code ) ?>" <?php echo $selected; ?>><?php echo esc_html( $lang_name ); ?></option>
											<?php endforeach; ?>
                                        </select>
                                        <p style="margin-top:10px">
                                            <input type="submit" class="woocommerce-Button button button-default"
                                                   name="save_ticket_settings"
                                                   value="<?php _e( "Save", SAMYAR_TEXT_DOMAIN ); ?>">
                                        </p>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
			<?php } ?>

			<?php
			$enable_switch_currency = settingsController::getInstance()->get_option( 'enable-switch-currency', 0 );
			if ( $enable_switch_currency == "1" ) {
				$selected_currency        = currencyController::getInstance()->getUserCurrency();
				$currencies               = currencyController::getInstance()->get_all_currencies();
				$selected_currency_symbol = currencyController::getInstance()->getUserCurrency();
				?>
                <div class="dashboard-posts-box dashboard-tickets-box">
                    <div class="dashboard-posts-title-holder">
                        <i class="elegant-icon icon_globe"></i>
                        <h5 class="dashboard-posts-title"><?php _e( "Currency settings", SAMYAR_TEXT_DOMAIN ); ?></h5>
                    </div>
                    <div class="dashboard-posts-list">
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <div class="new-api-form-outer">
                                    <form class="samyar-form update-profile-settings-form" action="" method="POST"
                                          autocomplete="off">
                                        <input type="hidden" name="action" value="save_user_currency">
										<?php wp_nonce_field( 'save_user_currency_nonce', 'save_user_currency_nonce' ); ?>
                                        <div class="samyar-form-loading"></div>
                                        <select class="regular-text" id="currency" name="currency">
											<?php foreach ( $currencies as $key => $value ) :
												$selected = ( $key == $selected_currency ) ? 'selected' : '';
												?>
                                                <option value="<?php echo esc_attr( $value['currency_code'] ) ?>" <?php selected( $selected_currency, $key ); ?> <?php echo $selected; ?>><?php echo esc_html( $value['symbol'] ); ?>
                                                    (<?php echo esc_html( $value['currency_code'] ); ?>)
                                                </option>
											<?php endforeach; ?>
                                        </select>
                                        <p style="margin-top:10px">
                                            <input type="submit" class="woocommerce-Button button button-default"
                                                   name="save_ticket_settings"
                                                   value="<?php _e( "Save", SAMYAR_TEXT_DOMAIN ); ?>">
                                        </p>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
			<?php } ?>

			<?php if ( $is_admin ) { ?>
                <div class="dashboard-posts-box dashboard-tickets-box">
                    <div class="dashboard-posts-title-holder">
                        <i class="elegant-icon icon_lifesaver"></i>
                        <h5 class="dashboard-posts-title"><?php _e( "Ticket settings", SAMYAR_TEXT_DOMAIN ); ?></h5>
                    </div>
                    <div class="dashboard-posts-list">
                        <div class="kt-row">
                            <div class="column kt-col-xs-12 kt-col-md-12">
                                <div class="new-api-form-outer">
                                    <form class="samyar-form update-profile-settings-form" action="" method="POST"
                                          autocomplete="off">
                                        <input type="hidden" name="action" value="samyar_update_ticket_settings">
                                        <input type="hidden" name="samyar_update_ticket_settings_nonce"
                                               value="<?php echo wp_create_nonce( 'samyar_update_ticket_settings_nonce' ); ?>">
                                        <div class="samyar-form-loading"></div>
                                        <p class="woocommerce-form-row form-row form-row-first">
                                            <label for="ticket-signature"><?php _e( "Ticket signature (it will be displayed under each of your answers)", SAMYAR_TEXT_DOMAIN ); ?></label>
											<?php wp_editor( $ticket_signature, 'ticket-signature' ); ?>
                                        </p>
                                        <p style="margin-top:10px">
                                            <input type="submit" class="woocommerce-Button button button-default"
                                                   name="save_ticket_settings"
                                                   value="<?php _e( "Save", SAMYAR_TEXT_DOMAIN ); ?>">
                                        </p>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
			<?php } ?>

            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_link"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "Credit threshold", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kt-row">
                        <div class="column kt-col-xs-12 kt-col-md-12">
                            <div class="new-api-form-outer">
                                <div class="alert alert-warning" role="alert" style="font-size: 14px;">
									<?php _e( "In this section, you can set the credit threshold for receiving SMS messages. For example, if you enter 50, if your credit drops below $50, you will be sent an SMS message stating that your credit is low.", SAMYAR_TEXT_DOMAIN ); ?>
                                </div>
                                <form class="samyar-form update-profile-settings-form" action="" method="POST"
                                      autocomplete="off">
                                    <input type="hidden" name="action" value="save_credit_threshold">
                                    <input type="hidden" name="samyar_credit_threshold_nonce"
                                           value="<?php echo wp_create_nonce( 'samyar_credit_threshold' ); ?>">
                                    <div class="samyar-form-loading"></div>
                                    <p class="woocommerce-form-row form-row form-row-first">
                                        <input type="text" class="woocommerce-Input woocommerce-Input--text input-text"
                                               dir="ltr" name="credit_threshold" id="name"
                                               value="<?php echo esc_attr( $credit_threshold ); ?>">
                                    </p>
                                    <p style="margin-top:10px">
                                        <input type="submit" class="woocommerce-Button button button-default"
                                               name="save_ticket_settings"
                                               value="<?php _e( "Save", SAMYAR_TEXT_DOMAIN ); ?>">
                                    </p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>