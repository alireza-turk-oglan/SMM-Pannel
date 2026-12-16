/*!
 * Kandopanel JS module: manage
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    SamyarAjaxNewApiProvider();
    SamyarAjaxInquiryRateApiProvider();
    SamyarAjaxDeleteApiProvider();
    SamyarAjaxSyncCreditProvider();
    SamyarAjaxSyncApiProvider();
    SamyarAjaxApiProviderServiceList();
    SamyarAjaxApiProviderNewServiceList();
    SamyarAjaxLoadServiceInfo();
    SamyarAjaxNewSocial();
    SamyarAjaxDeleteSocial();
    SamyarAjaxNewTag();
    SamyarAjaxDeleteTag();
    SamyarAjaxNewCategory();
    SamyarAjaxDeleteCategory();
    SamyarAjaxDeleteAllCategory();
    SamyarAjaxNewService();
    SamyarAjaxNewServiceFromModal();
    SamyarChangeAddTypeApi();
    SamyarAjaxDeleteService();
    SamyarAjaxDeleteAllService();
    SamyarAjaxGetServiceList();
    SamyarAjaxNewNotification();
    SamyarAjaxShowNotification();
    SamyarAjaxDeleteNotification();
    SamyarAjaxDeleteUpdate();
    SamyarAjaxBulkUpdatePrice();
    SamyarAjaxAddBulkServiceFromProvider();
    kandoProviderServiceLiveSearch();
});




function SamyarAjaxNewApiProvider() {

    $j('.new-api-provider-form').submit(function () {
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

function SamyarAjaxAddBulkServiceFromProvider() {

    $j(document).on('submit', '.bulk-add-service-form', function () {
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
                        // نمایش خطا
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        });
                    } else {
                        // نمایش موفقیت و جزئیات در جدول
                        let successMessage = response.data.message; // پیام کلی
                        let details = response.data.details; // جزئیات هر سرویس

                        // ایجاد یک جدول از جزئیات
                        let detailsHtml = `
                        <div>
                            <p>${successMessage}</p>
                            <table class="samyar-results-table" style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr>
                                        <th style="border: 1px solid #ddd; padding: 8px; background-color: #f2f2f2;">${kando_data.langs.service_name}</th>
                                        <th style="border: 1px solid #ddd; padding: 8px; background-color: #f2f2f2;">${kando_data.langs.status}</th>
                                        <th style="border: 1px solid #ddd; padding: 8px; background-color: #f2f2f2;">${kando_data.langs.message}</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;

                        details.forEach(function (item) {
                            // تعیین رنگ بر اساس وضعیت
                            let statusColor = item.status === 'success' ? 'green' : 'red';
                            detailsHtml += `
                            <tr>
                                <td style="border: 1px solid #ddd; padding: 8px;">${item.service_name}</td>
                                <td style="border: 1px solid #ddd; padding: 8px;color: ${statusColor};">${item.status_message}</td>
                                <td style="border: 1px solid #ddd; padding: 8px;">${item.message}</td>
                            </tr>
                        `;
                        });

                        detailsHtml += `
                                </tbody>
                            </table>
                        </div>
                    `;

                        // نمایش پیام موفقیت و جدول جزئیات
                        Swal.fire({
                            icon: 'success',
                            title: kando_data.langs.results_adding_services,
                            html: detailsHtml,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                            customClass: {
                                popup: 'samyar-swal-popup', // کلاس برای تنظیم عرض و سایر استایل‌ها
                            },
                        });
                    }

                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        text: kando_data.langs.error_server,
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    });
                }
            });
        }

        return false;
    });
}


function kandoProviderServiceLiveSearch() {
    // رویداد keyup به فیلد جستجو متصل می‌شود
    $j(document).on('keyup', '#samyar-service-search-input', function() {

        var searchText = $j(this).val().toLowerCase();

        // روی هر گروه دسته‌بندی حلقه می‌زنیم
        $j('.service-category-group').each(function() {
            var $categoryGroup = $j(this);
            var hasVisibleServices = false;

            // === START: بخش جدید برای جستجوی نام دسته ===
            // نام دسته‌بندی را از تگ مربوطه می‌خوانیم
            var categoryName = $categoryGroup.find('.category-name-in-provider').text().toLowerCase();

            // اگر متن جستجو در نام دسته‌بندی وجود داشت
            if (categoryName.indexOf(searchText) > -1) {
                $categoryGroup.show(); // کل گروه را نمایش بده
                $categoryGroup.find('.service-item-in-provider').show(); // و تمام سرویس‌های داخل آن را هم نمایش بده
                return; // و به سراغ گروه بعدی برو (نیازی به بررسی تک‌تک سرویس‌ها نیست)
            }
            // === END: بخش جدید ===

            // اگر نام دسته‌بندی مطابقت نداشت، سرویس‌ها را تک‌تک بررسی می‌کنیم
            $categoryGroup.find('.service-item-in-provider').each(function() {
                var $serviceItem = $j(this);
                var serviceName = $serviceItem.find('.service-name').text().toLowerCase();
                var serviceId = $serviceItem.find('.service-id-in-provider').text().toLowerCase();

                // شرط ترکیبی برای نام و شناسه سرویس
                if (serviceName.indexOf(searchText) > -1 || serviceId.indexOf(searchText) > -1) {
                    $serviceItem.show();
                    hasVisibleServices = true;
                } else {
                    $serviceItem.hide();
                }
            });

            // اگر سرویسی در این گروه پیدا شد، گروه را نمایش بده
            if (hasVisibleServices) {
                $categoryGroup.show();
            } else {
                $categoryGroup.hide();
            }
        });
    });
}

function SamyarAjaxInquiryRateApiProvider() {

    $j(document).on('click', '#inquiry_rate', function () {
        var $this = $j(this);
        var api_key = $j(".new-api-provider-form input[name=api-key]").val();
        var api_url = $j(".new-api-provider-form input[name=url]").val();
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {url: api_url, 'api-key': api_key, action: 'samyar_inquiry_rate'},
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

function SamyarAjaxDeleteApiProvider() {
    $j(document).on('click', '.delete-provider', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            text: kando_data.langs.all_services_provider_removed,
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
                    data: {id: provider_id, action: 'samyar_api_provider_delete'},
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
                            $j('#provider-' + provider_id).slideUp(1000, function () {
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

    })
}

function SamyarAjaxDisableApiProvider() {
    $j('.ajax-switch').change(function () {
        var $this = $j(this);
        var provider_id = $this.attr('data-id');
        var status = $this.is(':checked');

        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {
                action: 'samyar_disable_provider',
                provider_id: provider_id,
                status: status,
            },
            success: function (response) {
                /*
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
*/
            },
            error: function () {

            }
        });
        // if(this.checked) {
        //     var returnVal = confirm("Are you sure?");
        //     $j(this).prop("checked", returnVal);
        // }
        // $j('.ajax-switch').val(this.checked);
    });
}

