/*!
 * Kandopanel JS module: auth
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    KandoAjaxLoginStep1();
    KandoAjaxLoginStep2();
    KandoAjaxSendOtpCode();
    KandoAjaxLoginByOtp();
    KandoAjaxSendOtpCodeAgain();
    KandoAjaxRegisterStep1();
    KandoAjaxRegisterStep2();
    KandoAjaxRegisterStep3();
    KandoAjaxSendOtpCodeAgainRegister();
    KandoAjaxForgetStep1();
    KandoAjaxForgetStep2();
    KandoAjaxSendOtpCodeAgainForget();
});



/* این برای صفحه ورود گذاشتم*/
$j(document).on("click", " .login-page > .tabs-title-holder > .tab-title", function () {
    var Tabs = $j('.login-page'),
        newTabTitle = $j(this),
        currentTab = Tabs.find('> .tabs-content-holder > .tabs-content-inner > .tab-content.active'),
        titles = Tabs.find('> .tabs-title-holder > .tab-title'),
        contentsHolder = Tabs.find('> .tabs-content-holder > .tabs-content-inner'),
        newTab = Tabs.find('.' + newTabTitle.attr('data-tab-id'));
    if (!newTabTitle.hasClass('active')) {
        contentsHolder.css('height', currentTab.outerHeight());
        currentTab.find('> .tab-content-inner').stop(true, true).animate({
            'opacity': 0
        }, 150, function () {
            currentTab.removeClass('active');
            newTab.addClass('active');
            newTab.find('> .tab-content-inner').stop(true, true).animate({
                'opacity': 1
            }, 300);
        });
        titles.removeClass('active');
        newTabTitle.addClass('active');
        contentsHolder.css('height', newTab.outerHeight());
        var timeout = contentsHolder.data("timeout") || 0;
        clearTimeout(timeout);
        timeout = setTimeout(function () {
            contentsHolder.css('height', 'auto');
        }, 600);
    }
})


/* برای تب های صفحه ورود در ورژن 10 نوشته شده*/
$j(document).on('click', '#tab-login-mobile', function () {//ورود با موبایل
    $j(this).addClass('active');
    $j('#tab-login-email').removeClass('active');
    $j("form.kt-login-form .kt-login-email").hide();
    $j("form.kt-login-form .kt-login-mobile").show();

    $j("form.kt-login-form #login-type").val('mobile');
    $j("form.kt-login-form").find('.field-error').remove();
});

$j(document).on('click', '#tab-login-email', function () {// ورود با ایمیل
    $j(this).addClass('active');
    $j('#tab-login-mobile').removeClass('active');
    $j("form.kt-login-form .kt-login-mobile").hide();
    $j("form.kt-login-form .kt-login-email").show();

    $j("form.kt-login-form #login-type").val('email');

    $j("form.kt-login-form").find('.field-error').remove();
});

/* برای تب های صفحه فراموشی رمز عبور در ورژن 10 نوشته شده*/
$j(document).on('click', '#tab-forget-mobile', function () {//ورود با موبایل
    $j(this).addClass('active');
    $j('#tab-forget-email').removeClass('active');
    $j("form.kt-forget-form .kt-forget-email").hide();
    $j("form.kt-forget-form .kt-forget-mobile").show();

    $j("form.kt-forget-form #forget-type").val('mobile');
    $j("form.kt-forget-form").find('.field-error').remove();
});

$j(document).on('click', '#tab-forget-email', function () {// ورود با ایمیل
    $j(this).addClass('active');
    $j('#tab-forget-mobile').removeClass('active');
    $j("form.kt-forget-form .kt-forget-mobile").hide();
    $j("form.kt-forget-form .kt-forget-email").show();

    $j("form.kt-forget-form #forget-type").val('email');

    $j("form.kt-forget-form").find('.field-error').remove();
});


//ظاهر کردن فرم ثبت نام
$j(document).on('click', '.kt-register-btn', function () {// ورود با ایمیل
    $j(this).addClass('active');
    $j("#kando-login-tab").hide();
    $j("#kando-forget-tab").hide();
    $j("#kando-register-tab").show();
    return false;
});

