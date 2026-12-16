/*!
 * Kandopanel JS module: tickets
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    SamyarAjaxNewTicketReply();
    SamyarAjaxDeleteTicket();
    SamyarAjaxCloseTicket();
    SamyarAjaxEditTicket();
    SamyarAjaxNewTicket();
    kandoChangeTicketStatus();
    SamyarAjaxSearchTickets();
});

function kandoInitTicketDropzone(inputSelector) {
    var $input = $j(inputSelector);
    var $zone = $input.next('.kp-dropzone');
    if (!$input.length || !$zone.length) {
        return;
    }
    var input = $input[0];
    var $thumb = $zone.find('.kp-dropzone-thumb');
    var $name = $zone.find('.kp-dropzone-name');
    var $size = $zone.find('.kp-dropzone-size');
    var $error = $zone.find('.kp-dropzone-error');
    var allowed = ['image/gif', 'image/jpeg', 'image/png'];
    var previewUrl = null;

    function formatSize(bytes) {
        if (bytes < 1024) { return bytes + ' B'; }
        if (bytes < 1048576) { return (bytes / 1024).toFixed(1) + ' KB'; }
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function render() {
        var file = input.files && input.files[0];
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        $error.text('');
        if (!file) {
            $zone.removeClass('has-file');
            $thumb.empty();
            return;
        }
        previewUrl = URL.createObjectURL(file);
        $thumb.empty().append($j('<img>').attr('src', previewUrl));
        $name.text(file.name);
        $size.text(formatSize(file.size));
        $zone.addClass('has-file');
    }

    $input.on('change', render);

    $zone.on('click', function (e) {
        if ($j(e.target).closest('.kp-dropzone-remove').length) {
            return;
        }
        input.click();
    });

    $zone.on('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            input.click();
        }
    });

    $zone.find('.kp-dropzone-remove').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        input.value = '';
        render();
    });

    $zone.on('dragenter dragover', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $zone.addClass('is-dragover');
    });

    $zone.on('dragleave dragend drop', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $zone.removeClass('is-dragover');
    });

    $zone.on('drop', function (e) {
        var files = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files;
        if (!files || !files.length) {
            return;
        }
        var file = files[0];
        if (allowed.indexOf(file.type) === -1) {
            $error.text($zone.attr('data-error'));
            return;
        }
        try {
            var dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
        } catch (err) {
            return;
        }
        render();
    });
}


//add by morteza
function SamyarAjaxNewTicket() {
    if ($j('.new-ticket-form').length === 0) {
        return; // اگر فرم تیکت در صفحه نیست، از تابع خارج شو و ارور نده
    }

    kandoInitTicketDropzone('#new-ticket-form-file');
    var post_id = $j('.product.type-product').length ? $j('.product.type-product').attr('id').replace('product-', '') : '',
        user_id = $j('.new-ticket-form').attr('data-user-id');
    $j('.new-ticket-form').submit(function () {
        var $this = $j(this),
            text = $this.find('.new-ticket-form-text').val().trim(), // حذف فاصله‌های اضافی
            title = $this.find('.new-ticket-form-title').val().trim(),
            order = $this.find('.new-ticket-form-order-id').val(),
            errors = $this.find('.new-ticket-form-errors'),
            sms = $j('#new-ticket-noti').is(':checked'),
            speed = errors.is(':empty') ? 0 : 400,
            $btn = $j(this).find('.new-ticket-form-submit'),
            formData = new FormData(this);

        if ($btn.hasClass('is-loading')) {
            return; // اگر ID خالی است یا در حال جستجو است، خارج شو
        }


        if ($j('.new-ticket-form-user-id').length > 0) {
            var user_data = $j('.new-ticket-form-user-id').select2('data');
            var user_id = user_data[0]['id'];
            formData.append('user_id', user_id);
        }


        if ($j('#ticket-single-form-file').length > 0) {
            var fileInput = $j('#ticket-single-form-file').prop('files')[0];
            if (fileInput) {
                formData.append('file', fileInput);
            }
        }

        // formData.append('file', $j('#new-ticket-form-file').prop('files')[0]);
        formData.append('user_id', user_id);
        formData.append('action', 'samyar_ajax_new_ticket');
        formData.append('title', title);
        formData.append('text', text);
        formData.append('sms', sms);
        formData.append('order', order);
        formData.append('post_id', post_id);
        formData.append('nonce', kando_data.nonce);


        if (!$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                contentType: false,
                cache: false,
                processData: false,
                data: formData,
                success: function (response) {
                    if (response.success) {
                        setTimeout(function () {
                            Swal.fire({
                                icon: 'success',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            window.location.href = response.data.url;
                        }, 200);

                    } else {
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }
                    /*
                    response = $j(response);
                    if (response.is('.new-ticket-form-errors-inner')) {
                        errors.slideUp(speed, 'easeInOutCubic', function () {
                            $j(this).empty().append(response).slideDown(500, 'easeInOutCubic');
                        });
                    } else {
                        errors.slideUp(speed, 'easeInOutCubic', function () {
                            window.location.href = response.text();
                        });

                    }
                    */
                    // $this.removeClass('is-loading');
                    // $this.find('.new-ticket-form-loading').fadeOut(200);
                },
                error: function () {
                    // $this.removeClass('is-loading');
                    // $this.find('.new-ticket-form-loading').fadeOut(200);
                },
                complete: function() {
                    // همیشه حالت لودینگ را در انتها حذف کن
                    $btn.removeClass('is-loading');
                }
            });

        }

        return false;
    });
}

