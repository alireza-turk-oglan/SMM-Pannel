jQuery(document).ready(function ($) {
    'use strict';

    var busy = false;
    var currentTab = 'purchased'; // تب پیش‌فرض

    // مخزن نگهداری داده‌های تب‌ها (برای جلوگیری از لود مجدد)
    var tabCache = {
        purchased: null,
        store: null
    };

    // --- توابع کمکی PKCE ---
    function generateCodeVerifier() {
        var randomBytes = new Uint8Array(32);
        window.crypto.getRandomValues(randomBytes);
        return base64UrlEncode(randomBytes);
    }

    async function generateCodeChallenge(verifier) {
        var encoder = new TextEncoder();
        var data = encoder.encode(verifier);
        var hashBuffer = await window.crypto.subtle.digest('SHA-256', data);
        return base64UrlEncode(new Uint8Array(hashBuffer));
    }

    function base64UrlEncode(buffer) {
        var base64 = window.btoa(String.fromCharCode.apply(null, buffer));
        return base64.replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    // --- پایان توابع PKCE ---


    // ۱. مدیریت دکمه لاگین
    $('#kando-oauth-login-button').on('click', async function (e) {
        e.preventDefault();
        if (busy) return;
        busy = true;
        $(this).text('در حال انتقال...').addClass('disabled');

        var shopUrl = kandoAddons.shop_url;
        var clientId = kandoAddons.client_id;
        var redirectUri = kandoAddons.redirect_uri;

        if (!shopUrl || !clientId) {
            alert('OAuth settings are missing.');
            busy = false;
            $(this).text('Login & View Add-ons').removeClass('disabled');
            return;
        }

        var codeVerifier = generateCodeVerifier();
        try {
            window.sessionStorage.setItem('kando_pkce_verifier', codeVerifier);
        } catch (e) {
            alert('Could not save PKCE verifier. Please enable Session Storage.');
            busy = false;
            $(this).text('Login & View Add-ons').removeClass('disabled');
            return;
        }

        var codeChallenge = await generateCodeChallenge(codeVerifier);

        var authUrl = shopUrl + '/oauth/authorize' +
            '?response_type=code' +
            '&client_id=' + clientId +
            '&redirect_uri=' + encodeURIComponent(redirectUri) +
            '&scope=read_plugins install_plugins' +
            '&code_challenge=' + codeChallenge +
            '&code_challenge_method=S256';

        window.location.href = authUrl;
    });

    // ۲. مدیریت بازگشت از OAuth
    if (kandoAddons.oauth_code) {
        var codeVerifier = window.sessionStorage.getItem('kando_pkce_verifier');
        if (!codeVerifier) {
            alert('PKCE Verifier not found! Login failed. Please try again.');
        } else {
            exchangeCodeForToken(kandoAddons.oauth_code, codeVerifier);
        }
    }

    function exchangeCodeForToken(code, verifier) {
        if (busy) return;
        busy = true;

        $.ajax({
            url: kandoAddons.ajax_url,
            type: 'POST',
            data: {
                action: 'kando_exchange_code',
                nonce: kandoAddons.nonce,
                code: code,
                code_verifier: verifier
            },
            success: function (response) {
                window.sessionStorage.removeItem('kando_pkce_verifier');
                if (response.success) {
                    window.location.href = kandoAddons.redirect_uri;
                } else {
                    alert('OAuth Error: ' + (response.data.message || 'Unknown error'));
                    busy = false;
                }
            },
            error: function () {
                window.sessionStorage.removeItem('kando_pkce_verifier');
                alert('AJAX error during token exchange.');
                busy = false;
            }
        });
    }

    // ۳. مدیریت دکمه خروج
    $('#kando-oauth-logout-button').on('click', function (e) {
        e.preventDefault();
        if (busy) return;
        busy = true;
        $(this).text('Disconnecting...');

        $.ajax({
            url: kandoAddons.ajax_url,
            type: 'POST',
            data: {
                action: 'kando_logout',
                nonce: kandoAddons.nonce,
            },
            success: function () {
                location.reload();
            }
        });
    });


    /**
     * مقایسه دو نسخه (مثلا 1.0.0 با 1.0.1)
     * خروجی: 1 اگر v1 > v2 باشد، -1 اگر v1 < v2 باشد، 0 اگر مساوی باشند
     */
    function compareVersions(v1, v2) {
        if (!v1 || !v2) return 0;
        var v1parts = v1.split('.').map(Number);
        var v2parts = v2.split('.').map(Number);

        for (var i = 0; i < Math.max(v1parts.length, v2parts.length); i++) {
            var val1 = v1parts[i] || 0;
            var val2 = v2parts[i] || 0;
            if (val1 > val2) return 1;
            if (val1 < val2) return -1;
        }
        return 0;
    }

    // ۴. مدیریت تب‌ها (با قابلیت کش)
    $('.kando-tab-trigger').on('click', function (e) {
        e.preventDefault();
        if (busy) return;

        // تغییر کلاس اکتیو
        $('.filter-links .current').removeClass('current');
        $(this).addClass('current').parent().addClass('current');

        var newTab = $(this).data('tab');
        currentTab = newTab;

        // بررسی کش: اگر داده‌ها قبلاً لود شده‌اند، همان‌ها را نشان بده
        if (tabCache[currentTab] !== null) {
            console.log('Loading from cache for tab:', currentTab);
            renderAddons(tabCache[currentTab], currentTab);
        } else {
            // اگر در کش نیست، لودینگ نشان بده و درخواست بفرست
            $('#kando-addons-list').html('<div class="kando-loader" style="width:100%;text-align:center;padding:50px;"><span class="spinner is-active" style="float:none"></span> در حال بارگذاری...</div>');
            fetchData();
        }
    });

    // بارگذاری اولیه (اگر لیست خالی بود)
    if ($('#kando-addons-list').length > 0) {
        // برای بار اول کش خالی است، پس درخواست می‌فرستد
        fetchData();
    }

    // دکمه بروزرسانی (بروزرسانی فقط تب جاری)
    $('#kando-check-for-updates').on('click', function (e) {
        e.preventDefault();
        if (busy) return;

        // خالی کردن کشِ فقط تب جاری (تا مجبور به دریافت مجدد شود)
        tabCache[currentTab] = null;

        $('#kando-addons-list').html('<div class="kando-loader" style="width:100%;text-align:center;padding:20px;"><span class="spinner is-active" style="float:none"></span> در حال بروزرسانی...</div>');

        // دریافت اطلاعات تازه
        fetchData();
    });

    function fetchData() {
        if (busy) return;
        busy = true;

        var action = (currentTab === 'store') ? 'kando_fetch_store' : 'kando_fetch_addons';

        $.ajax({
            url: kandoAddons.ajax_url,
            type: 'POST',
            data: {
                action: action,
                nonce: kandoAddons.nonce,
            },
            success: function (response) {
                busy = false;
                if (response.success) {
                    // ذخیره در کش
                    tabCache[currentTab] = response.data;
                    // نمایش
                    renderAddons(response.data, currentTab);
                } else {
                    var errorMsg = response.data.message || 'Unknown error';
                    $('#kando-addons-list').html('<div class="notice notice-error inline"><p>' + errorMsg + '</p></div>');

                    // اگر توکن منقضی شده بود، دکمه خروج را بزن
                    if (errorMsg.includes('revoked') || errorMsg.includes('expired')) {
                        // اختیاری: می‌توانید کش کل تب‌ها را پاک کنید
                        tabCache.purchased = null;
                        $('#kando-oauth-logout-button').click();
                    }
                }
            },
            error: function () {
                busy = false;
                $('#kando-addons-list').html('<div class="notice notice-error inline"><p>خطا در برقراری ارتباط.</p></div>');
            }
        });
    }

    /**
     * ۵. رندر کردن لیست (نسخه اصلاح شده نهایی)
     */
    function renderAddons(items, type) {
        var list = $('#kando-addons-list');
        list.empty();

        if (!items || !Array.isArray(items)) {
            list.html('<div class="notice notice-warning inline"><p>داده‌ای دریافت نشد.</p></div>');
            return;
        }

        // ساخت مپ از افزونه‌های خریداری شده
// --- تغییر ۱: ساخت مپ بر اساس ID محصول ---
        var purchasedMap = {};
        if (tabCache.purchased && Array.isArray(tabCache.purchased)) {
            tabCache.purchased.forEach(function(p) {
                // اینجا به جای slug از id استفاده می‌کنیم
                // توجه: مطمئن شوید p.id از سرور می‌آید (مرحله ۱ را انجام داده باشید)
                if(p.id) {
                    purchasedMap[p.id] = true;
                }
            });
        }

        items.forEach(function (item) {
            var bannerUrl = item.image ? item.image : 'https://s.w.org/style/images/about/code-is-poetry.png';
            var name = item.name;
            var desc = item.short_desc ? item.short_desc : '';
            var slug = item.slug;
            var productId = item.id; // شناسه محصول (چه در استور باشد چه در لیست من)
            // اطلاعات نسخه
            var remoteVersion = item.version || '1.0.0';
            var localVersion = (kandoAddons.local_plugins && kandoAddons.local_plugins[slug]) ? kandoAddons.local_plugins[slug] : undefined;

            var isInstalled = (typeof localVersion !== 'undefined');
            var hasUpdate = isInstalled && (compareVersions(remoteVersion, localVersion) > 0);

            var footerContent = '';
            var actionButton = '';
            var badges = '';

            // --- تغییر اینجاست: منطق بج را سراسری کردیم ---
            var isPurchased = false;

            if (type === 'store') {
                // آیا شناسه محصول در لیست خریدهای من هست؟
                // یا اینکه روی سیستم نصب است (برای اطمینان)
                isPurchased = (purchasedMap[productId]) || isInstalled;
            } else {
                // در تب "افزونه‌های من" همه آیتم‌ها خریداری شده‌اند
                isPurchased = true;
            }


            // ---------------------------------------------

            if (type === 'store') {
                // --- حالت فروشگاه ---
                var ratingHtml = '';
                // اضافه کردن بج سبز رنگ
                if (isPurchased) {
                    ratingHtml = '<span class="kando-badge-purchased">خریداری شده</span>';
                }


                var priceHtml = '<span class="kando-price">' + item.price_html + '</span>';

                footerContent = `
                <div class="vers column-rating">${ratingHtml}</div>
                <div class="column-updated">${priceHtml}</div>
                `;

                if (isPurchased && isInstalled) {
                    actionButton = `<button class="button button-disabled" disabled>نصب شده</button>`;
                } else {
                    actionButton = `<a href="${item.permalink}" target="_blank" class="button button-secondary">مشاهده و خرید</a>`;
                }

            } else {
                // --- حالت افزونه‌های من ---

                var safeLicense = item.license_key ? String(item.license_key) : '';
                var displayLicense = safeLicense.length > 10 ? safeLicense.substring(0, 10) + '...' : safeLicense;

                footerContent = `
                <div class="vers column-rating">
                    <span style="color:#46b450; font-weight:bold; display:flex; align-items:center;">
                        <span class="dashicons dashicons-yes" style="font-size:18px;"></span> لایسنس معتبر
                    </span>
                    <span class="num-ratings" title="${safeLicense}">(${displayLicense})</span>
                </div>
                <div class="column-updated">
                    <strong>نسخه:</strong> ${remoteVersion}
                    ${isInstalled ? '<br><small style="color:#666">نصب شده: ' + localVersion + '</small>' : ''}
                </div>
                `;

                // دکمه‌ها
                if (hasUpdate) {
                    actionButton = `
                    <button class="button button-primary kando-install-button" 
                        data-action="update"
                        data-slug="${slug}" 
                        data-license="${safeLicense}" 
                        data-token="${item.product_token}">
                        <span class="dashicons dashicons-update" style="vertical-align:middle;margin-left:3px"></span>
                        ${kandoAddons.lang.update_now}
                    </button>`;
                } else if (isInstalled) {
                    actionButton = `
                    <button class="button button-disabled" disabled="disabled">
                        <span class="dashicons dashicons-yes"></span>
                        ${kandoAddons.lang.installed_badge}
                    </button>`;
                } else {
                    actionButton = `
                    <button class="button button-primary kando-install-button" 
                        data-action="install"
                        data-slug="${slug}" 
                        data-license="${safeLicense}" 
                        data-token="${item.product_token}">
                        ${kandoAddons.lang.install_now}
                    </button>`;
                }
            }

            var card = `
            <div class="plugin-card plugin-card-${slug}">
                <div class="kando-plugin-banner">
                    ${badges}
                    <img src="${bannerUrl}" alt="${name}">
                </div>
                <div class="plugin-card-top">
                    <div class="name column-name">
                        <h3><a href="#" class="thickbox">${name}</a></h3>
                    </div>
                    <div class="action-links">
                        <ul class="plugin-action-buttons">
                            <li>${actionButton}</li>
                        </ul>
                    </div>
                    <div class="desc column-description"><p>${desc}</p></div>
                </div>
                <div class="plugin-card-bottom">${footerContent}</div>
            </div>
            `;
            list.append(card);
        });
    }

    // ۶. مدیریت نصب
    $('#kando-addons-list').on('click', '.kando-install-button', function (e) {
        e.preventDefault();
        var $btn = $(this);
        if ($btn.hasClass('disabled') || $btn.hasClass('updating-message')) return;

        // تشخیص نوع عملیات (نصب یا آپدیت)
        var isUpdate = $btn.data('action') === 'update';
        var loadingText = isUpdate ? kandoAddons.lang.updating : kandoAddons.lang.installing;
        var successText = isUpdate ? kandoAddons.lang.updated : kandoAddons.lang.installed;

        $btn.addClass('updating-message disabled');
        $btn.text(loadingText);

        var data = {
            action: 'kando_install_addon',
            nonce: kandoAddons.nonce,
            slug: $btn.data('slug'),
            license: $btn.data('license'),
            product_token: $btn.data('token')
        };

        $.ajax({
            url: kandoAddons.ajax_url,
            type: 'POST',
            data: data,
            success: function (response) {
                $btn.removeClass('updating-message');
                if (response.success) {
                    $btn.text(successText);
                    $btn.removeClass('button-primary').addClass('button-disabled');
                    $btn.attr('disabled', 'disabled');

                    // آپدیت نسخه لوکال در حافظه مرورگر برای اینکه اگر کاربر رفرش نکرد، وضعیت درست بماند
                    // (البته نسخه دقیق را نداریم، فرض میکنیم آخرین نسخه شده)
                    // kandoAddons.local_plugins[data.slug] = 'new_version';
                } else {
                    $btn.removeClass('disabled');
                    $btn.text(isUpdate ? kandoAddons.lang.update_now : kandoAddons.lang.install_now);
                    alert(kandoAddons.lang.error + ' ' + (response.data.message || ''));
                }
            },
            error: function () {
                $btn.removeClass('updating-message disabled');
                $btn.text(isUpdate ? kandoAddons.lang.update_now : kandoAddons.lang.install_now);
                alert('خطای ارتباط با سرور.');
            }
        });
    });

});
