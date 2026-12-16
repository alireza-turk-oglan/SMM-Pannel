/*!
 * Kandopanel JS module: profile
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    SamyarAjaxEditProfile();
    SamyarAjaxUpdateTicketSettingsProfile();
    SamyarAjaxCreateApiKey();
    SamyarAjaxChangeMobileNumber();
    SamyarAjaxChangeProfileAvatar();
    KandoAjaxSendOtpCodeDashboard();
    KandoAjaxVerifyOtpCodeDashboard();
    perfectPanelEnable2fa();
    perfectPanelApprove2fa();
});



function perfectPanelEnable2fa() {

    $j('#2fa-generate-form').submit(function () {
        var $this = $j(this);
        var $btn = $j(this).find('button');
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {

                        $j('#2fa-generate-form').hide();
                        $j('#2fa-approve-form').show();

                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            // location.reload();
                        }, 200);

                    }
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);


                    //بهش دست نزن یه دلیلی داره این رو گذاشتم
                    $j('#2fa-approve-form').removeClass('is-loading');
                    $j('#2fa-approve-form').find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });
}

function perfectPanelApprove2fa() {


    $j(document).on('click', '#2fa-approve-form-btn', function () {
        // $j('#2fa-approve-form').submit(function () {
        var $form = $j('#2fa-approve-form');
        var $btn = $j(this);


        if (!$form.hasClass('is-loading')) {
            $form.addClass('is-loading');
            $form.find('.samyar-form-loading').fadeIn(200);


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $form.serialize(),
                success: function (response) {

                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {

                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            location.reload();
                        }, 200);

                    }
                    $form.removeClass('is-loading');
                    $form.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $form.removeClass('is-loading');
                    $form.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });

    $j('#resend-2fa-approve-form-btn').on('click', function (e) {
        e.preventDefault(); // اگر نمی‌خواهی صفحه رفرش شود
        var $form = $j('#2fa-approve-form');


        if (!$form.hasClass('is-loading')) {
            $form.addClass('is-loading');
            $form.find('.samyar-form-loading').fadeIn(200);
        }

        $j('#2fa-generate-form').submit();

    });
}

function SamyarAjaxEditProfile() {

    $j('.edit-profile-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {
                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                        }, 200);

                    }
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });
}


function SamyarAjaxUpdateTicketSettingsProfile() {

    $j('.update-profile-settings-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            // tinyMCE.triggerSave();
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {
                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                        }, 200);

                    }
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });
}

function SamyarAjaxCreateApiKey() {

    $j('.create-api-key-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (response.success) {
                        $j('#api-key').closest('.input-group').find('a').attr('href', response.data.token);
                        $j('#api-key').val(response.data.token);
                        Swal.fire({
                            // title: kando_data.langs.an_error,
                            icon: 'success',
                            html: response.data.message,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {
                        setTimeout(function () {

                            if (response.data?.footer_link) {
                                Swal.fire({
                                    title: kando_data.langs.an_error,
                                    icon: 'error',
                                    html: response.data.message,
                                    showCloseButton: true,
                                    confirmButtonText: kando_data.langs.ok,
                                    footer: '<a target="_blank" href="' + response.data.footer_link + '">' + response.data.footer_text + '</a>'
                                })
                            } else {
                                Swal.fire({
                                    title: kando_data.langs.an_error,
                                    icon: 'error',
                                    html: response.data.message,
                                    showCloseButton: true,
                                    confirmButtonText: kando_data.langs.ok,
                                })
                            }


                        }, 200);

                    }
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });
}
function SamyarAjaxChangeMobileNumber() {
    $j(document).on('click', '.samyar-verify-change-number', function () {
        $j('.edit-mobile-step1').slideUp();
        $j('.edit-mobile-step2').slideDown();
        $j('.edit-mobile-step3').slideUp();
        return false;
    });


    $j('.edit-mobile-step2').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data.message,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {
                        $j('.edit-mobile-step2').hide();
                        $j('.edit-mobile-step3').show();
                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                        }, 200);
                        onTimer('.samyar-verify-send-again');
                    }
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });
    $j('.edit-mobile-step3').submit(function () {
        var $this = $j(this);
        var $button = $j('.samyar-verify-submit');
        var mobile = $j(".edit-mobile-step2 input[name=mobile]").val();
        if (!$this.hasClass('is-loading')) {
            $button.addClass('is-loading');
            $button.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize() + '&mobile=' + mobile,
                success: function (response) {

                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data.message,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {
                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                        }, 200);
                        location.reload();
                    }
                    $button.removeClass('is-loading');
                    $button.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $button.removeClass('is-loading');
                    $button.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });

    $j(document).on("click", '.samyar-profile-verify-number', function () {
        var $button = $j(this);
        // ۱. نانس رو از دیتای دکمه می‌خونیم
        var nonce = $button.data('nonce');

        if (!$button.hasClass('is-loading')) {
            $button.addClass('is-loading');
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
// ۲. دیتا رو به آبجکت تغییر می‌دیم و نانس رو اضافه می‌کنیم
                data: {
                    action: 'profile_approve_mobile',
                    nonce: nonce // <-- نانس اینجا اضافه شد
                },
                success: function (response) {

                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data.message,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {
                        $j('.edit-mobile-step1').hide();
                        $j('.edit-mobile-step2').hide();
                        $j('.edit-mobile-step3').show();
                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                        }, 200);
                        onTimer('.samyar-verify-send-again');
                    }
                    $button.removeClass('is-loading');

                },
                error: function () {
                    $button.removeClass('is-loading');

                }
            });

        }

        return false;
    })


    $j('.samyar-verify-send-again').click(function (e) {
        e.preventDefault(); // جلوگیری از رفرش
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var $parentForm = $this.closest('form'); // فرم مرحله 3

            // پیدا کردن فرم مرحله 2 برای گرفتن کپچا و موبایل
            var $step2Form = $j('.edit-mobile-step2');
            var mobile = $step2Form.find("input[name=mobile]").val();
            var nonce = $step2Form.find('input[name="kando_save_mobile_nonce"]').val();
            var captchaResponse = $step2Form.find('[name="g-recaptcha-response"]').val(); // دریافت مقدار کپچا

            $this.addClass('clicked is-loading');

            if (mobile !== '') {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {
                        action: 'samyar_send_approve_code',
                        mobile: mobile,
                        kando_save_mobile_nonce: nonce, // نام نانس باید دقیقاً مثل بک‌اند باشد
                        'g-recaptcha-response': captchaResponse // ارسال کپچا
                    },
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire({
                                title: kando_data.langs.an_error,
                                icon: 'error',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            });
                            // ریست کردن کپچا در صورت خطا (اگر وجود دارد)
                            if (typeof grecaptcha !== 'undefined' && captchaResponse) {
                                grecaptcha.reset();
                            }
                        } else {
                            // موفقیت
                            Swal.fire({
                                icon: 'success',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            });
                            onTimer('.samyar-verify-send-again');
                        }
                        $this.removeClass('is-loading');
                    },
                    error: function () {
                        $this.removeClass('clicked is-loading');
                    }
                });
            }
        }
        return false;
    });
}

function SamyarAjaxChangeProfileAvatar() {
    $j('#kando-upload-avatar').change(function () {

        $j('#kando-upload-avatar + label').text($j('#kando-upload-avatar').prop('files')[0].name);

    });


    $j('.kando-avatar-form').submit(function () {
        var $this = $j(this),
            formData = new FormData(this);

        formData.append('file', $j('#kando-upload-avatar').prop('files')[0]);
        formData.append('action', 'kando_update_avatar');
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.new-ticket-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                contentType: false,
                cache: false,
                processData: false,
                data: formData,
                success: function (response) {
                    // console.log(response);
                    if (response.success) {
                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            location.reload();
                        }, 200);

                    } else {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data.upload_error,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                    $this.removeClass('is-loading');
                    $this.find('.new-ticket-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.new-ticket-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });

}

//ارسال رمز عبور یک بار مصرف به کاربر
//ارسال رمز عبور یک بار مصرف به کاربر (داشبورد - تایید موبایل)
function KandoAjaxSendOtpCodeDashboard() {
    $j(document).on('click', '#kando-verify-form .kt-verify-send-again', function (e) {
        e.preventDefault(); // جلوگیری از رفتار پیش‌فرض

        var $form = $j("#kando-verify-form");
        var $redirect = $form.data('redirect');
        var verificationFor = $form.find('input[name="for"]').val();
        var $btn = $j(this);

        // --- شروع بخش ریکپچا نسخه 2 ---
        var token = '';
        if (typeof grecaptcha !== 'undefined') {
            try {
                token = grecaptcha.getResponse();
            } catch (err) { /* reCAPTCHA بارگذاری نشده */ }
        }

        // اگر ریکپچا فعال است و کاربر تیک نزده
        if (typeof grecaptcha !== 'undefined' && token.length === 0 && kando_data.google_captcha_enable == 1) {
            Swal.fire({
                title: kando_data.langs.an_error,
                text: kando_data.langs.confirm_robot || "لطفا تایید کنید که ربات نیستید",
                icon: 'warning',
                confirmButtonText: kando_data.langs.ok
            });
            return false;
        }
        // --- پایان بخش ریکپچا ---

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'kando_send_verify_mobile',
                    for: verificationFor,
                    nonce: kando_data.resend_otp_nonce,
                    'g-recaptcha-response': token // ارسال توکن به سرور
                },
                beforeSend: function () {
                },
