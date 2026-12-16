/*!
 * Kandopanel JS module: order-form
 * Split out of default.js (core). Loaded by kando_get_js_modules() in includes/functions/scripts.php.
 * Depends on: jQuery + samyar-default (core: $j, kando_data, helpers).
 */
'use strict';

/* ---- init (replaces the calls that used to live in ktOnLoad).
 * Kept FIRST on purpose: the original ran every init call in the earliest ready callback,
 * before any other ready callback of this file could fire. ---- */
$j(document).ready(function () {
    samyarShowOrderServices();
    samyarGetServiceById();
    samyarShowServiceInfo();
    samyarProccessOrderPrice();
    SamyarAjaxMassOrder();
    SamyarAjaxShowOrderForm();
    SamyarAjaxGetOrders();
    KandoApp.init();
});



/**
 * تمام کدهای مربوط به Kando را در یک آبجکت قرار می‌دهیم
 * تا از تداخل با کدهای دیگر جلوگیری شود.
 */
var KandoApp = {

    /**
     * تابع اولیه که در زمان بارگذاری صفحه اجرا می‌شود
     */
    init: function() {
        // سایر تنظیمات اولیه می‌توانند اینجا باشند
        this.initOrderSelect();
    },

    /**
     * تابع مخصوص فعال‌سازی Select2 برای فرم سفارش
     */
    initOrderSelect: function() {

        // 1. ابتدا بررسی می‌کنیم که آیا کاربر این گزینه را فعال کرده است
        // (استفاده از == به جای === برای مدیریت "1" و 1)
        if (kando_data.langs.enable_id_name_order != 1) {
            return; // اگر فعال نبود، هیچ کاری انجام نده
        }

        // 2. سلکتور را پیدا می‌کنیم
        var $selectElement = $j('#select-order-service select');

        // 3. (مهم) بررسی می‌کنیم که آیا عنصر در صفحه وجود دارد
        if (!$selectElement.length) {
            // اگر عنصر پیدا نشد، در کنسول یک هشدار می‌دهیم
            // این به اشکال‌زدایی در آینده کمک می‌کند
            console.warn('KandoApp: Select2 element "#select-order-service select" not found.');
            return;
        }

        // 4. (اختیاری) بررسی می‌کنیم که آیا Select2 قبلاً روی این عنصر اجرا نشده باشد
        if ($selectElement.hasClass('select2-hidden-accessible')) {
            return; // قبلاً اجرا شده، دوباره اجرا نکن
        }

        // 5. حالا با اطمینان Select2 را اجرا می‌کنیم
        $selectElement.select2({
            templateResult: formatOption,
            placeholder: kando_data.langs.select_service,
            allowClear: true,
            width: '100%',
            templateSelection: formatSelection,
            minimumResultsForSearch: Infinity,
            containerCssClass: 'kando-select2-order-page-container-class',
            dropdownCssClass: 'kando-select2-order-page-dropdown-class',
            matcher: function (params, data) {
                // ... (کد matcher شما) ...
                if ($j.trim(params.term) === '') {
                    return data;
                }
                if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) >= 0) {
                    return data;
                }
                var serviceId = $j(data.element).val();
                if (serviceId && serviceId.toString().toLowerCase().indexOf(params.term.toLowerCase()) >= 0) {
                    return data;
                }
                return null;
            }
        });
    }
};
function setCategoryValue(catId) {
    if (catId && $j('#samyar_select_category').find('option[value="' + catId + '"]').length > 0) {
        $j('#samyar_select_category').val(catId).trigger('change');
    } else {
        console.warn('مقدار cat_id معتبر نیست یا در گزینه‌ها وجود ندارد.');
    }
}

function samyarGetServiceById() {
    // Handle click on search button
    $j(document).on("click", ".search-service-btn", function(e) {
        e.preventDefault(); // جلوگیری از رفتار پیش‌فرض دکمه
        submitServiceRequest();
    });

    // Handle Enter key on input field
    $j('#input_service').on('keypress', function(e) {
        if (e.which === 13) { // 13 is Enter key code
            e.preventDefault(); // جلوگیری از ارسال فرم
            submitServiceRequest();
        }
    });

    // Function to check if service exists in the current category's select list
    function checkServiceExistsInCurrentList(service_id) {
        var $serviceSelect = $j('#samyar_select_service');
        return $serviceSelect.find('option[value="' + service_id + '"]').length > 0;
    }

    // Function to handle the request submission
    function submitServiceRequest() {
        var $btn = $j(".search-service-btn");
        var service_id = $j('#input_service').val();

        if (!service_id || $btn.hasClass('is-loading')) {
            return; // اگر ID خالی است یا در حال جستجو است، خارج شو
        }

        // 1. ابتدا بررسی کن که آیا سرویس در لیست فعلی وجود دارد یا خیر
        if (checkServiceExistsInCurrentList(service_id)) {
            // اگر وجود داشت، فقط آن را انتخاب کن و تمام
            $j('#samyar_select_service').val(service_id).trigger('change');
            return;
        }

        // 2. اگر سرویس در لیست فعلی نبود، درخواست AJAX را برای پیدا کردن دسته‌بندی آن بفرست
        $btn.addClass('is-loading');

        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {
                action: 'kando_get_service_info',
                service: service_id,
                nonce: kando_data.nonce
            },
            success: function(response) {
                if (response.success) {
                    // --- این بخش کلیدی و اصلاح شده است ---

                    // 3. سرویس ID مورد نظر را در فیلد مخفی ذخیره کن
                    $j('#kando_selected_service').val(service_id);

                    // 4. دسته‌بندی را تغییر بده و رویداد change را فراخوانی کن
                    // این کار باعث اجرای تابع دیگر (samyarShowOrderServices) می‌شود
                    // که سرویس‌ها را بارگذاری کرده و سرویس ذخیره شده ما را انتخاب می‌کند.
                    $j('#samyar_select_category').val(response.data.category).trigger('change');

                } else {
                    // نمایش خطا در صورت پیدا نشدن سرویس
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        html: response.data.message,
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    });
                }
            },
            error: function() {
                // نمایش خطای کلی در صورت مشکل در ارتباط
                Swal.fire({
                    title: kando_data.langs.an_error,
                    icon: 'error',
                    html: 'An unexpected error occurred. Please try again.',
                    showCloseButton: true,
                    confirmButtonText: kando_data.langs.ok,
                });
            },
            complete: function() {
                // همیشه حالت لودینگ را در انتها حذف کن
                $btn.removeClass('is-loading');
            }
        });
    }
}

