<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use samyar\Provider;
use samyar\Service;
use samyar\Category;
use samyar\Udisableservice;
use TenQuality\WP\Database\QueryBuilder;

$options = settingsController::getInstance();

?>

<div class="kt-row">
    <div class="column kt-col-xs-12">
        <?php kando_show_alerts('services'); ?>
    </div>
</div>
<div class="kando-buttons-wrapper">

    <?php if (kando_user_can('add_service')): ?>
        <a href="<?php echo esc_attr(home_url('dashboard/?action=services&section=new')) ?>" class="button button-light"
           data-wpel-link="internal"><?php _e("Add Service", SAMYAR_TEXT_DOMAIN); ?></a>
    <?php endif; ?>
    <?php if (kando_user_can('edit_service')): ?>
        <a href="#" class="button button-red kando-change-service-status"
           data-wpel-link="internal"><?php _e("Change Status/Delete/Category", SAMYAR_TEXT_DOMAIN); ?></a>
    <?php endif; ?>
    <?php if (kando_user_can('add_service')): ?>
        <a href="<?php echo esc_attr(home_url('dashboard/?action=service-tags')) ?>" class="button button-light"
           data-wpel-link="internal"><?php _e("Service Tags", SAMYAR_TEXT_DOMAIN); ?></a>
    <?php endif; ?>
    <?php if (kando_user_can('add_service')): ?>
    <!--
        <a href="<?php echo esc_attr(home_url('dashboard/?action=services&section=view-as-user')) ?>" class="button button-light"
           data-wpel-link="internal"><?php _e("View as User", SAMYAR_TEXT_DOMAIN); ?></a>-->
    <?php endif; ?>
</div>

<?php
$single_load = \samyar\serviceController::getInstance()->is_single_load_mode();
include(SAMYAR_DIR_VIEW . '/services/filter-box.php');
?>
<div class="kando-services-box<?php echo $single_load ? '' : ' is-loading'; ?>">
    <div class="categories-container"><?php if ($single_load) { echo \samyar\serviceController::getInstance()->render_services_page_html(false); } ?></div>
    <div class="samyar-form-loading" style="display: none;width: 100%;height: 100px;position: relative;"></div>
</div>