// فایل default.js - تابع KandoAjaxSendOtpCodeDashboard

                success: function (response) {
                    if (response.success) {
                        // پیام موفقیت معمولاً داخل data.message است
                        var msg = (typeof response.data === 'string') ? response.data : (response.data.message || 'عملیات موفقیت آمیز بود');

                        kando_show_toast(msg);
                        $btn.removeClass('is-loading');
                        $btn.prop('disabled', true);

                        if (typeof onTimer === "function") {
                            onTimer($btn);
                        }
                    } else {
                        // *** اصلاح اصلی اینجاست ***
                        // بررسی می‌کنیم که data رشته است یا آبجکت
                        var errorMsg = '';

                        if (typeof response.data === 'string') {
                            errorMsg = response.data;
                        } else if (response.data && response.data.message) {
                            errorMsg = response.data.message;
                        } else {
                            errorMsg = kando_data.langs.an_error || 'خطایی رخ داد';
                        }

                        // نمایش پیام خطا با SweetAlert (چون خطا مهم است و Toast کافی نیست)
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            text: errorMsg, // متن خطا را اینجا قرار می‌دهیم
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        });

                        // یا اگر می‌خواهید Toast باشد:
                        // kando_show_toast(errorMsg);

                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
                        $btn.prop('disabled', false);

                        // در صورت خطا، ریکپچا را ریست کن
                        if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                    }
                },
                error: function() {
                    $btn.removeClass('is-loading');
                    $btn.prop('disabled', false);
                    if (typeof grecaptcha !== 'undefined') grecaptcha.reset();

                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        text: 'خطای ارتباط با سرور',
                        confirmButtonText: kando_data.langs.ok
                    });
                }
            });
        }
        return false;
    });
}

//ارسال رمز عبور یک بار مصرف به کاربر
function KandoAjaxVerifyOtpCodeDashboard() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '#kando-verify-form .kt-verify-otp-code', function () {
        var $form = $j("#kando-verify-form");
        var $redirect = $form.data('redirect');
        var $btn = $j(this);
        // var $SendAgainbtn = $j('#kando-login-tab .kt-verify-form .kt-verify-send-again');
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        // var emailOrUsername = $form.find('.kt-login-email').val();
        // var mobile = $form.find('.kt-login-mobile').val();
        // var type = $form.find('#login-type').val();
        // var token = $form.find('.g-recaptcha-response').val();

        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('sendotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $form.serialize() + '&nonce=' + kando_data.resend_otp_nonce,
                beforeSend: function () {
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data.message)
                        $btn.removeClass('is-loading');
                        $btn.prop('disabled', true);
                        setTimeout(function () {
                            window.location.replace(response.data.redirect);
                        }, 1000);

                    } else {
                        kando_show_toast(response.data);
                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
                        $btn.prop('disabled', false);
                    }

                }
            });
            // });
        }
        return false;
    });
}