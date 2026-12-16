jQuery(function ($) {
    'use strict';

    var $root = $('#kt_unified_auth');
    if (!$root.length) {
        return;
    }

    var cfg = window.kandoUnifiedAuth || {};
    var langs = (window.kando_data && kando_data.langs) || {};
    var captchaOn = !!window.kando_data && String(kando_data.google_captcha_enable) === '1';

    function fail(message) {
        message = (typeof message === 'string' && message) ? message : (langs.An_error_occurred || 'Error');
        if (window.Swal) {
            Swal.fire({
                html: message, icon: 'error', buttonsStyling: false,
                confirmButtonText: langs.ok || 'OK', customClass: {confirmButton: 'btn btn-primary'}
            });
        } else {
            window.alert($('<div>').html(message).text());
        }
    }

    function success(message) {
        if (window.Swal) {
            Swal.fire({html: message, icon: 'success', timer: 1000, showConfirmButton: false});
        }
    }

    function showStep(step) {
        $root.find('[data-step]').addClass('d-none');
        $root.find('[data-step="' + step + '"]').removeClass('d-none')
            .find('input:not([type=hidden]):not([readonly]):visible').first().trigger('focus');
    }

    function setBusy($btn, busy) {
        $btn.toggleClass('loading', busy).prop('disabled', busy);
    }

    function resetCaptcha($form) {
        if (!captchaOn || !window.grecaptcha) {
            return;
        }
        var index = $root.find('.g-recaptcha').index($form.find('.g-recaptcha'));
        if (index >= 0) {
            try { grecaptcha.reset(index); } catch (e) {}
        }
    }

    // ارسال فرم ورود/ثبت‌نام/درخواست کد؛ در صورت موفقیت به آدرس برگشتی می‌رود
    function post($form, data, $btn) {
        setBusy($btn, true);
        $.ajax({url: kando_data.ajaxurl, type: 'POST', dataType: 'json', data: data})
            .done(function (res) {
                if (res && res.success) {
                    success(res.data.message);
                    setTimeout(function () { window.location.replace(res.data.redirect); }, 1000);
                    return;
                }
                resetCaptcha($form);
                setBusy($btn, false);
                fail(res && res.data);
            })
            .fail(function () {
                resetCaptcha($form);
                setBusy($btn, false);
                fail();
            });
    }

    var flow = {token: '', identifier: '', type: '', origin: 'password'};
    var resendTimer = null;

    function nonce() {
        return $('#kt_auth_identify_form [name=auth_identify_nonce]').val();
    }

    function startResendTimer(seconds) {
        var $form = $('#kt_auth_code_form');
        var $link = $form.find('.js-resend').addClass('d-none');
        var $label = $form.find('.js-resend-wait').removeClass('d-none').text(cfg.resend_in.replace('%s', seconds));

        clearInterval(resendTimer);
        resendTimer = setInterval(function () {
            seconds--;
            $label.text(cfg.resend_in.replace('%s', seconds));
            if (seconds <= 0) {
                clearInterval(resendTimer);
                $label.addClass('d-none');
                $link.removeClass('d-none');
            }
        }, 1000);
    }

    function prepareDetails() {
        var $form = $('#kt_auth_register_form');
        var isMobile = flow.type === 'mobile';

        $form.find('[name=token]').val(flow.token);
        $form.find('[name=phone_number]').val(isMobile ? flow.identifier : '');
        $form.find('.js-phone-row').toggleClass('d-none', !isMobile);
        $form.find('[name=email]').val(isMobile ? '' : flow.identifier).prop('readonly', !isMobile);
        $form.find('.js-email-row').toggleClass('d-none', isMobile && !cfg.email_registration);
        $form.find('[name=password]').val('');
        $form.find('[name=toc]').prop('checked', false);
        $form.find('.js-register').prop('disabled', true);
    }

    // بعد از ارسال کد: صفحه کد، یا مستقیم صفحه مشخصات (اگر مدیر تأیید را خاموش کرده)
    function afterSend(d) {
        flow.token = d.token;

        if (d.next === 'details') {
            flow.type = d.type;
            prepareDetails();
            showStep('details');
            return;
        }

        var linkOnly = d.method === 'link';
        var $form = $('#kt_auth_code_form');

        $form.find('[name=code]').val('');
        $form.find('.js-code-input').toggleClass('d-none', linkOnly);
        $form.find('.js-code-help').text(linkOnly ? cfg.link_sent : cfg.code_sent);
        $form.find('.js-code-target').text(flow.identifier);
        showStep('code');
        startResendTimer(d.resend_after || 60);
    }

    // درخواست کد (سرور خودش تشخیص می‌دهد ورود است یا ثبت‌نام)
    function sendCode($form, $btn) {
        setBusy($btn, true);
        $.ajax({
            url: kando_data.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'kandopanel_auth_code_send',
                auth_identify_nonce: nonce(),
                identifier: flow.identifier,
                'g-recaptcha-response': $form.find('[name=g-recaptcha-response]').val() || ''
            }
        }).done(function (res) {
            if (!res || !res.success) {
                resetCaptcha($form);
                fail(res && res.data);
                return;
            }
            afterSend(res.data);
        }).fail(function () {
            resetCaptcha($form);
            fail();
        }).always(function () {
            setBusy($btn, false);
        });
    }

    // تأیید کد یا رمز لینک
    function verify(extra) {
        var $form = $('#kt_auth_code_form');
        var $btn = $form.find('.js-verify');

        setBusy($btn, true);
        $.ajax({
            url: kando_data.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: $.extend({
                action: 'kandopanel_auth_code_verify',
                auth_identify_nonce: nonce(),
                token: flow.token,
                redirect: $('#kt_auth_password_form [name=redirect]').val()
            }, extra)
        }).done(function (res) {
            if (!res || !res.success) {
                setBusy($btn, false);
                fail(res && res.data);
                return;
            }
            if (res.data.next === 'details') {
                flow.token = res.data.token;
                flow.type = res.data.type;
                flow.identifier = res.data.identifier;
                setBusy($btn, false);
                prepareDetails();
                showStep('details');
                return;
            }
            success(res.data.message);
            setTimeout(function () { window.location.replace(res.data.redirect); }, 1000);
        }).fail(function () {
            setBusy($btn, false);
            fail();
        });
    }

    function handleIdentify(d) {
        flow = {token: '', identifier: d.identifier, type: d.type, origin: 'password'};
        $root.find('.js-identifier').text(d.identifier);

        // کاربر عضو است، یا حالت سخت‌گیرانه (وجود حساب فاش نمی‌شود): رمز عبور + دکمه کد
        if (d.exists || d.strict) {
            var $form = $('#kt_auth_password_form');
            $form.find('[name=log]').val(d.identifier);
            $form.find('[name=pwd]').val('');
            $form.find('h1').text(d.strict ? cfg.continue_title : cfg.welcome_title);
            $form.find('.js-otp').toggleClass('d-none', !(d.methods && d.methods.otp));
            showStep('password');
            return;
        }

        if (!d.can_register) {
            fail(d.message || cfg.registration_disabled);
            return;
        }

        flow.origin = 'regstart';
        showStep('regstart');
    }

    // ترکیب شناسه: اگر کشور غیر از کشور سایت انتخاب شده، شماره به فرم بین‌المللی تبدیل می‌شود
    function identifierValue($form) {
        var value = $.trim($form.find('[name=identifier]').val());
        var $country = $form.find('.js-country');

        if (!value || !$country.length || $country.hasClass('d-none') || /^(\+|00|۰۰)/.test(value)) {
            return value;
        }

        var iso = $country.val();
        if (!iso || iso === cfg.home_iso) {
            return value;
        }

        var digits = value.replace(/[^\d\u06F0-\u06F9\u0660-\u0669]/g, '').replace(/^[0\u06F0\u0660]+/, '');

        return '+' + $country.find('option:selected').data('dial') + digits;
    }

    // انتخاب‌گر کشور (فقط وقتی مدیر شماره کشورهای دیگر را مجاز کرده)
    (function () {
        var $form = $('#kt_auth_identify_form');
        var $country = $form.find('.js-country');
        var $input = $form.find('[name=identifier]');

        if (!cfg.picker || !cfg.picker.length) {
            return;
        }

        $.each(cfg.picker, function (i, c) {
            var flag = String.fromCodePoint.apply(null, $.map(c.iso.split(''), function (ch) { return 127397 + ch.charCodeAt(0); }));
            $country.append($('<option>').val(c.iso).attr('data-dial', c.dial).text(flag + ' ' + c.name + ' (+' + c.dial + ')'));
        });
        $country.val(cfg.home_iso);

        function sync() {
            var value = $.trim($input.val());
            // فقط وقتی ورودی شبیه شماره است (فقط رقم) انتخاب‌گر نمایش داده می‌شود
            $country.toggleClass('d-none', !(value !== '' && /^[\d\u06F0-\u06F9\u0660-\u0669\s\-()]+$/.test(value)));
        }

        $input.on('input', sync);
        sync();
    })();

    // مرحله ۱
    $root.on('submit', '#kt_auth_identify_form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type=submit]');
        var value = identifierValue($form);

        if (!value) {
            fail(cfg.enter_identifier);
            return;
        }

        setBusy($btn, true);
        $.ajax({
            url: kando_data.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'kandopanel_auth_identify',
                auth_identify_nonce: $form.find('[name=auth_identify_nonce]').val(),
                identifier: value
            }
        }).done(function (res) {
            if (!res || !res.success) {
                fail(res && res.data);
                return;
            }
            handleIdentify(res.data);
        }).fail(function () {
            fail();
        }).always(function () {
            setBusy($btn, false);
        });
    });

    // تغییر شناسه
    $root.on('click', '.js-change', function (e) {
        e.preventDefault();
        showStep('identify');
    });

    // ورود با رمز عبور
    $root.on('submit', '#kt_auth_password_form', function (e) {
        e.preventDefault();
        var $form = $(this);

        if (!$.trim($form.find('[name=pwd]').val())) {
            fail(langs.password_is_required);
            return;
        }

        post($form, $form.serialize(), $form.find('.js-login'));
    });

    // ورود با کد (موبایل یا ایمیل)
    $root.on('click', '.js-otp-btn', function (e) {
        e.preventDefault();
        sendCode($('#kt_auth_password_form'), $(this));
    });

    // ثبت‌نام: ابتدا تأیید شناسه
    $root.on('click', '.js-regstart-btn', function (e) {
        e.preventDefault();
        sendCode($('#kt_auth_regstart_form'), $(this));
    });

    // ارسال دوباره کد (اگر کپچا فعال است، کاربر به مرحله قبل برمی‌گردد تا دوباره کپچا حل کند)
    $root.on('click', '.js-resend', function (e) {
        e.preventDefault();
        if (captchaOn) {
            var $origin = $(flow.origin === 'regstart' ? '#kt_auth_regstart_form' : '#kt_auth_password_form');
            resetCaptcha($origin);
            showStep(flow.origin);
            return;
        }
        sendCode($('#kt_auth_code_form'), $(this));
    });

    // تأیید کد
    $root.on('submit', '#kt_auth_code_form', function (e) {
        e.preventDefault();
        var code = $.trim($(this).find('[name=code]').val());

        if (!code) {
            fail(cfg.enter_code);
            return;
        }

        verify({code: code});
    });

    // ورود از طریق لینک ایمیل: توکن از آدرس خوانده و فوراً از نوار آدرس پاک می‌شود
    (function () {
        var params = new URLSearchParams(window.location.search);
        var vt = params.get('vt');
        var vs = params.get('vs');

        if (!vt || !vs) {
            return;
        }

        params.delete('vt');
        params.delete('vs');
        var query = params.toString();
        window.history.replaceState({}, '', window.location.pathname + (query ? '?' + query : ''));

        flow.token = vt;
        verify({secret: vs});
    })();

    // ثبت‌نام
    $root.on('change', '#kt_auth_register_form [name=toc]', function () {
        $('#kt_auth_register_form .js-register').prop('disabled', !this.checked);
    });

    $root.on('submit', '#kt_auth_register_form', function (e) {
        e.preventDefault();
        var $form = $(this);

        if (!$.trim($form.find('[name=full_name]').val())) { fail(cfg.enter_full_name); return; }
        if (!$form.find('.js-email-row').hasClass('d-none') && !$.trim($form.find('[name=email]').val())) { fail(cfg.enter_email); return; }
        if (!cfg.password_optional && !$.trim($form.find('[name=password]').val())) { fail(langs.password_is_required); return; }
        if (!$form.find('[name=toc]').is(':checked')) { fail(cfg.accept_toc); return; }

        post($form, $form.serialize(), $form.find('.js-register'));
    });
});