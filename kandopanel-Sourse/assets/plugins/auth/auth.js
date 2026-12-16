jQuery(document).ready(function ($) {
    // Attach click event to the submit button
    $("#kt_sign_in_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        const email = $('input[name^="log"]').val();
        const password = $('input[name^="pwd"]').val();

        // // Validate email and password
        // if (!validateEmail(email)) {
        //     displayError("Invalid email format");
        //     return;
        // }

        if (email.trim() === '') {
            displayError(kando_data.langs.username_is_required);
            return;
        }

        if (password.trim() === '') {
            displayError(kando_data.langs.password_is_required);
            return;
        }


        $(this).addClass('loading');

        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: $('#kt_sign_in_form').serialize(),
            success: function (response) {
                $("#kt_sign_in_submit").removeClass('loading');
                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {
                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);
                }



            },
            error: function () {
                $("#kt_sign_in_submit").removeClass('loading');
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);
            }
        });

    });

    $("#kt_sign_in_by_otp_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        const mobile = $('input[name^="log"]').val();


        // // Validate email and password
        // if (!validateEmail(email)) {
        //     displayError("Invalid email format");
        //     return;
        // }

        if (mobile.trim() === '') {
            displayError(kando_data.langs.phone_number_is_required);
            return;
        }

        $(this).addClass('loading');

        var formDataArray = $('#kt_sign_in_form').serializeArray();
        formDataArray.push({name: 'otp', value: '1'});

        var serializedData = $.param(formDataArray);


        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: serializedData,
            success: function (response) {

                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {

                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);

                    $('#kt_sign_in_by_otp_submit').removeClass('loading');
                }



            },
            error: function () {
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);

                $('#kt_sign_in_by_otp_submit').removeClass('loading');
            }
        });

    });

    $("#kt_forget_send_verify_code_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        const mobile = $('input[name^="mobile"]').val();


        // // Validate email and password
        // if (!validateEmail(email)) {
        //     displayError("Invalid email format");
        //     return;
        // }

        if (mobile.trim() === '') {
            displayError(kando_data.langs.phone_number_is_required);
            return;
        }

        $(this).addClass('loading');


        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: $('#kt_password_reset_by_mobile_form').serialize(),
            success: function (response) {

                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {

                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);

                    $('#kt_forget_send_verify_code_submit').removeClass('loading');
                }



            },
            error: function () {
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);

                $('#kt_forget_send_verify_code_submit').removeClass('loading');
            }
        });

    });

    $("#kt_verify_code_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        const mobile = $('input[name^="log"]').val();


        // // Validate email and password
        // if (!validateEmail(email)) {
        //     displayError("Invalid email format");
        //     return;
        // }

        if (mobile.trim() === '') {
            displayError(kando_data.langs.phone_number_is_required);
            return;
        }

        $(this).addClass('loading');

        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: $('#kt_login_otp_form').serialize(),
            success: function (response) {

                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {

                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);

                    $("#kt_verify_code_submit").removeClass('loading');
                }



            },
            error: function () {
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);

                $("#kt_verify_code_submit").removeClass('loading');
            }
        });

    });

    $("#kt_forget_verify_code_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        // const mobile = $('input[name^="log"]').val();


        // // Validate email and password
        // if (!validateEmail(email)) {
        //     displayError("Invalid email format");
        //     return;
        // }

        // if (mobile.trim() === '') {
        //     displayError(kando_data.langs.phone_number_is_required);
        //     return;
        // }

        $(this).addClass('loading');

        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: $('#kt_password_reset_by_mobile2_form').serialize(),
            success: function (response) {

                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {

                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);

                    $("#kt_forget_verify_code_submit").removeClass('loading');
                }



            },
            error: function () {
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);

                $("#kt_forget_verify_code_submit").removeClass('loading');
            }
        });

    });

    // Attach click event to the submit button

    $("#kt_sign_up_submit").click(function (e) {
        e.preventDefault();

        // فرم ثبت نام را در یک متغیر ذخیره می‌کنیم تا فقط داخل همین فرم جستجو کنیم
        const $form = $('#kt_sign_up_form');

        // Get values strictly from the registration form
        const full_name = $form.find('input[name^="full_name"]').val();
        const emailField = $form.find('input[name^="email"]');
        const password = $form.find('input[name^="password"]').val();

        if (!full_name || full_name.trim() === '') {
            displayError(kando_data.langs.full_name_is_required);
            return;
        }

        const phoneField = $form.find('input[name^="phone_number"]');
        if(phoneField.length !== 0){
            const phone_number = phoneField.val();
            if (phone_number.trim() === '') {
                displayError(kando_data.langs.phone_number_is_required);
                return;
            }
        }

        // بررسی اینکه آیا فیلد ایمیل در فرم ثبت نام وجود دارد یا خیر
        if (emailField.length !== 0) {
            const email = emailField.val();
            if (email.trim() === '') {
                displayError(kando_data.langs.email_is_required);
                return;
            }

            // Validate email format
            if (!validateEmail(email)) {
                displayError(kando_data.langs.invalid_email_format);
                return;
            }
        }

        if (!password || password.trim() === '') {
            displayError(kando_data.langs.password_is_required);
            return;
        }

        var minLen = {low: 6, medium: 8, high: 12}[kando_data.password_strength_level] || 8;
        if (password && password.length < minLen) {
            displayError(kando_data.langs.password_too_short + ' (' + minLen + ')');
            return;
        }

        var isTocChecked = $form.find('input[name="toc"]').prop('checked');
        if (!isTocChecked) {
            displayError(kando_data.langs.confirm_rules);
            return;
        }

        $(this).addClass('loading');

        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress
            type: "POST",
            data: $form.serialize(),
            success: function (response) {
                $("#kt_sign_up_submit").removeClass('loading');
                // Handle the response from the server
                if (response.success) {
                    // Successful registration
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {
                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Registration failed
                    displayError(response.data);
                }
            },
            error: function () {
                $("#kt_sign_up_submit").removeClass('loading');
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);
            }
        });
    });

    $("#kt_password_reset_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        const email = $('input[name^="email"]').val();


        // Validate email and password
        if (!validateEmail(email)) {
            displayError(kando_data.langs.invalid_email_format);
            return;
        }

        if (email.trim() === '') {
            displayError(kando_data.langs.email_is_required);
            return;
        }




        $(this).addClass('loading');

        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: $('#kt_password_reset_form').serialize(),
            success: function (response) {
                $("#kt_password_reset_submit").removeClass('loading');
                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data);
                } else {
                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);
                }



            },
            error: function () {
                $("#kt_password_reset_submit").removeClass('loading');
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);
            }
        });

    });


    //forget password by email
    $("#kt_forget_send_verify_code_email_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        const email = $('input[name^="email"]').val();


        // // Validate email and password
        // if (!validateEmail(email)) {
        //     displayError("Invalid email format");
        //     return;
        // }

        if (email.trim() === '') {
            displayError(kando_data.langs.email_is_required);
            return;
        }

        $(this).addClass('loading');


        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: $('#kt_password_reset_by_email_form').serialize(),
            success: function (response) {

                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {

                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);

                    $('#kt_forget_send_verify_code_email_submit').removeClass('loading');
                }



            },
            error: function () {
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);

                $('#kt_forget_send_verify_code_email_submit').removeClass('loading');
            }
        });

    });

    $("#kt_forget_verify_code_email_submit").click(function (e) {
        e.preventDefault();

        // Get values from the form
        // const mobile = $('input[name^="log"]').val();


        // // Validate email and password
        // if (!validateEmail(email)) {
        //     displayError("Invalid email format");
        //     return;
        // }

        // if (mobile.trim() === '') {
        //     displayError(kando_data.langs.phone_number_is_required);
        //     return;
        // }

        $(this).addClass('loading');

        // Send an AJAX request to WordPress
        $.ajax({
            url: kando_data.ajaxurl, // ajaxurl is a global variable in WordPress that contains the URL to admin-ajax.php
            type: "POST",
            data: $('#kt_password_reset_by_email2_form').serialize(),
            success: function (response) {

                // Handle the response from the server
                if (response.success) {
                    // Successful login
                    displaySuccess(response.data.message);
                    setTimeout(function () {
                        window.location.replace(response.data.redirect);
                    }, 1000);
                } else {

                    if(kando_data.google_captcha_enable==="1"){
                        grecaptcha.reset();
                    }
                    // Login failed
                    displayError(response.data);

                    $("#kt_forget_verify_code_email_submit").removeClass('loading');
                }



            },
            error: function () {
                // Handle AJAX errors
                displayError(kando_data.langs.An_error_occurred);

                $("#kt_forget_verify_code_email_submit").removeClass('loading');
            }
        });

    });


    // Shared helper: starts a resend countdown on a button, always clearing
    // any previous countdown still running on that same button first, and
    // switching straight from "1" to "ارسال مجدد" (no lingering "0" state).
    function startResendCountdown($button, seconds) {
        var existingTimer = $button.data('resend-timer');
        if (existingTimer) {
            clearInterval(existingTimer);
        }

        $button.prop('disabled', true);
        var countdown = seconds;
        $button.find('.indicator-label').text(countdown + ' ' + kando_data.langs.seconds_until_resend);

        var timer = setInterval(function () {
            countdown--;
            if (countdown > 0) {
                $button.find('.indicator-label').text(countdown + ' ' + kando_data.langs.seconds_until_resend);
            } else {
                clearInterval(timer);
                $button.removeData('resend-timer');
                $button.prop('disabled', false);
                $button.find('.indicator-label').text(kando_data.langs.resend);
            }
        }, 1000);

        $button.data('resend-timer', timer);
    }

    var $resendButton = $('#kt_repeat_submit');

    // Disable the button and start the countdown on page load
    startResendCountdown($resendButton, 60);



    $('#kt_repeat_submit').on('click', function(e) {
        e.preventDefault();

        var $button = $(this);

        // Ignore clicks while a countdown is already running / a request is in flight
        if ($button.prop('disabled')) {
            return;
        }

        var mobile = $('input[name="mobile"]').val();

        // Disable the button
        $button.prop('disabled', true);

        // Send AJAX request to resend OTP
        $.ajax({
            url: kando_data.ajaxurl,
            type: 'POST',
            data: {
                action: 'resend_otp',
                mobile: mobile,
                nonce: kando_data.resend_otp_nonce,
                'g-recaptcha-response': (String(kando_data.google_captcha_enable) === '1' && typeof grecaptcha !== 'undefined') ? grecaptcha.getResponse() : ''
            },
            complete: function() {
                if (String(kando_data.google_captcha_enable) === '1' && typeof grecaptcha !== 'undefined') {
                    grecaptcha.reset();
                }
            },
            success: function(response) {
                if (response.success) {
                    // Start the countdown
                    startResendCountdown($button, 60);
                    displaySuccess(response.data);
                } else {
                    displayError(response.data);
                    $button.prop('disabled', false);
                }
            },
            error: function() {
                displayError(kando_data.langs.An_error_occurred);
                $button.prop('disabled', false);
            }
        });
    });




    //forget password by email
    var $resendEmailButton = $('#kt_repeat_email_submit');

    // Disable the button and start the countdown on page load
    startResendCountdown($resendEmailButton, 60);



    $('#kt_repeat_email_submit').on('click', function(e) {
        e.preventDefault();

        var $button = $(this);

        // Ignore clicks while a countdown is already running / a request is in flight
        if ($button.prop('disabled')) {
            return;
        }

        var email = $('input[name="email"]').val();

        // Disable the button
        $button.prop('disabled', true);

        // Send AJAX request to resend OTP
        $.ajax({
            url: kando_data.ajaxurl,
            type: 'POST',
            data: {
                action: 'resend_otp_email',
                email: email,
                nonce: kando_data.resend_otp_nonce,
                'g-recaptcha-response': (String(kando_data.google_captcha_enable) === '1' && typeof grecaptcha !== 'undefined') ? grecaptcha.getResponse() : ''
            },
            complete: function() {
                if (String(kando_data.google_captcha_enable) === '1' && typeof grecaptcha !== 'undefined') {
                    grecaptcha.reset();
                }
            },
            success: function(response) {
                if (response.success) {
                    // Start the countdown
                    startResendCountdown($button, 60);
                    displaySuccess(response.data);
                } else {
                    displayError(response.data);
                    $button.prop('disabled', false);
                }
            },
            error: function() {
                displayError(kando_data.langs.An_error_occurred);
                $button.prop('disabled', false);
            }
        });
    });



    // Validate email function
    function validateEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    // Display error using SweetAlert2
    function displayError(message) {
        Swal.fire({
            html: message,
            icon: "error",
            buttonsStyling: false,
            confirmButtonText: kando_data.langs.ok,
            customClass: {
                confirmButton: "btn btn-primary"
            }
        });
    }

    // Display success message using SweetAlert2
    function displaySuccess(message) {
        Swal.fire({
            html: message,
            icon: "success",
            buttonsStyling: false,
            confirmButtonText: kando_data.langs.ok,
            customClass: {
                confirmButton: "btn btn-primary"
            }
        });
    }

});
