/*!
 * Kandopanel JS module: services
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    SamyarAjaxLoadServiceDescription();
    SamyarAjaxLoadServiceDescriptionLocal();
    SamyarAjaxSearchServices();
    SamyarAjaxFilterServices();
});



function SamyarAjaxLoadServiceDescription() {
    $j(document).on('click', '.samyar-show-description-service', function () {
        $j(".kt-show-description-modal .kt-modal-content").html('')
        let service_id = $j(this).attr('data-id');
        let desc = $j(this).attr('data-desc');
        // $j.ajax({
        //     url: kando_data.ajaxurl,
        //     type: 'post',
        //     data: {id: service_id, action: 'show_service_description'},
        //     success: function (response) {
        $j(".kt-show-description-modal .kt-modal-content").html(desc);
        //     },
        //     error: function () {
        //     }
        // });


    });
}

function SamyarAjaxLoadServiceDescriptionLocal() {
    $j(document).on('click', '.samyar-show-description-service-local', function () {
        let $desc = $j(this).attr('data-desc');
        $j(".kt-show-description-modal .kt-modal-content").html('')
        $j(".kt-show-description-modal .kt-modal-content").html($desc);
    });
}

function SamyarAjaxSearchServices() {

    $j('.filter-services-form').submit(function () {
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
                        $j('.kando-services-box').html(response)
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


function SamyarAjaxFilterServices() {

    $j('.filter-services-form2').submit(function () {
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
                        $j('.kando-services-box').html(response)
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
$j(document).on('click', '.kando-show-services-search', function () {
    $j('.filter-services-form').toggle();
    return false;
});
$j(document).on('click', '.kando-show-services-filter', function () {
    $j('.filter-services-form2').toggle();
    return false;
});