function SamyarAjaxSyncCreditProvider() {
    $j(document).on('click', '.sync-credit-provider', function () {
        let provider_id = $j(this).data('id');
        let $this = $j('#provider-' + provider_id);
        $this.append('<div class="samyar-form-loading"></div>');
        $this.addClass('is-loading');
        $this.find('.samyar-form-loading').fadeIn(200);
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'POST',
            dataType: 'JSON',
            data: {id: provider_id, action: 'samyar_sync_credit_provider'},
            success: function (response) {
                if (!response.success) {
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        html: response.data,
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    });
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                    $this.find('.samyar-form-loading').remove();
                } else {

                    Swal.fire({
                        // title: kando_data.langs.an_error,
                        icon: 'success',
                        html: response.data.message,
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    });
                    $this.find('.credit').html(response.data.credit);
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                    $this.find('.samyar-form-loading').remove();
                    // location.reload();
                }
            },
            error: function (xhr, status, error) {
                $this.removeClass('is-loading');
                $this.find('.samyar-form-loading').fadeOut(200);
                $this.find('.samyar-form-loading').remove();
            }
        });
        return false;
    })
}

function SamyarAjaxSyncBalanceProvider() {
    $j(document).on('click', '.sync-credit-provider', function () {
        let provider_id = $j(this).data('id');
        let $this = $j('#provider-' + provider_id);
        $this.append('<div class="samyar-form-loading"></div>');
        $this.addClass('is-loading');
        $this.find('.samyar-form-loading').fadeIn(200);

        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {id: provider_id, action: 'samyar_sync_credit_provider'},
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
                        $j('#sync-result').html(response.data.table);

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
    });
}