function kandoChangeTicketStatus() {
    $j('select[name=ticket-status]').on('change', function () {
        var ticket_id = $j('.ticket-single-form').attr('data-ticket-id');
        var status = this.value;
        var form = $j('.show-ticket-form');
        if (!form.hasClass('is-loading')) {
            form.addClass('is-loading');
            form.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {id: ticket_id, status: status, action: 'kando_change_ticket_status'},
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
                            // window.location.reload();
                        }, 200);

                    }
                    form.find('.samyar-form-loading').fadeOut(200);
                    form.removeClass('is-loading');
                },
                error: function () {
                    form.find('.samyar-form-loading').fadeOut(200);
                    form.removeClass('is-loading');
                }
            });
        }
    });
}

function SamyarAjaxNewTicketReply() {
    kandoInitTicketDropzone('#ticket-single-form-file');

    var ticket_id = $j('.ticket-single-form').attr('data-ticket-id'),
        user_id = $j('.ticket-single-form').attr('data-user-id');
    $j('.ticket-single-form').submit(function () {
        var $this = $j(this),
            text = $this.find('.ticket-single-form-text').val(),
            errors = $this.find('.ticket-single-form-errors'),
            speed = errors.is(':empty') ? 0 : 400;
        var formData = new FormData(this);

        if ($j('#ticket-single-form-file').length > 0) {
            var fileInput = $j('#ticket-single-form-file').prop('files')[0];
            if (fileInput) {
                formData.append('file', fileInput);
            }
        }


        // formData.append('file', $j('#ticket-single-form-file').prop('files')[0]);
        formData.append('user_id', user_id);
        formData.append('ticket_id', ticket_id);
        formData.append('action', 'samyar_ajax_ticket_reply');
        formData.append('nonce', kando_data.nonce);
        formData.append('text', text);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.ticket-single-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                contentType: false,
                cache: false,
                processData: false,
                data: formData,
                success: function (response) {
                    if (response.success) {
                        setTimeout(function () {
                            Swal.fire({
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
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    }

                    /*
                    response = $j(response);
                    if (response.length && response.html() != '') {
                        errors.slideUp(speed, 'easeInOutCubic', function () {
                            $j(this).empty().append(response).slideDown(500, 'easeInOutCubic');
                        });
                    } else {
                        errors.slideUp(speed, 'easeInOutCubic', function () {
                            $j(this).empty();
                        });

                    }
                     */
                    $this.removeClass('is-loading');
                    $this.find('.ticket-single-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.ticket-single-form-loading').fadeOut(200);
                }
            });

        }

        return false;
    });
}

function SamyarAjaxDeleteTicket() {
    var ticket_id = $j('.ticket-single-form').attr('data-ticket-id'),
        user_id = $j('.ticket-single-form').attr('data-user-id');
    $j(document).on('click', '.ticket-delete-button', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            // text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            // let provider_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: ticket_id, action: 'samyar_ticket_delete', 'nonce': kando_data.nonce},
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
                                icon: 'success',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            window.location.replace(response.data.redirect);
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

function SamyarAjaxCloseTicket() {
    var ticket_id = $j('.ticket-single-form').attr('data-ticket-id'),
        user_id = $j('.ticket-single-form').attr('data-user-id');
    $j(document).on('click', '.ticket-close-button', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure_want_to_close,
            // text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_close,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            // let provider_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: ticket_id, action: 'samyar_ticket_close', 'nonce': kando_data.nonce},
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
                                icon: 'success',
                                html: response.data.message,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            location.reload();
                            // window.location.replace(response.data.redirect);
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

function SamyarAjaxEditTicket() {
    // $j('a.forget-password').click(function () {
    $j(document).on('click', 'a.edit-message', function () {
        if (!$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var message_id = $this.attr('data-id');
            $this.addClass('is-loading');

            $j('.message-' + message_id + ' .ticket-single-text-holder p').hide();
            $j('.message-' + message_id + ' .ticket-single-text-holder textarea').slideDown(400, 'easeInOutCubic');


            $this.removeClass('is-loading').hide();
            $j('.message-' + message_id + ' .ticket-single-text-holder .cancel-update').slideDown(400, 'easeInOutCubic');
            $j('.message-' + message_id + ' .ticket-single-text-holder .update-message').slideDown(400, 'easeInOutCubic');
            // $this.hide()

        }
        return false;
    });

    $j(document).on('click', 'a.cancel-update', function () {
        if (!$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            var message_id = $this.attr('data-id');
            $this.addClass('is-loading');

            $j('.message-' + message_id + ' .ticket-single-text-holder p').slideDown(400, 'easeInOutCubic');
            $j('.message-' + message_id + ' .ticket-single-text-holder textarea').slideUp(400, 'easeInOutCubic');


            $j('.message-' + message_id + ' .ticket-single-text-holder .cancel-update').slideUp(400, 'easeInOutCubic');
            $j('.message-' + message_id + ' .ticket-single-text-holder .update-message').slideUp(400, 'easeInOutCubic');
            $j('.message-' + message_id + ' .ticket-single-text-holder .edit-message').slideDown(400, 'easeInOutCubic');

            $this.removeClass('is-loading').hide();

        }
        return false;
    });

    $j(document).on('click', 'a.update-message', function () {
        if (!$j(this).hasClass('is-loading')) {

            var $this = $j(this);
            var message_id = $this.attr('data-id');
            var message = $j('.message-' + message_id + ' .ticket-single-text-holder textarea').val();
            $this.addClass('is-loading');

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_update_message',
                    message: message,
                    id: message_id,
                    nonce: kando_data.nonce
                },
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
                            icon: 'success',
                            html: response.data.message,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                        $j('.message-' + message_id + ' .ticket-single-text-holder p').html(response.data.text);
                        $j('.message-' + message_id + ' .ticket-single-text-holder p').slideDown(400, 'easeInOutCubic');
                        $j('.message-' + message_id + ' .ticket-single-text-holder textarea').slideUp(400, 'easeInOutCubic');

                        $j('.message-' + message_id + ' .ticket-single-text-holder .cancel-update').slideUp(400, 'easeInOutCubic');
                        $j('.message-' + message_id + ' .ticket-single-text-holder .update-message').slideUp(400, 'easeInOutCubic');
                        $j('.message-' + message_id + ' .ticket-single-text-holder .edit-message').slideDown(400, 'easeInOutCubic');
                        // location.reload();
                        // window.location.replace(response.data.redirect);
                    }
                    $this.removeClass('is-loading');
                },
                error: function () {
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        html: response.data,
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    });
                    $this.removeClass('is-loading');
                }
            });
        }
        return false;
    });


    $j(document).on('click', '.delete-message', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            text: kando_data.langs.message_deleted,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let message_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {
                        action: 'samyar_delete_message',
                        id: message_id,
                        nonce: kando_data.nonce
                    },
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
                            $j('.message-' + message_id).slideUp(1000, function () {
                                $j(this).remove();
                            });
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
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
        return false;
    })


    $j(document).on('click', '.approve-cart-to-cart', function () {
        let amount = $j(this).data('amount');
        // amount = kando_number_format(amount);
        Swal.fire({
            title: kando_data.langs._are_you_sure,
            // text: "حساب کاربر به مبلغ " + amount + " " + kando_base_rate_text(kando_data.base_rate) + " شارژ خواهد شد",
            text: kando_data.langs.charge_user_message.replace('{amount}', kando_number_format(amount)).replace('{base_rate}', ""),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_charge,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let payment_id = $j(this).data('payment');
            let uid = $j(this).data('uid');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {
                        action: 'samyar_approve_cart_to_cart',
                        payment_id: payment_id,
                        uid: uid
                    },
                    success: function (response) {
                        if (response.success) {
                            Swal.fire({
                                // title: kando_data.langs.an_error,
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })
                            window.location.reload();
                        } else {
                            Swal.fire({
                                title: kando_data.langs.an_error,
                                icon: 'error',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            })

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
        return false;
    })
}

function SamyarAjaxSearchTickets() {
    $j('.filter-tickets-form').submit(function () {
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
                        // فقط آخرین باکس تیکت‌ها (لیست اصلی) را هدف قرار می‌دهد
                        $j('.dashboard-tickets-box').last().html(response);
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
$j(document).on('click', '.kando-show-tickets-filter', function () {
    $j('.filter-tickets-form').toggle();
    return false;
});