<script>
    <?php
    // ۱. شرط را در سمت سرور با PHP بررسی می‌کنیم
    $is_user_view_php = (isset($_GET['section']) && $_GET['section'] === 'view-as-user');
    ?>
    jQuery(document).ready(function ($) {
        // ۲. نتیجه بررسی PHP را به یک متغیر ثابت جاوا اسکریپت منتقل می‌کنیم
        // استفاده از json_encode تضمین می‌کند که مقدار boolean به درستی به جاوا اسکریپت منتقل شود.
        const isUserView = <?php echo json_encode($is_user_view_php); ?>;


        let currentPage = 1;
        let isLoading = false; // برای جلوگیری از درخواست‌های همزمان

        function loadCategories(page) {
            if (isLoading) return; // اگر در حال بارگذاری است، از ارسال درخواست جدید جلوگیری کن
            isLoading = true; // علامت بزن که در حال بارگذاری هستیم

            let ajaxData = {
                action: 'kando_get_categories',
                page: page
            };

            // ۳. از همان متغیری که از PHP مقدار گرفته، برای افزودن پارامتر شرطی استفاده می‌کنیم
            if (isUserView) {
                ajaxData.is_user_view = '1';
            }

            $.ajax({
                url: kando_data.ajaxurl,
                type: 'POST',
                data: ajaxData,
                beforeSend: function () {
                    $('.samyar-form-loading').show(); // نمایش لودینگ
                },
                success: function (response) {
                    if (response.success) {
                        $('.categories-container').append(response.data.html);
                        if ($('#sel_platforms').val() !== 'all' || $('#sel_category').val() !== 'all' || ($('#activeService').val() || 'all') !== 'all' || $('#searchService').val() !== '') {
                            $('#searchService').trigger('change'); // اعمال فیلتر روی دسته‌های تازه لودشده
                        }
                        currentPage = response.data.pagination.current_page;
                        const totalPages = response.data.pagination.total_pages;
                        if (currentPage < totalPages) {
                            isLoading = false;
                            loadCategories(currentPage + 1);
                        } else {
                            $('.samyar-form-loading').hide(); // پنهان کردن لودینگ
                        }
                    } else {
                        console.error('Error loading categories:', response.data.message);
                    }
                },
                complete: function () {
                    isLoading = false; // علامت بزن که بارگذاری تمام شده
                },
                error: function (jqXHR, textStatus, errorThrown) {
                    console.error('AJAX Error:', textStatus, errorThrown);
                    $('.samyar-form-loading').hide(); // پنهان کردن لودینگ در صورت خطا
                    isLoading = false;
                }
            });
        }

        <?php if (!$single_load): ?>
        loadCategories(currentPage); // بارگذاری اولیه
        <?php endif; ?>

    });

    function persianToEnglish(num) {
        const persianDigits = '۰۱۲۳۴۵۶۷۸۹';
        const arabicDigits = '٠١٢٣٤٥٦٧٨٩';
        const digitsMap = Array.from({length: 10}, (_, i) => i.toString());
        return num.replace(/[۰-۹]/g, d => digitsMap[persianDigits.indexOf(d)])
            .replace(/[٠-٩]/g, d => digitsMap[arabicDigits.indexOf(d)]);
    }

    jQuery(document).ready(function ($) {
        function filterServices() {
            var platform = $('#sel_platforms').val();
            if (platform === null || platform === undefined || platform === '') {
                platform = 'all';
            }

            var category = $('#sel_category').val();
            if (category === null || category === undefined || category === '') {
                category = 'all';
            }

            var status = $('#activeService').val();
            if (status === null || status === undefined || status === '') {
                status = 'all';
            }

            var searchText = persianToEnglish($('#searchService').val().toLowerCase());

            $('.service-card,.service-category').each(function () {
                var card = $(this);
                var cardPlatform = card.data('platform');
                var cardCategory = card.data('category');
                var hasVisibleServices = false;

                card.find('.service-item, tr[data-service-id]').each(function () {
                    var item = $(this);
                    var itemCategory = item.data('category');
                    var itemStatus = item.data('status');
                    var serviceId = String(item.attr('data-service-id') || '').toLowerCase();
                    var serviceName = String(item.attr('data-service-name') || '').toLowerCase();
                    var isFavorite = item.data('fav') === 1;


                    var platformMatch = (platform === 'all' || cardPlatform == platform);
                    var activeMatch = (status === 'all' || itemStatus == status);
                    var categoryMatch = (category === 'all' || category === 'fav' || itemCategory == category); // تغییر اینجا
                    var searchMatch = (serviceId.includes(searchText) || serviceName.includes(searchText));
                    var favoriteMatch = (category !== 'fav' || isFavorite);

                    if (platformMatch && activeMatch && categoryMatch && searchMatch && favoriteMatch) {
                        item.show();
                        hasVisibleServices = true;
                    } else {
                        item.hide();
                    }
                });

                if (hasVisibleServices) {
                    card.show();
                } else {
                    card.hide();
                }
            });
        }

        $('#sel_platforms, #sel_category, #searchService, #activeService').on('change keyup', filterServices);

        $(document).on('click', '.favorite-btn', function (e) {
            var button = $(this);
            var serviceId = button.data('service-id');
            $.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {action: 'kando_favorite_service', service_id: serviceId},
                success: function (response) {
                    kando_show_toast(response.data.message);
                    if (response.data.active === 1) {
                        button.addClass('active');
                    } else {
                        button.removeClass('active');
                    }

                },
                error: function (jqXHR, textStatus, errorThrown) {
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        html: errorThrown || textStatus,
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    })
                }
            });
        });
    });

    /*
    const infoIcon = document.getElementById('infoIcon');
    const mainCategory = document.getElementById('mainCategory');

    infoIcon.addEventListener('mouseover', () => {
        mainCategory.classList.remove('hidden');
    });

    infoIcon.addEventListener('mouseout', () => {
        mainCategory.classList.add('hidden');
    });

    infoIcon.addEventListener('touchstart', () => {
        mainCategory.classList.remove('hidden');
    });

    infoIcon.addEventListener('touchend', () => {
        mainCategory.classList.add('hidden');
    });
*/
</script>