//افزودن سفارش
function samyarShowOrderServices() {
    $j(document).on("change", "#samyar_select_category", function () {

        //reset basket
        const baskett = ({url, img, title}) => `<table class="shop_table woocommerce-checkout-review-order-table">
<thead>
<tr>
<th class="product-name">${kando_data.langs.service}</th>
            <th class="product-total">${kando_data.langs.charge}</th>
            </tr>
            </thead>
            <tbody>
            <tr class="cart_item">
            <td class="product-name">
            <span class="product-title">
                ${kando_data.langs.service_name}&nbsp;<strong class="product-quantity">× ${kando_data.langs.quantity} </strong></span>
            </td>
            <td class="product-total">
             0 
           </td>
            </tr>
           </tbody>
           <tfoot>
           
            <tr class="cart-subtotal" style="display: none">
            <th> ${kando_data.langs.total_price}</th>
           <td><span class="woocommerce-Price-amount amount">0&nbsp;<span class="woocommerce-Price-currencySymbol"></span></span></td>
             </tr>
           <tr class="cart-discount" style="display: none">
            <th>${kando_data.langs.cart_discount}</th>
            <td class="align-left" data-title="${kando_data.langs.cart_discount}">0</td>
            </tr>
            <tr class="order-total">
           <th>${kando_data.langs.payable_amount}</th>
            <td><strong><span class="woocommerce-Price-amount amount">0&nbsp;<span class="woocommerce-Price-currencySymbol"></span></span></strong></td>
           </tr>
            </tfoot>
            </table>`;
        $j('.new-order-form .kandopanel-factor-table').html([
            {url: '/foo', img: 'foo.png', title: 'Foo item'},
        ].map(baskett).join(''));


        // $j('.shop_table').html('');
        $j('.shop_table').slideDown(400, 'easeOutCubic');


        let Category_id = this.value;
        let form = $j('.new-api-form-outer');

        if (Category_id !== "0") {
            form.addClass('is-loading');
            form.find('.samyar-form-loading').fadeIn(200);

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {id: Category_id, action: 'samyar_get_services'},
                success: function (response) {

                    // ابتدا select را خالی کنید و گزینه پیش‌فرض را اضافه کنید
                    let $select = $j('#select-order-service select');
                    $select.html(''); // حذف گزینه‌های قبلی
                    $select.append(`<option value='0'>${kando_data.langs.select_service}</option>`);

                    const services_data = response.data.services;

                    let dataArray = Object.values(services_data);

                    // مرتب‌سازی گزینه‌ها بر اساس قیمت یا ترتیب
                    if (kando_data.select_service_order === "price") {
                        dataArray.sort(function (a, b) {
                            return a.price - b.price;
                        });
                    } else {
                        dataArray.sort(function (a, b) {
                            return a.order - b.order;
                        });
                    }

                    // ایجاد گزینه‌ها با استفاده از متدهای jQuery
                    dataArray.forEach(item => {
                        // 1. یک عنصر <option> جدید بسازید
                        let $option = $j('<option></option>');

                        // 2. مقدار (value) و متن نمایشی (text) آن را تنظیم کنید
                        $option.val(item.service_id);
                        $option.html(item.text); // متد .text() به طور خودکار کاراکترهای خاص را escape می‌کند

                        // 3. تمام ویژگی‌های data-* را با استفاده از .attr() تنظیم کنید
                        // این روش امن است و jQuery خودش مقادیر را مدیریت می‌کند
                        $option.attr('data-average', item.average);
                        $option.attr('data-min', item.min);
                        $option.attr('data-max', item.max);
                        $option.attr('data-type', item.type);
                        $option.attr('data-cancel', item.cancel);
                        $option.attr('data-refill', item.refill);
                        $option.attr('data-refill-period', item.refill_period);
                        $option.attr('data-link-type', item.link_type);
                        $option.attr('data-dripfeed', item.dripfeed);
                        $option.attr('data-price', item.price);
                        $option.attr('data-name', item.name);
                        $option.attr('data-speed', item.speed);
                        $option.attr('data-quality', item.quality);
                        $option.attr('data-description', item.description); // مشکل اینجا حل می‌شود
                        $option.attr('data-is-free', item.is_free);
                        $option.attr('data-free-number', item.free_number);
                        $option.attr('data-tags', item.tags);

                        // 4. گزینه ساخته شده را به select اضافه کنید
                        $select.append($option);
                    });

                    // *** پایان تغییرات اصلی ***

                    // قرار دادن گزینه‌ها در select
                    // $j('#select-order-service select').html(service_html);

                    // به‌روزرسانی توضیحات
                    $j('.new-order-form .new-ticket-help ul, .service-description .s-d-text').html(response.data.category_desc);

                    // نمایش select
                    $j('#select-order-service').slideDown(400, 'easeOutCubic');

                    // غیرفعال کردن حالت لودینگ
                    form.removeClass('is-loading');
                    form.find('.samyar-form-loading').fadeOut(200);

                    // مقداردهی اولیه Select2
                    // $j('#select-order-service select').select2();

                    if(kando_data.enable_id_name_order==1){
                        $j('#select-order-service select').select2({
                            templateResult: formatOption,
                            placeholder: kando_data.langs.select_service,
                            allowClear: true,
                            width: '100%',
                            templateSelection: formatSelection,
                            minimumResultsForSearch: Infinity,  // این خط جستجو رو کامل غیرفعال می‌کنه
                            containerCssClass: 'kando-select2-order-page-container-class',
                            dropdownCssClass: 'kando-select2-order-page-dropdown-class',
                            matcher: function (params, data) {
                                // اگر جستجو خالی باشد، همه گزینه‌ها را نشان بده
                                if ($j.trim(params.term) === '') {
                                    return data;
                                }

                                // جستجو بر اساس متن گزینه
                                if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) >= 0) {
                                    return data;
                                }

                                // جستجو بر اساس service_id
                                var serviceId = $j(data.element).val();
                                if (serviceId && serviceId.toString().toLowerCase().indexOf(params.term.toLowerCase()) >= 0) {
                                    return data;
                                }

                                // اگر هیچ‌کدام مطابقت نداشت، گزینه را نشان نده
                                return null;
                            }
                        });
                    }


                    function formatOption(option) {
                        if (!option.id) {
                            return option.text;
                        }

                        // دریافت مقادیر data-* از option
                        var $optionElement = $j(option.element);
                        var min = $optionElement.data('min');
                        var max = $optionElement.data('max');
                        var service_id = $optionElement.val();

                        // (توصیه) غلط املایی را بررسی کنید: 'avaerage' -> 'average'
                        var avgTime = $optionElement.data('average');

                        // ساخت HTML سفارشی
                        // ۱. div اینجا باز می‌شود
                        var detailsHtml = '';

                        // اگر service_id برابر 0 نباشد، آن را نمایش بده
                        var serviceIdHtml = '';
                        if (service_id != 0) {
                            serviceIdHtml = '<span class="st-id">' + service_id + '</span> ';
                        }

                        // بازگرداندن نتیجه نهایی
                        var $option = $j(
                            '<div>' + serviceIdHtml + option.text + '</div>' + detailsHtml
                        );
                        return $option;
                    }

                    function formatSelection(option) {
                        if (!option.id) {
                            return option.text;
                        }

                        // دریافت شناسه سرویس از option
                        var $optionElement = $j(option.element);
                        var service_id = $optionElement.val();

                        // اگر service_id برابر 0 نباشد، آن را نمایش بده
                        if (service_id != 0) {
                            return $j('<span><span class="st-id">' + service_id + '</span> ' + option.text + '</span>');
                        }

                        // اگر service_id برابر 0 باشد، فقط متن گزینه را نمایش بده
                        return option.text;
                    }


                    // ------------------------------------------------------------------
                    // 🚀 شروع بلوک جدید و حیاتی برای انتخاب هوشمند سرویس
                    // این قسمت جایگزین منطق قبلی شما برای انتخاب سرویس می‌شود.
                    // ------------------------------------------------------------------

                    // 1. مقدار سرویس از پیش انتخاب شده را از input مخفی بخوان
                    var preSelectedServiceId = $j('#kando_selected_service').val();

                    // 2. بررسی کن که آیا یک سرویس از طریق URL مشخص شده است یا خیر
                    if (preSelectedServiceId && preSelectedServiceId !== '') {
                        // 3. بررسی کن که آیا سرویس مشخص شده در لیست جدید وجود دارد
                        if ($select.find('option[value="' + preSelectedServiceId + '"]').length > 0) {
                            // اگر وجود داشت، آن را انتخاب کن
                            $select.val(preSelectedServiceId);
                        } else {
                            // اگر سرویس مشخص شده در لیست نبود، اولین سرویس موجود را به عنوان جایگزین انتخاب کن
                            let firstServiceOption = $select.find('option[value!="0"]:first');
                            if (firstServiceOption.length) {
                                $select.val(firstServiceOption.val());
                            }
                        }

                        // 4. مقدار input مخفی را خالی کن تا در انتخاب‌های بعدی کاربر تداخل ایجاد نکند
                        $j('#kando_selected_service').val('');

                    } else {
                        // 5. اگر هیچ سرویسی از URL نیامده بود، اولین سرویس موجود در لیست را به عنوان پیش‌فرض انتخاب کن
                        let firstServiceOption = $select.find('option[value!="0"]:first');
                        if (firstServiceOption.length) {
                            $select.val(firstServiceOption.val());
                        }
                    }

                    // 6. در نهایت، رویداد 'change' را فراخوانی کن تا بقیه فرم (قیمت، توضیحات و...) آپدیت شود
                    // این کار را فقط یک بار در انتها و پس از تعیین مقدار نهایی انجام می‌دهیم
                    $select.trigger('change');

                    // ------------------------------------------------------------------
                    // 🔚 پایان بلوک جدید
                    // ------------------------------------------------------------------

                    // انتخاب اولین گزینه غیر از 0
                    /*
                    let selectElement = $j('#select-order-service select');
                    var kando_selected_service = $j('#kando_selected_service').val();

                    if (kando_selected_service === "") {
                        if (selectElement.find('option').length > 1) {
                            let firstNonZeroOption = selectElement.find('option:not([value="0"]):first');
                            if (firstNonZeroOption.length) {
                                selectElement.val(firstNonZeroOption.val()).trigger('change');
                            }
                        }
                    } else {
                        selectElement.val(kando_selected_service).trigger('change');
                    }

                     */


                    //select gateways
                    // kandoToggleCardSelect();
                },
                error: function () {
                    form.removeClass('is-loading');
                    form.find('.samyar-form-loading').fadeOut(200);
                }
            });
        }
    });
}

