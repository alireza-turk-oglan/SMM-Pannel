/*!
 * Kandopanel JS module: wallet
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    KandoAjaxApplyCoupon();
    SamyarAjaxAddCredit();
    SamyarAjaxSearchPayment();
    SamyarAjaxShowRepaymentForm();
    SamyarAjaxRepayment();
});



function SamyarAjaxAddCredit() {

    $j('.samyar-add-credit').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                dataType: 'JSON',
                data: $this.serialize(),
                success: function (response) {

                    //اگر مرحله شروع پرداخت موفقیت آمیز بود به درگاه پرداخت برو
                    if (response.success) {
                        setTimeout(function () {

                            Swal.fire({
                                title: kando_data.langs.successful,
                                icon: 'success',
                                html: response.data.redirect_message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })

                            if (response.data.method === "get") {
                                if (typeof response.data.url !== undefined) {
                                    window.location = response.data.url;
                                }
                            } else if (response.data.method === "post") {
                                $j('#checkout_form').attr('action', response.data.url);
                                if (typeof response.data.extend_fields !== "undefined") {
                                    $j('#checkout_form .payment_info').html('').append(response.data.extend_fields);
                                }
                                $j("#checkout_form").attr("method", "post");
                                $j("#checkout_form #payment_submit").trigger("click");

                            }


                        }, 1000);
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
                                    html: (response.data && response.data.message) ? response.data.message : response.data,
                                    showCloseButton: true,
                                    confirmButtonText: kando_data.langs.ok,
                                })
                            }


                        }, 200);
                        $this.removeClass('is-loading');
                        $this.find('.samyar-form-loading').fadeOut(200);
                    }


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

function SamyarAjaxSearchPayment() {

    $j('.filter-payments-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (isJson(response) && !response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {
                        $j('.dashboard-tickets-box').html(response)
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


function SamyarAjaxShowRepaymentForm() {

    $j(document).on('click', '.repayment-order', function () {
        $j(".kt-repayment-modal .kt-modal-content").html('');
        let order_id = $j(this).attr('data-id');
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {order_id: order_id, action: 'samyar_repayment_form'},
            success: function (response) {
                // if (response.success) {
                $j(".kt-repayment-modal .kt-modal-content").html(response);
                // }
            },
            error: function () {
            }
        });


    });

}

function SamyarAjaxRepayment() {

    // $j('.new-order-form').submit(function () {
    $j(document).on("click", ".repayment-form #btn_repayment", function () {
        var $this = $j(".repayment-form");
        var $btn = $j(this);
        if (!$btn.hasClass('clicked') && !$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');
            $btn.addClass('clicked');
            // $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    //اگر مرحله شروع پرداخت موفقیت آمیز بود به درگاه پرداخت برو
                    if (response.success) {
                        setTimeout(function () {
                            Swal.fire({
                                title: kando_data.langs.successful,
                                icon: 'success',
                                html: response.data.redirect_message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            if (response.data.url !== undefined) {
                                window.location = response.data.url;
                            }

                        }, 1000);
                    } else {
                        setTimeout(function () {
                            Swal.fire({
                                title: kando_data.langs.an_error,
                                icon: 'error',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })


                        }, 200);
                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
                        // $this.find('.samyar-form-loading').fadeOut(200);
                    }


                },
                error: function () {
                    $btn.removeClass('is-loading');
                    $btn.removeClass('clicked');
                    // $this.find('.samyar-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });
}


//
function KandoAjaxApplyCoupon() {//این مرحله ایمیل یا نام کاربر و یا موبایل رو بررسی میکنه ببینه وجود داره یا خیر
    $j(document).on('click', '.apply_coupon', function () {
        // var $form = $j(".kt-forget-form");
        var $btn = $j(this);
        // var $SendAgainbtn = $j('#kando-forget-tab .kt-verify-form .kt-verify-send-again');
        // var errors = $form.find('.kt-login-form-errors');
        // var speed = errors.is(':empty') ? 0 : 400;

        var amount = $j('#topup_amount').val();
        var coupon_code = $j('#coupon_code').val();


        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');

            // ktRecaptcha('sendotp', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {code: coupon_code, price: amount, action: 'kando_ajax_apply_coupon'},
                beforeSend: function () {
                    // $form.find('.field-error').remove();
                    // $form.find('input').removeClass('is-invalid');
                },
                success: function (response) {
                    if (response.success) { // اگر مشکلی وجود نداشت به اطلاعات کاربر درست بود

                        kando_show_toast(response.data)
                        $btn.removeClass('is-loading');
                        // $j('form.kt-login-form').slideUp();
                        // $j('form.kt-verify-form').slideDown();

                        // onTimer($btn);

                    } else {
                        kando_show_toast(response.data);
                        // $form.find('.kt-login-password').addClass('is-invalid');
                        // $form.find('.kt-login-password').after(response.data).slideDown(1000, 'easeInOutCubic');
                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
                    }

                }
                // });
            });
        }
        return false;
    });
}


$j(document).on('click', '.kando-show-payment-filter', function () {
    $j('.filter-payments-form').toggle();
    return false;
});


//تغییر وضعیت پرداخت

$j(document).on("change", "select.kando-select-new-payment-status", function () {

    let status = this.value;
    if (status === "1") {
        $j('.refund').show();
    } else {
        $j('.refund').hide();
    }
})


$j(document).on('click', '.kando-change-payment-status', function (event) {
    event.preventDefault();
    var $this = $j(this);
    var $id = $j(this).data('id')
    var $status = $j(this).data('status')

    $j('#kando-select-new-payment-status').val($status).change();


    const {value: formValues} = Swal.fire({
        title: kando_data.langs.select_desired_status,
        text: kando_data.langs.note_amount_added_to_wallet,
        html:
            '<select class="swal2-select kando-select-new-payment-status" id="kando-select-new-payment-status" style="display: flex;"><option value="" disabled="">' + kando_data.langs.select_payment_status + '</option><option value="0">' + kando_data.langs.unsuccessful_status + '</option><option value="1">' + kando_data.langs.successful_status + '</option></select>' +
            '<input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-11" name="cb-select-all-11">\n' +
            '<label class="refund" style="padding-right: 36px; position: relative; cursor: pointer; font-size: 18px;text-align: right;display: none;" for="cb-select-all-11">' + kando_data.langs.refund_to_wallet_label + '</label>',
        inputPlaceholder: kando_data.langs.select_status_placeholder,
        showCancelButton: true,
        confirmButtonText: kando_data.langs.apply_button_text,
        cancelButtonText: kando_data.langs.cancel_button_text,
        showLoaderOnConfirm: true,
        preConfirm: () => {
            var checked = 0;
            if ($j('#cb-select-all-11').is(':checked')) {
                checked = 1;
            }
            return [
                checked,
                document.getElementById('kando-select-new-payment-status').value
            ]
        }
    }).then((result) => {
        if (result.isConfirmed) {

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'kando_change_payment_status',
                    refund: result.value[0],
                    new_status: result.value[1],
                    id: $id,
                },
                success: function (response) {
                    if (!response.success) {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        });
                        // $this.removeClass('clicked');
                        $this.removeClass('is-loading');
                    } else {
                        setTimeout(function () {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            window.location.reload();
                        }, 200);
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });
        }
    })


    return false;
})