//ظاهر کردن فرم ثبت نام
$j(document).on('click', '.kt-login-btn', function () {// ورود با ایمیل
    // $j(this).addClass('active');
    $j("#kando-login-tab").show();
    $j("#kando-register-tab").hide();
    $j("#kando-forget-tab").hide();
    return false;
});

//ظاهر کردن فرم ثبت نام
$j(document).on('click', '.kt-password-btn', function () {// ورود با ایمیل
    // $j(this).addClass('active');
    $j('.kt-login-form').show();
    $j('.kt-login-form .step2').slideDown();
    $j(".kt-verify-form").hide();
    return false;
});


//ظاهر کردن فرم ثبت نام
$j(document).on('click', '.kt-register-button', function () {// ورود با ایمیل
    $j('#kando-register-tab .tab-login-mobile').addClass('active');
    $j("#kando-login-tab").hide();
    $j("#kando-register-tab").show();
    $j("#kando-forget-tab").hide();
    return false;
});

//ظاهر کردن فرم فراموشی رمز عبور
$j(document).on('click', '.kt-forget-btn', function () {// ورود با ایمیل
    $j("#kando-login-tab").hide();
    $j("#kando-register-tab").hide();
    $j("#kando-forget-tab").show();
    return false;
});

//بررسی موبایل نام کاربری یا ایمیل
function KandoAjaxLoginStep1() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '.kt-login-form #kando_user_process', function () {
        var $form = $j(".kt-login-form");
        var $btn = $j(this);
        var errors = $form.find('.kt-login-form-errors');
        var speed = errors.is(':empty') ? 0 : 400;
        var emailOrUsername = $form.find('.kt-login-email').val();
        var mobile = $form.find('.kt-login-mobile').val();
        var login_type = $form.find('#login-type').val();

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    emailOrUsername: emailOrUsername,
                    mobile: mobile,
                    login_type: login_type,
                    action: 'kando_check_user'
                },
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود
                        $j('.kt-login-form .step1').slideUp();
                        $j('.kt-login-form .step2').slideDown();
                        $btn.removeClass('is-loading');
                    } else {

                        $form.find('.kt-login-' + login_type).addClass('is-invalid');
                        $form.find('.kt-login-' + login_type).after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                    }

                }
            });

        }
        return false;
    });
}


//بررسی موبایل نام کاربری یا ایمیل
function KandoAjaxLoginStep2() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '.kt-login-form .kt-login-submit', function () {
        var $form = $j(".kt-login-form");
        var $redirect = $form.data('redirect');
        var $btn = $j(this);
        var errors = $form.find('.kt-login-form-errors');
        var speed = errors.is(':empty') ? 0 : 400;

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('login', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $form.serialize() + '&do=login' + '&redirect=' + $redirect,
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data.message)
                        setTimeout(function () {
                            window.location.replace(response.data.redirect);
                        }, 1000);

                    } else {
                        if (kando_data.google_captcha_enable === "1") {
                            grecaptcha.reset();
                        }
                        $form.find('.kt-login-password').addClass('is-invalid');
                        $form.find('.kt-login-password').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                    }

                }
            });
            // });
        }
        return false;
    });
}

//ارسال رمز عبور یک بار مصرف به کاربر
function KandoAjaxSendOtpCode() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '.kt-login-form .kt-send-otp', function () {
        var $form = $j(".kt-login-form");
        var $redirect = $form.data('redirect');
        var $btn = $j(this);
        var $SendAgainbtn = $j('#kando-login-tab .kt-verify-form .kt-verify-send-again');
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        var emailOrUsername = $form.find('.kt-login-email').val();
        var mobile = $form.find('.kt-login-mobile').val();
        var type = $form.find('#login-type').val();
        var token = $form.find('.g-recaptcha-response').val();

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('sendotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    email: emailOrUsername,
                    mobile: mobile,
                    type: type,
                    action: 'kando_ajax_login',
                    do: 'send_otp_code',
                    redirect: $redirect,
                    token: token
                },
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                    $form.find('.fa-3x').addClass('display-inline');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data)
                        $j('form.kt-login-form').slideUp();
                        $j('#kando-login-tab form.kt-verify-form').slideDown();
                        $btn.removeClass('is-loading');
                        $form.find('.fa-3x').removeClass('display-inline');
                        onTimer($SendAgainbtn);

                    } else {
                        kando_show_toast(response.data);
                        $form.find('.kt-login-password').addClass('is-invalid');
                        $form.find('.kt-login-password').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                        $form.find('.fa-3x').removeClass('display-inline');
                        $SendAgainbtn.removeClass('clicked');
                    }

                }
            });
            // });
        }
        return false;
    });
}