function samyarShowServiceInfo() {
    // $j('#select-order-service select').on('change', function () {
    $j(document).on("change", "#select-order-service select", function () {
        let service_id = this.value;
        let _dripfeed = $j(this).children("option:selected").attr("data-dripfeed");
        let _service_type = $j(this).children("option:selected").attr("data-type");
        let average_time = $j(this).children("option:selected").attr("data-average");
        let table = $j('.samyar_order_table');

        //start
        $j(".new-order-form .order-default-quantity input[name=quantity]").attr("disabled", false);
        $j(".new-order-form .order-usernames-custom").addClass("d-none");
        $j(".new-order-form .order-comments-custom-package").addClass("d-none");

        /*----------  reset quantity  ----------*/
        $j(".new-order-form input[name=service_price]").val();
        $j(".new-order-form input[name=service_min]").val();
        $j(".new-order-form input[name=service_max]").val();
        $j(".new-order-form #order-average-time").val();

        //reset basket
        const baskettt = ({url, img, title}) => `<table class="shop_table woocommerce-checkout-review-order-table">
<thead>
<tr>
<th class="product-name">${kando_data.langs.service}</th>
            <th class="product-total">${kando_data.langs.charge}</th>
            </tr>
            </thead>
            <tbody>
            <tr class="cart_item">
            <td class="product-name">
            <span class="product-title">
               ${kando_data.langs.service_name}&nbsp;<strong class="product-quantity">× ${kando_data.langs.quantity} </strong></span>
            </td>
            <td class="product-total"> 0 </td>
            </tr>
           </tbody>
           <tfoot>
           
            <tr class="cart-subtotal" style="display: none">
            <th> ${kando_data.langs.total_price}</th>
           <td><span class="woocommerce-Price-amount amount">0&nbsp;<span class="woocommerce-Price-currencySymbol"></span></span></td>
             </tr>
           <tr class="cart-discount" style="display: none">
            <th>${kando_data.langs.cart_discount}</th>
            <td class="align-left" data-title="${kando_data.langs.cart_discount}">0</td>
            </tr>
            <tr class="order-total">
           <th>${kando_data.langs.payable_amount}</th>
            <td><strong><span class="woocommerce-Price-amount amount">0&nbsp;<span class="woocommerce-Price-currencySymbol"></span></span></strong></td>
           </tr>
            </tfoot>
            </table>`;
        $j('.new-order-form .kandopanel-factor-table').html([
            {url: '/foo', img: 'foo.png', title: 'Foo item'},
        ].map(baskettt).join(''));

        $j('.shop_table').slideDown(400, 'easeOutCubic');


        // تنظیم مقدار .ajaxQuantity اگر GetQuantity وجود دارد
// تنظیم مقدار .ajaxQuantity اگر GetQuantity وجود دارد
        if (jQuery(".ajaxQuantity").length > 0 && typeof GetQuantity !== 'undefined' && GetQuantity) {
            jQuery(".ajaxQuantity").val(GetQuantity).trigger('input');
        } else {
            jQuery(".new-order-form .order-default-quantity input[name=quantity]").val('');
        }


        // let _total_charge = 0;
        // let _currency_symbol = $j(".new-order-form input[name=currency_symbol]").val();
        // $j(".new-order-form input[name=total_charge]").val(_total_charge);
        // $j(".new-order-form .total_charge span").html(_total_charge +' '+ _currency_symbol);//morteza
        switch (_service_type) {
            case "subscriptions":
                $j(".new-order-form input[name=sub_expiry]").val('');

                $j(".new-order-form .order-default-link").addClass("d-none");
                $j(".new-order-form .order-default-quantity").addClass("d-none");
                $j(".new-order-form #result_total_charge").addClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").removeClass("d-none");

                // $j('.kando_show_factor').show();

                // console.log(_service_type);
                // if(type !== "" && type=="subscriptions"){
                // $j('ul.payment_methods').slideUp(400, 'easeOutCubic');
                // }
                break;

            case "custom_comments":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-comments").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-default-quantity input[name=quantity]").attr("disabled", true);

                $j(".new-order-form .order-subscriptions").addClass("d-none");
                break;

            case "custom_comments_package":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-comments-custom-package").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-default-quantity").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                $j('.kando_show_factor').show();
                break;

            //add for hivepanel
            case "mentions":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-usernames-custom").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");
                break;

            case "mentions_with_hashtags":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-usernames").removeClass("d-none");
                $j(".new-order-form .order-hashtags").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;

            case "mentions_custom_list":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-usernames-custom").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-default-quantity input[name=quantity]").attr("disabled", true);

                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;

            case "mentions_hashtag":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-hashtag").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;

            case "mentions_user_followers":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-username").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");
                break;

            case "mentions_media_likers":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-media").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;

            case "package":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");


                $j(".new-order-form .order-default-quantity").addClass("d-none");
                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                $j('.kando_show_factor').show();


                sendOrderFormData(service_id, 1000, table,_service_type);
                break;



            case "comment_likes":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form .order-username").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");

                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;

            case "poll":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");
                $j(".new-order-form .order-poll").removeClass("d-none");


                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;

            case "invites_from_groups":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");
                $j(".new-order-form .order-groups").removeClass("d-none");


                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;

            case "comment_replies":
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");
                $j(".new-order-form .order-username").removeClass("d-none");
                $j(".new-order-form .order-comments").removeClass("d-none");

                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                // $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                // $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");
                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;


            default:
                $j(".new-order-form .order-default-link").removeClass("d-none");
                $j(".new-order-form .order-default-quantity").removeClass("d-none");
                $j(".new-order-form #result_total_charge").removeClass("d-none");


                $j(".new-order-form .order-comments").addClass("d-none");
                $j(".new-order-form .order-usernames").addClass("d-none");
                $j(".new-order-form .order-hashtags").addClass("d-none");
                $j(".new-order-form .order-username").addClass("d-none");
                $j(".new-order-form .order-hashtag").addClass("d-none");
                $j(".new-order-form .order-media").addClass("d-none");
                $j(".new-order-form .order-groups").addClass("d-none");
                $j(".new-order-form .order-poll").addClass("d-none");

                $j(".new-order-form .order-subscriptions").addClass("d-none");

                break;
        }

        if (_dripfeed === '1') {
            $j(".new-order-form .drip-feed-option").removeClass("d-none");
        } else {
            $j(".new-order-form .drip-feed-option").addClass("d-none");
        }
        //end


        let form = $j('.new-api-form-outer');

        if (service_id !== "0") {
            let service_name = $j(this).children("option:selected").text();
            let min = $j(this).children("option:selected").attr("data-min");
            let max = $j(this).children("option:selected").attr("data-max");
            var price = $j(this).children("option:selected").attr("data-price");
            var is_free = $j(this).children("option:selected").attr("data-is-free");
            var description = $j(this).children("option:selected").attr("data-description");
            var free_number = $j(this).children("option:selected").attr("data-free-number");
            var cancel = $j(this).children("option:selected").attr("data-cancel");
            var refill = $j(this).children("option:selected").attr("data-refill");
            var refill_period = $j(this).children("option:selected").attr("data-refill-period");
            var link_type = $j(this).children("option:selected").attr("data-link-type");
            var link_quality = $j(this).children("option:selected").attr("data-quality") || '-';
            var link_speed = $j(this).children("option:selected").attr("data-speed") || '-';
            // let price_format = Intl.NumberFormat('fa-IR', {}).format(price);
            let average_time = $j(this).children("option:selected").attr("data-average");
            let tags = $j(this).children("option:selected").attr("data-tags");

            let average_time_display = "";
            let price_format = kando_number_format(price);
            if (
                kando_data.enable_average_time === "0" ||
                average_time == "" ||
                average_time === "false" ||
                average_time === undefined
            ) {
                average_time = "";
                average_time_display = "d-none";
            }

            if (average_time !== "" && kando_data.enable_average_time) {
                $j('.order-average-time').removeClass("d-none");
                $j('#order-average-time').val(average_time);
            } else {
                $j('.order-average-time').addClass("d-none");
            }


            let price_per_1 = price / 1000;
            // price_per_1 = Intl.NumberFormat('fa-IR', {}).format(price_per_1);
            price_per_1 = kando_number_format(price_per_1);


            //TODO این سرعت رو کند میکنه بهبودش بده
            // let description = get_service_description(service_id);
            // let description = "";

            // تعیین متن بر اساس مقدار refill
            var refillText = refill == 1 ? '<span style="color:#4CAF50">' + kando_data.langs.yes + '</span>' : '<span style="color:#E93E3E">' + kando_data.langs.no + '</span>';
            var cancelText = cancel == 1 ? '<span style="color:#4CAF50">' + kando_data.langs.yes + '</span>' : '<span style="color:#E93E3E">' + kando_data.langs.no + '</span>';


            // link_quality = link_quality == "" ? '-' : link_quality;
            // link_speed = link_speed == "" ? '-' : link_speed;

            let services = [];

            {
                // Define all possible services with their corresponding option names
                const allServices = [
                    {
                        label: kando_data.langs.min,
                        icon: 'elegant-icon arrow_carrot-down',
                        text: `<span data-id="serviceMin">${numberFormat(min)}</span>`,
                        option_name: 'enable_service_min'
                    },
                    {
                        label: kando_data.langs.max,
                        icon: 'elegant-icon arrow_carrot-up',
                        text: `<span data-id="serviceMax">${numberFormat(max)}</span>`,
                        option_name: 'enable_service_max'
                    },
                    {
                        label: kando_data.langs.quality,
                        icon: 'elegant-icon icon_star',
                        text: `<span data-id="serviceQuality">${link_quality}</span>`,
                        option_name: 'enable_service_quality'
                    },
                    {
                        label: kando_data.langs.speed,
                        icon: 'elegant-icon icon_shield',
                        text: `<span data-id="serviceSpeed">${link_speed}</span>`,
                        option_name: 'enable_service_speed'
                    },
                    {
                        label: kando_data.langs.guarantee,
                        icon: 'elegant-icon icon_check',
                        text: `<span data-id="serviceRefill">${refill_period}</span>`,
                        option_name: 'enable_service_refill'
                    },
                    {
                        label: kando_data.langs.link,
                        icon: 'elegant-icon icon_link_alt',
                        text: `<span data-id="serviceLink">${link_type}</span>`,
                        option_name: 'enable_service_link'
                    },
                    {
                        label: kando_data.langs.cancel_button,
                        icon: 'elegant-icon icon_stop_alt',
                        text: `<span id="cancel_text">${cancelText}</span>`,
                        option_name: 'enable_service_cancel_button'
                    },
                    {
                        label: kando_data.langs.refill_button,
                        icon: 'elegant-icon icon_refresh',
                        text: `<span id="refill_text">${refillText}</span>`,
                        option_name: 'enable_service_refill_button'
                    },
                ];

                // Filter services based on settings from kando_data
                services = allServices.filter(service => kando_data.services_settings[service.option_name] == 1);
            }

            const renderServices = (services) => {
                return services.map(service => `
        <div class="kt-col-md-6 kt-col-xs-6 mb-4 px-10">
            <div class="form-label">${service.label}</div>
            <div class="desc-list">
                <div class="icon">
                    <i class="${service.icon}"></i>
                </div>
                <div class="text">${service.text}</div>
            </div>
        </div>
    `).join('');
            };

            const service_info = renderServices(services);

            //set service info
            $j('.service-info-box .dashboard-posts-title').html(service_name);
            $j('.service-info-box .dashboard-posts-list .kt-row.service-info-container').html(service_info);
            $j('.help-block.min-max').html(kando_data.langs.min + "  " + numberFormat(min) + " - " + kando_data.langs.max + "  " + numberFormat(max));


// START: کد جدید برای نمایش صحیح تگ‌ها
// =========================================================================

            var displayArea = $j('.help-block.service-tags');
            displayArea.empty(); // ابتدا تگ‌های قبلی را پاک کن

            if (tags && tags.length > 2) {
                try {
                    // ۱. رشته کدگذاری شده را به رشته عادی تبدیل کن
                    var decodedString = $j('<textarea />').html(tags).text();

                    // ۲. رشته JSON را به آرایه جاوااسکریپت تبدیل کن
                    var tagsArray = JSON.parse(decodedString);

                    // --- اصلاح اینجاست ---
                    // بررسی کن که tagsArray هم وجود داشته باشد، هم از نوع آرایه باشد، و هم خالی نباشد
                    if (tagsArray && Array.isArray(tagsArray) && tagsArray.length > 0) {

                        var htmlOutput = '';

                        // ۳. روی تگ‌ها حلقه بزن و HTML مورد نظر را بساز
                        $j.each(tagsArray, function(index, tag) {

                            // (اختیاری اما بسیار پیشنهاد می‌شود)
                            // بررسی کنید که خودِ 'tag' در داخل آرایه هم یک آبجکت معتبر باشد
                            if (tag && typeof tag === 'object') {
                                var iconClass = tag.icon ? tag.icon : '';
                                htmlOutput += '<span class="button service-tag ' + tag.background_color + '">' +
                                    '<i class="' + iconClass + '"></i> ' +
                                    tag.name +
                                    '</span>';
                            }
                        });

                        // ۴. نتیجه نهایی را نمایش بده
                        displayArea.html(htmlOutput);
                    }
                    // --- پایان اصلاح ---

                } catch (e) {
                    console.error("خطا در پردازش تگ‌های سرویس:", e);
                }
            }

// =========================================================================
// END: کد جدید
            // جایگزینی خطوط جدید (\n) با تگ <br>
            // const formattedDescription = description.replace(/\n/g, '<br>');

            // نمایش متن در یک عنصر HTML
            $j('.desc-list.description').hide();
            $j('.desc-list.description').html('');
            if (description !== "") {
                $j('.desc-list.description').html(description);
                $j('.desc-list.description').show();
            }

            $j('.new-order-form .new-ticket-help ul,.service-description .s-d-text').html('');
            if (description !== "" && $j('.s-d-text').length > 0) {
                $j('.new-order-form .new-ticket-help ul,.service-description .s-d-text').html(description);
                $j('.new-order-form .new-ticket-help ul,.service-description .s-d-text').show();
            }

            $j('#insert-order-data').slideDown(400, 'easeOutCubic');

        } else {
            $j('.new-ticket-help ul').html('<li>${kando_data.langs.service_description_placeholder}</li>');
        }
        ;

    });
}


