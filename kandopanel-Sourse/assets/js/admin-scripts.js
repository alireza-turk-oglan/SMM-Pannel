jQuery(document).ready(function ($) {

    function kando_base_rate_text($base_rate) {
        switch ($base_rate) {
            case "IRT":
                return kando_data.langs.currency_toman;
                break;
            case "USD":
                return kando_data.langs.currency_dollar;
                break;
            case "AFN":
                return kando_data.langs.currency_afghani;
                break;
            default:
                return "";
                break;
        }
    }

    if ($('.samyar-settings-area').length) {

        var currentHash = window.location.hash,
            thisToggle,
            $toggle;


        if (currentHash) {
            currentHash = currentHash.split('#');
            currentHash = currentHash[1];
        } else {
            currentHash = false;
        }

        // هشش از دست کاربر می‌آید؛ اگر کاراکتر غیرمجاز داشت نادیده گرفته می‌شود
        // تا انتخاب‌گر jQuery خطا نیندازد (خطا یعنی کل صفحه تنظیمات از کار می‌افتد).
        if (currentHash && !/^[a-z0-9_-]+$/i.test(currentHash)) {
            currentHash = false;
        }

        if (!currentHash) {
            thisToggle = $('.uk-list-divider li.samyar-menu-item a.samyar-active');
        } else {
            thisToggle = $('.uk-list-divider li.samyar-menu-item a[data-toggle="' + currentHash + '"]');
        }

        // نه نشانِ HTML فعال بود و نه هش درست: اولین بخشِ منو پیش‌فرض است.
        // قاعدهٔ پیشین (li.samyar-menu-item:nth-child(2)) با افزودن کادر جست‌وجو و
        // عنوانِ گروه‌ها به منو دیگر هیچی را انتخاب نمی‌کرد و صفحهٔ تنظیمات خالی باز می‌شد.
        if (!thisToggle.length) {
            thisToggle = $('.uk-list-divider li.samyar-menu-item a[data-toggle]').first();
        }

        $toggle = thisToggle.data('toggle');

        $('li.samyar-menu-item a').removeClass('samyar-active');
        $('.samyar-settings-area').removeClass('samyar-active');


        thisToggle.addClass('samyar-active');
        $('.samyar-settings-' + $toggle).addClass('samyar-active');

        var menuItem = $('.samyar-menu-item a');
        menuItem.click(function (e) {
            e.preventDefault();
            var $this = $(this);
            var $toggle = $this.data('toggle');

            window.location.hash = $toggle;

            $('.samyar-menu-item a').removeClass('samyar-active');
            $this.addClass('samyar-active');

            $('.samyar-settings-area').removeClass('samyar-active');
            $('.samyar-settings-' + $toggle).addClass('samyar-active');
        });

        /*
        $('body').on('click', 'a.toggle-panel-link', function (e) {

            e.preventDefault();
            var thisToggle = $(this),
                thisPanelTitle = thisToggle.html(),
                thisPanelName = thisToggle.data('panel');

            window.location.hash = thisPanelName;

            $('.ticketa-page-panel > article > h3 > span.panel-title').html(thisPanelTitle);

            $('a.toggle-panel-link').removeClass('current');
            thisToggle.addClass('current');
            $('.panel-hidden').hide();
            $('.panel-hidden[data-panel="' + thisPanelName + '"]').show();

        });
*/
    }

    /*
    var menuItem = $('.samyar-menu-item a');
    menuItem.click(function (e) {
        e.preventDefault();
        var $this = $(this);
        var $toggle = $this.data('toggle');
        $('.samyar-menu-item a').removeClass('samyar-active');
        $this.addClass('samyar-active');
        $('.samyar-settings-area').removeClass('samyar-active');
        $('.samyar-settings-' + $toggle).addClass('samyar-active');
    });
*/
    $(".samyar-confirm").click(function () {
        var $this = $(this);
        var $toggle = $this.data('toggle');
        if (this.checked) {
            $('#samyar-' + $toggle).slideDown();
        } else {
            $('#samyar-' + $toggle).slideUp();
        }
    });
    $(".samyar-confirm").each(function () {
        var $this = $(this);
        if ($this.is(':checked')) {
            var $toggle = $this.data('toggle');
            $('#samyar-' + $toggle).show();
        }
    });

    $("select.samyar-confirm").change(function () {
        var $this = $(this);
        var $name = $this.attr('name');
        if ($this.val()) {
            $('#samyar-' + $name).slideDown();
        } else {
            $('#samyar-' + $name).slideUp();
        }
    });
    $("select.samyar-confirm").each(function () {
        var $this = $(this);
        if ($this.val()) {
            var $name = $this.attr('name');
            $('#samyar-' + $name).show();
        }
    });

    $('.samyar-clipboard').click(function () {
        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val($(this).text()).select();
        document.execCommand("copy");
        $temp.remove();
    });

    $(document).on('click', '.samyar-upload-file', function (e) {
        e.preventDefault();
        var $this = $(this);
        var image = wp.media({
            multiple: false,
        }).open().on('select', function (e) {

            var uploadedImage = image.state().get('selection').first();
            var imageID = uploadedImage.toJSON().id;
            var imageURL = uploadedImage.toJSON().url;
            $this.val(imageURL);
            $this.siblings('.samyar-url').attr('href', imageURL);
            $this.prev('input[type="hidden"]').val(imageID);
        });
    });

    $(document).on('click', '.samyar-upload-file-btn', function (e) {
        e.preventDefault();
        var $this = $("#samyar-popup-file");
        var image = wp.media({
            multiple: false,
        }).open().on('select', function (e) {

            var uploadedImage = image.state().get('selection').first();
            var imageID = uploadedImage.toJSON().id;
            var imageURL = uploadedImage.toJSON().url;
            $this.val(imageURL);
            $this.siblings('.samyar-url').attr('href', imageURL);
            $this.prev('input[type="hidden"]').val(imageID);
        });
    });

    $(document).on('click', '.samyar-remove', function (e) {
        e.preventDefault();
        var $this = $(this);
        var $toggle = $this.data('toggle');
        $('input[name="' + $toggle + '"], #samyar-' + $toggle).val('');
    });

    var nonce = $('meta[name="samyar-nonce"]').attr('content');

    $('#samyar-settings-form').submit(function (e) {
        e.preventDefault();
        var $this = $(this);
        if (window.tinyMCE && typeof window.tinyMCE.triggerSave === 'function') {
            window.tinyMCE.triggerSave();
        }
        var button = $this.find('.uk-button');
        var loader = button.find('.loader');
        button.prop('disabled', true);
        loader.show();

        $.ajax({
            url: ajaxurl,
            type: 'post',
            dataType: 'json',
            timeout: 20000,
            data: {
                action: 'samyar_update_settings',
                nonce: nonce,
                formData: $this.serialize()
            },
            success: function (response) {
                if (response.success === true) {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                } else {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                }
            },
            error: function (xhr) {
                var msg = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
                    || (window.kpSettingsUi && window.kpSettingsUi.saveError) || '';
                UIkit.notification({
                    message: msg,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
            },
            complete: function (data) {
                button.prop('disabled', false);
                loader.hide();
            }
        });
    });


    $(document).on('click', '.samyar-select-uploader', function (e) {
        e.preventDefault();
        var $this = $(this);
        var $target = $this.data('target');
        var targetType = $this.data('target-type');
        var image = wp.media({multiple: false,}).open().on('select', function (e) {
            var uploadedImage = image.state().get('selection').first();
            var imageID = uploadedImage.toJSON().id;
            var imageURL = uploadedImage.toJSON().url;
            switch (true) {
                case targetType === 'image' :
                    $('#' + $target).attr('src', imageURL);
                    $('#' + $target + '_input').val(imageID);
                    break;
                case targetType === 'widget' :
                    $('#' + $target).attr('src', imageURL);
                    $('#' + $target + '_input').val(imageID).trigger('change');
                    break;
            }
        });
    });

    $(document).on('click', '.samyar-remove-uploader', function (e) {
        e.preventDefault();
        var $this = $(this);
        var target = $this.data('target');
        $('#' + target).attr('src', '');
        $('#' + target + '_input').attr('value', '').trigger('change');
    });


    if ($('.color-field').length) {
        $('.color-field').wpColorPicker();
    }


    $('#samyar-mce-add-shortcode-form').submit(function (e) {
        e.preventDefault();
        var $this = $(this);
        // tinyMCE.triggerSave();
        var button = $this.find('.uk-button');
        var loader = button.find('.loader');
        button.prop('disabled', true);
        loader.show();

        $.ajax({
            url: ajaxurl,
            type: 'post',
            dataType: 'json',
            timeout: 20000,
            data: {
                action: 'samyar_mce_add_shortcode',
                nonce: nonce,
                formData: $this.serialize()
            },
            success: function (response) {
                if (response.result === true) {
                    tinymce.activeEditor.execCommand('mceInsertContent', false, response.shortcode);
                    UIkit.modal("#samyar-add-shortcode-modal").hide();
                    // UIkit.notification({
                    //     message: "با موفقیت ذخیره شد",
                    //     status: 'success',
                    //     pos: 'bottom-center',
                    //     timeout: 5000
                    // });
                }
            },
            error: function () {
                UIkit.notification({
                    message: kando_data.langs.an_error_occurred,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
            },
            complete: function (data) {
                button.prop('disabled', false);
                loader.hide();
            }
        });
    });


// همگام‌سازی کاربران
    $(document).on("click", "#smartpanel-sync-users", function () {
        var $this = $(this);
        var loader = $(this).find(".loader");
        loader.show();
        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'samyar_sp_sync_users',
                nonce: $('meta[name="samyar-nonce"]').attr('content'),
            },
            beforeSend: function () {
                $('#user_sync_stat').hide().html('');
                $('#user_sync_errors').hide().html('');
            },
            success: function (response) {
                if (response.success) {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });

                    var stats = response.data.stats;
                    var statHtml = `
                    <div style="font-size:14px; line-height: 2;">
                        <strong>گزارش دقیق همگام‌سازی کاربران:</strong><br>
                        <span style="display:inline-block; width:220px;">🔹 کل دریافتی از اسمارت‌پنل:</span> <b>${stats.total_received}</b> نفر<br>
                        <span style="display:inline-block; width:220px;">✅ کاربران جدید ثبت شده:</span> <b style="color:green;">${stats.successfully_added}</b> نفر<br>
                        <span style="display:inline-block; width:220px;">✅ کاربران موجود آپدیت شده:</span> <b style="color:green;">${stats.successfully_updated}</b> نفر<br>
                        <span style="display:inline-block; width:220px;">⚠️ رکوردهای تکراری ترکیب شده:</span> <b style="color:orange;">${stats.duplicates_skipped}</b> مورد<br>
                        <span style="display:inline-block; width:220px;">❌ ایمیل‌های نامعتبر / خالی:</span> <b style="color:red;">${stats.invalid_emails}</b> مورد<br>
                        <span style="display:inline-block; width:220px;">❌ خطای ثبت در وردپرس:</span> <b style="color:red;">${stats.failed_to_add}</b> مورد<br>
                    </div>
                `;
                    $('#user_sync_stat').html(statHtml).show();

                    if (response.data.errors_html && response.data.errors_html !== '') {
                        $('#user_sync_errors').html('<strong>جزئیات موارد نامعتبر و خطاها:</strong><br><div style="max-height: 200px; overflow-y: auto; margin-top:10px;">' + response.data.errors_html + '</div>').show();
                    }
                } else {
                    UIkit.notification({
                        message: response.data.message || 'خطای ناشناخته',
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                }
                loader.hide();
            },
            error: function () {
                UIkit.notification({
                    message: 'خطا در ارتباط با سرور',
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
                loader.hide();
            }
        });
    });

// همگام‌سازی سرویس‌ها
    $(document).on("click", "#smartpanel-sync-services", function () {
        var $this = $(this);
        var loader = $(this).find(".loader");
        loader.show();
        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'samyar_sp_sync_services',
                nonce: $('meta[name="samyar-nonce"]').attr('content'),
            },
            beforeSend: function () {
                $('#user_sync_stat').hide().html('');
                $('#user_sync_errors').hide().html('');
            },
            success: function (response) {
                if (response.success) {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });

                    var statHtml = `
                    <div style="font-size:14px; line-height: 2;">
                        <strong>گزارش همگام‌سازی سرویس‌ها:</strong><br>
                        ✅ ارائه‌دهندگان (Providers) جدید: <b>${response.data.count_api_provider}</b><br>
                        ✅ دسته‌بندی‌های جدید: <b>${response.data.count_category}</b><br>
                        ✅ سرویس‌های جدید: <b>${response.data.count_services}</b><br>
                        ✅ سرویس‌های آپدیت شده: <b>${response.data.count_updated || 0}</b>
                    </div>
                `;
                    $('#user_sync_stat').html(statHtml).show();
                } else {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                }
                loader.hide();
            },
            error: function () {
                UIkit.notification({
                    message: 'خطا در ارتباط با سرور',
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
                loader.hide();
            }
        });
    });


    $(document).on("click", "#kando-set-start-order-id", function () {
        var $this = $(this);
        // var loader = $(this).find(".loader");
        var start = $('#samyar-start-order-id').val();
        var nonce = $('meta[name="samyar-nonce"]').attr('content');
        // loader.show();
        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'kando_set_start_order_id',
                start: start,
                nonce: nonce
            },
            beforeSend: function () {
                $this.attr('disabled', 'disabled');
            },
            success: function (response) {
                if (response.success) {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });

                } else {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                }
                $this.removeAttr('disabled');
            },
            error: function () {
                UIkit.notification({
                    message: response.message,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
                $this.removeAttr('disabled');
            }
        });
        return false;
    });


    $(document).on("click", "#kando-genrate-cronjob-link", function () {
        var $this = $(this);
        // var loader = $(this).find(".loader");
        // var start = $('#samyar-start-order-id').val();
        // loader.show();
        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'kando_genrate_cronjob_key',
            },
            beforeSend: function () {
                $this.attr('disabled', 'disabled');
            },
            success: function (response) {
                if (response.success) {

                    $('#kando-order-cronjob').val(response.data.order_link);
                    $('#kando-order-cronjob').parent().find('a').attr('href', response.data.order_link);


                    $('#kando-status-cronjob').val(response.data.status_link);
                    $('#kando-status-cronjob').parent().find('a').attr('href', response.data.status_link);

                    $('#kando-multi-status-cronjob').val(response.data.multi_status_link);
                    $('#kando-multi-status-cronjob').parent().find('a').attr('href', response.data.multi_status_link);


                    $('#kando-autosync-cronjob').val(response.data.update_link);
                    $('#kando-autosync-cronjob').parent().find('a').attr('href', response.data.update_link);

                    $('#kando-refill-order-cronjob').val(response.data.refill_order_link);
                    $('#kando-refill-order-cronjob').parent().find('a').attr('href', response.data.refill_order_link);

                    $('#kando-refill-status-cronjob').val(response.data.refill_update_link);
                    $('#kando-refill-status-cronjob').parent().find('a').attr('href', response.data.refill_update_link);

                    $('#kando-dripfeed-cronjob').val(response.data.dripfeed_link);
                    $('#kando-dripfeed-cronjob').parent().find('a').attr('href', response.data.dripfeed_link);

                    $('#kando-subscriptions-cronjob').val(response.data.subscriptions_link);
                    $('#kando-subscriptions-cronjob').parent().find('a').attr('href', response.data.subscriptions_link);

                    $('#kando-cancel-cronjob').val(response.data.cancel_link);
                    $('#kando-cancel-cronjob').parent().find('a').attr('href', response.data.cancel_link);


                    $('#kando-webhook-sender-cronjob').val(response.data.webhook_sender_link);
                    $('#kando-webhook-sender-cronjob').parent().find('a').attr('href', response.data.webhook_sender_link);

                    $('.cronjob-link').show();

                    UIkit.notification({
                        message: response.data.message,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });

                } else {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                }
                $this.removeAttr('disabled');
            },
            error: function () {
                UIkit.notification({
                    message: response.message,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
                $this.removeAttr('disabled');
            }
        });
        return false;
    });

    //کپی پیوند
    $(document).on("click", "button.kando-remove-data", function () {
        var $this = $(this);

        var type = $this.data('type');

        UIkit.modal.confirm(kando_data.langs.confirm_deletion_message, {
            labels: {
                ok: kando_data.langs.confirm_deletion_ok_button,
                cancel: kando_data.langs.cancel
            }
        }).then(function () {
            $.ajax({
                url: ajaxurl,
                type: 'post',
                data: {
                    action: 'kando_remove_data',
                    type: type,
                },
                beforeSend: function () {
                    $this.attr('disabled', 'disabled');
                },
                success: function (response) {
                    if (response.success) {
                        UIkit.notification({
                            message: response.data,
                            status: 'success',
                            pos: 'bottom-center',
                            timeout: 5000
                        });

                    } else {
                        UIkit.notification({
                            message: response.data,
                            status: 'danger',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                    }
                    $this.removeAttr('disabled');
                },
                error: function () {
                    UIkit.notification({
                        message: response.data,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                    $this.removeAttr('disabled');
                }
            });
        }, function () {
            return false;
        });

        return false;
    });

    $(document).on("click", "button.kando-remove-minor-data", function () {
        var $this = $(this);

        var type = $this.data('type');
        var remains = $('#samyar-' + type + '-remains-day').val();

        if (remains === "") {
            UIkit.notification({
                message: kando_data.langs.please_enter_remaining_days,
                status: 'danger',
                pos: 'bottom-center',
                timeout: 5000
            });
            return false;
        }

        const message = kando_data.langs.confirm_delete_recent_data.replace('%s', remains);
        UIkit.modal.confirm(message, {
            labels: {
                ok: kando_data.langs.confirm_deletion_ok_button,
                cancel: kando_data.langs.cancel
            }
        }).then(function () {

            $.ajax({
                url: ajaxurl,
                type: 'post',
                data: {
                    action: 'kando_remove_minor_data',
                    type: type,
                    nonce: nonce,
                    remains: remains,
                },
                beforeSend: function () {
                    $this.attr('disabled', 'disabled');
                },
                success: function (response) {
                    if (response.success) {
                        UIkit.notification({
                            message: response.data.message,
                            status: 'success',
                            pos: 'bottom-center',
                            timeout: 5000
                        });

                    } else {
                        UIkit.notification({
                            message: response.data.message,
                            status: 'danger',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                    }
                    $this.removeAttr('disabled');
                },
                error: function () {
                    UIkit.notification({
                        message: response.data.message,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                    $this.removeAttr('disabled');
                }
            });
        }, function () {
            return false;
        });

        return false;
    });

    //کپی پیوند
//کپی پیوند
//کپی پیوند
//کپی پیوند
    $(document).on('click', '.CopyToClipBoard', function (event) {
        event.preventDefault();

        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val($(this).attr('href')).select();
        document.execCommand("copy");
        $temp.remove();

        // حذف کلاس از تمام inputها
        $('.samyar-upload-file-wrapper input').removeClass('copied-permanent');

        // اضافه کردن کلاس فقط به input فعلی
        var $input = $(this).closest('.samyar-upload-file-wrapper').find('input');
        $input.addClass('copied-permanent');

        UIkit.notification({
            message: kando_data.langs.link_copied_successfully,
            status: 'success',
            pos: 'bottom-center',
            timeout: 5000
        });
    });

    $('.samyar-sortable').sortable();

    $(document).on('click', '.samyar-actions .remove', function () {
        $(this).parentsUntil('.samyar-itemm').remove();
    });


    /*
        $("select.base_rate").change(function () {
            var $this = $(this);
            var $name = $this.val();
            console.log($name);
            switch ($name) {
                case'IRT':
                    $('.irt-rate').slideDown();
                    $('.afn-rate').slideUp();
                    $('.usd-rate').slideUp();
                    break;
                case'USD':
                    $('.irt-rate').slideDown();
                    $('.usd-rate').slideDown();
                    $('.afn-rate').slideUp();
                    break;
                case'AFN':
                    $('.irt-rate').slideUp();
                    $('.usd-rate').slideUp();
                    $('.afn-rate').slideDown();
                    break;
            }
        });
    */

    $('.post-type-kando_coupon').find('input#title').after(
        '<a href="#" class="button generate-coupon-code">' + kando_data.langs.generate_coupon_code_button + '</a>'
    );

    $(document).on('click', '.post-type-kando_coupon .button.generate-coupon-code', function (e) {
        e.preventDefault();
        var characters = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";
        var $coupon_code_field = $('#title'),
            $coupon_code_label = $('#title-prompt-text'),
            $result = '';
        for (var i = 0; i < 8; i++) {
            $result += characters.charAt(
                Math.floor(Math.random() * characters.length)
            );
        }
        $coupon_code_field.trigger('focus').val($result);
        $coupon_code_label.addClass('screen-reader-text');
    });

    // $(document).on('click', '#kando-show-user-price', function (e) {
    //     e.preventDefault();
    //     UIkit.modal("#kando-user-price-modal").show();
    // });


    //کپی پیوند
    $(document).on("click", ".kando-show-info", function () {
        var $this = $(this);

        var type = $this.data('type');
        var user = $this.data('user');


        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'kando-show-' + type,
                user_id: user,
            },
            beforeSend: function () {
                $('#kando-user-price-modal .uk-modal-header').remove()
                $('#kando-user-price-modal .uk-modal-body').remove()
            },
            success: function (response) {
                $(response).insertAfter("#kando-user-price-modal button");
                UIkit.modal("#kando-user-price-modal").show();
                $(".kando-select2").select2({
                    width: '100%'
                });

                $(".kando-select2").on("change", function (e) {

                    if (type == "show-user-price") {//اگر برای نرخ دلخواه بود

                        // var data = $(".kando-select2").find(':selected').data('custom-attribute');
                        var select2Data = $(this).select2("data");
                        var selectedOption = select2Data.length > 0 && select2Data[0].element ? $(select2Data[0].element) : null;

                        // var selectedOption = $($(this).select2("data").element[0]);
                        var current_price = selectedOption.data("current-price");
                        current_price = Intl.NumberFormat('en-US', {}).format(current_price);

                        var user_price = selectedOption.data("user-price");
                        user_price = Intl.NumberFormat('en-US', {}).format(user_price);


                        var price_currency = selectedOption.data("price-currency");

                        var service_id = selectedOption.val();
                        var service_name = selectedOption.text();

                        const user_price_html = () => `
    <tr class="service-${service_id}">
        <td title="${kando_data.langs.id_title}">${service_id}</td>
        <td title="${kando_data.langs.title_title}">${service_name}</td>
        <td title="${kando_data.langs.current_price_title}">${current_price} ${price_currency}</td>
        <td title="${kando_data.langs.price_type_title}">
            <label>
                <select name="price_type[${service_id}]">
                    <option value="fixed">${kando_data.langs.fixed_option}</option>
                    <option value="discount">${kando_data.langs.discount_option}</option>
                    <option value="add">${kando_data.langs.add_option}</option>
                </select>
            </label>
        </td>
        <td title="${kando_data.langs.user_discount_title}">
            <div class="uk-inline uk-hidden">
                <span class="uk-form-icon uk-form-icon-flip">%</span>
                <input style="border-radius: 5px !important;" dir="ltr"
                       class="uk-input uk-form-width-small"
                       name="user-discount[${service_id}]"
                       type="text"
                       placeholder="${kando_data.langs.user_discount_title}"
                       value="${user_price}">
            </div>
                        <div class="uk-inline">
                <span class="uk-form-icon uk-form-icon-flip">${kando_data.site_currency}</span>
                <input style="border-radius: 5px !important;" dir="ltr"
                       class="uk-input uk-form-width-small"
                       name="user-service-price[${service_id}]"
                       type="text"
                       placeholder="${kando_data.langs.user_service_price}"
                       value="${user_price}">
            </div>
        </td>

        <td title="${kando_data.langs.delete_title}">
            <button class="uk-button uk-button-default user-price-delete"
                    data-service="${service_id}"
                    style="padding: 8px 8px 0px 8px;line-height: 28px;">
                <span uk-icon="trash"></span>
            </button>
        </td>
    </tr>
`;
                        if ($('#kando-user-price-modal .uk-modal-body table.user-price').find('tr.service-' + service_id).length === 0) {//بهش گفتم که اگر در جدول پیدا نشد اضافه کن

                            $('#kando-user-price-modal .uk-modal-body table.user-price tbody ').append([
                                {url: '/foo', img: 'foo.png', title: 'Foo item'},
                            ].map(user_price_html).join(''));

                        } else {
                            UIkit.notification({
                                message: kando_data.langs.service_already_added_message,
                                status: 'warning',
                                pos: 'bottom-center',
                                timeout: 5000
                            });

                        }

                    } else {//اگر برای غیر فعالسازی سرویس برای کاربر خاص بود

                        // var data = $(".kando-select2").find(':selected').data('custom-attribute');
                        var select2Data = $(this).select2("data");
                        var selectedOption = select2Data.length > 0 && select2Data[0].element ? $(select2Data[0].element) : null;


                        // var selectedOption = $($(this).select2("data").element[0]);

                        var service_id = selectedOption.val();
                        var service_name = selectedOption.text();

                        const user_price_html = ({
                                                     url,
                                                     img,
                                                     title
                                                 }) => `<tr class="service-${service_id}">
    <td title="${kando_data.langs.id_title}">${service_id}</td>
    <td title="${kando_data.langs.title_title}">${service_name}</td>
    <td title="${kando_data.langs.delete_title}">
        <button class="uk-button uk-button-default user-disable-service-delete" 
                data-service="${service_id}" 
                style="padding: 8px 8px 0px 8px;line-height: 28px;">
            <span uk-icon="trash"></span>
        </button>
    </td>
    <input type="hidden" name="disable-services[${service_id}]">
</tr>`;

                        if ($('#kando-user-price-modal .uk-modal-body table.user-disable-service').find('tr.service-' + service_id).length === 0) {//بهش گفتم که اگر در جدول پیدا نشد اضافه کن

                            $('#kando-user-price-modal .uk-modal-body table.user-disable-service tbody ').append([
                                {url: '/foo', img: 'foo.png', title: 'Foo item'},
                            ].map(user_price_html).join(''));

                        } else {
                            UIkit.notification({
                                message: kando_data.langs.service_already_added_message,
                                status: 'warning',
                                pos: 'bottom-center',
                                timeout: 5000
                            });

                        }
                    }


                });
            },
            error: function () {
            }
        });


        return false;
    });


    //برای حذف فیلد نرخ دلخواه
    $(document).on("click", ".user-price-delete", function () {
        var service_id = $(this).data('service');
        $('#kando-user-price-modal .uk-modal-body table.user-price tr.service-' + service_id).remove();
    });


    //برای حذف فیلد غیرفعالسازی سرویس برای کاربر
    $(document).on("click", ".user-disable-service-delete", function () {
        var service_id = $(this).data('service');
        $('#kando-user-price-modal .uk-modal-body table.user-disable-service tr.service-' + service_id).remove();
    });

    //برای ارسال موارد فرم نرخ دلخواه
    $(document).on("submit", "#kando-user-price-form", function () {
        var $form = $(this);
        var $btn = $(this).find('.kando-save');

        // $this.find('.samyar-form-loading').fadeIn(200);
        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: $form.serialize(),
            beforeSend: function () {
                $btn.attr('disabled', 'disabled');
            },
            success: function (response) {

                //اگر مرحله شروع پرداخت موفقیت آمیز بود به درگاه پرداخت برو
                if (response.success) {
                    setTimeout(function () {
                        UIkit.notification({
                            message: response.data.message,
                            status: 'success',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                    }, 1000);
                } else {
                    setTimeout(function () {
                        UIkit.notification({
                            message: response.data.message,
                            status: 'danger',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                    }, 200);

                }

                $btn.removeAttr('disabled');
            },
            error: function () {
                $btn.removeAttr('disabled');
            }
        });


        return false;
    });

    //برای ارسال موارد فرم غیرفعالسازی سرویس برای کاربر خاص
    $(document).on("submit", "#kando-user-disable-service-form", function () {
        var $form = $(this);
        var $btn = $(this).find('.kando-save');

        // $this.find('.samyar-form-loading').fadeIn(200);
        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: $form.serialize(),
            beforeSend: function () {
                $btn.attr('disabled', 'disabled');
            },
            success: function (response) {

                //اگر مرحله شروع پرداخت موفقیت آمیز بود به درگاه پرداخت برو
                if (response.success) {
                    setTimeout(function () {
                        UIkit.notification({
                            message: response.data.message,
                            status: 'success',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                    }, 1000);
                } else {
                    setTimeout(function () {
                        UIkit.notification({
                            message: response.data.message,
                            status: 'danger',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                    }, 200);

                }

                $btn.removeAttr('disabled');
            },
            error: function () {
                $btn.removeAttr('disabled');
            }
        });


        return false;
    });


    //for sort menu
    // var mySortable = $(".sortable").nestedSortable({
    //     attribute: 'data-item'
    // });


    // آیکون SVG دلخواه برای آیتم‌های منو
    var kandoSvgRow = null;

    function kandoSvgPreview(svg) {
        if (!svg) {
            return '';
        }
        // با <img> نمایش می‌دهیم تا کد وارد‌شده هرگز داخل صفحه‌ی ادمین اجرا نشود
        if (!/xmlns\s*=/i.test(svg)) {
            svg = svg.replace(/<svg\b/i, '<svg xmlns="http://www.w3.org/2000/svg"');
        }
        return '<img alt="" width="20" height="20" src="data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg) + '">';
    }

    function kandoSvgSet(svg) {
        if (!kandoSvgRow) {
            return;
        }
        kandoSvgRow.find('.kando-icon-svg').val(svg);
        kandoSvgRow.find('.img-holder').html(svg ? kandoSvgPreview(svg) : '<span uk-icon="icon: history; ratio: .9"></span>');
        window.kandoSvgDirty = true;
        UIkit.modal('#kando-svg-modal').hide();
    }

    $(document).on('click', '.kando-icon-edit', function () {
        kandoSvgRow = $(this).closest('li');
        $('#kando-svg-input').val(kandoSvgRow.find('.kando-icon-svg').val() || '').trigger('input');
        UIkit.modal('#kando-svg-modal').show();
    });

    $(document).on('input', '#kando-svg-input', function () {
        $('#kando-svg-preview').html(kandoSvgPreview($.trim($(this).val())));
    });

    $(document).on('change', '#kando-svg-file', function () {
        var input = this;
        var file = input.files && input.files[0];
        if (!file) {
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            $('#kando-svg-input').val(ev.target.result).trigger('input');
            input.value = '';
        };
        reader.readAsText(file);
    });

    $(document).on('click', '#kando-svg-apply', function () {
        var svg = $.trim($('#kando-svg-input').val());
        if (svg !== '' && (svg.length > 20000 || !/<svg[\s>]/i.test(svg))) {
            UIkit.notification({
                message: kando_data.langs.an_error_occurred,
                status: 'danger',
                pos: 'bottom-center',
                timeout: 5000
            });
            return;
        }
        kandoSvgSet(svg);
    });

    $(document).on('click', '#kando-svg-reset', function () {
        kandoSvgSet('');
    });

    $(".menu-status [type=checkbox]").on("change", function (e) {
        var $endpoint = $(this).parent().data('endpoint');
        var $status = $(this).is(':checked');

        if ($status == false) {
            $('li.' + $endpoint).addClass('opacity6');
        } else {
            $('li.' + $endpoint).removeClass('opacity6');
        }
    });

    $('#samyar-update-menu-form').submit(function (e) {
        e.preventDefault();
        var $this = $(this);
        // tinyMCE.triggerSave();
        var button = $this.find('.uk-button');
        var loader = button.find('.loader');
        button.prop('disabled', true);
        loader.show();


        var menusData = $this.serialize();

        // var mySortable = new Array();
        // jQuery(".sortable").each(function () {
        //      mySortable = jQuery(this).sortable('toArray', {attribute: "data-item"});
        // });
        //
        // console.log(mySortable);

        var mySortable = $(".sortable").nestedSortable('toArray', {
            attribute: 'data-item'
        });

        // console.log(mySortable);

        menusData = menusData + '&' + $.param({order: mySortable});

        $.ajax({
            url: ajaxurl,
            type: 'post',
            dataType: 'json',
            timeout: 20000,
            data: {
                action: 'samyar_update_menus',
                nonce: nonce,
                formData: menusData
            },
            success: function (response) {
                if (response.success) {
                    UIkit.notification({
                        message: kando_data.langs.successfully_saved,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                    // بعد از تغییر آیکون، صفحه را reload می‌کنیم تا نسخه‌ی پاک‌سازی‌شده‌ی سرور نمایش داده شود
                    if (window.kandoSvgDirty) {
                        setTimeout(function () { location.reload(); }, 800);
                    }
                } else {
                    UIkit.notification({
                        message: kando_data.langs.an_error_occurred,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                }
            },
            error: function () {
                UIkit.notification({
                    message: kando_data.langs.an_error_occurred,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
            },
            complete: function (data) {
                button.prop('disabled', false);
                loader.hide();
            }
        });
    });

    $(document).on("click", ".samyar-reset-default", function () {
        var button = $(this);
        // tinyMCE.triggerSave();
        // var button = $this.find('.uk-button');
        var loader = button.find('.loader');
        button.prop('disabled', true);
        loader.show();

        UIkit.modal.confirm(
            kando_data.langs.reset_confirmation_message, {
                labels: {
                    ok: kando_data.langs.yes,
                    cancel: kando_data.langs.cancel
                }
            }
        ).then(function () {


            $.ajax({
                url: ajaxurl,
                type: 'post',
                dataType: 'json',
                timeout: 20000,
                data: {
                    action: 'samyar_reset_menu',
                    nonce: nonce,
                },
                success: function (response) {
                    if (response.success === true) {
                        UIkit.notification({
                            message: kando_data.langs.successfully_restored,
                            status: 'success',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                        location.reload();
                    }
                },
                error: function () {
                    UIkit.notification({
                        message: kando_data.langs.an_error_occurred,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                },
                complete: function (data) {
                    button.prop('disabled', false);
                    loader.hide();
                }
            });

        }, function () {
            return false;
        });

        return false;
    });


    $(document).on("click", ".kando-unlock-cronjob", function () {
        var button = $(this);
        // tinyMCE.triggerSave();
        // var button = $this.find('.uk-button');
        var loader = button.find('.loader');
        button.prop('disabled', true);
        loader.show();

        var $key = $(this).data('key');

        UIkit.modal.confirm(
            kando_data.langs.unlock_cron_job_confirmation, {
                labels: {
                    ok: kando_data.langs.yes,
                    cancel: kando_data.langs.cancel
                }
            }
        ).then(function () {


            $.ajax({
                url: ajaxurl,
                type: 'post',
                dataType: 'json',
                timeout: 20000,
                data: {
                    action: 'kando_unlock_cronjob',
                    key: $key,
                    nonce: nonce,
                },
                success: function (response) {
                    if (response.success === true) {
                        UIkit.notification({
                            message: kando_data.langs.successfully_opened,
                            status: 'success',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                        location.reload();
                    } else {
                        UIkit.notification({
                            message: kando_data.langs.an_error_occurred,
                            status: 'danger',
                            pos: 'bottom-center',
                            timeout: 5000
                        });
                    }
                },
                error: function () {
                    UIkit.notification({
                        message: kando_data.langs.an_error_occurred,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                },
                complete: function (data) {
                    button.prop('disabled', false);
                    loader.hide();
                }
            });

        }, function () {
            return false;
        });


        return false;
    });

    $(document).on('click', '.show-backup-textarea', function (e) {

        e.preventDefault();
        var button = $(this);
        // tinyMCE.triggerSave();
        // var button = $this;
        // var loader = button.find('.loader');
        // button.prop('disabled', true);
        // loader.show();

        $.ajax({
            url: ajaxurl,
            type: 'post',
            dataType: 'json',
            timeout: 20000,
            data: {
                action: 'kando_get_settings_data',
                nonce: nonce,
            },
            beforeSend: function () {

                button.attr('disabled', 'disabled');
            },
            success: function (response) {
                if (response.success === true) {
                    $('#backup-data-text').val(JSON.stringify(response.data)).focus().select();
                    $('.backup-textarea').slideToggle();
                }

                button.attr('disabled', false);
            },
            error: function () {
                UIkit.notification({
                    message: kando_data.langs.an_error_occurred,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
                button.attr('disabled', false);
            },
            complete: function (data) {
                button.attr('disabled', false);
                // loader.hide();
            }
        });


    });


    $(document).on('click', '.show-import-textarea', function (e) {
        $('.import-textarea').slideToggle();
    });


    $(document).on('click', '#kando_import_btn', function (e) {

        e.preventDefault();
        var button = $(this);
        var jsonData = $("#import-data-text").val();

        if (jsonData == "") {
            UIkit.notification({
                message: kando_data.langs.please_enter_backup_info,
                status: 'danger',
                pos: 'bottom-center',
                timeout: 5000
            });
            return;
        }

        try {
            var jsonObject = $.parseJSON(jsonData);
            console.log("رشته JSON معتبر است.");
            console.log(jsonObject);
        } catch (error) {
            UIkit.notification({
                message: kando_data.langs.invalid_json_message,
                status: 'danger',
                pos: 'bottom-center',
                timeout: 5000
            });
            return;
        }

        var data = JSON.parse(jsonData.replace(/&lt;/g, '<').replace(/&gt;/g, '>'))

        // console.log(data);
        // tinyMCE.triggerSave();
        // var button = $this;
        // var loader = button.find('.loader');
        // button.prop('disabled', true);
        // loader.show();

        $.ajax({
            url: ajaxurl,
            type: 'post',
            dataType: 'json',
            timeout: 20000,
            data: {
                action: 'kando_import_options_data',
                nonce: nonce,
                formData: data
            },
            beforeSend: function () {
                button.attr('disabled', 'disabled');
            },
            success: function (response) {
                if (response.success === true) {
                    $('#backup-data-text').val(JSON.stringify(response.data)).focus().select();
                    UIkit.notification({
                        message: response.data.message,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                    location.reload();
                }

                button.attr('disabled', false);
            },
            error: function () {
                UIkit.notification({
                    message: kando_data.langs.an_error_occurred,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
                button.attr('disabled', false);
            },
            complete: function (data) {
                button.attr('disabled', false);
                // loader.hide();
            }
        });


    });


    $(document).on('click', '.show-import-file', function (e) {
        $('.import-file').slideToggle();
    });


    $(document).on('change', '.ajax-switch', function () {
        var $this = $(this);
        var item_id = $this.attr('data-id');
        var type = $this.attr('data-type');
        var status = $this.is(':checked');

        $.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: type,
                item_id: item_id,
                // type: type,
                status: status,
            },
            success: function (response) {
                if (response.success === true) {
                    UIkit.notification({
                        message: response.data,
                        status: 'success',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                } else {
                    UIkit.notification({
                        message: response.data,
                        status: 'danger',
                        pos: 'bottom-center',
                        timeout: 5000
                    });
                }
            },
            error: function () {

            }
        });
        // if(this.checked) {
        //     var returnVal = confirm("Are you sure?");
        //     $(this).prop("checked", returnVal);
        // }
        // $('.ajax-switch').val(this.checked);
    });


    $(document).on('click', '#kando_import_file_btn', function (e) {

        e.preventDefault();
        var button = $(this);


        // فایلی که کاربر انتخاب می‌کند را بگیرید
        var file = $("#import-file")[0].files[0];

        // اطلاعات فرم را بسازید و فایل را به آن اضافه کنید
        var formData = new FormData();
        formData.append('file', file);
        formData.append('action', 'kando_import_options_data');
        formData.append('nonce', nonce);
        // tinyMCE.triggerSave();
        // var button = $this;
        // var loader = button.find('.loader');
        // button.prop('disabled', true);
        // loader.show();


        $.ajax({
            url: ajaxurl,
            type: 'post',
            contentType: false,
            cache: false,
            processData: false,
            data: formData,
            beforeSend: function () {
                button.attr('disabled', 'disabled');
            },
            success: function (response) {
                if (response.success === true) {
                    $('#backup-data-text').val(JSON.stringify(response.data)).focus().select();
                    $('.backup-textarea').slideToggle();
                }

                button.attr('disabled', false);
            },
            error: function () {
                UIkit.notification({
                    message: kando_data.langs.an_error_occurred,
                    status: 'danger',
                    pos: 'bottom-center',
                    timeout: 5000
                });
                button.attr('disabled', false);
            },
            complete: function (data) {
                button.attr('disabled', false);
                // loader.hide();
            }
        });


    });


    $(document).on('click', '.select_price_type', function (e) {
        console.log(e);
    })

    // تابع برای به روزرسانی نمایش فیلدها
    function updatePriceFields(selectElement) {
        var $select = $(selectElement);
        var $row = $select.closest('tr');
        var selectedValue = $select.val();
        console.log(selectedValue);
        // پیدا کردن divهای مربوطه با دقت بیشتر
        var $percentDiv = $row.find('div.uk-inline').first(); // div درصد
        var $currencyDiv = $row.find('div.uk-inline').last(); // div قیمت

        if (selectedValue === 'discount' || selectedValue === 'add') {
            $percentDiv.removeClass('uk-hidden');
            $currencyDiv.addClass('uk-hidden');
        } else { // fixed
            $percentDiv.addClass('uk-hidden');
            $currencyDiv.removeClass('uk-hidden');
        }
    }

    // ثبت رویداد change برای تمام selectها
    $(document).on('change', 'select[name^="price_type"]', function () {
        updatePriceFields(this);
    });

    // اعمال اولیه برای تمام selectها
    $('select[name^="price_type"]').each(function () {
        updatePriceFields(this);
    });

    // برای اطمینان از اجرا بعد از بارگذاری کامل DOM
    $(window).on('load', function () {
        $('select[name^="price_type"]').each(function () {
            updatePriceFields(this);
        });
    });


    $(document).on('click', '#enable_tfa_button, #disable_tfa_button', function (e) {

        var button = $(this);
        var spinner = button.find('.spinner');
        var action = button.attr('id') === 'enable_tfa_button' ? 'enable' : 'disable';

        // نمایش اسپینر و غیرفعال کردن دکمه
        spinner.show();
        button.prop('disabled', true);

        // نمایش بخش تنظیمات
        $('#tfa_settings_row').show();
        $('#tfa_action').val(action);

        // ارسال درخواست AJAX برای ارسال کد تأیید
        $.post(ajaxurl, {
            action: 'send_tfa_verification',
            user_id: $('[name="user_id"]').val(),
            method: $('#tfa_verification_method').val(),
            tfa_action: action
        }, function (response) {
            // مخفی کردن اسپینر و فعال کردن دکمه
            spinner.hide();
            button.prop('disabled', false);

            if (response.success) {
                $('#tfa_settings_container').find('.notice').remove();
                $('#tfa_settings_container').prepend(
                    '<div class="notice notice-success"><p>کد تأیید با موفقیت ارسال شد.</p></div>'
                );
                $('.tfa_verify_code_tr').show()
            } else {
                $('#tfa_settings_container').find('.notice').remove();
                $('#tfa_settings_container').prepend(
                    '<div class="notice notice-error"><p>خطا در ارسال کد تأیید: ' + response.data.message + '</p></div>'
                );
            }
        }).fail(function () {
            // مخفی کردن اسپینر و فعال کردن دکمه
            spinner.hide();
            button.prop('disabled', false);

            $('#tfa_settings_container').find('.notice').remove();
            $('#tfa_settings_container').prepend(
                '<div class="notice notice-error"><p>خطا در ارتباط با سرور</p></div>'
            );
        });
    });


    //database manager
    // Master checkbox functionality
    $('#samyar-master-checkbox').change(function() {
        $('.table-checkbox').prop('checked', $(this).prop('checked'));
    });

    // Truncate button click handler
    $('#samyar-truncate-btn').click(function() {
        const selectedTables = $('.table-checkbox:checked').map(function() {
            return $(this).val();
        }).get();

        if (selectedTables.length === 0) {
            showMessage('لطفاً حداقل یک جدول را انتخاب کنید', 'warning');
            return;
        }

        UIkit.modal('#samyar-auth-modal').show();
    });

    // Confirm truncate button handler
    $('#samyar-confirm-truncate').click(function() {
        const $btn = $(this);
        const password = $('#samyar-admin-password').val();
        const userId = kando_data.current_user_id;
        const selectedTables = $('.table-checkbox:checked').map(function() {
            return $(this).val();
        }).get();

        if (!password) {
            showMessage('لطفاً رمز عبور را وارد کنید', 'warning');
            return;
        }

        // Show loading state
        $btn.prop('disabled', true);
        $btn.find('.btn-text').text('در حال بررسی...');
        $btn.find('.btn-spinner').show();

        // Verify admin password
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'samyar_verify_wp_admin',
                password: password,
                user_id: userId,
                nonce: kando_data.db_manager_nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage(
                        response.data,
                        'success'
                    );

                    truncateTables(selectedTables, $btn);
                } else {
                    showMessage(response.data, 'danger');
                    $('#samyar-admin-password').val('').focus();
                }
            },
            error: function() {
                showMessage('خطا در ارتباط با سرور', 'danger');
            },
            complete: function() {
                $btn.prop('disabled', false);
                $btn.find('.btn-text').text('تایید و پاکسازی');
                $btn.find('.btn-spinner').hide();
            }
        });
    });

    // Function to truncate tables
    function truncateTables(tables, $btn) {
        $btn.prop('disabled', true);
        $btn.find('.btn-text').text('در حال پاکسازی...');
        $btn.find('.btn-spinner').show();

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'samyar_truncate_tables',
                tables: tables,
                nonce: kando_data.db_manager_nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage(
                        'پاکسازی با موفقیت انجام شد. ' +
                        Object.keys(response.data.results).length + ' جدول پردازش شدند.',
                        'success'
                    );

                    // Refresh table counts
                    tables.forEach(table => {
                        $(`.table-checkbox[value="${table}"]`).closest('tr')
                            .find('td:last').text('0');
                    });

                    UIkit.modal('#samyar-auth-modal').hide();
                    $('#samyar-admin-password').val('');
                } else {
                    showMessage(response.data, 'danger');
                }
            },
            error: function() {
                showMessage('خطا در انجام عملیات', 'danger');
            },
            complete: function() {
                $btn.prop('disabled', false);
                $btn.find('.btn-text').text('تایید و پاکسازی');
                $btn.find('.btn-spinner').hide();
            }
        });
    }

    // Function to show messages
    function showMessage(message, type) {

        UIkit.notification({
            message: message,
            status: type,
            pos: 'bottom-center',
            timeout: 3000
        });

    }


    // Function to show/hide items based on selected value
    function showSelectedPattern(selectedValue) {
        if (selectedValue === 'farazsms') {
            $('.farazsms').show();
            $('.melipayamak, .smsir').hide();

            $('.hide-info').show();
            $('.hide-info-api').hide();

        } else if (selectedValue === 'melipayamak') {
            $('.melipayamak').show();
            $('.farazsms, .smsir').hide();

            $('.hide-info').show();
            $('.hide-info-api').hide();
        } else if (selectedValue === 'sms.ir') {
            $('.smsir').show();
            $('.farazsms, .melipayamak').hide();

            $('.hide-info').hide();
            $('.hide-info-api').show();
        } else {
            // If no option is selected, hide all items
            $('.farazsms, .melipayamak, .smsir').hide();
        }
    }

    // When the page loads
    $(window).on('load', function() {
        // Show/hide items based on the initial selection
        var initialSelectedValue = $('select[name="sms-provider"]').val();
        showSelectedPattern(initialSelectedValue);

        // When the select changes
        $('select[name="sms-provider"]').change(function() {
            // Get the selected value
            var selectedValue = $(this).val();
            // Call the function to show/hide items based on the selected value
            showSelectedPattern(selectedValue);
        });
    });


    // START: Package Management Logic

    // 1. Initialize Select2 for user search
    $('#user_id').select2({
        ajax: {
            url: ajaxurl,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                // The correct action name should be here
                return {
                    action: 'kando_search_users_packages',
                    q: params.term,
                    nonce: $('#kando_package_security').val()
                };
            },
            processResults: function (data) {
                return {
                    results: data
                };
            },
            cache: true
        },
        minimumInputLength: 3,
        placeholder: kando_data.langs.select_user, // Using translation key
    });

    // 2. Handle Add/Edit Modal
    $('#add-new-package-button').on('click', function(e) {
        e.preventDefault();
        $('#package-modal-form')[0].reset();
        $('#user_id').val(null).trigger('change');
        $('#package_order_id').val('');
        $('#package-modal-title').text(kando_data.langs.add_new_package); // Using translation key
        UIkit.modal('#package-modal').show();
    });

// On Edit button click
    $('body').on('click', '.edit-package', function(e) {
        e.preventDefault();

        // ... سایر بخش‌های کد شما برای ریست کردن فرم ...
        $('#package-modal-form')[0].reset();
        $('#custom-dates-wrapper').hide();
        $('#user_id').prop('disabled', false).val(null).trigger('change');

        var packageId = $(this).data('id');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'kando_get_package_details',
                package_id: packageId,
                nonce: $('#kando_package_security').val()
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    // ... پر کردن سایر فیلدها ...
                    $('#package_order_id').val(data.id);
                    var userOption = new Option(data.user_display_name, data.uid, true, true);
                    $('#user_id').append(userOption).trigger('change').prop('disabled', true);
                    $('#package_id').val(data.package_id);
                    $('#status').val(data.status);

                    if (data.start_date && data.end_date) {
                        $('input[name="duration_type"][value="custom"]').prop('checked', true);
                        $('#custom-dates-wrapper').show();

                        // --- مدیریت تاریخ شروع ---
                        var startDatePicker = $('#start_date').data('datepicker');
                        if (startDatePicker && data.start_date) {
                            var startDateParts = data.start_date.split('-').map(Number);
                            var start_ms = new persianDate(startDateParts).valueOf();

                            // ۱. تنظیم تاریخ در حافظه داخلی تقویم
                            startDatePicker.model.state.setSelectedDateTime('unix', start_ms);
                            startDatePicker.model.state.setViewDateTime('unix', start_ms);

                            // ۲. رندر کردن مجدد پاپ‌آپ تقویم
                            startDatePicker.model.view.render();

                            //
                            // ★★ ۳. تنظیم دستی مقدار فیلد input (این خط جدید و کلیدی است) ★★
                            //
                            var formattedStartDate = startDatePicker.model.options.formatter(start_ms);
                            $('#start_date').val(formattedStartDate);
                        }

                        // --- مدیریت تاریخ پایان ---
                        var endDatePicker = $('#end_date').data('datepicker');
                        if (endDatePicker && data.end_date) {
                            var endDateParts = data.end_date.split('-').map(Number);
                            var end_ms = new persianDate(endDateParts).valueOf();

                            endDatePicker.model.state.setSelectedDateTime('unix', end_ms);
                            endDatePicker.model.state.setViewDateTime('unix', end_ms);
                            endDatePicker.model.view.render();

                            //
                            // ★★ ۳. تنظیم دستی مقدار فیلد input (این خط جدید و کلیدی است) ★★
                            //
                            var formattedEndDate = endDatePicker.model.options.formatter(end_ms);
                            $('#end_date').val(formattedEndDate);
                        }
                    } else {
                        $('input[name="duration_type"][value="default"]').prop('checked', true);
                        $('#custom-dates-wrapper').hide();
                    }

                    $('#package-modal-title').text('ویرایش پکیج');
                    UIkit.modal('#package-modal').show();
                } else {
                    alert('Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('An unexpected error occurred.');
            }
        });
    });

    // Reset user selection on modal close
    UIkit.util.on('#package-modal', 'hidden', function () {
        $('#user_id').prop('disabled', false);
    });

    // 3. Handle custom date fields visibility
    $('input[name="duration_type"]').on('change', function() {
        if ($(this).val() === 'custom') {
            $('#custom-dates-wrapper').show();
        } else {
            $('#custom-dates-wrapper').hide();
        }
    });

    // Initialize Persian Datepicker
    if ($.fn.persianDatepicker) {
        $("#start_date, #end_date").persianDatepicker({
            format: 'YYYY-MM-DD',
            autoClose: true
        });
    }

    // 4. Handle Save Package AJAX
    $('#save-package-button').on('click', function(e) {
        e.preventDefault();
        var formData = $('#package-modal-form').serialize();
        $button =$('#save-package-button');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData + '&action=kando_save_package',
            beforeSend: function() {
                // قبل از ارسال درخواست
                $button.prop('disabled', true); // دکمه غیرفعال شود
                $button.find('.btn-text').hide(); // متن اصلی مخفی شود
                $button.find('.btn-spinner').show(); // اسپینر نمایش داده شود
            },
            success: function(response) {
                if (response.success) {
                    UIkit.modal('#package-modal').hide();
                    location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('An unknown error occurred.');
            },
            complete: function() {
                // بعد از اتمام درخواست (موفق یا ناموفق)
                $button.prop('disabled', false); // دکمه فعال شود
                $button.find('.btn-spinner').hide(); // اسپینر مخفی شود
                $button.find('.btn-text').show(); // متن اصلی نمایش داده شود
            }
        });
    });

    // END: Package Management Logic

});