function KandoAjaxSendOtpCodeAgain() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '#kando-login-tab .kt-verify-form .kt-verify-send-again', function () {
        var $form = $j(".kt-login-form");
        var $redirect = $form.data('redirect');
        var $btn = $j(this);
        var $SendAgainbtn = $j('#kando-login-tab .kt-verify-form .kt-verify-send-again');
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        var emailOrUsername = $form.find('.kt-login-email').val();
        var mobile = $form.find('.kt-login-mobile').val();
        var type = $form.find('#login-type').val();


        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('sendotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    email: emailOrUsername,
                    mobile: mobile,
                    type: type,
                    action: 'kando_ajax_login',
                    do: 'send_otp_code',
                    redirect: $redirect
                },
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data)
                        $btn.removeClass('is-loading');
                        // $j('form.kt-login-form').slideUp();
                        // $j('form.kt-verify-form').slideDown();

                        onTimer($btn);

                    } else {
                        kando_show_toast(response.data);
                        // $form.find('.kt-login-password').addClass('is-invalid');
                        // $form.find('.kt-login-password').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
                    }

                }
            });
            // });
        }
        return false;
    });
}


function KandoAjaxLoginByOtp() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '#kando-login-tab .kt-verify-form .kt-verify-otp-code', function () {
        var $form = $j("#kando-login-tab .kt-verify-form");
        var $redirect = $form.data("redirect")
        var $btn = $j(this);
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        var emailOrUsername = $j(".kt-login-form").find('.kt-login-email').val();
        var mobile = $j(".kt-login-form").find('.kt-login-mobile').val();
        var type = $j(".kt-login-form").find('#login-type').val();


        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('loginbyotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $form.serialize() + '&email=' + emailOrUsername + '&mobile=' + mobile + '&type=' + type + '&redirect=' + $redirect + '&action=kando_ajax_login&do=login_by_otp',
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data.message)
                        setTimeout(function () {
                            window.location.replace(response.data.redirect);
                        }, 1000);

                    } else {
                        kando_show_toast(response.data)
                        $btn.removeClass('is-loading');
                    }

                }
            });
            // });
        }
        return false;
    });
}

//بررسی موبایل کاربر برای ثبت نام
function KandoAjaxRegisterStep1() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '.kt-register-form #kando_user_process_for_register', function () {
        var $form = $j(".kt-register-form");
        var $btn = $j(this);
        var mobile = $form.find('.kt-register-mobile').val();
        var $redirect = $form.data('redirect');
        var token = $form.find('.g-recaptcha-response').val();
        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    mobile: mobile,
                    do: 'check_mobile',
                    action: 'kando_ajax_register',
                    redirect: $redirect,
                    token: token
                },
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود
                        $j('.kt-register-form .step1').slideUp();
                        $j('.kt-register-form .step2').slideDown();
                    } else {

                        $form.find('.kt-register-mobile').addClass('is-invalid');
                        $form.find('.kt-register-mobile').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                    }

                }
            });

        }
        return false;
    });
}

function KandoAjaxRegisterStep2() {
    $j(document).on('click', '.kt-register-form #kando_check_password', function () {
        var $form = $j(".kt-register-form");
        var $redirect = $form.data('redirect');
        var $btn = $j(this);
        var $SendAgainbtn = $j('#kando-register-tab .kt-verify-form .kt-verify-send-again');
        var password = $form.find('.kt-register-password').val();
        var mobile = $form.find('.kt-register-mobile').val();
        var name = $form.find('.kt-register-name').val();
        var token = $form.find('.g-recaptcha-response').val();
        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    mobile: mobile,
                    name: name,
                    password: password,
                    do: 'check_password',
                    action: 'kando_ajax_register',
                    redirect: $redirect,
                    token: token
                },
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        if (kando_data.enable_sms === "1") {//اگر سیستم پیامک فعال هست
                            kando_show_toast(response.data)
                            $j('form.kt-register-form').slideUp();
                            $j('#kando-register-tab form.kt-verify-form').slideDown();
                        } else {
                            kando_show_toast(response.data.message)
                            setTimeout(function () {
                                window.location.replace(response.data.redirect);
                            }, 1000);
                        }


                        onTimer($SendAgainbtn);


                    } else {
                        if (kando_data.google_captcha_enable === "1") {
                            grecaptcha.reset();
                        }
                        kando_show_toast(response.data)
                        // $form.find('.kt-register-password').addClass('is-invalid');
                        // $form.find('.kt-register-password').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                    }

                }
            });

        }
        return false;
    });
}