function get_service_description(service_id) {
    var jqXHR = $j.ajax({
        url: kando_data.ajaxurl,
        type: 'post',
        async: false,
        data: {service_id: service_id, action: 'samyar_get_service_description'},
        success: function (response) {
            // description = response;
        },
        error: function () {

        }
    });

    return jqXHR.responseText;
    // return description;
}

function samyarProccessOrderPrice() {
    $j(document).on("input", ".ajaxQuantity", function () {
        let that = $j(this);
        let quantity = that.val();
        let total_quantity = "";
        let service_id = $j("#select-order-service select option:selected").val();
        let table = $j('.samyar_order_table');
        let min = $j("#select-order-service select option:selected").data('min');
        let max = $j("#select-order-service select option:selected").data('max');
        let type = $j("#select-order-service select option:selected").data('type');
        if (quantity < min || max < quantity) {
            that.css("border-color", "#f35f5f");
        } else {
            that.css("border-color", "#7ccc77");
        }


        let is_drip_feed = $j(".new-order-form input[name=is_drip_feed]:checked").val();
        if (is_drip_feed) {
            let runs = $j(".new-order-form input[name=runs]").val();
            let interval = $j(".new-order-form input[name=interval]").val();
            total_quantity = runs * quantity;
            if (total_quantity != "") {
                $j(".new-order-form input[name=total_quantity]").val(total_quantity);
            }
        } else {
            total_quantity = quantity;
        }


        if (total_quantity > 0) {
            $j('.kando_show_factor').show();
        } else {
            $j('.kando_show_factor').hide();
        }


        sendOrderFormData(service_id, total_quantity, table, type);
    });

    // callback ajax_custom_comments
    $j(document).on("keyup", ".ajax_custom_comments", function () {
        let table = $j('.samyar_order_table');
        let quantity = $j(".new-order-form .order-comments textarea[name=comments]").val();
        if (quantity == "") {
            quantity = 0;
        } else {
            quantity = quantity.split("\n").length;
        }
        let service_id = $j("#select-order-service select option:selected").val();
        $j(".new-order-form .order-default-quantity input[name=quantity]").val(quantity);


        if (quantity > 0) {
            $j('.kando_show_factor').show();
        } else {
            $j('.kando_show_factor').hide();
        }


        sendOrderFormData(service_id, quantity, table);
    })

    // callback ajax_custom_lists
    $j(document).on("keyup", ".ajax_custom_lists", function () {
        let quantity = 0;
        let table = $j('.samyar_order_table');
        let _quantity = $j(".new-order-form .order-usernames-custom textarea[name=usernames_custom]").val();

        if (_quantity === "") {
            quantity = 0;
        } else {
            quantity = _quantity.split("\n").length;
        }

        let service_id = $j("#select-order-service select option:selected").val();

        $j(".new-order-form .order-default-quantity input[name=quantity]").val(quantity);

        if (quantity > 0) {
            $j('.kando_show_factor').show();
        } else {
            $j('.kando_show_factor').hide();
        }

        sendOrderFormData(service_id, quantity, table);
    })

    // callback ajaxDripFeedRuns
    $j(document).on("input", ".ajaxDripFeedRuns", function () {
        let table = $j('.samyar_order_table');
        let that = $j(this);
        let runs = that.val();
        let service_id = $j("#select-order-service select option:selected").val();
        let quantity = $j(".new-order-form input[name=quantity]").val();
        let total_quantity = "";
        // let service_max    = $j("#order_resume input[name=service_max]").val();
        // let service_min    = $j("#order_resume input[name=service_min]").val();
        // let service_price  = $j("#order_resume input[name=service_price]").val();
        let is_drip_feed = $j(".new-order-form input[name=is_drip_feed]:checked").val();
        if (is_drip_feed) {
            let interval = $j(".new-order-form input[name=interval]").val();
            total_quantity = runs * quantity;
            if (total_quantity != "") {
                $j(".new-order-form input[name=total_quantity]").val(total_quantity);
            }
        } else {
            total_quantity = quantity;
        }

        if (total_quantity > 0) {
            $j('.kando_show_factor').show();
        } else {
            $j('.kando_show_factor').hide();
        }

        sendOrderFormData(service_id, total_quantity, table);
        // let total_charge = (total_quantity != "" && service_price != "") ? (total_quantity * service_price)/1000 : 0;
        // let currency_symbol = $j("#new_order input[name=currency_symbol]").val();
        // $j(".new-order-form input[name=total_charge]").val(total_charge);
        // $j(".new-order-form .total_charge span").html(total_charge +' '+ currency_symbol);//morteza
    })

    //subscriptions
    var inputs = "input[name=sub_max], input[name=sub_old_posts], input[name=sub_posts]";
    $j(document).on("input", inputs, function () {
        // let that = $j(this);
        // let quantity = that.val();
        let total_quantity = "";
        let service_id = $j("#select-order-service select option:selected").val();
        let table = $j('.samyar_order_table');

        let type = $j("#select-order-service select option:selected").data('type');
        let sub_max = parseInt($j("input[name=sub_max]").val(), 10);
        let sub_old_posts = parseInt($j("input[name=sub_old_posts]").val(), 10);
        let sub_posts = parseInt($j("input[name=sub_posts]").val(), 10);

        total_quantity = sub_max * (sub_old_posts + sub_posts);

        if (total_quantity > 0) {
            $j('.kando_show_factor').show();
        } else {
            $j('.kando_show_factor').hide();
        }

        sendOrderFormData(service_id, total_quantity, table, type);
    });
}

