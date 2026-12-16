/*!
 * Kandopanel JS module: otp
 * رفتار جعبه‌های یک‌رقمی کد تأیید (input.otp) در فرم‌های ورود، ثبت‌نام، فراموشی رمز و تأیید موبایل.
 * Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery.
 *
 * همه‌چیز از رویداد input চালانده می‌شود نه keydown: کیبورد نرم iOS Safari رویداد keydown را با
 * which === 0 و key === "Unidentified" می‌فرستد و focus() صدا‌زده‌شده داخل آن هندلر، نقطهٔ درج را
 * جابه‌جا نمی‌کند. نتیجه‌اش این بود که رقم دوم به همان جعبه الحاق می‌شد (مثلاً «۵۱» در یک جعبه).
 * هندلرها به‌صورت delegated روی document بسته شده‌اند تا فرم‌های تزریق‌شده با AJAX هم پوشش داده شوند.
 */
'use strict';

(function ($) {
    var BOX = 'input.otp';

    var FA_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    var AR_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    // رقم‌های فارسی/عربی به انگلیسی نرمال می‌شوند، همان کاری که EnglishNumberMobile سمت سرور می‌کند.
    function digitsOf(value) {
        var str = String(value === null || value === undefined ? '' : value);
        var out = '';
        for (var i = 0; i < str.length; i++) {
            var ch = str.charAt(i);
            if (ch >= '0' && ch <= '9') {
                out += ch;
                continue;
            }
            var idx = FA_DIGITS.indexOf(ch);
            if (idx < 0) {
                idx = AR_DIGITS.indexOf(ch);
            }
            if (idx >= 0) {
                out += String(idx);
            }
        }
        return out;
    }

    // جعبه‌ها بر اساس ترتیب DOM گرفته می‌شوند، نه با سلکتور سراسری tabindex؛
    // تا دو فرم OTP هم‌زمان روی یک صفحه همدیگر را بازنویسی نکنند.
    function boxesOf($el) {
        var $scope = $el.closest('.verify-code-group');
        if (!$scope.length) {
            $scope = $el.closest('form');
        }
        return $scope.find(BOX);
    }

    function focusAt($boxes, index) {
        if (index < 0 || index >= $boxes.length) {
            return;
        }
        var el = $boxes.get(index);
        if (!el) {
            return;
        }
        el.focus();
        selectAll(el);
    }

    // با type="text" انتخاب کل محتوا باعث می‌شود رقم بعدی جای قبلی بنشیند؛
    // برای input.otp قدیمی با type="number" این فراخوانی استثنا می‌دهد.
    function selectAll(el) {
        try {
            el.setSelectionRange(0, el.value.length);
        } catch (err) {
            /* این نوع اینپوت از انتخاب متن پشتیبانی نمی‌کند */
        }
    }

    // پخش چند رقم (چسباندن یا autofill) از جعبهٔ startIndex به بعد. ایندکس جعبهٔ بعدی را برمی‌گرداند.
    function fillFrom($boxes, startIndex, digits) {
        for (var i = 0; i < digits.length; i++) {
            var idx = startIndex + i;
            if (idx >= $boxes.length) {
                break;
            }
            $boxes.eq(idx).val(digits.charAt(i));
        }
        return Math.min(startIndex + digits.length, $boxes.length - 1);
    }

    function codeOf($boxes) {
        var code = '';
        $boxes.each(function () {
            code += digitsOf(this.value);
        });
        return code;
    }

    function groupOf($boxes) {
        return $boxes.first().closest('.verify-code-group, form');
    }

    // مثل رفتار قبلی فقط a.kt-verify-otp-code را کلیک می‌کند؛ فرم‌های دکمه‌ای
    // (login-by-otp و forget-*-step2) submit خودشان را دارند و اینجا دست نمی‌خورند.
    function maybeVerify($boxes) {
        if (!$boxes.length) {
            return;
        }
        var code = codeOf($boxes);
        if (code.length !== $boxes.length) {
            return;
        }
        var $group = groupOf($boxes);
        if ($group.data('kandoOtpSent') === code) {
            return;
        }
        var $trigger = $boxes.first().closest('form').find('a.kt-verify-otp-code, #kt_verify_code_submit');
        if (!$trigger.length) {
            return;
        }
        $group.data('kandoOtpSent', code);
        $trigger.first().trigger('click');
    }

    $(document).on('paste', BOX, function (e) {
        var clipboard = e.originalEvent && e.originalEvent.clipboardData;
        if (!clipboard) {
            return;
        }
        var digits = digitsOf(clipboard.getData('text'));
        if (digits.length < 2) {
            return; // یک رقم: بگذار مسیر عادی input رسیدگی کند
        }
        e.preventDefault();
        var $boxes = boxesOf($(this));
        var next = fillFrom($boxes, $boxes.index(this), digits);
        focusAt($boxes, next);
        maybeVerify($boxes);
    });

    $(document).on('input', BOX, function () {
        var $boxes = boxesOf($(this));
        var index = $boxes.index(this);
        var digits = digitsOf(this.value);

        if (digits !== this.value) {
            this.value = digits;
        }

        // چند رقم در یک جعبه: یعنی maxlength اعمال نشده (autofill یا قالب قدیمی)، پس پخش می‌کنیم.
        if (digits.length > 1) {
            focusAt($boxes, fillFrom($boxes, index, digits));
            maybeVerify($boxes);
            return;
        }

        if (digits.length === 1) {
            focusAt($boxes, index + 1);
            maybeVerify($boxes);
            return;
        }

        // جعبه خالی شد: روی همان جعبه می‌مانیم (مثل رفتار قبلی) و اجازهٔ ارسال مجدد می‌دهیم.
        groupOf($boxes).removeData('kandoOtpSent');
    });

    $(document).on('keydown', BOX, function (e) {
        var isBackspace = e.key === 'Backspace' || e.which === 8;
        if (isBackspace && this.value === '') {
            var $boxes = boxesOf($(this));
            var index = $boxes.index(this);
            if (index > 0) {
                e.preventDefault();
                focusAt($boxes, index - 1);
            }
            return;
        }
        if (e.key === 'Enter' || e.which === 13) {
            var $trigger = $(this).closest('form').find('a.kt-verify-otp-code');
            if ($trigger.length) {
                $trigger.first().trigger('click');
            }
        }
    });

    $(document).on('focus', BOX, function () {
        selectAll(this);
    });


    // فیلدهای تک‌خانه‌ای: [فیلد، تعداد رقم، کانتینر، دکمه]
    // id هایی که با عدد شروع می‌شوند با سلکتور [id="..."] نوشته شده‌اند.
    var SINGLE_FIELDS = [
        ['#kt_auth_code_form input[name="code"]', 6, '#kt_auth_code_form', '.js-verify'],
        ['form[id="2fa-approve-form"] input[name="code"]', 5, 'form[id="2fa-approve-form"]', '[id="2fa-approve-form-btn"]']
    ];

    $.each(SINGLE_FIELDS, function (i, cfg) {
        $(document).on('input', cfg[0], function () {
            var digits = digitsOf(this.value);
            var $input = $(this);

            if (digits !== this.value) {
                this.value = digits;
            }
            if (digits.length !== cfg[1]) {
                $input.removeData('kandoOtpSent');
                return;
            }
            if ($input.data('kandoOtpSent') === digits) {
                return;
            }
            var $btn = $input.closest(cfg[2]).find(cfg[3]).first();
            if (!$btn.length) {
                return;
            }
            $input.data('kandoOtpSent', digits);
            $btn.trigger('click');
        });
    });


    // همگام‌سازی خانه‌های کد فرم سفارش با input مخفی verify-code.
    // فقط وقتی هر ۵ رقم پر باشد مقدار ثبت می‌شود، وگرنه خالی می‌ماند.
    function syncOrderOtp($boxes) {
        var $hidden = $boxes.first().closest('.kando-order-otp').find('input[type="hidden"][name="verify-code"]');
        if (!$hidden.length) {
            return;
        }
        var code = codeOf($boxes);
        var full = code.length === $boxes.length;
        $hidden.val(full ? code : '');
        if (full) {
            $hidden.removeClass('input-error');
        }
    }

    $(document).on('input paste', '.kando-order-otp ' + BOX, function () {
        var self = this;
        setTimeout(function () {
            syncOrderOtp(boxesOf($(self)));
        }, 0);
    });
}(jQuery));