function KandoAjaxRegisterStep3() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '#kando-register-tab .kt-verify-form .kt-verify-otp-code', function () {
        var $form = $j("#kando-register-tab .kt-verify-form");
        var $redirect = $form.data('redirect');
        var $btn = $j(this);
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        var password = $j(".kt-register-form").find('.kt-register-password').val();
        var mobile = $j(".kt-register-form").find('.kt-register-mobile').val();
        var name = $j(".kt-register-form").find('.kt-register-name').val();

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('register', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $form.serialize() + '&password=' + password + '&mobile=' + mobile + '&name=' + name + '&redirect=' + $redirect + '&action=kando_ajax_register&do=register',
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data.message)
                        setTimeout(function () {
                            window.location.replace(response.data.redirect);
                        }, 1000);

                    } else {
                        kando_show_toast(response.data)
                        $btn.removeClass('is-loading');
                    }

                }
            });
            // });
        }
        return false;
    });
}

function KandoAjaxSendOtpCodeAgainRegister() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '#kando-register-tab .kt-verify-form .kt-verify-send-again', function () {
        var $form = $j(".kt-register-form");
        var $btn = $j(this);
        var $SendAgainbtn = $j('#kando-register-tab .kt-verify-form .kt-verify-send-again');
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        var mobile = $form.find('.kt-register-mobile').val();


        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('sendotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {mobile: mobile, action: 'kando_ajax_register', do: 'send_otp_code'},
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data)
                        $btn.removeClass('is-loading');
                        // $j('form.kt-login-form').slideUp();
                        // $j('form.kt-verify-form').slideDown();

                        onTimer($btn);

                    } else {
                        kando_show_toast(response.data);
                        // $form.find('.kt-login-password').addClass('is-invalid');
                        // $form.find('.kt-login-password').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
                    }

                }
            });
            // });
        }
        return false;
    });
}


//بررسی موبایل نام کاربری یا ایمیل
function KandoAjaxForgetStep1() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '.kt-forget-form #kando_user_process', function () {
        var $form = $j(".kt-forget-form");
        var $btn = $j(this);
        var $SendAgainbtn = $j('#kando-forget-tab .kt-forget-form .kt-verify-send-again');
        var errors = $form.find('.kt-forget-form-errors');
        var speed = errors.is(':empty') ? 0 : 400;
        var emailOrUsername = $form.find('.kt-forget-email').val();
        var mobile = $form.find('.kt-forget-mobile').val();
        var forget_type = $form.find('#forget-type').val();
        var token = $form.find('.g-recaptcha-response').val();

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    emailOrUsername: emailOrUsername,
                    mobile: mobile,
                    forget_type: forget_type,
                    do: 'check_user',
                    action: 'kando_ajax_forget',
                    token: token
                },
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود
                        kando_show_toast(response.data);
                        $j('.kt-forget-form .step1').slideUp();
                        $j('.kt-forget-form .step2').slideDown();

                        onTimer($SendAgainbtn);

                    } else {
                        if (kando_data.google_captcha_enable === "1") {
                            grecaptcha.reset();
                        }
                        kando_show_toast(response.data);
                        // $form.find('.kt-forget-' + forget_type).addClass('is-invalid');
                        // $form.find('.kt-forget-' + forget_type).after(response.data.message).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                    }

                }
            });

        }
        return false;
    });
}