function sendOrderFormData(service_id, quantity, place, type = "") {

    let user_credit, total_service, total_service_format;
    let numberToWords = "";
    let display_wallet_payment = "none";
    let display_total_payment = "";
    let show_gateways = true;
    const data = [];
    place.addClass('is-loading');
    place.find('.samyar-form-loading').fadeIn(200);
    let price = $j("#select-order-service select").children("option:selected").attr("data-price");
    let service_name = $j("#select-order-service select").children("option:selected").attr("data-name");

    if (typeof kando_data.wallet === 'undefined') {
        user_credit = 0;
    } else {
        user_credit = kando_data.wallet;
    }

    if (kando_data.currency.selected_currency === "IRT") {
        total_service = Math.floor((price / 1000) * quantity)
    } else {
        total_service = (price / 1000) * quantity;
    }

    if (type !== "" && type == "package") {
        quantity = 1;
    }

    total_service_format = kando_number_format(total_service);
    // Intl.NumberFormat('fa-IR', {}).format(total_service);
    if (user_credit > 0) {//اگر اعتبار در کیف پول کاربر بزرگتر از صفر بود
        // چک می کنیم ببینیم آیا کیف پول، پول سرویس رو جواب میده یا نه
        if (total_service > user_credit) {//اگر مبلغ سفارش بالاتر از اعتبار کاربر بود
            if (kando_data.currency.selected_currency === "IRT") {
                data['total_payment'] = Math.floor(total_service - user_credit);//مبلغ قابل پرداخت
            } else {
                data['total_payment'] = total_service - user_credit;//مبلغ قابل پرداخت
            }

            // data['total_payment_format'] = Intl.NumberFormat('fa-IR', {}).format(Math.floor(data['total_payment']));//مبلغ قابل پرداخت
            data['total_payment_format'] = kando_number_format(data['total_payment']);//مبلغ قابل پرداخت

            if (kando_data.currency.selected_currency === "IRT") {
                data['wallet_payment'] = Math.floor(user_credit);//کل کیف پول کاربر کسر میشه
            } else {
                data['wallet_payment'] = user_credit;//کل کیف پول کاربر کسر میشه
            }

            // data['wallet_payment_format'] = Intl.NumberFormat('fa-IR', {}).format(Math.floor(user_credit));//کل کیف پول کاربر کسر میشه
            data['wallet_payment_format'] = kando_number_format(user_credit);//کل کیف پول کاربر کسر میشه
            numberToWords = Num2persian(data['total_payment']);
        } else if (total_service === user_credit) {//اگر مقدار کیف پول با سرویس مساوی بود
            if (kando_data.currency.selected_currency === "IRT") {
                data['wallet_payment'] = Math.floor(user_credit); //مبلغی که از کیف پول باید کسر بشه
            } else {
                data['wallet_payment'] = user_credit; //مبلغی که از کیف پول باید کسر بشه
            }

            // data['wallet_payment_format'] = Intl.NumberFormat('fa-IR', {}).format(Math.floor(user_credit)); //مبلغی که از کیف پول باید کسر بشه
            data['wallet_payment_format'] = kando_number_format(user_credit); //مبلغی که از کیف پول باید کسر بشه

            data['total_payment'] = 0;//مبلغ قابل پرداخت
            data['total_payment_format'] = 0;//مبلغ قابل پرداخت

            display_total_payment = "none";
        } else {//اگر مقدار کیف پول از مقدار سرویس بیشتر بود
            if (kando_data.currency.selected_currency === "IRT") {
                data['wallet_payment'] = Math.floor(total_service); //مبلغی که از کیف پول باید کسر بشه
            } else {
                data['wallet_payment'] = total_service; //مبلغی که از کیف پول باید کسر بشه
            }

            // data['wallet_payment_format'] = Intl.NumberFormat('fa-IR', {}).format(Math.floor(total_service)); //مبلغی که از کیف پول باید کسر بشه
            data['wallet_payment_format'] = kando_number_format(total_service); //مبلغی که از کیف پول باید کسر بشه


            data['total_payment'] = 0;//مبلغ قابل پرداخت
            data['total_payment_format'] = 0;//مبلغ قابل پرداخت

            display_total_payment = "none";
        }
        display_wallet_payment = "";
    } else {
        //اگر کیف پول کلا صفر بود مبلغ سرویس و مبلغ قابل پرداخت یکی هست
        data['wallet_payment'] = 0;
        if (kando_data.currency.selected_currency === "IRT") {
            data['total_payment'] = Math.floor(total_service);
        } else {
            data['total_payment'] = total_service;
        }

        // data['total_payment_format'] = Intl.NumberFormat('fa-IR', {}).format(Math.floor(total_service));
        data['total_payment_format'] = kando_number_format(total_service);
        numberToWords = Num2persian(data['total_payment']);
        // dasplay_wallet_payment = "none";
    }

    var selected_currency = kando_data.currency.selected_currency;
    if (selected_currency !== "IRT") {
        display_total_payment = "none";
    }

    const basket_html = ({url, img, title}) => `<table class="shop_table">
            <thead>
            <tr>
                <th class="product-name">${kando_data.langs.service}</th>
                <th class="product-total">${kando_data.langs.charge}</th>
            </tr>
            </thead>
            <tbody>
            <tr class="cart_item">
                <td class="product-name">
                            <span class="product-title">
							    ${service_name}&nbsp;<strong class="product-quantity">× ${quantity} </strong>	</span>						                                </span>
                </td>
                <td class="product-total">
                    ${total_service_format}
                </td>
            </tr>
            </tbody>
            <tfoot>

            <tr class="cart-discount" style="display: ${display_wallet_payment}">
                <th>${kando_data.langs.deduct_from_wallet}</th>
                <td class="align-left" data-title="${kando_data.langs.wallet_credit}">${data['wallet_payment_format']} </td>
            </tr>

            <tr class="order-total">
                <th>${kando_data.langs.payable_amount}</th>
                <td><strong><span class="woocommerce-Price-amount amount">${data['total_payment_format']}&nbsp;<span class="woocommerce-Price-currencySymbol"></span></span></strong></td>
            </tr>

            <tr style="display: ${display_total_payment}">
                <th colspan="2">${kando_data.langs.in_letters}<strong><span class="woocommerce-Price-amount amount">${numberToWords}&nbsp;<span class="woocommerce-Price-currencySymbol"></span>${kando_base_rate_text(kando_data.base_rate)}</span></strong></th>
            </tr>
            </tfoot>
        </table> `;
    $j('.new-order-form .kandopanel-factor-table').html([
        {url: '/foo', img: 'foo.png', title: 'Foo item'},
    ].map(basket_html).join(''));

    show_gateways = data['total_payment'] === 0 ? false : true;
    if (show_gateways === false) {
        $j('div.kando-gateways-list').slideUp(400, 'easeOutCubic');
        // $j('ul.payment_methods').hide();
    } else {
        $j('div.kando-gateways-list').slideDown(400, 'easeOutCubic');
        // $j('ul.payment_methods').show();
    }


    var sum = Number(data['total_payment']) + Number(data['wallet_payment']);
    if (isNaN(sum)) {
        $j(".final-price-number").html(kando_data.langs.select_category);
    } else {
        $j(".final-price-number").html(kando_number_format(sum));
    }


}

