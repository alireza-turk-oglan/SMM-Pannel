/*!
 * Kandopanel JS module: packages
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    SamyarAjaxPackageOrder();
    SamyarAjaxShowPackageForm();
    SamyarAjaxFilterPackages();
});

function kandoRenderPackageCaptcha() {
    if (typeof kando_data === 'undefined' || kando_data.google_captcha_enable != 1) return;
    $j('.kando-pkg-recaptcha').each(function () {
        var $el = $j(this);
        if ($el.data('widget-id') !== undefined) return;
        var tries = 0;
        (function render() {
            if (typeof grecaptcha !== 'undefined' && typeof grecaptcha.render === 'function') {
                try {
                    $el.data('widget-id', grecaptcha.render($el[0], {
                        'sitekey': $el.data('sitekey') || kando_data.captcha_google_key
                    }));
                } catch (err) { /* قبلاً رندر شده */ }
            } else if (tries++ < 50) {
                setTimeout(render, 200);
            }
        })();
    });
}

function SamyarAjaxShowPackageForm() {

    $j(document).on('click', '.samyar-show-package-form', function () {
        $j(".kt-send-package-modal .kt-modal-content").html('');
        let service_id = $j(this).attr('data-service');
        let quantity = $j(this).attr('data-quantity');
        let title = $j(this).attr('data-title');
        let price = $j(this).attr('data-price');
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {
                service_id: service_id,
                quantity: quantity,
                title: title,
                price: price,
                action: 'samyar_show_package_form'
            },
            beforeSend: function () {
                $j(".kt-send-package-modal .kt-modal-content").html("<span class='is-loading'><div class='samyar-form-loading' style='display: block;'></div></span>");
            },
            success: function (response) {
                // if (response.success) {
                $j(".kt-send-package-modal .kt-modal-content").html(response);

                setTimeout(function () {
                    kandoSetDefaultGateway($j('.kando-package-form'));
                    kandoRenderPackageCaptcha();
                    kandoToggleCardSelect($j('.kando-package-form'));
                }, 200);

                // }
            },
            error: function () {
            }
        });


    });

}

function SamyarAjaxFilterPackages() {

    $j('.filter-packages-form').submit(function () {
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
                        $j('#packages-body').html(response)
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


$j(document).on('click', '.kando-show-packages-form', function () {
    $j(".kt-send-package-modal .kt-modal-content").html('');
    let package_id = $j(this).attr('data-package');
    let type = $j(this).attr('data-type');
    $j.ajax({
        url: kando_data.ajaxurl,
        type: 'GET',
        data: {package_id: package_id, action: 'kando_show_package_form'},
        beforeSend: function () {
            $j(".kt-send-package-modal .kt-modal-content").html("<span class='is-loading'><div class='samyar-form-loading' style='display: block;'></div></span>");
        },
        success: function (response) {
            // if (response.success) {
            $j(".kt-send-package-modal .kt-modal-content").html(response);
            // }

            setTimeout(function () {
                kandoSetDefaultGateway($j('.package-form-order'));
                kandoRenderPackageCaptcha();
                kandoToggleCardSelect($j('.package-form-order'));
            }, 200);

        },
        error: function () {
        }
    });


});


function SamyarAjaxPackageOrder() {

    // $j('.new-order-form').submit(function () {
    $j(document).on("click", ".package-form-order #place_order", function () {
        var $this = $j(".package-form-order");
        var $btn = $j(this);
        if (!$btn.hasClass('clicked') && !$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');
            $btn.addClass('clicked');

            // $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize() + '&nonce=' + encodeURIComponent(kando_data.panel_nonce),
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
                                    html: response.data,
                                    showCloseButton: true,
                                    confirmButtonText: kando_data.langs.ok,
                                })
                            }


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