function SamyarAjaxSyncApiProvider() {

    $j('.sync-api-provider-form').submit(function () {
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
                            $j('#sync-result').html(response.data.table);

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

function SamyarAjaxApiProviderServiceList() {

    $j('.provider-service-list-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (isJson(response)) {//اگر نوعش جیسون هست یعنی خطایی رخ داده و خطا رو نشون بده
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {// در غیر اینصورت جدول خدمات رو بر گردون

                        $j('#provider-services-result').slideUp(400, 'easeInOutCubic', function () {
                            $j(this).empty().html(response).slideDown(500, 'easeInOutCubic');
                        });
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

function SamyarAjaxApiProviderNewServiceList() {

    $j('.provider-new-service-list-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    if (isJson(response)) {//اگر نوعش جیسون هست یعنی خطایی رخ داده و خطا رو نشون بده
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        })
                    } else {// در غیر اینصورت جدول خدمات رو بر گردون

                        $j('#provider-services-result').slideUp(400, 'easeInOutCubic', function () {
                            $j(this).empty().html(response).slideDown(500, 'easeInOutCubic');
                        });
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

function SamyarAjaxLoadServiceInfo() {
    $j(document).on('click', '.add_service_from_list', function () {

        $j(".kt-service-modal .representation-rates input[type=number]").val('');
        $j(".kt-service-modal input[name=price]").val('');
        $j(".kt-service-modal input[name=profit_rate]").val('');

        $j(".kt-service-modal input[name=name]").val($j(this).attr('data-name'));
        // $j(".kt-service-modal select[name=cate_id]").val($j(this).attr('data-category'));
        $j(".kt-service-modal input[name=min]").val($j(this).attr('data-min'));
        $j(".kt-service-modal input[name=max]").val($j(this).attr('data-max'));
        $j(".kt-service-modal input[name=original_price]").val($j(this).attr('data-rate'));
        $j(".kt-service-modal select[name=type]").val($j(this).attr('data-type'));
        $j(".kt-service-modal select[name=dripfeed]").val($j(this).attr('data-dripfeed') || '0');
        $j(".kt-service-modal select[name=refill]").val($j(this).attr('data-refill') || '0');
        $j(".kt-service-modal select[name=cancel]").val($j(this).attr('data-cancel') || '0');
        $j(".kt-service-modal input[name=add_type]").val('api');
        $j(".kt-service-modal input[name=api_provider_id]").val($j(this).attr('data-provider'));
        $j(".kt-service-modal input[name=api_service_id]").val($j(this).attr('data-service'));
        $j(".kt-service-modal textarea[name=description]").val($j(this).attr('data-desc'));
        $j(".kt-service-modal .api_currency").text($j(this).attr('data-currency'));
        $j(".kt-service-modal input[name=brand]").text($j(this).attr('brand'));
    });
}

function SamyarAjaxNewSocial() {

    $j('.new-social-form').submit(function () {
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

function SamyarAjaxDeleteSocial() {
    $j(document).on('click', '.delete-social', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            // text: "همه سرویس های این دسته نیز حذف خواهند شد",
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
                    data: {id: provider_id, action: 'samyar_social_delete'},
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
                            $j('#social-' + provider_id).slideUp(1000, function () {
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

    })
}

function SamyarAjaxNewTag() {

    $j('.new-tag-form').submit(function () {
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

function SamyarAjaxDeleteTag() {
    $j(document).on('click', '.delete-tag', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            // text: "همه سرویس های این دسته نیز حذف خواهند شد",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let tag_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {id: tag_id, action: 'samyar_tag_delete', nonce: kando_data.panel_nonce},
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
                            $j('#tag-' + tag_id).slideUp(1000, function () {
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

    })
}


function SamyarAjaxNewCategory() {

    $j('.new-category-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            tinyMCE.triggerSave();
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

function SamyarAjaxDeleteCategory() {
    $j(document).on('click', '.delete-category', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            text: kando_data.langs.all_services_category_removed,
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
                    data: {id: provider_id, action: 'samyar_category_delete'},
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
                            $j('#category-' + provider_id).slideUp(1000, function () {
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

    })
}

function SamyarAjaxDisableCategory() {
    $j('.ajax-switch').change(function () {
        var $this = $j(this);
        var category_id = $this.attr('data-id');
        var status = $this.is(':checked');

        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {
                action: 'samyar_disable_category',
                category_id: category_id,
                status: status,
            },
            success: function (response) {
                /*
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
*/
            },
            error: function () {

            }
        });
        // if(this.checked) {
        //     var returnVal = confirm("Are you sure?");
        //     $j(this).prop("checked", returnVal);
        // }
        // $j('.ajax-switch').val(this.checked);
    });
}

function SamyarAjaxDeleteAllCategory() {
    $j(document).on('click', '#delete-category-all', function () {

        Swal.fire({
            title: kando_data.langs.delete_all_categories,
            text: kando_data.langs.all_categories_deleted,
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
                    data: {action: 'samyar_category_delete_all'},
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

function SamyarAjaxNewService() {

    $j('.new-service-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            tinyMCE.triggerSave();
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

function SamyarAjaxNewServiceFromModal() {

    $j('.new-service-form-modal').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            // tinyMCE.triggerSave();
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
                            $j(".kt-modal-close").trigger("click");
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

function SamyarChangeAddTypeApi() {
    $j('#service_add_type_select').on('change', function () {
        if (this.value === "api") {
            $j('#add_type_api').slideDown(400, 'easeOutCubic');//نمایش بده
            // $j('#add_type_api').slideDown(400, 'easeOutCubic');
            $j("#manual_currency").slideUp(400, 'easeOutCubic');// مخفی کن
            $j("#api_currency").slideDown(400, 'easeOutCubic');//نمایش بده

            // $j("input[name=price]").hide();
        } else {
            $j('#add_type_api').slideUp(400, 'easeOutCubic');//مخفی کن
            $j("#manual_currency").css('display', 'block');
            $j("#manual_currency").slideDown(400, 'easeOutCubic');//نمایش یده
            $j("#api_currency").slideUp(400, 'easeOutCubic');// مخفی کن


            // $j("input[name=price]").show();
        }
    });

}

function SamyarAjaxDeleteService() {
    $j(document).on('click', '.delete-service', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            text: kando_data.langs.service_removed,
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
                    data: {id: provider_id, action: 'samyar_service_delete'},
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
                            $j('#service-' + provider_id).slideUp(1000, function () {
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

    })
}


function SamyarAjaxDeleteAllService() {
    $j(document).on('click', '#delete-service-all', function () {

        Swal.fire({
            title: kando_data.langs.delete_all_services,
            text: kando_data.langs.all_services_removed,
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
                    data: {action: 'samyar_service_delete_all'},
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

function SamyarAjaxGetServiceList() {

    $j('.get-service-list-category-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: $this.serialize(),
                success: function (response) {

                    $j('#services-result').slideUp(400, 'easeInOutCubic', function () {
                        $j(this).empty().html(response).slideDown(500, 'easeInOutCubic');
                    });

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

function SamyarAjaxNewNotification() {

    $j('.new-notification-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            tinyMCE.triggerSave();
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

function SamyarAjaxShowNotification() {

    $j(document).on('click', '.samyar-show-notification', function () {
        $j(".kt-show-notification-modal .kt-modal-content").html('');
        let notification_id = $j(this).attr('data-id');
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {id: notification_id, action: 'show_notification_description'},
            beforeSend: function () {
                $j(".kt-show-notification-modal .kt-modal-content").html("<span class='is-loading'><div class='samyar-form-loading' style='display: block;'></div></span>");
            },
            success: function (response) {
                // if (response.success) {
                $j(".kt-show-notification-modal .kt-modal-content").html(response);
                // }
            },
            error: function () {
            }
        });


    });

}

function SamyarAjaxDeleteNotification() {
    $j(document).on('click', '.delete-notification', function () {

        Swal.fire({
            title: kando_data.langs.confirm_delete_notification,
            text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let notification_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {notification_id: notification_id, action: 'samyar_notification_delete'},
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
        return false;
    })
}

function SamyarAjaxDeleteUpdate() {
    $j(document).on('click', '.delete-update', function () {

        Swal.fire({
            title: kando_data.langs.are_you_sure,
            text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_delete,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            let update_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {update_id: update_id, action: 'samyar_update_delete'},
                    success: function (response) {
                        // console.log(response);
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
        return false;
    })
}


function SamyarAjaxBulkUpdatePrice() {
    $j(document).on('submit', '.bulk-update-price-form', function (event) {
        event.preventDefault(); // جلوگیری از رفتار پیش‌فرض فرم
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
                        });
                    } else {
                        setTimeout(function () {
                            Swal.fire({
                                icon: 'success',
                                html: response.data,
                                showCloseButton: true,
                                confirmButtonText: kando_data.langs.ok,
                            });
                            location.reload();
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
    });
}


//ارسال مجدد سفارش های خطا خورده
$j(document).on("click", ".show-other-types", function () {
    $j('.link-type-fieldset').show();
    $j('.show-other-types').hide();
    return false;
})

$j(document).on('click', '.kando-change-service-status', function (event) {
    var $this = $j(this);

    const {value: formValues} = Swal.fire({
        title: kando_data.langs.please_select_desired_action,
        html:
            '<select class="swal2-select kando-select-new-status" id="kando-select-service-status" style="display: flex;"><option value="" disabled="">' + kando_data.langs.select_status_placeholder + '</option><option value="1">' + kando_data.langs.activate + '</option><option value="0">' + kando_data.langs.deactivate + '</option><option value="2">' + kando_data.langs.delete + '</option><option value="3">' + kando_data.langs.change_category + '</option></select>' +
            '<div id="kando-category-select-container" style="display: none;"><select class="swal2-select" id="kando-select-category" style="display: flex; margin-top: 10px;"><option value="" disabled="">' + kando_data.langs.select_category_placeholder + '</option></select></div>' +
            '<input type="checkbox" value="1" class="kando-cb-checkbox" id="cb-select-all-11" name="cb-select-all-11">',
        inputPlaceholder: kando_data.langs.select_status_placeholder,
        showCancelButton: true,
        confirmButtonText: kando_data.langs.apply_button_text,
        cancelButtonText: kando_data.langs.cancel_button_text,
        showLoaderOnConfirm: true,
        didOpen: () => {
            // وقتی فرم باز می‌شود، وضعیت اولیه را بررسی کنید
            $j('#kando-select-service-status').on('change', function () {
                if (this.value === '3') {
                    $j('#kando-category-select-container').show();
                    // اگر دسته‌ها هنوز لود نشده‌اند، آنها را لود کنید
                    if ($j('#kando-select-category').children().length <= 1) {
                        $j.ajax({
                            url: kando_data.ajaxurl,
                            type: 'post',
                            data: {
                                action: 'kando_get_categories_for_js'
                            },
                            success: function (response) {
                                if (response.success) {
                                    response.data.forEach(category => {
                                        $j('#kando-select-category').append(`<option value="${category.id}">${category.name}</option>`);
                                    });
                                }
                            }
                        });
                    }
                } else {
                    $j('#kando-category-select-container').hide();
                }
            });
        },
        preConfirm: () => {
            var checked = 0;
            if ($j('#cb-select-all-11').is(':checked')) {
                checked = 1;
            }
            var selectedStatus = document.getElementById('kando-select-service-status').value;
            var selectedCategory = selectedStatus === '3' ? document.getElementById('kando-select-category').value : null;
            return [
                checked,
                selectedStatus,
                selectedCategory
            ]
        }
    }).then((result) => {
        if (result.isConfirmed) {
            var services = [];
            $j('.service-item input.kando-cb-checkbox:checked,tbody td input.kando-cb-checkbox:checked').each(function () {
                services.push($j(this).attr('name'));
            });

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'kando_change_service_status',
                    new_status: result.value[1],
                    category_id: result.value[2], // ارسال دسته انتخاب شده
                    services: services,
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
                        $this.removeClass('is-loading');
                    } else {
                        setTimeout(function () {
                            Swal.fire({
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

    return false;
});