function SamyarAjaxNewOrder() {

    // $j('.new-order-form').submit(function () {
    $j(document).on("click", ".new-order-form #place_order", function () {
        var $this = $j(".new-order-form");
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
                                    html: response.data?.message || kando_data.langs.an_error,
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

function SamyarAjaxMassOrder() {

    // $j('.new-order-form').submit(function () {
    $j(document).on("click", ".mass-order-form #place_order", function () {
        var $this = $j(".mass-order-form");
        var $btn = $j(this);

        var _data = $this.find("input[name!=mass_order]").serialize();
        var _mass_order_array = [];
        var _mass_orders = $this.find("textarea[name=mass_order]").val();
        if (_mass_orders.length > 0) {
            _mass_orders = _mass_orders.split(/\n/);
            for (var i = 0; i < _mass_orders.length; i++) {
                // only push this line if it contains a non whitespace character.
                if (/\S/.test(_mass_orders[i])) {
                    _mass_order_array.push($j.trim(_mass_orders[i]));
                }
            }
        }

        _data = _data + '&' + $j.param({mass_order: _mass_order_array});

        if (!$btn.hasClass('clicked') && !$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');
            $btn.addClass('clicked');
            // $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: _data,
                success: function (response) {

                    if (isJson(response)) {//اگر نوعش جیسون هست یعنی خطایی رخ داده و خطا رو نشون بده
                        //اگر مرحله شروع پرداخت موفقیت آمیز بود به درگاه پرداخت برو
                        if (response.success) {
                            setTimeout(function () {
                                Swal.fire({
                                    title: kando_data.langs.successful,
                                    icon: 'success',
                                    html: response.data.message,
                                    showCloseButton: true,
                                    confirmButtonText: kando_data.langs.ok,
                                })
                                if (response.data.url !== undefined) {
                                    window.location = response.data.url;
                                }

                            }, 2000);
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
                    } else {// در غیر اینصورت جدول خدمات رو بر گردون

                        // $j(this).closest( "form" ).find( ".process-link-result")
                        $this.closest("form").find("#kando-mass-errors").slideUp(400, 'easeInOutCubic', function () {
                            $j(this).empty().html(response).slideDown(500, 'easeInOutCubic');
                        });
                        $btn.removeClass('is-loading');
                        $btn.removeClass('clicked');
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

function SamyarAjaxShowOrderForm() {

    $j(document).on('click', '.samyar-show-order-form', function () {
        $j(".kt-send-package-modal .kt-modal-content").html('');
        let service_id = $j(this).attr('data-service');
        let cat_id = $j(this).attr('data-cat');
        let type = $j(this).attr('data-type');
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'GET',
            data: {service_id: service_id, cat_id: cat_id, type: type, action: 'samyar_show_order_form'},
            beforeSend: function () {
                $j(".kt-send-package-modal .kt-modal-content").html("<span class='is-loading'><div class='samyar-form-loading' style='display: block;'></div></span>");
            },
            success: function (response) {
                // if (response.success) {
                $j(".kt-send-package-modal .kt-modal-content").html(response);
                setCategoryAndServiceValue(cat_id,service_id);
                // }
            },
            error: function () {
            }
        });


    });

}

function setCategoryAndServiceValue(catId,serviceId){

        if (catId && $j('#samyar_select_category').find('option[value="' + catId + '"]').length > 0) {
            $j('#samyar_select_category').val(catId);
        } else {
            console.warn('مقدار cat_id معتبر نیست یا در گزینه‌ها وجود ندارد.');
        }

    // انتخاب سرویس
    if (serviceId && $j('#samyar_select_service').find('option[value="' + serviceId + '"]').length > 0) {
        $j('#samyar_select_service').val(serviceId).trigger('change');
        $j('#select-order-service').show();
    } else {
        console.warn('مقدار service_id معتبر نیست یا در گزینه‌ها وجود ندارد.');
    }

}

function SamyarAjaxGetOrders() {
    $j('.get-orders-form').submit(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.samyar-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                dataType: 'json', // بهتر است نوع داده مورد انتظار را مشخص کنید
                data: $this.serialize(),
                success: function (response) {
                    // بررسی اینکه آیا پاسخ موفقیت‌آمیز است
                    if (response.success) {
                        // قرار دادن محتوای HTML که از سرور آمده در باکس مورد نظر
                        $j('.dashboard-tickets-box').html(response.data.html);
                    } else {
                        // نمایش خطا در صورت عدم موفقیت
                        Swal.fire({
                            title: kando_data.langs.an_error,
                            icon: 'error',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        });
                    }
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                },
                error: function () {
                    // مدیریت خطاهای کلی ارتباط با سرور
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        html: 'An unexpected error occurred. Please try again.', // یک پیام خطای عمومی
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    });
                    $this.removeClass('is-loading');
                    $this.find('.samyar-form-loading').fadeOut(200);
                }
            });
        }
        return false;
    });
}


$j(document).on("click", ".is_drip_feed", function () {
    let _is_drip_feed = $j(".new-order-form input[name=is_drip_feed]:checked").val();
    if (_is_drip_feed) {
        $j('#drip-feed').slideDown("slow");
    } else {
        $j('#drip-feed').slideUp("slow");
    }
});

function SamyarAjaxProcessLink() {
    // $j('.process-link').click(function () {
    $j(document).on("click", ".process-link", function () {
        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            // var link = $j(".new-order-form [name='link']").val();
            var link = $j(this).closest("form").find("[name='link']").val();


            $this.addClass('clicked');
            $this.addClass('is-loading');


            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_process_link',
                    link: link,
                },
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

                        // $j(this).closest( "form" ).find( ".process-link-result")
                        $this.closest("form").find(".process-link-result").slideUp(400, 'easeInOutCubic', function () {
                            $j(this).empty().html(response).slideDown(500, 'easeInOutCubic');
                        });
                    }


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
                                            $j('#order-' + order_id).slideUp(500, 'easeInOutCubic');
                                        }
                                        */
                    $this.removeClass('is-loading');
                    $this.removeClass('clicked');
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

$j(document).on('click', '.kando-select-order', function () {
    var $btn = $j(this);
    $j(".kando-select-order").removeClass('multi-btn');
    $btn.addClass('multi-btn');
    var type = $btn.attr('href');
    // console.log(type);
    if (type === "#new_order") {
        $j("form.new-order-form").show();
        $j("form.mass-order-form").hide();
    } else {
        $j("form.new-order-form").hide();
        $j("form.mass-order-form").show();
    }

    return false;
});


if ($j('#samyar_select_category').length > 0) {
    var allOptions = $j('#samyar_select_category').html();

    // تابع برای انتخاب و trigger کردن اولین گزینه
    function selectAndTriggerFirstOption() {
        var $firstOption = $j('#samyar_select_category option:first');
        if ($firstOption.length) {
            $j('#samyar_select_category').val($firstOption.val()).trigger('change');
        }
    }

    // در ابتدای بارگذاری صفحه، اولین گزینه را انتخاب و trigger می‌کنیم
    selectAndTriggerFirstOption();

    $j(document).on('click', '.brand-category', function(event) {
        event.preventDefault();
        var brandId = $j(this).data('id');

        // بازیابی تمام گزینه‌ها
        $j('#samyar_select_category').html(allOptions);

        if (brandId !== 'all' && brandId !== 'others') {
            $j('#samyar_select_category option').each(function() {
                var optionBrand = $j(this).data('brand');
                if (optionBrand != brandId) {
                    $j(this).remove();
                }
            });
        }
        else if (brandId === 'others') {
            $j('#samyar_select_category option').each(function() {
                var optionBrand = $j(this).data('brand');
                if (optionBrand) {
                    $j(this).remove();
                }
            });
        }

        // پس از فیلتر کردن، اولین گزینه را انتخاب و trigger می‌کنیم
        selectAndTriggerFirstOption();
    });
}


// بررسی بارگذاری jQuery و Select2

jQuery(document).ready(function ($) {
    // اعمال Select2 به عنصر select
    // اعمال select2 به عنصر select
    /*
    $('#samyar_select_category').select2({
        placeholder: 'لطفا دسته مورد نظر خود را انتخاب کنید',
        allowClear: true,
        templateResult: formatOption,
        templateSelection: formatSelection,
        width: '100%',
    });
*/
    function formatOption(option) {
        if (!option.id) {
            return option.text;
        }

        // دریافت مقادیر data-* از option
        var $optionElement = $(option.element);
        var icon = $optionElement.data('icon');

        // ساخت HTML سفارشی
        var serviceIdHtml = icon ? `<span class="category-icon"><i class="${icon}"></i></span>` : '';

        return $(`<div>${serviceIdHtml}${option.text}</div>`);
    }

    function formatSelection(option) {
        if (!option.id) {
            return option.text;
        }

        // دریافت شناسه سرویس از option
        var $optionElement = $(option.element);
        var icon = $optionElement.data('icon');

        // ساخت HTML سفارشی
        return icon ? $(`<span><span class="category-icon"><i class="${icon}"></i></span> ${option.text}</span>`) : option.text;
    }


    // تابع برای تنظیم مقدار و اعمال تغییر
    // function setCategoryValue(catId) {
    //     if (catId && $('#samyar_select_category').find('option[value="' + catId + '"]').length > 0) {
    //         $('#samyar_select_category').val(catId).trigger('change');
    //     } else {
    //         console.warn('مقدار cat_id معتبر نیست یا در گزینه‌ها وجود ندارد.');
    //     }
    // }

// بررسی وجود catId
    if (typeof catId !== 'undefined' && catId !== null) {
        const targetNode = document.getElementById('samyar_select_category');

        // اگر المان وجود دارد
        if (targetNode) {
            setCategoryValue(catId); // اعمال مقدار catId
        } else {
            // اگر المان وجود ندارد، از MutationObserver استفاده کنید
            const observer = new MutationObserver(function (mutationsList, observer) {
                const element = document.getElementById('samyar_select_category');
                if (element) {
                    setCategoryValue(catId); // اعمال مقدار catId
                    observer.disconnect(); // متوقف کردن observer
                }
            });

            // شروع نظارت بر تغییرات در DOM
            observer.observe(document.body, {childList: true, subtree: true});
        }
    }


    // رویداد change برای #select-order-service select
    jQuery("#select-order-service select").change(function () {
        samyarShowServiceInfo();
    });



});