//بررسی کد تایید پیامک برای بازیابی رمز عبور
function KandoAjaxForgetStep2() {
    $j(document).on('click', '.kt-forget-form .kt-verify-otp-code', function () {
        var $form = $j(".kt-forget-form");
        var $btn = $j(this);
        var errors = $form.find('.kt-forget-form-errors');
        var speed = errors.is(':empty') ? 0 : 400;

        var emailOrUsername = $form.find('.kt-forget-email').val();
        var mobile = $form.find('.kt-forget-mobile').val();
        var forget_type = $form.find('#forget-type').val();

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('sendotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                // data: {emailOrUsername: emailOrUsername,mobile: mobile,forget_type: forget_type,do:'check_otp',action: 'kando_ajax_forget'},
                data: $form.serialize() + '&do=save_password',
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود
                        kando_show_toast(response.data);
                        $j("#kando-login-tab").show();
                        $j("#kando-register-tab").hide();
                        $j("#kando-forget-tab").hide();
                        // $j('.kt-forget-form .step1').slideUp();
                        // $j('.kt-forget-form .step2').slideDown();

                    } else {
                        kando_show_toast(response.data);
                        // $form.find('.kt-forget-' + forget_type).addClass('is-invalid');
                        // $form.find('.kt-forget-' + forget_type).after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                    }

                }
            });
            // });
        }
        return false;
    });
}

function KandoAjaxSendOtpCodeAgainForget() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '#kando-forget-tab .kt-forget-form .kt-verify-send-again', function () {
        var $form = $j(".kt-forget-form");
        var $btn = $j(this);
        var $SendAgainbtn = $j('#kando-forget-tab .kt-verify-form .kt-verify-send-again');
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        var mobile = $form.find('.kt-forget-mobile').val();


        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('sendotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {mobile: mobile, action: 'kando_ajax_forget', do: 'send_otp_code'},
                beforeSend: function () {
                    $form.find('.field-error').remove();
                    $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data)
                        $btn.removeClass('is-loading');
                        // $j('form.kt-login-form').slideUp();
                        // $j('form.kt-verify-form').slideDown();

                        onTimer($btn);

                    } else {
                        kando_show_toast(response.data);
                        // $form.find('.kt-login-password').addClass('is-invalid');
                        // $form.find('.kt-login-password').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
                    }

                }
            });
            // });
        }
        return false;
    });
}


