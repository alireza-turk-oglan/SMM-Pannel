/*!
 * Kandopanel JS module: orders
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    samyarDeleteAllOrders();
    SamyarAjaxUpdateOrder();
    SamyarAjaxUpdateRefillOrder();
    SamyarAjaxUpdateCancelOrder();
    SamyarAjaxDeleteOrder();
    SamyarAjaxUnlockOrder();
    SamyarAjaxDeleteRefillOrder();
    SamyarAjaxDeleteCancelOrder();
    SamyarAjaxCancelOrder();
    SamyarAjaxCancelInOrder();
    SamyarAjaxSendFastOrder();
    SamyarAjaxFilterRefillOrders();
    SamyarAjaxFilterCancelOrders();
    SamyarAjaxOrdersBulkActions();
});



function samyarDeleteAllOrders() {

    $j(document).on('click', '#delete-order-all', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            text: kando_data.langs.all_services_removed,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let provider_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {action: 'samyar_delete_orders'},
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
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            window.location.reload();
                        }
                    },
                    error: function () {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });

            }
        })

    })

}


//برای بازگشت وجه سفارش استفاده میشه
$j(document).on("change", "#select-status-for-edit-order select", function () {

    let status = this.value;

    if (status === "partial" || status === "canceled") {
        $j('.refund').show();
    } else {
        $j('.refund').hide();
    }
})

function SamyarAjaxUpdateOrder() {

    $j('.update-order-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize() + '&nonce=' + encodeURIComponent(kando_data.panel_nonce),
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
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            if (response.data.link !== undefined) {
                                window.location = response.data.link;
                            }

                        }, 500);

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

function SamyarAjaxUpdateRefillOrder() {

    $j('.update-order-refill-form').submit(function () {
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
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            if (response.data.link !== undefined) {
                                window.location = response.data.link;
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

function SamyarAjaxUpdateCancelOrder() {

    $j('.update-order-cancel-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize() + '&nonce=' + encodeURIComponent(kando_data.panel_nonce),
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
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            if (response.data.link !== undefined) {
                                window.location = response.data.link;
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

function SamyarAjaxDeleteOrder() {
    $j(document).on('click', '.delete-order', function () {

        Swal.fire({
            title: kando_data.langs.confirm_order_deletion,
            text: kando_data.langs.refund_if_order_not_completed,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let order_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: order_id, action: 'samyar_order_delete'},
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire(
                                kando_data.langs.an_error,
                                response.data,
                                'error'
                            )
                        } else {
                            Swal.fire(
                                kando_data.langs.deleted,
                                response.data,
                                'success'
                            )
                            window.location.reload();
                        }

                    },
                    error: function () {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });

            }
        })

    })
}

function SamyarAjaxUnlockOrder() {
    $j(document).on('click', '.unlock-order', function () {

        Swal.fire({
            title: kando_data.langs.confirm_order_unlock,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let order_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: order_id, action: 'samyar_order_unlock'},
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire(
                                kando_data.langs.an_error,
                                response.data,
                                'error'
                            )
                        } else {
                            Swal.fire(
                                kando_data.langs.unlocked,
                                response.data,
                                'success'
                            )
                            window.location.reload();
                        }

                    },
                    error: function () {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });

            }
        })

    })
}

function SamyarAjaxDeleteRefillOrder() {
    $j(document).on('click', '.delete-refill-order', function () {

        Swal.fire({
            title: kando_data.langs.confirm_delete_order,
            text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let order_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: order_id, action: 'samyar_refill_order_delete'},
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire(
                                kando_data.langs.an_error,
                                response.data,
                                'error'
                            )
                        } else {
                            Swal.fire(
                                kando_data.langs.deleted,
                                response.data,
                                'success'
                            )
                            window.location.reload();
                        }

                    },
                    error: function () {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });

            }
        })

    })
}

function SamyarAjaxDeleteCancelOrder() {
    $j(document).on('click', '.delete-cancel-order', function () {

        Swal.fire({
            title: kando_data.langs.confirm_delete_order,
            text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let order_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: order_id, action: 'samyar_cancel_order_delete'},
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire(
                                kando_data.langs.an_error,
                                response.data,
                                'error'
                            )
                        } else {
                            Swal.fire(
                                kando_data.langs.deleted,
                                response.data,
                                'success'
                            )
                            window.location.reload();
                        }

                    },
                    error: function () {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });

            }
        })

    })
}

function SamyarAjaxCancelOrder() {
    $j(document).on('click', '.cancel-order', function () {

        Swal.fire({
            title: kando_data.langs.cancel_order,
            text: "",
            html: '<div id="recaptcha"></div>',
            didOpen: () => {
                if (kando_data.google_captcha_enable == 1) {
                    grecaptcha.render('recaptcha', {
                        'sitekey': kando_data.captcha_google_key
                    })
                }

            },
            preConfirm: function () {
                if (kando_data.google_captcha_enable == 1) {
                    if (grecaptcha.getResponse().length === 0) {
                        Swal.showValidationMessage(kando_data.langs.confirm_robot)
                    }
                }
            },
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_cancel,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let order_id = $j(this).data('id');
            let token = $j("#g-recaptcha-response").val();
            if (result.isConfirmed) {
                // ktRecaptcha('samyar_order_cancel', function (token) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: order_id, action: 'samyar_order_cancel', token: token, nonce: kando_data.panel_nonce},
                    success: function (response) {
                        if (!response.success) {
                            if (kando_data.google_captcha_enable === "1") {
                                grecaptcha.reset();
                            }
                            Swal.fire(
                                kando_data.langs.an_error,
                                response.data,
                                'error'
                            )
                        } else {
                            Swal.fire(
                                kando_data.langs.cancelled,
                                response.data,
                                'success'
                            )
                            window.location.reload();
                        }

                    },
                    error: function () {
                        if (kando_data.google_captcha_enable === "1") {
                            grecaptcha.reset();
                        }
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });
                // });
            }
        })

    })
}

function SamyarAjaxCancelInOrder() {
    $j(document).on('click', '.cancel-in-order', function () {

        Swal.fire({
            title: kando_data.langs.cancel_order,
            text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_cancel,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let order_id = $j(this).data('id');
            if (result.isConfirmed) {
                // ktRecaptcha('samyar_order_cancel', function (token) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: order_id, action: 'samyar_cancel_in_order'},
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire(
                                kando_data.langs.an_error,
                                response.data,
                                'error'
                            )
                        } else {
                            Swal.fire(
                                'لغو شد',
                                response.data,
                                'success'
                            )
                            window.location.reload();
                        }

                    },
                    error: function () {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });
                // });
            }
        })

    })
}

function SamyarAjaxSendFastOrder() {
    $j(document).on('click', '.fast-send-order', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure_send_order,
            text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_send,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let order_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: order_id, action: 'samyar_fast_order', nonce: kando_data.nonce},
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire(
                                kando_data.langs.an_error,
                                response.data,
                                'error'
                            )
                        } else {
                            Swal.fire(
                                kando_data.langs.done,
                                response.data,
                                'success'
                            )
                            window.location.reload();
                        }

                    },
                    error: function () {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                });

            }
        })

    })
}

function SamyarAjaxFilterOrders() {

    $j('.filter-orders-form').submit(function () {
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

function SamyarAjaxFilterRefillOrders() {

    $j('.filter-refill-orders-form').submit(function () {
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

function SamyarAjaxFilterCancelOrders() {

    $j('.filter-cancel-orders-form').submit(function () {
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
function SamyarAjaxOrdersBulkActions() {


    //ارسال مجدد سفارش های خطا خورده
    $j(document).on("change", "select.kando-select-new-status", function () {

        let status = this.value;
        if (status === "canceled") {
            $j('.not-refund').show();
        } else {
            $j('.not-refund').hide();
        }
    })
    $j('.kando-change-status').click(function () {
        var $this = $j(this);
        var $select = $j('.kando_change_selected').val();
        if ($select === "change-status") {
            const {value: formValues} = Swal.fire({
                title: kando_data.langs.please_select_status,
                text: kando_data.langs.note_amount_will_be_refunded_on_cancel,
                html:
                    '<b style="margin-bottom: 30px;display: block;">' + kando_data.langs.note_orders_with_api_id_cannot_be_canceled + '</b>\n' +
                    '<select class="swal2-select kando-select-new-status" id="kando-select-new-order-status" style="display: flex;"><option value="" disabled="">' + kando_data.langs.select_status_placeholder + '</option><option value="pending">' + kando_data.langs.status_pending + '</option><option value="inprogress">' + kando_data.langs.status_inprogress + '</option><option value="completed">' + kando_data.langs.status_completed + '</option><option value="canceled">' + kando_data.langs.status_canceled + '</option></select>' +
                    '<input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-11" name="cb-select-all-11">\n' +
                    '<label class="not-refund" style="padding-right: 36px; position: relative; cursor: pointer; font-size: 18px;text-align: right;display: none;" for="cb-select-all-11">' + kando_data.langs.refund_label + '</label>',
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
                        document.getElementById('kando-select-new-order-status').value
                    ]
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    var orders = [];
                    $j('.shop_table .kando-cb-checkbox:checkbox:checked').each(function () {
                        orders.push($j(this).attr('name'));
                    });

                    $j.ajax({
                        url: kando_data.ajaxurl,
                        type: 'post',
                        data: {
                            action: 'kando_change_status',
                            not_refund: result.value[0],
                            new_status: result.value[1],
                            orders: orders,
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
                                // $this.removeClass('clicked');
                                $this.removeClass('is-loading');
                            } else {
                                setTimeout(function () {
                                    Swal.fire({
                                        // title: kando_data.langs.an_error,
                                        icon: 'success',
                                        html: response.data.message,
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
        } else if ($select === "enable-automatic-resend") {
            Swal.fire({
                title: kando_data.langs._are_you_sure,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: kando_data.langs.yes,
                cancelButtonText: kando_data.langs.cancel,
                preConfirm: () => {
                    var checked = 0;
                    if ($j('#cb-select-all-12').is(':checked')) {
                        checked = 1;
                    }
                    return [
                        checked,
                    ]
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    var orders = [];
                    $j('.shop_table .kando-cb-checkbox:checkbox:checked').each(function () {
                        orders.push($j(this).attr('name'));
                    });

                    $j.ajax({
                        url: kando_data.ajaxurl,
                        type: 'post',
                        data: {
                            action: 'kando_auto_to_pending_orders',
                            nonce: kando_data.nonce,
                            not_refund: result.value[0],
                            orders: orders,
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
            });

        } else {
            Swal.fire({
                title: kando_data.langs.confirm_delete_selected_orders,
                html:
                    '<b style="margin-bottom: 30px;display: block;">' + kando_data.langs.note_amount_will_be_refunded + '</b>\n' +
                    '<input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-12" name="cb-select-all-12">\n' +
                    '<label class="not-refund" style="padding-right: 36px; position: relative; cursor: pointer; font-size: 18px;text-align: right;" for="cb-select-all-12">' + kando_data.langs.refund_label + '</label>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: kando_data.langs.yes_delete,
                cancelButtonText: kando_data.langs.cancel,
                preConfirm: () => {
                    var checked = 0;
                    if ($j('#cb-select-all-12').is(':checked')) {
                        checked = 1;
                    }
                    return [
                        checked,
                    ]
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    var orders = [];
                    $j('.shop_table .kando-cb-checkbox:checkbox:checked').each(function () {
                        orders.push($j(this).attr('name'));
                    });

                    $j.ajax({
                        url: kando_data.ajaxurl,
                        type: 'post',
                        data: {
                            action: 'kando_delete_orders',
                            not_refund: result.value[0],
                            orders: orders,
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
                                // $this.removeClass('clicked');
                                $this.removeClass('is-loading');
                            } else {
                                setTimeout(function () {
                                    Swal.fire({
                                        // title: kando_data.langs.an_error,
                                        icon: 'success',
                                        html: response.data.message,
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
            });
        }


        return false;
    })


    //ارسال مجدد سفارش های خطا خورده
    $j('.samyar-resend-orders').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);

            // $this.addClass('clicked');
            $this.addClass('is-loading');

            // ktRecaptcha('send_code_again', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_resend_orders',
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
                            location.reload();
                        }, 200);
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });
            // });

        }
        return false;
    })

    // ارسال اجباری سفارش‌های نگه‌داشته‌شده (خروجی نامشخص)
    $j('.samyar-resend-held-orders').click(function () {
        var $this = $j(this);
        if ($this.hasClass('is-loading')) {
            return false;
        }
        if (!window.confirm($this.attr('data-confirm'))) {
            return false;
        }
        $this.addClass('is-loading');
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: { action: 'samyar_resend_held_orders' },
            success: function (response) {
                $this.removeClass('is-loading');
                Swal.fire({
                    icon: response.success ? 'success' : 'error',
                    html: response.data,
                    showCloseButton: true,
                    confirmButtonText: kando_data.langs.ok,
                }).then(function () {
                    if (response.success) {
                        location.reload();
                    }
                });
            },
            error: function () {
                $this.removeClass('is-loading');
            }
        });
        return false;
    })

    $j('.samyar-unlock-orders').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {

            Swal.fire({
                title: kando_data.langs._are_you_sure,
                text: kando_data.langs.before_unlocking,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: kando_data.langs.yes,
                cancelButtonText: kando_data.langs.cancel
            }).then((result) => {
                if (result.isConfirmed) {
                    var $this = $j(this);
                    // $this.addClass('clicked');
                    $this.addClass('is-loading');

                    $j.ajax({
                        url: kando_data.ajaxurl,
                        type: 'post',
                        data: {
                            action: 'samyar_unlock_orders',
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
                                    location.reload();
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


            // ktRecaptcha('send_code_again', function (token) {

            // });

        }
        return false;
    })

    //ارسال مجدد سفارش های خطا خورده
    $j('.resend-order').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var order_id = $this.attr('data-id');
            var hold_msg = $this.attr('data-hold-msg');
            if (hold_msg && !window.confirm(hold_msg)) {
                return false;
            }


            $this.addClass('clicked');
            $this.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_resend_order',
                    confirm_hold: hold_msg ? 1 : 0,
                    order_id: order_id,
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
                        $this.removeClass('clicked');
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
                        }, 200);
                        $j('#order-' + order_id).slideUp(500, 'easeInOutCubic');
                        $j('.order-' + order_id).slideUp(500, 'easeInOutCubic');
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });


        }
        return false;
    })

    $j('.samyar-resend-refill-orders').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);

            // $this.addClass('clicked');
            $this.addClass('is-loading');

            // ktRecaptcha('send_code_again', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_resend_refill_orders',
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
                            location.reload();
                        }, 200);
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });
            // });

        }
        return false;
    })

    $j('.auto-to-pending').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var order_id = $this.attr('data-id');


            $this.addClass('clicked');
            $this.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_auto_to_pending',
                    order_id: order_id,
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
                        $this.removeClass('clicked');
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
                        }, 200);
                        $j('#order-' + order_id).slideUp(500, 'easeInOutCubic');
                        $j('.order-' + order_id).slideUp(500, 'easeInOutCubic');
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });


        }
        return false;
    })

    //ارسال مجدد سفارش های خطا خورده
    $j('.resend-refill-order').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var order_id = $this.attr('data-id');


            $this.addClass('clicked');
            $this.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_resend_refill_order',
                    order_id: order_id,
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
                        $this.removeClass('clicked');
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
                        }, 200);
                        $j('#order-' + order_id).slideUp(500, 'easeInOutCubic');
                        $j('.order-' + order_id).slideUp(500, 'easeInOutCubic');
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });


        }
        return false;
    })


    $j('.samyar-resend-cancel-orders').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);

            // $this.addClass('clicked');
            $this.addClass('is-loading');

            // ktRecaptcha('send_code_again', function (token) {
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_resend_cancel_orders',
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
                            location.reload();
                        }, 200);
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });
            // });

        }
        return false;
    })
    //ارسال مجدد سفارش های خطا خورده
    $j('.resend-cancel-order').click(function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var order_id = $this.attr('data-id');


            $this.addClass('clicked');
            $this.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_resend_cancel_order',
                    order_id: order_id,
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
                        $this.removeClass('clicked');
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
                        }, 200);
                        $j('#order-' + order_id).slideUp(500, 'easeInOutCubic');
                        $j('.order-' + order_id).slideUp(500, 'easeInOutCubic');
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    $this.removeClass('clicked');
                    $this.removeClass('is-loading');
                }
            });


        }
        return false;
    })


    //ارسال مجدد سفارش های خطا خورده
    // $j('.kando-send-refill').click(function () {
    $j(document).on('click', '.kando-send-refill', function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var order_id = $this.attr('data-id');


            $this.addClass('clicked');
            $this.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_send_refill',
                    nonce: kando_data.nonce,
                    order_id: order_id,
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
                        $this.removeClass('clicked');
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
        return false;
    })


    //تایید سفارش در دست اقدام
    $j(document).on('click', '.kando-approve-awaiting-action', function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var order_id = $this.attr('data-id');


            $this.addClass('clicked');
            $this.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'kando_approve_awaiting_action',
                    order_id: order_id,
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
                        $this.removeClass('clicked');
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
        return false;
    })
}

$j(document).on('click', '.kando-show-order-filter', function () {
    $j('.filter-orders-form').toggle();
    return false;
});

$j(document).on('click', '.kando-show-refill-order-filter', function () {
    $j('.filter-refill-orders-form').toggle();
    return false;
});

$j(document).on('click', '.kando-show-cancel-order-filter', function () {
    $j('.filter-cancel-orders-form').toggle();
    return false;
});