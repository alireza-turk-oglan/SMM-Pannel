<?php

use kandopanel\tfaController;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
?>
<style>
    .text-center {
        text-align: center !important;
    }

    .mb-10 {
        margin-bottom: 2.5rem !important;
    }

    /*! CSS Used from: https://robofollow.ir/public/panel/assets/css/style.bundle.rtl.css */


    .mb-3 {
        margin-bottom: 0.75rem !important;
    }

    .mb-5 {
        margin-bottom: 1.25rem !important;
    }

    .mb-10 {
        margin-bottom: 2.5rem !important;
    }

    .fs-3 {
        font-size: calc(1.26rem + 0.12vw) !important;
    }

    .fs-5 {
        font-size: 1.15rem !important;
    }

    .fw-bold {
        font-weight: 600 !important;
    }

    .fw-semibold {
        font-weight: 500 !important;
    }

    .text-center {
        text-align: center !important;
    }

    .text-dark {
        --bs-text-opacity: 1;
        color: rgba(var(--bs-dark-rgb), var(--bs-text-opacity)) !important;
    }

    .text-muted {
        --bs-text-opacity: 1;
        color: #A1A5B7 !important;
    }

    @media (min-width: 1200px) {
        .fs-3 {
            font-size: 1.35rem !important;
        }
    }

    .text-dark {
        color: var(--kt-text-dark) !important;
    }

    .text-muted {
        color: var(--kt-text-muted) !important;
    }

    .ltr {
        direction: ltr;
    }
</style>
<?php
$mobile = get_user_meta(get_current_user_id(), 'mobile', true);
?>
<div class="kt-row">
    <div class="column kt-col-xs-12 kt-col-md-12">
        <div class="dashboard-posts-box dashboard-tickets-box">
            <div class="dashboard-posts-title-holder">
                <i class="fal fa-mobile"></i>
                <?php if (isset($_GET['for']) && $_GET['for'] === "2fa") { ?>
                    <h5 class="dashboard-posts-title"><?php _e("Two-factor authentication", SAMYAR_TEXT_DOMAIN); ?></h5>
                <?php } else { ?>
                    <h5 class="dashboard-posts-title"><?php _e("Mobile Verification", SAMYAR_TEXT_DOMAIN); ?></h5>
                <?php } ?>


            </div>
            <div class="dashboard-posts-list">
                <div class="kt-row">
                    <div class="column kt-col-xs-12 kt-col-md-3"></div>
                    <div class="column kt-col-xs-12 kt-col-md-6">
                        <form class="" action="<?php echo home_url() ?>" method="post" id="kando-verify-form">
                            <input type="hidden" name="action" value="kando_verify_mobile">
                            <!--begin::Title-->

                            <?php
                            $for = "mobile";
                            if (isset($_GET['for']) && $_GET['for'] === "2fa") {
                                $for = "2fa";
                            } ?>

                            <input type="hidden" name="for" value="<?= $for ?>">
                            <div class="kt-verify-form-errors"></div>
                            <div class="text-center mb-10">
                                <img alt="Logo" class="mh-125px" src="<?= SAMYAR_DIR_IMG . '/auth/smartphone-2.svg' ?>">
                            </div>
                            <div class="text-center mb-10">
                                <!--begin::Title-->
                                <?php if (isset($_GET['for']) && $_GET['for'] === "2fa") { ?>
                                    <h1 class="text-dark mb-3"><?php _e("Two-factor authentication", SAMYAR_TEXT_DOMAIN); ?></h1>
                                <?php } else { ?>
                                    <h1 class="text-dark mb-3"><?php _e("Verify Mobile Number", SAMYAR_TEXT_DOMAIN); ?></h1>
                                <?php } ?>

                                <!--end::Title-->
                                <!--begin::Sub-title-->
                                <div class="text-muted fw-semibold fs-5 mb-5">
                                    <?php if (isset($_GET['for']) && $_GET['for'] === "2fa") {
                                        $tfaClass = tfaController::getInstance();
                                        $method = $tfaClass->getVerificationMethod(get_current_user_id());
                                        if ($method === "sms") { ?>
                                            <?php _e("Please enter the code sent to the following mobile number", SAMYAR_TEXT_DOMAIN); ?>
                                        <?php } elseif ($method === "email") { ?>
                                            <?php _e("Please enter the code sent to the following email", SAMYAR_TEXT_DOMAIN); ?>
                                        <?php }
                                    } ?>
                                </div>
                                <!--end::Sub-title-->
                                <!--begin::Mobile no-->
                                <div class="fw-bold text-dark fs-3 ltr">
                                    <?php
                                    $user_id = get_current_user_id();
                                    $profile_url = home_url('/dashboard/?action=edit-profile');

                                    if (isset($_GET['for']) && $_GET['for'] === "2fa") {
                                        $method = tfaController::getInstance()->getVerificationMethod($user_id);
                                        $output = ($method === "sms" && $mobile) ? $mobile :
                                            (($method === "email") ? get_user_by('id', $user_id)->user_email : '');
                                    } else {
                                        $output = $mobile ?: sprintf(
                                            __('You have not entered a mobile number. Please go to your <a href="%s">profile</a> to enter it.', SAMYAR_TEXT_DOMAIN),
                                            esc_url($profile_url)
                                        );
                                    }

                                    echo $output;
                                    ?>

                                </div>
                                <!--end::Mobile no-->
                            </div>
                            <?php if ($mobile) { ?>
                                <div class="verify-code-group grid-row aic jcc ltr">
                                    <label>
                                        <input class="otp ltr" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" tabindex="1"
                                               name="code[1]">
                                    </label>
                                    <label>
                                        <input class="otp ltr" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" tabindex="2"
                                               name="code[2]">
                                    </label>
                                    <label>
                                        <input class="otp ltr" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" tabindex="3"
                                               name="code[3]">
                                    </label>
                                    <label>
                                        <input class="otp ltr" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" tabindex="4"
                                               name="code[4]">
                                    </label>
                                    <label>
                                        <input class="otp ltr" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" tabindex="5"
                                               name="code[5]">
                                    </label>
                                </div>
	                            <?php if ( kando_get_option('google-captcha-enable') == 1 ) : ?>
                                    <div class="form-group" style="display: flex; justify-content: center; margin-bottom: 15px;">
                                        <div class="g-recaptcha" data-sitekey="<?php echo esc_attr( kando_get_option('google-captcha-key') ); ?>"></div>
                                    </div>
	                            <?php endif; ?>
                                <a href="#"
                                   class="button button-green kt-ajax-button kt-verify-otp-code"><?php _e("Check Code", SAMYAR_TEXT_DOMAIN); ?></a>
                                <button class="button button-blue kt-ajax-button kt-verify-send-again"><?php _e("Send Code", SAMYAR_TEXT_DOMAIN); ?></button>
                            <?php } ?>

                        </form>
                    </div>
                    <div class="column kt-col-xs-12 kt-col-md-3"></div>
                </div>
            </div>
        </div>
    </div>
</div>