"use strict";
var PasswordMeter = function (element, options) {
    var the = this;

    if (!element) {
        return;
    }

    // دریافت سطح سختی از kando_data (تنظیم‌شده در وردپرس)
    var strengthLevel = kando_data.password_strength_level || 'medium';

    // Default Options
    // تنظیم گزینه‌های پیش‌فرض بر اساس سطح سختی
    var defaultOptions = {
        minLength: strengthLevel === 'low' ? 6 : strengthLevel === 'medium' ? 8 : 12,
        checkUppercase: strengthLevel !== 'low',
        checkLowercase: strengthLevel !== 'low',
        checkDigit: strengthLevel === 'medium' || strengthLevel === 'high',
        checkChar: strengthLevel === 'high',
        scoreHighlightClass: 'active',
        strongPasswordThreshold: strengthLevel === 'low' ? 20 : strengthLevel === 'medium' ? 60 : 80
    };

    // Constructor
    var _construct = function () {

        // if (element.dataset.passwordMeter === 'true') {
        //     the = element._passwordMeterInstance;
        // } else {
        _init();
        // }
    }

    // Initialize
    var _init = function () {
        // Variables
        the.options = Object.assign({}, defaultOptions, options);
        the.score = 0;
        the.checkSteps = 5;

        // Elements
        the.element = element;
        the.inputElement = the.element.querySelector('input[type]');
        the.visibilityElement = the.element.querySelector('[data-password-meter-control="visibility"]');
        the.highlightElement = the.element.querySelector('[data-password-meter-control="highlight"]');
        the.submitButton = document.getElementById('kt_sign_up_submit'); // دکمه ارسال
        // Set initialized
        the.element.dataset.passwordMeter = 'true';

        // Event Handlers
        _handlers();

        // Bind Instance
        element._passwordMeterInstance = the;
    }

    // Handlers
    var _handlers = function () {
        if (the.highlightElement) {
            the.inputElement.addEventListener('input', function () {
                _check();
            });
        }

        if (the.visibilityElement) {
            the.visibilityElement.addEventListener('click', function () {
                _visibility();
            });
        }
    }

    // Event handlers
    var _check = function () {
        var score = 0;
        var checkScore = _getCheckScore();

        if (_checkLength() === true) {
            score = score + checkScore;
        }

        if (the.options.checkUppercase === true && _checkLowercase() === true) {
            score = score + checkScore;
        }

        if (the.options.checkLowercase === true && _checkUppercase() === true) {
            score = score + checkScore;
        }

        if (the.options.checkDigit === true && _checkDigit() === true) {
            score = score + checkScore;
        }

        if (the.options.checkChar === true && _checkChar() === true) {
            score = score + checkScore;
        }

        the.score = score;

        _highlight();

        // فعال یا غیرفعال کردن دکمه ارسال
        if (the.score >= the.options.strongPasswordThreshold) {
            the.submitButton.disabled = false; // فعال کردن دکمه
        } else {
            the.submitButton.disabled = true; // غیرفعال کردن دکمه
        }

    }

    var _checkLength = function () {
        return the.inputElement.value.length >= the.options.minLength;  // 20 score
    }

    var _checkLowercase = function () {
        return /[a-z]/.test(the.inputElement.value);  // 20 score
    }

    var _checkUppercase = function () {
        return /[A-Z]/.test(the.inputElement.value);  // 20 score
    }

    var _checkDigit = function () {
        return /[0-9]/.test(the.inputElement.value);  // 20 score
    }

    var _checkChar = function () {
        return /[~`!#@$%\^&*+=\-\[\]\\';,/{}|\\":<>\?]/g.test(the.inputElement.value);  // 20 score
    }

    var _getCheckScore = function () {
        var count = 1;

        if (the.options.checkUppercase === true) {
            count++;
        }

        if (the.options.checkLowercase === true) {
            count++;
        }

        if (the.options.checkDigit === true) {
            count++;
        }

        if (the.options.checkChar === true) {
            count++;
        }

        the.checkSteps = count;

        return 100 / the.checkSteps;
    }

    var _highlight = function () {
        var items = [].slice.call(the.highlightElement.querySelectorAll('div'));
        var total = items.length;
        var index = 0;
        var checkScore = _getCheckScore();
        var score = _getScore();

        items.map(function (item) {
            index++;

            if ((checkScore * index * (the.checkSteps / total)) <= score) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });
    }

    var _visibility = function () {
        var visibleIcon = the.visibilityElement.querySelector(':scope > i:not(.d-none)');
        var hiddenIcon = the.visibilityElement.querySelector(':scope > i.d-none');

        if (the.inputElement.getAttribute('type').toLowerCase() === 'password') {
            the.inputElement.setAttribute('type', 'text');
        } else {
            the.inputElement.setAttribute('type', 'password');
        }

        visibleIcon.classList.add('d-none');
        hiddenIcon.classList.remove('d-none');

        the.inputElement.focus();
    }

    var _reset = function () {
        the.score = 0;

        _highlight();
    }

    // Gets current password score
    var _getScore = function () {
        return the.score;
    }

    var _destroy = function () {
        delete element._passwordMeterInstance;
    }

    // Construct class
    _construct();

    ///////////////////////
    // ** Public API  ** //
    ///////////////////////

    // Plugin API
    this.check = function () {
        return _check();
    }

    this.getScore = function () {
        return _getScore();
    }

    this.reset = function () {
        return _reset();
    }

    this.destroy = function () {
        return _destroy();
    }
};

// Static methods
PasswordMeter.getInstance = function (element) {
    if (element !== null && element._passwordMeterInstance) {
        return element._passwordMeterInstance;
    } else {
        return null;
    }
}

// Create instances
PasswordMeter.createInstances = function (selector = '[data-password-meter]') {
    // Get instances
    var elements = document.body.querySelectorAll(selector);

    if (elements && elements.length > 0) {
        for (var i = 0, len = elements.length; i < len; i++) {
            // Initialize instances
            new PasswordMeter(elements[i]);
        }
    }
}

// Global initialization
PasswordMeter.init = function () {
    PasswordMeter.createInstances();
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function () {
    PasswordMeter.init();
});