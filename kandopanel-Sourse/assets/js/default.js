'use strict';
var $j = jQuery;

window.ktCanAutoHide = false;
window.ktLastScrollTop = 0;
$j(document).ready(function () {
    ktOnLoad();
});

function ktOnLoad() {
    $j(document).on('click', '.kt-minicart-modal .button-light', function () {
        $j('.kt-minicart-modal .kt-modal-close').click();
        return false;
    });
    ktScrollProgressBar();
    ktUpdateModalsHeight();
    ktNavigationFixed();
    ktFullHeight();
    ktSubMenuPosition();
    ktScrollToSection();
    ktResponsiveMenu();
    ktInitStickySidebars();
    ktClassicTabs();
    ktAccordion();
    ktCountdown();
    ktAjaxContact();
    ktSetLazyLoadImageSize();

    $j('.dashboard-welcome-close').click(function () {
        setCookie('removeDashboardWelcome', 'yes');
        $j('.dashboard-welcome-box').stop(true, true).slideUp(700, 'easeInOutCubic', function () {
            $j(this).remove();
        });
    });
    $j('.kt-notice-close').click(function () {
        var notice = $j('.kt-notice-outer'),
            id = notice.attr('data-id');
        setCookie('remove_' + id, 'yes');
        notice.stop(true, true).slideUp(400, 'easeInOutCubic', function () {
            $j(this).remove();
        });
    });


    $j(".panel-menu-button").click(function () {
        if ($j(this).hasClass("active")) {
            $j(".panel-responsive-menu").stop(true, true).slideUp(400, 'easeOutCubic');
            $j(this).removeClass('active');
        } else {
            $j(".panel-responsive-menu").stop(true, true).slideDown(450, 'easeOutCubic');
            $j(this).addClass('active');
        }
    });


    $j(".menu-holder .menu .menu-item.menu-item-style-normal, .menu-holder .menu .menu-item.menu-item-style-normal .menu-item").hover(function () {
        $j(this).find(".sub-menu").first().stop(true, true).delay(200).fadeIn(200);
    }, function () {
        $j(this).find(".sub-menu").first().stop(true, true).delay(200).fadeOut(150);
    });

    $j(".menu-holder .menu .menu-item, .menu-holder .menu .menu-item .menu-item").hover(function () {
        $j(this).find(".sub-menu").first().stop(true, true).delay(200).fadeIn(200);
    }, function () {
        $j(this).find(".sub-menu").first().stop(true, true).delay(200).fadeOut(150);
    });


    $j(".header-user-area").hover(function () {
        $j('.header-user-area-list').stop(true, true).delay(200).fadeIn(200);
    }, function () {
        $j('.header-user-area-list').stop(true, true).delay(200).fadeOut(150);
    });

    $j(".menu-holder .menu .menu-item.menu-item-style-mega-menu").hover(function () {
        $j(this).find(".kt-mega-menu-holder").stop(true, true).delay(200).fadeIn(200);
    }, function () {
        $j(this).find(".kt-mega-menu-holder").stop(true, true).delay(200).fadeOut(150);
    });
    $j('.comment-open-button').click(function () {
        $j('.comment-form-outer').stop(true, true).slideDown(500, 'easeOutCubic');
        $j(this).stop(true, true).fadeOut(300, 'easeOutCubic');

        return false;
    });
    $j('.ticket-single-reply-button').click(function () {
        $j('.ticket-single-form-holder').stop(true, true).slideDown(500, 'easeOutCubic');
        $j(this).stop(true, true).fadeOut(300, 'easeOutCubic');

        return false;
    });


    $j('.header-search-content .search-field').keyup(function () {
        var $this = $j(this);
        $this.parents('.header-search-content').addClass('is-loading');

        var timeout = $this.data("timeout") || 0;
        clearTimeout(timeout);
        timeout = setTimeout(function () {
            ktUpdateSearchResults($this.val());
        }, 800);
        $this.data("timeout", timeout);
    });

    $j('.search-form').each(function () {
        var $this = $j(this),
            input = $this.find('.search-field'),
            removeButton = $this.find('.search-remove-value');
        input.keyup(function () {
            if ($j(this).val().length > 1) {
                removeButton.addClass('active');
            } else {
                removeButton.removeClass('active');
            }
        });
        removeButton.click(function () {
            input.val('');
            $j(this).removeClass('active');
            ktUpdateSearchResults('');
        })
    });
    $j(document).on('click', function () {
        $j('.header-search-content, .header-search-button').removeClass('active');
        setTimeout(function () {
            $j('.header-search-content').css('display', 'none');
        }, 300);
        $j('.blog-header-filters-holder').fadeOut(150);
        $j('.blog-header-filters .button, .blog-header-filters').removeClass('active');
    });
    $j('.blog-header-filters > .button').click(function (e) {
        e.stopPropagation();
        $j('.header-search-content, .header-search-button').removeClass('active');
        setTimeout(function () {
            $j('.header-search-content').css('display', 'none');
        }, 300);
        if ($j(this).hasClass('active')) {
            $j('.blog-header-filters-holder').fadeOut(200);
            $j('.blog-header-filters > .button, .blog-header-filters').removeClass('active');
        } else {
            $j('.blog-header-filters-holder').fadeIn(250);
            $j('.blog-header-filters > .button, .blog-header-filters').addClass('active');
        }
        return false;
    });
    $j(".blog-header-filters form").submit(function () {
        $j(this).find("select").filter(function () {
            return !this.value;
        }).attr("disabled", "disabled");
        return true; // ensure form still submits
    });
    $j('.header-search-button').click(function (e) {
        e.stopPropagation();
        $j('.blog-header-filters-holder').fadeOut(200);
        $j('.blog-header-filters .button, .blog-header-filters').removeClass('active');
        if (!$j(this).hasClass('active')) {
            $j(this).addClass('active');
            $j('.header-search-content').css('display', 'block');
            setTimeout(function () {
                $j('.header-search-content').addClass('active');
            }, 10);
            $j('.header-search-content .search-field').focus();
        } else {
            $j(this).removeClass('active');
            $j('.header-search-content').removeClass('active');
            setTimeout(function () {
                $j('.header-search-content').css('display', 'none');
            }, 300);
        }
        return false;
    });
    $j('.header-search-content,.blog-header-filters-holder').click(function (e) {
        e.stopPropagation();
    });


    $j('.blog-note-share').click(function () {
        $j(this).stop(true, true).fadeOut(150, 'easeOutCubic', function () {
            $j(this).parent().find('.blog-note-share-icons').fadeIn(150, 'easeOutCubic');
        })
    });

    $j(document).on('click', '.kt-modal-button', function () {

        if ($j(this).hasClass('kt-login-button')) {
            $j("#kando-login-tab .kt-login-form .step1").show();
            $j("#kando-login-tab").show();
            $j("#kando-register-tab").hide();
            $j("#kando-forget-tab").hide();
            $j("#kando-login-tab .kt-login-form .step2").hide();

            $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(2), .kt-modal-tabs .tabs-title-holder .tab-title:nth-child(2)').removeClass('active');
            $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(2) .tab-content-inner').css('opacity', '0');
            $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(1), .kt-modal-tabs .tabs-title-holder .tab-title:nth-child(1)').addClass('active');
            $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(1) .tab-content-inner').css('opacity', '1');
        }

        if ($j(this).hasClass('kt-register-button')) {
            $j("#kando-login-tab .kt-register-form .step1").show();
            $j("#kando-login-tab").hide();
            $j("#kando-register-tab").show();
            $j("#kando-forget-tab").hide();
            $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(1), .kt-modal-tabs .tabs-title-holder .tab-title:nth-child(1)').addClass('active');
            $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(1) .tab-content-inner').css('opacity', '1');
            // $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(2), .kt-modal-tabs .tabs-title-holder .tab-title:nth-child(2)').addClass('active');
            // $j('.kt-modal-tabs .tabs-content-holder .tabs-content-inner .tab-content:nth-child(2) .tab-content-inner').css('opacity', '1');
        }
        $j('.kt-modal-outer-holder').addClass($j(this).attr('data-modal-outer'));
        $j('html').addClass('kt-modal-opened');
        $j('.kt-modal-outer-holder').css('visibility', 'visible').addClass('active');
        $j('.kt-' + $j(this).attr('data-modal') + '-modal').css({
            'position': 'relative',
            'left': '0'
        }).addClass('active');
        return false;
    });
    $j(document).on('click', '.kt-modal-close, .kt-modal-overlay, .kt-modal-transparent-overlay', function () {
        $j('.kt-modal-outer-holder, .kt-modal-inner').removeClass('active');
        $j('html').removeClass('kt-modal-opened');
        setTimeout(function () {
            $j('.kt-modal-outer-holder').css('visibility', 'hidden');
            $j('.kt-modal-inner').css({
                'position': 'absolute',
                'left': '-10000px'
            });
            $j('.kt-modal-outer-holder')[0].className = 'kt-modal-outer-holder';
        }, 450);

    });
    // setInterval(function () {
    //     ktInitStickySidebars();
    // }, 10);
    $j('.header-minicart-holder').hover(function () {
        $j(".header-minicart-content").stop(true, true).delay(200).fadeIn(200);
    }, function () {
        $j(".header-minicart-content").stop(true, true).delay(200).fadeOut(150);
    });
    $j('body').on('input', '.qty', function () {
        var timeout = $j(this).data("timeout") || 0;
        clearTimeout(timeout);
        timeout = setTimeout(function () {
            $j('.woocommerce-cart-form').submit();
        }, 1000);
        $j(this).data("timeout", timeout);
    });


    $j('.button-demo.kt-ajax-button').click(function () {
        var $this = $j(this);

        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'kt_ajax_course_newsletter',
                    product_id: $this.attr('data-id')
                },
                success: function (response) {
                    response = JSON.parse(response);
                    $this.removeClass('is-loading');
                    $j('.course-details-inner .kt-newsletter-message').remove();
                    if (response.error) {
                        $j('<span class="kt-newsletter-message error">' + response.error.replace("\n", '<br/>') + '</span>').insertAfter($this);
                    } else {
                        if (response.file)
                            window.location.assign(response.file);
                        $j('<span class="kt-newsletter-message success">' + response.success + '</span>').insertAfter($this);
                    }
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $j('.course-details-inner .kt-newsletter-message').remove();
                    $j('<span class="kt-newsletter-message error">با عرض پوزش، خطایی رخ داد. لطفا مجددا تلاش کنید.</span>').insertAfter($this);
                }
            });
        }
        return false;
    });


    //add by morteza
    kando_show_coupon();
    SamyarAjaxLike();
    SamyarSocialShare();
    SamyarConsultation();
    SamyarAjaxDisable();
    SamyarShowProfileMenu();
    SamyarAjaxShowInfo();
    //end by morteza

    kandoNotificationAlert();
    kandoChangeLanguage();
    kando_checkbox_category();
    kandoChangeCurrency();
    kandoLangSwitcherSelect();

    $j(document).on('click', '.btn-toggler', function () {
        var $this = $j(this);
        var alert_id = $this.data('id')
        if ($this.hasClass('active')) {
            $this.removeClass('active');
        } else {
            $this.addClass('active');
        }

        $j('#' + alert_id).slideToggle(500);
        return false;
    });


    $j(document).on('click', '.up_top_notify', function (e) {
        $j('body').addClass('notifications-open');
        return false;
    })

    $j(document).on('click', '.rtl-dimmer', function (e) {
        $j('body').removeClass('notifications-open');
    })

    $j(document).on('click', '#notifications-collapse', function (e) {
        $j('body').removeClass('notifications-open');
    })


    $j(document).on('click', '#notifications-read-all', function (e) {
        Swal.fire({
            title: kando_data.langs.all_notifications_marked,
            // text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: kando_data.langs.yes_do_it,
            cancelButtonText: kando_data.langs.cancel
        }).then((result) => {
            // let provider_id = $j(this).data('id');
            if (result.isConfirmed) {
                $j.ajax({
                    url: kando_data.ajaxurl,
                    type: 'post',
                    data: {action: 'kando_seen_all_notification'},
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
        });
    })


}

$j(window).resize(function () {
    ktInitStickySidebars();
    ktScrollProgressBar();
    ktUpdateModalsHeight();
    ktNavigationFixed();

    ktFullHeight();
    ktSubMenuPosition();

});
$j(window).bind("load", function () {
    ktUpdateModalsHeight();
    if ($j('.carousel-table-holder').length) $j('.carousel-table-holder').addClass('carousel-table-loaded');
    ktInitStickySidebars();
    $j('body').ktLazyLoad();
    ktScrollProgressBar();
    ktSubMenuPosition();
    if ($j('.blog-academy-box').length) {
        $j('.blog-academy-box').fadeIn(200);
    }
});
$j(window).scroll(function () {
    ktInitStickySidebars();
    $j('body').ktLazyLoad();
    ktScrollProgressBar();
});

$j(window).unbind('scroll.ktScroll');
$j(window).bind('scroll.ktScroll', function () {

    ktNavigationFixed();
    window.ktCanAutoHide = true;

})

function ktIsRtl() {
    return $j('body').hasClass('rtl');
}

setInterval(function () {
    if (window.ktCanAutoHide) {
        ktAutoHide();
        window.ktCanAutoHide = false;
    }
}, 150);


function ktAutoHide() {
    var scrollTop = $j(window).scrollTop();

    if ($j('.menu-holder').hasClass('scrolled')) {
        var height = 106,
            speed = Math.round(height * 2.5) + 100;
        if (scrollTop > window.ktLastScrollTop + 20 && $j('.menu-holder').hasClass('show')) {
            $j('.menu-holder').stop(true, true).addClass('hide').removeClass('show').css('top', '0px').animate({
                'top': (-height) + 'px'
            }, speed, 'easeOutCubic');
        } else if (scrollTop < window.ktLastScrollTop - 40 && !$j('.menu-holder').hasClass('show')) {
            $j('.menu-holder').stop(true, true).addClass('show').removeClass('hide').css('top', (-height) + 'px').animate({
                'top': '0px'
            }, speed, 'easeOutCubic');
        }
    }


    window.ktLastScrollTop = scrollTop;
}


function ktResponsiveMenu() {
    $j(".responsive-menu-holder .menu-item > .menu-item-inner a .menu-item-toggle-icon").click(function () {
        var $this = $j(this).closest('.menu-item');
        if ($this.hasClass("active")) {
            $this.find(".sub-menu").stop(true, true).slideUp(350, 'easeOutCubic');
            $this.removeClass('active');
            $this.find('.menu-item').removeClass('active');
        } else {
            $this.find(".sub-menu").first().stop(true, true).slideDown(400, 'easeOutCubic');
            $this.addClass('active');
        }
        return false;
    });
    $j('.responsive-menu-holder .menu-item.active').each(function () {
        $j(this).find('.sub-menu').first().css('display', 'block');
    });

    $j('.responsive-menu-button').click(function () {
        $j('.responsive-menu-overlay').css('visibility', 'visible');
        $j('html').addClass('responsive-menu-opened');
        $j(this).addClass('active');
        var timeout = $j('.responsive-menu-overlay').data("timeout") || 0;
        clearTimeout(timeout);
    });
    $j('.responsive-menu-button.active, .responsive-menu-overlay').click(function () {
        $j('html').removeClass('responsive-menu-opened');
        $j('.responsive-menu-button').removeClass('active');
        var timeout = $j('.responsive-menu-overlay').data("timeout") || 0;
        clearTimeout(timeout);
        timeout = setTimeout(function () {
            $j('.responsive-menu-overlay').css('visibility', 'hidden');
        }, (Math.round($j('.responsive-menu-outer-holder').outerWidth()) + 300));
        $j('.responsive-menu-overlay').data("timeout", timeout);
    });


}


function ktScrollToSection() {
    // Add smooth scrolling to all links
    $j('a[href*="#"]').on('click', function (event) {

        // Make sure this.hash has a value before overriding default behavior
        if (this.hash !== "" && this.pathname === window.location.pathname && this.search === window.location.search && $j(this.hash).length) {
            // Prevent default anchor click behavior
            event.preventDefault();

            // Store hash
            var hash = this.hash;

            // Using jQuery's animate() method to add smooth page scroll
            // The optional number (800) specifies the number of milliseconds it takes to scroll to the specified area
            $j('html, body').animate({
                scrollTop: $j(hash).offset().top
            }, 800, function () {

                // Add hash (#) to URL when done scrolling (default click behavior)
                window.location.hash = hash;
            });
        } // End if
    });
    /*
    $j('a[href*="#"]').click(function () {
        var a = document.createElement('a'),
            hashURL = '#' + $j(this).attr('href').split("#")[1],
            ID = $j(this).attr('id') ? $j(this).attr('id') : '';
        a.href = $j(this).attr("href");

        if ($j(hashURL).length && ID.indexOf('cancel-comment-reply-link') === -1 && ID.indexOf('acomment-comment-') === -1 && !$j(this).hasClass('comment-reply-link') && (window.location.pathname === a.pathname || a.pathname === '')) {
            var offsetTop = $j(hashURL).offset().top;
            $j('html, body').animate({
                scrollTop: offsetTop - $j('#wpadminbar').outerHeight()
            }, 2000, 'easeInOutQuint');
            return false;

        }
    });
    */
}


function ktScrollProgressBar() {
    if ($j('.scroll-progress-bar').length) {
        var height = $j('.blog-single-content-holder').outerHeight() + $j('.blog-single-top-holder').offset().top + $j('.blog-single-top-holder').outerHeight() - ($j(window).outerHeight() * 1.38) + ($j('body').hasClass('admin-bar') ? 32 : 0),
            width = (($j(window).scrollTop() - $j('.blog-single-top-holder').offset().top + ($j(window).outerHeight() * 0.12)) / height) * 100;
        if (width > 100) width = 100;
        if (width < 0) width = 0;
        $j('.scroll-progress-bar').css('width', width + '%');
    }
}


function ktUpdateModalsHeight() {
    if ($j('.kt-modal-inner').length) {
        var h = $j(window).outerHeight() * 0.95;
        $j('.kt-modal-inner').css('max-height', h);
    }
}

function ktSetLazyLoadImageSize() {
    $j('.kt-lazyload:not(.kt-lazyload-init)').each(function () {
        $j(this).css('padding-top', parseFloat($j(this).outerWidth()) * parseFloat($j(this).attr('data-image-ratio') + '%'));
        $j(this).addClass('kt-lazyload-init')
    });
}

$j.fn.ktLazyLoad = function () {
    $j(this).find('.kt-lazyload:not(.kt-lazyloaded):not(.kt-lazyloading)').each(function () {
        if ($j(window).scrollTop() + $j(window).outerHeight() + 100 > $j(this).offset().top) {
            var $this = $j(this);
            $this.addClass('kt-lazyloading');
            if ($this.attr('data-src')) {
                $this.attr('src', $this.attr('data-src')).on('load', function () {
                    $this.css('padding-top', '0').addClass('kt-lazyloaded');
                    $this.removeClass('kt-lazyloading');
                });
            }
        }
    });
}


function ktAjaxContact() {
    $j('.contact-form').submit(function () {
        var $this = $j(this),
            errors = $this.find('.contact-form-errors'),
            speed = errors.is(':empty') ? 0 : 400,
            formData = new FormData(this);
        formData.append('file', $j('.contact-form-file').prop('files')[0]);
        formData.append('name', $this.find('.contact-form-name').val());
        formData.append('phone', $this.find('.contact-form-phone').val());
        formData.append('action', 'kt_ajax_contact');
        formData.append('email', $this.find('.contact-form-email').val());
        formData.append('website', $this.find('.contact-form-website').val());
        formData.append('text', $this.find('.contact-form-text').val());
        formData.append('subject', $this.find('.contact-form-subject').val());
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $this.find('.contact-form-loading').fadeIn(200);
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                contentType: false,
                cache: false,
                processData: false,
                data: formData,
                success: function (response) {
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
                    $this.removeClass('is-loading');
                    $this.find('.contact-form-loading').fadeOut(200);
                },
                error: function () {
                    $this.removeClass('is-loading');
                    $this.find('.contact-form-loading').fadeOut(200);
                }
            });
        }
        return false;
    });
}

function setCookie(cname, cvalue) {
    var d = new Date();
    d.setTime(d.getTime() + (24 * 60 * 60 * 30 * 12 * 15 * 1000));
    document.cookie = cname + '=' + cvalue + '; expires=' + d.toUTCString() + ';path=/';
}

function getCookie(cname) {
    var name = cname + "=", decodedCookie = decodeURIComponent(document.cookie), ca = decodedCookie.split(';');
    for (var i = 0; i < ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) == ' ') {
            c = c.substring(1);
        }
        if (c.indexOf(name) == 0) {
            return c.substring(name.length, c.length);
        }
    }
    return "";
}


function ktRecaptcha(action, callback) {
    if (kando_data.google_captcha_enable === "1") {
        grecaptcha.ready(function () {
            grecaptcha.execute(kando_data.captcha_google_key, {action: action}).then(function (token) {
                callback(token);
            });
        });
    } else {
        callback("");
    }

}


function ktCountdown() {
    if ($j('.dashboard-discount-box-timer').length) {
        $j('.dashboard-discount-box-timer').each(function () {
            var $this = $j(this),
                finalDate = $this.attr('data-final-date'),
                content = $this.attr('data-content');
            $this.countdown(finalDate, function (e) {
                var days = e.offset.totalDays,
                    hours = e.offset.hours,
                    minutes = e.offset.minutes,
                    seconds = e.offset.seconds;
                if (days.toString().length == 1) days = '0' + days;
                if (hours.toString().length == 1) hours = '0' + hours;
                if (minutes.toString().length == 1) minutes = '0' + minutes;
                if (seconds.toString().length == 1) seconds = '0' + seconds;
                $this.html(e.strftime(content.replace('/*روز*/', days).replace('/*ساعت*/', hours).replace('/*دقیقه*/', minutes).replace('/*ثانیه*/', seconds)));
            })
        })
    }
}

function ktAccordion() {
    if ($j('.accordions').length) {
        $j('.accordions').each(function () {
            var $this = $j(this),
                titles = $this.find('.accordion-title'),
                contents = $this.find('.accordion-content');
            contents.css('height', '0px');
            if (!$this.hasClass('accordion-items-closed')) {
                titles.first().addClass('active');
                contents.first().css('height', contents.first().find('.accordion-content-inner').outerHeight(true));
            }
            titles.click(function () {
                var content = $j(this).closest('.accordion').find('.accordion-content');
                if (!$j(this).hasClass('active')) {
                    contents.css('height', '0px');
                    titles.removeClass('active');
                    $j(this).addClass('active');
                    content.css('height', content.find('.accordion-content-inner').outerHeight(true));
                } else {
                    $j(this).removeClass('active');
                    content.css('height', '0px');
                }
            });
        });
    }
}

function ktNavigationFixed() {


    var scrollTop = $j(window).scrollTop(),
        height = 106,
        h = window.innerHeight - height,
        speed = Math.round(height * 2.5) + 100;
    if (!$j('.carousel-table-holder').length) {
        if (scrollTop > h && scrollTop > (height * 3)) {
            if ($j('.menu-holder').hasClass('scrolled'))
                return false;
            $j('.menu-holder').addClass('scrolled').removeClass('hiding').css('top', (-height) + 'px');
            ktSubMenuPosition();
        } else {
            if (!$j('.menu-holder').hasClass('scrolled') || $j('.menu-holder').hasClass('hiding'))
                return false;
            $j('.menu-holder').stop(true, true).addClass('hiding').animate({
                top: -height
            }, speed - 100, 'easeInCubic', function () {
                $j('.menu-holder').css('top', '0px').removeClass('scrolled show').removeClass('hiding');
                ktSubMenuPosition();
            });

        }
    }

}


/*============================================
 Set row's height to the screen's height
 ============================================*/

function ktFullHeight() {
    $j('.row-full-height').css('height', $j(window).height() + 'px');
}


/*============================================
 Set position for the navigation's sub menus
 ============================================*/

function ktSubMenuPosition() {
    $j('.menu-holder .main-menu .menu .menu-item-style-normal .sub-menu, .menu-holder .main-menu .menu-item-style-mega-menu .kt-mega-menu-holder').css('visibility', 'hidden').css('display', 'block');
    $j('.menu-holder .main-menu .menu .menu-item-style-normal .sub-menu').each(function () {
        var offset = $j(this).offset().left + (!ktIsRtl() ? $j(this).outerWidth() : 0),
            windowWidth = ($j(window).width());
        if (windowWidth < offset) {
            $j(this).addClass('sub-menu-left');
            $j(this).parents('.sub-menu').addClass('sub-menu-left');
        }
    });
    $j('.menu-holder .main-menu .menu-item-style-mega-menu').each(function () {
        $j(this).find('.kt-mega-menu-holder .kt-mega-menu-shortcode-holder').css('height', $j(this).find('.kt-mega-menu-holder .mega-menu-sub-menu-outer').outerHeight());
        $j(this).find('.kt-mega-menu-holder').css({
            'right': ($j(this).offset().left + $j(this).outerWidth()) - ($j('.menu-inner').offset().left + $j('.menu-inner').outerWidth()),
            'width': $j('.menu-inner').outerWidth(),
        });
    });
    $j('.header-top-widget .menu .menu-item .sub-menu, .header-widget .menu .menu-item .sub-menu, .menu-holder .main-menu .menu .menu-item-style-normal .sub-menu, .menu-holder .main-menu .menu-item-style-mega-menu .kt-mega-menu-holder').css('display', 'none').css('visibility', 'visible');

}

function ktClassicTabs() {
    if ($j('.tabs').length) {
        $j('.tabs').each(function () {
            var $this = $j(this),
                titles = $this.find('> .tabs-title-holder > .tab-title'),
                contentsHolder = $this.find('> .tabs-content-holder > .tabs-content-inner'),
                contents = $this.find('> .tabs-content-holder > .tabs-content-inner > .tab-content'),
                firstTab = $this.find('.' + titles.first().attr('data-tab-id'));
            contents.find('> .tabs-content-holder > .tabs-content-inner').css('opacity', 0);
            titles.first().addClass('active');
            firstTab.addClass('active');
            firstTab.find('.tab-content-inner').css('opacity', 1);

            titles.click(function () {
                var newTabTitle = $j(this),
                    currentTab = $this.find('> .tabs-content-holder > .tabs-content-inner > .tab-content.active'),
                    newTab = $this.find('.' + newTabTitle.attr('data-tab-id'));
                if (!newTabTitle.hasClass('active')) {
                    contentsHolder.css('height', currentTab.outerHeight());
                    currentTab.find('> .tab-content-inner').stop(true, true).animate({
                        'opacity': 0
                    }, 150, function () {
                        currentTab.removeClass('active');
                        newTab.addClass('active');
                        newTab.find('> .tab-content-inner').stop(true, true).animate({
                            'opacity': 1
                        }, 300);
                    });
                    titles.removeClass('active');
                    newTabTitle.addClass('active');
                    contentsHolder.css('height', newTab.outerHeight());
                    var timeout = contentsHolder.data("timeout") || 0;
                    clearTimeout(timeout);
                    timeout = setTimeout(function () {
                        contentsHolder.css('height', 'auto');
                    }, 600);
                }
            });
        });
    }
}


function ktUpdateSearchResults(searchContent) {

    if (window.ktAjaxSearchCurrentContent != searchContent && searchContent != '') {

        $j.ajax({
            type: "POST",
            dataType: "html",
            url: ktSearchAjax.kando_data.ajaxurl,
            data: {
                action: 'kt_ajax_search_results',
                searchContent: searchContent,
            },
            success: function (data) {
                var $data = $j(data);
                window.ktAjaxSearchCurrentContent = searchContent;
                if ($data.length > 0) {


                    if ($j('.header-search-content').hasClass('has-animation')) {
                        $j('.header-search-content').css('height', $j('.header-search-content .header-search-content-outer').outerHeight() + $j('.header-search-content .search-form').outerHeight() + 'px');
                        var $i = 0;
                        $data.find('.header-search-item,.header-search-not-found').each(function () {
                            if ($i > 0) $j(this).css('animation-delay', $i * 50 + 'ms');
                            $i++;
                        });
                    }

                    $j(".header-search-content-outer").empty().append($data);
                    if ($j('.header-search-content-inner').length) {
                        $j('.header-search-content-inner').css('max-height', $j(window).outerHeight() * 0.4);
                        new PerfectScrollbar('.header-search-content-inner', {
                            wheelPropagation: true,
                            suppressScrollX: true,
                            wheelSpeed: 0.7
                        });
                    }
                    if ($j('.header-search-content').hasClass('has-animation')) {
                        $j('.header-search-content').animate({
                            'height': $j('.header-search-content .header-search-content-outer').outerHeight() + $j('.header-search-content .search-form').outerHeight() + 'px'
                        }, 700, 'easeInOutQuint');
                    }


                } else {
                    if ($j('.header-search-content').hasClass('has-animation')) $j('.header-search-content').css('height', $j('.header-search-content .header-search-content-outer').outerHeight() + $j('.header-search-content .search-form').outerHeight() + 'px');
                    if ($j('.header-search-content').hasClass('has-animation')) {
                        $j('.header-search-content').animate({
                            'height': $j('.header-search-content .search-form').outerHeight() + 'px'
                        }, 700, 'easeInOutQuint', function () {
                            $j(".header-search-content-outer").empty();
                        });
                    } else {
                        $j(".header-search-content-outer").empty();
                    }
                }
                $j('.header-search-content').removeClass('is-loading');
            },
            error: function () {
                var animationClass;
                if ($j('.header-search-content').hasClass('has-animation')) {
                    animationClass = ' header-search-item-animated';
                    $j('.header-search-content').css('height', $j('.header-search-content .header-search-content-outer').outerHeight() + $j('.header-search-content .search-form').outerHeight() + 'px');
                }
                $j(".header-search-content-outer").empty().append('<div class="header-search-content-holder"><div class="header-search-content-inner"><div class="header-search-not-found' + animationClass + '">' + ktSearchAjax.error + '</div></div></div>');
                $j('.header-search-content').removeClass('is-loading');
                if ($j('.header-search-content').hasClass('has-animation')) {
                    $j('.header-search-content').animate({
                        'height': $j('.header-search-content .header-search-content-outer').outerHeight() + $j('.header-search-content .search-form').outerHeight() + 'px'
                    }, 700, 'easeInOutQuint');
                }

            }
        });
    } else {

        $j('.header-search-content').removeClass('is-loading');
        if (searchContent == '') {
            window.ktAjaxSearchCurrentContent = searchContent;

            if ($j('.header-search-content').hasClass('has-animation')) {
                $j('.header-search-content').css('height', $j('.header-search-content .header-search-content-outer').outerHeight() + $j('.header-search-content .search-form').outerHeight() + 'px').animate({
                    'height': $j('.header-search-content .search-form').outerHeight() + 'px'
                }, 700, 'easeInOutQuint', function () {
                    $j('.header-search-content-outer').empty();
                });
            }
        }
    }
}

function ktInitStickySidebars() {
    ktStickySidebar($j('.blog-single-social-links'), $j('.blog-single-content-sidebar'), $j('.blog-single-content-sidebar'));
    ktStickySidebar($j('.course-details-inner'), $j('.course-single-content-inner'), $j('.course-details-outer'));
    ktStickySidebar($j('.kt-custom-package-cart-holder .kt-custom-package-cart'), $j('.kt-custom-package-cart-holder'), $j('.kt-custom-package-cart-holder'));
}

function ktStickySidebar(selector, target, parent) {

    var h = $j(window).outerHeight(),
        scrollTop = $j(window).scrollTop(),
        height = selector.outerHeight(),
        containerHeight = target.outerHeight();
    if (height < containerHeight) {
        var width = parent.width(),
            offsetLeft = parent.offset().left + parseFloat(parent.css('padding-left')),
            offsetTop = parent.offset().top,
            marginBottom = h - selector.outerHeight() - 40,
            marginTop = $j('#wpadminbar').outerHeight() + 126;
        if (height + marginTop < h) {
            if (offsetTop + containerHeight > scrollTop + height + marginTop) {
                if (offsetTop - marginTop < scrollTop) {
                    selector.css({
                        'position': 'fixed',
                        'top': marginTop + 'px',
                        'left': offsetLeft,
                        'width': width
                    });
                } else {
                    selector.css({
                        'position': 'relative',
                        'left': '0',
                        'top': '0'
                    });
                }
            } else {
                selector.css({
                    'position': 'relative',
                    'top': (containerHeight - height) + 'px',
                    'left': '0'
                });
            }
        } else {
            if (offsetTop + containerHeight > scrollTop + height + marginBottom) {
                if ((offsetTop + 40 + height) < scrollTop + h) {
                    selector.css({
                        'left': offsetLeft,
                        'width': width,
                        'position': 'fixed',
                        'top': marginBottom + 'px'
                    });
                } else {
                    selector.css({
                        'position': 'relative',
                        'top': '0',
                        'left': '0'
                    });
                }
            } else {
                selector.css({
                    'position': 'relative',
                    'top': (containerHeight - height) + 'px',
                    'left': '0'
                });
            }

        }
    } else {
        selector.css({
            'position': 'relative',
            'top': '0',
            'left': '0'
        });
    }
}

function kandoLangSwitcherSelect(){
    $j(document).on('change', '#kando-lang-switcher-select', function() {
        var selectedLang = $j(this).val();
        var currentUrl = window.location.href;

        // حذف پارامتر قبلی اگر وجود داشت
        var newUrl = currentUrl.replace(/([?&])set_language=[^&]+/, '');

        // اضافه کردن جداکننده مناسب (? یا &)
        var separator = newUrl.indexOf('?') !== -1 ? '&' : '?';

        // هدایت کاربر به آدرس جدید
        window.location.href = newUrl + separator + 'set_language=' + selectedLang;
    });
}

function numberFormat(value, decimals = 0, decimal_sep = '.', thousand_sep = ',') {
    // تبدیل ورودی به عدد
    const number = parseFloat(value);

    // اطمینان از اینکه مقدار ورودی عدد معتبر است
    if (isNaN(number)) {
        return 'Invalid number';
    }

    let parts = number.toFixed(decimals).split('.'); // جدا کردن بخش اعشاری از بخش صحیح
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousand_sep); // اضافه کردن جداکننده هزارگان
    return parts.join(decimal_sep); // پیوستن بخش‌ها با جداکننده اعشار
}

function kando_number_format(price) {
    var decimal_sep = kando_data.currency.decimal_sep;
    var thousand_sep = kando_data.currency.thousand_sep;
    var decimals = kando_data.currency.decimal_place;
    var currency_pos = kando_data.currency.currency_pos;
    var _currency_symbol = kando_data.currency.symbol;

    // price = Intl.NumberFormat('en-US').format(price);
    price = numberFormat(price, decimals, decimal_sep, thousand_sep)

    switch (currency_pos) {
        case 'right':
            return price + '' + _currency_symbol;
            break;
        case 'left':
            return _currency_symbol + '' + price;
            break;
        case 'right_space':
            return price + ' ' + _currency_symbol;
            break;
        case 'left_space':
            return _currency_symbol + ' ' + price;
            break;
    }
}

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
function SamyarAjaxShowInfo() {

    $j(document).on('click', '.kando-show-info', function () {
        $j(".kt-info-modal .kt-modal-content").html('');
        let type = $j(this).attr('data-type');
        let info = $j(this).attr('data-info');
        let order = $j(this).attr('data-order');
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {order: order, info: info, action: 'samyar_show_' + type + '_info'},
            beforeSend: function () {
                $j(".kt-info-modal .kt-modal-content").html("<span class='is-loading'><div class='samyar-form-loading' style='display: block;'></div></span>");
            },
            success: function (response) {
                // if (response.success) {
                $j(".kt-info-modal .kt-modal-content").html(response);
                // }
            },
            error: function () {
            }
        });


    });

}

function SamyarAjaxLike() {

    $j(document).on('click', '.kt-like-button, .kt-dislike-button', function () {
        var $this = $j(this).closest('.kt-like-holder');
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            var id = $this.data('id'),
                button = $j(this),
                like_status,
                dislike_status;
            if (button.hasClass('kt-like-button')) {
                like_status = $this.hasClass('liked') ? 'unliked' : 'liked';
                if ($this.hasClass('disliked')) dislike_status = 'undisliked';
            }
            if (button.hasClass('kt-dislike-button')) {
                dislike_status = $this.hasClass('disliked') ? 'undisliked' : 'disliked';
                if ($this.hasClass('liked')) like_status = 'unliked';
            }
            var status = '{"like_status":"' + like_status + '","dislike_status":"' + dislike_status + '"}';
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: $this.hasClass('kt-comment-like-holder') ? 'samyar_comments_add_like' : 'samyar_posts_add_like',
                    id: id,
                    status: status
                },
                success: function (response) {
                    // response = JSON.parse(response);
                    $this.find('.kt-like-count').html(response.likes);
                    $this.find('.kt-dislike-count').html(response.dislikes);
                    $this.attr('data-likes', response.likes);
                    $this.attr('data-dislikes', response.dislikes);
                    if (button.hasClass('kt-like-button')) {
                        $this.hasClass('liked') ? $this.removeClass('liked') : $this.addClass('liked');
                        if ($this.hasClass('disliked')) $this.removeClass('disliked');
                    }
                    if (button.hasClass('kt-dislike-button')) {
                        $this.hasClass('disliked') ? $this.removeClass('disliked') : $this.addClass('disliked');
                        if ($this.hasClass('liked')) $this.removeClass('liked');
                    }
                    $this.removeClass('is-loading');
                }
            });
        }
        return false;
    });
}

function SamyarSocialShare() {

    $j('.social-share-button').click(function () {
        var $this = $j(this);
        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');

            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_social_share',
                    post_id: $this.data('id'),
                    type: $this.data('type')
                },
                success: function (response) {
                    $this.find('span').html(response);
                    $this.removeClass('is-loading');

                }
            });
        }
    });

}


function SamyarConsultation() {
    $j('.modal-contact-form').submit(function () {
        var $this = $j(this),
            type = $j('.course-single-advice').length ? 'academy' : 'normal',
            name = $this.find('.modal-contact-form-name').val(),
            website = $this.find('.modal-contact-form-website').val(),
            email = $this.find('.modal-contact-form-email').val(),
            subject = $this.find('.modal-contact-form-subject').val(),
            phone = $this.find('.modal-contact-form-phone').val(),
            errors = $this.find('.modal-contact-form-errors'),
            speed = errors.is(':empty') ? 0 : 400;

        if (!$this.hasClass('is-loading')) {
            $this.addClass('is-loading');
            $j.ajax({
                url: kando_data.ajaxurl,
                type: 'post',
                data: {
                    action: 'samyar_ajax_consultation',
                    name: name,
                    website: website,
                    phone: phone,
                    email: email,
                    subject: subject,
                    type: type,
                    url: window.location.href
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
                }
            });
        }

        return false;
    });
}

function isJson(item) {
    item = typeof item !== "string"
        ? JSON.stringify(item)
        : item;

    try {
        item = JSON.parse(item);
    } catch (e) {
        return false;
    }

    if (typeof item === "object" && item !== null) {
        return true;
    }

    return false;
}

$j(document).ready(function () {
    SamyarAjaxOrderFormVerify();
});

function SamyarAjaxOrderFormVerify() {

    // تابع کمکی برای دریافت Nonce از فرم مربوطه
    function getNonce($button) {
        var $form = $button.closest('form');
        var nonce = $form.find('#new_order_nonce').val();
        // اگر در فرم پیدا نشد، از متغیر سراسری استفاده کن (اگر تعریف شده باشد)
        if (!nonce && typeof kando_data !== 'undefined' && kando_data.nonce) {
            nonce = kando_data.nonce;
        }
        return nonce;
    }

    // هندلر دکمه ارسال کد در فرم‌های عادی و پیگیری سفارش
    $j(document).on("click", '.new-order-form .samyar-verify-send, .get-orders-form .samyar-verify-send', function (e) {
        e.preventDefault();

        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            // پیدا کردن کانتینر والد برای اطمینان (چه در فرم ویزارد باشد چه فرم تکی)
            var parent = $this.closest('.checkout_coupon, .kt-row, fieldset');

            var mobile = parent.find('input[name="mobile"]').val();
            var email = parent.find('input[name="email"]').val();

            // دریافت نانس امنیتی
            var nonce = $this.closest('form').find('#new_order_nonce').val();
            if (!nonce && typeof kando_data !== 'undefined') nonce = kando_data.nonce;

            $this.addClass('is-loading');

            // دریافت توکن از نسخه 2
            var token = '';
            if (typeof grecaptcha !== 'undefined') {
                try {
                    var $resp = $this.closest('form').find('.g-recaptcha-response');
                    token = $resp.length ? $resp.val() : grecaptcha.getResponse();
                } catch(err) { /* reCAPTCHA بارگذاری نشده */ }
            }

            // اگر شماره یا ایمیل وارد شده بود
            if ((mobile && mobile !== '') || (email && email !== '')) {

                // اگر کپچا فعال است اما کاربر تیک نزده است
                if (typeof grecaptcha !== 'undefined' && token.length === 0 && kando_data.google_captcha_enable == 1) {
                    $this.removeClass('is-loading');
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        text: kando_data.langs.confirm_robot || "لطفا تایید کنید که ربات نیستید",
                        icon: 'warning',
                        confirmButtonText: kando_data.langs.ok
                    });
                    return false;
                }

                send_ajax_request($this, mobile, email, nonce, token);

            } else {
                // اگر شماره وارد نشده بود
                $this.removeClass('is-loading');

                // کپچا را ریست کن تا کاربر مجبور شود دوباره تیک بزند
                if (typeof grecaptcha !== 'undefined') {
                    grecaptcha.reset();
                }

                Swal.fire({
                    title: (typeof kando_data !== 'undefined' ? kando_data.langs.enter_mobile_number : 'لطفا شماره موبایل را وارد کنید'),
                    icon: 'error',
                    showCloseButton: true,
                    confirmButtonText: 'OK',
                });
            }
        }
        return false;
    });

    // هندلر دکمه ارسال کد در ویزارد (Wizard)
    $j(document).on("click", '.new-order-form .samyar-wizard-verify-send', function (e) {
        e.preventDefault();

        if (!$j(this).hasClass('clicked') && !$j(this).hasClass('is-loading')) {
            var $this = $j(this);
            // مسیر‌یابی دقیق‌تر در ساختار ویزارد
            var container = $this.closest('fieldset');
            var mobile = container.find('input[name="mobile"]').val();
            var email = container.find('input[name="email"]').val();
            var nonce = getNonce($this);

            $this.addClass('is-loading');

            if (mobile !== '' || email !== '') {
                // دریافت توکن از نسخه 2
                var token = '';
                if (typeof grecaptcha !== 'undefined') {
                    token = grecaptcha.getResponse();
                }

                // اگر ریکپچا فعال است اما کاربر تیک نزده است
                if (typeof grecaptcha !== 'undefined' && token.length === 0 && kando_data.google_captcha_enable == 1) {
                    $this.removeClass('is-loading');
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        text: kando_data.langs.confirm_robot || "لطفا تایید کنید که ربات نیستید",
                        icon: 'warning',
                        confirmButtonText: kando_data.langs.ok
                    });
                    return false;
                }

                send_ajax_request($this, mobile, email, nonce, token);
            } else {
                $this.removeClass('is-loading');
                Swal.fire({
                    title: (typeof kando_data !== 'undefined' ? kando_data.langs.enter_mobile_number : 'لطفا شماره موبایل را وارد کنید'),
                    icon: 'error',
                    showCloseButton: true,
                    confirmButtonText: 'OK',
                });
            }
        }
        return false;
    });

    // تابع واحد برای ارسال ایجکس
    function send_ajax_request($btn, mobile, email, nonce, token) {
        $j.ajax({
            url: (typeof kando_data !== 'undefined' ? kando_data.ajaxurl : ajaxurl),
            type: 'post',
            data: {
                action: 'samyar_send_approve_code_order',
                mobile: mobile,
                email: email,
                nonce: nonce,
                'g-recaptcha-response': token
            },
            success: function (response) {
                if (!response.success) {
                    Swal.fire({
                        title: (typeof kando_data !== 'undefined' ? kando_data.langs.an_error : 'Error'),
                        icon: 'error',
                        html: response.data.message,
                        showCloseButton: true,
                        confirmButtonText: (typeof kando_data !== 'undefined' ? kando_data.langs.ok : 'OK'),
                    });
                } else {
                    setTimeout(function () {
                        Swal.fire({
                            icon: 'success',
                            html: response.data.message,
                            showCloseButton: true,
                            confirmButtonText: (typeof kando_data !== 'undefined' ? kando_data.langs.ok : 'OK'),
                        })
                    }, 200);

                    // فعال کردن تایمر شمارش معکوس
                    if (typeof onTimer === "function") {
                        if ($btn.hasClass('samyar-wizard-verify-send')) {
                            onTimer('.samyar-wizard-verify-send');
                        } else {
                            onTimer('.new-order-form .samyar-verify-send, .get-orders-form .samyar-verify-send');
                        }
                    }
                }
                $btn.removeClass('is-loading');
            },
            error: function () {
                $btn.removeClass('is-loading');
                Swal.fire({
                    title: 'Error',
                    text: 'خطایی در برقراری ارتباط رخ داد.',
                    icon: 'error'
                });
            },
            complete: function () {
                // توکن کپچا یک‌بار مصرف است؛ برای ارسال مجدد باید ریست شود
                var wid = $btn.closest('form').find('.kando-pkg-recaptcha').data('widget-id');
                if (typeof grecaptcha !== 'undefined' && typeof wid !== 'undefined') {
                    try { grecaptcha.reset(wid); } catch (err) {}
                }
            }
        });
    }
}

$j(document).ready(function () {
    SamyarAjaxNewOrder();
});

function SamyarAjaxNewOrder() {

    $j(document).on("click", ".new-order-form #place_order", function () {
        var $btn = $j(this);
        var $this = $btn.closest('form');
        if (!$btn.hasClass('clicked') && !$btn.hasClass('is-loading')) {
            $btn.addClass('is-loading');
            $btn.addClass('clicked');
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
                    }


                },
                error: function () {
                    $btn.removeClass('is-loading');
                    $btn.removeClass('clicked');
                }
            });

        }

        return false;
    });
}


function onTimer(type) {
    //type is login or register or remember
    //timer
    if (!$j(type).hasClass('clicked')) {
        var count = 60;
        $j(type).addClass('clicked');
        var timer = setInterval(function () {
            // $j(type).html("ارسال مجدد (" + count-- + " ثانیه" + ")");
            $j(type).html(kando_data.langs.resend_message.replace('{count}', count--));
            if (count == 0) {
                $j(type).text(kando_data.langs.resend_label);
                $j(type).removeClass('clicked');
                clearInterval(timer)
            }
        }, 1000);
    }


}


function SamyarShowProfileMenu() {
    $j(document).on('click', '.header-user-area-inner', function (event) {
        // event.preventDefault();

        if ($j('.header-user-area-list').is(':visible')) {
            $j('.header-user-area-list').stop(true, true).delay(200).fadeOut(150);
        } else {
            $j('.header-user-area-list').stop(true, true).delay(200).fadeIn(200);
        }

        return false;
    });

    // Closes notification dropdown on click outside the conatainer
    var mouse_is_inside = false;
    $j('.header-user-area-list').on("mouseenter", function () {
        mouse_is_inside = true;
    });
    $j('.header-user-area-list').on("mouseleave", function () {
        mouse_is_inside = false;
    });

    $j("body").mouseup(function () {
        if (!mouse_is_inside) {
            $j('.header-user-area-list').removeClass('active').slideUp(400, 'easeInOutCubic');
        }
        ;
    });


    // Fit the user menu inside the viewport: the items area scrolls instead of leaving the page
    function kandoFitUserMenu() {
        var area = $j('.header-user-area')[0];
        var $items = $j('.header-user-area-items');
        if (!area || !$items.length) {
            return;
        }
        var $list = $j('.header-user-area-list');
        var gap = parseInt($list.css('margin-top'), 10) || 0;
        var head = $list.find('.user-status')[0] ? ($list.find('.user-status')[0].offsetHeight || 80) : 0;
        var room = window.innerHeight - area.getBoundingClientRect().bottom - gap - head - 16;
        $items.css('max-height', Math.max(160, Math.floor(room)) + 'px');
    }

    $j('.header-user-area').on('mouseenter click', kandoFitUserMenu);
    $j(window).on('resize', kandoFitUserMenu);
}

function SamyarAjaxDisable() {
    $j(document).on('change', '.ajax-switch', function () {
        var $this = $j(this);
        var item_id = $this.attr('data-id');
        var type = $this.attr('data-type');
        var status = $this.is(':checked');

        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: {
                action: 'samyar_disable_' + type,
                item_id: item_id,
                // type: type,
                status: status,
                nonce: kando_data.panel_nonce,
            },
            success: function (response) {
                kando_show_toast(response.data);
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


jQuery(document).ready(function ($) {
    var $timeline_block = $('.cd-timeline-block');

    //hide timeline blocks which are outside the viewport
    $timeline_block.each(function () {
        if ($(this).offset().top > $(window).scrollTop() + $(window).height() * 0.75) {
            $(this).find('.cd-timeline-img, .cd-timeline-content').addClass('is-hidden');

        }
    });

    //on scolling, show/animate timeline blocks when enter the viewport
    $(window).on('scroll', function () {
        $timeline_block.each(function () {
            if ($(this).offset().top <= $(window).scrollTop() + $(window).height() * 0.75 && $(this).find('.cd-timeline-img').hasClass('is-hidden')) {
                $(this).find('.cd-timeline-img, .cd-timeline-content').removeClass('is-hidden').addClass('bounce-in');
            }
        });
    });

});



//کپی پیوند
$j(document).on('click', '.CopyToClipBoard2', function (event) {
    event.preventDefault();

    var $temp = $j("<input>");
    $j("body").append($temp);
    $temp.val($j(this).attr('href')).select();
    document.execCommand("copy");
    $temp.remove();

    kando_show_toast(kando_data.langs.copied_successfully_message);
});

$j(document).on('click', '.CopyToClipBoard3', function (event) {
    event.preventDefault();
    var id = $j(this).data('copy');
    var $temp = $j("<textarea></textarea>");
    $j("body").append($temp);
    var comments = $j('#' + id).html();
    $temp.val(comments.replace(/<br>/g, '')).select();
    document.execCommand("copy");
    $temp.remove();

    kando_show_toast(kando_data.langs.copied_successfully_message);
});

function kando_show_toast(title) {


    const Toast = Swal.mixin({
        toast: true,
        position: 'bottom',
        showConfirmButton: false,
        timer: 2000
    })

    Toast.fire({
        type: 'success',
        title: title,
        customClass: {
            popup: 'copy-rad',
        }
    })

}

//نمایش فیلد کوپن
function kando_show_coupon() {
    $j(document).on('click', '.showcoupon', function () {
        $j('.checkout_coupon').toggle(700, 'easeInOutCubic');
        return false;
    });

    $j(document).on('click', '.show-api-input', function () {
        $j('#api-key-edit').prop("disabled", false);
        return false;
    });


}


function kandoToggleCardSelect(context) {
    let selectedInput;

    // تشخیص نوع المان پرداخت (select یا radio)
    if ($j('#payment_method').length) {
        // حالت select
        selectedInput = context.find('#payment_method option:selected');
    } else if($j('input[name="payment_method"]:checked').length) {
        // حالت radio buttons
        selectedInput = context.find('input[name="payment_method"]:checked');
    }

    // اگر هیچ روش پرداختی انتخاب نشده بود، از تابع خارج شو
    if (!selectedInput || selectedInput.length === 0) {
        // کارت‌ها را مخفی کن و تابع را متوقف کن
        context.find('.show-carts').hide().empty();
        return;
    }


    const hasCardCheck = parseInt(selectedInput.data('hascardcheck')) || 0;
    let cardsData = selectedInput.data('cards') || [];

    // اگر cardsData رشته است، آن را به آرایه تبدیل کنید
    if (typeof cardsData === 'string') {
        try {
            cardsData = JSON.parse(cardsData.replace(/&quot;/g, '"'));
        } catch (e) {
            console.error('Error parsing cards data:', e);
            cardsData = [];
        }
    }

    const $cardContainer = context.find('.show-carts');
    const $cardSelect = $cardContainer.find('select.card-select');

    // console.log('hasCardCheck:', hasCardCheck, 'cardsData:', cardsData);

    if (hasCardCheck === 1 && cardsData.length > 0) {
        $cardContainer.show();

        if ($cardSelect.length === 0) {
            const selectHtml = `
<label>${kando_data.langs.PickCard}</label>
                <select dir="ltr" class="form-control mb-3 card-select" name="selected_card">
                    <option value="">${kando_data.langs.PickCard}</option>
                    ${cardsData.map(card => `
                        <option value="${card.number}" data-masked="${card.masked_number}">
                            ${card.masked_number}
                        </option>
                    `).join('')}
                </select>
                `;
            $cardContainer.html(selectHtml);
        } else {
            $cardSelect.empty().append(`<option value="">${kando_data.langs.PickCard}</option>`);
            cardsData.forEach(card => {
                $cardSelect.append(`
                    <option value="${card.number}" data-masked="${card.masked_number}">
                        ${card.masked_number}
                    </option>
                    `);
            });
        }
    } else {
        $cardContainer.hide().empty();
    }
}
function kandoSetDefaultGateway(context) {

    const defaultGateway = kando_data.default_gateway || "zarinpal";

    // حالت select
    if (context.find('#payment_method').length) {
        const $paymentMethod = $j('#payment_method');

        if ($paymentMethod.find(`option[value="${defaultGateway}"]`).length) {
            $paymentMethod.val(defaultGateway);
        } else {
            $paymentMethod.val($paymentMethod.find('option:first').val());
        }
    }
    // حالت radio buttons
    else if (context.find('input[name="payment_method"]').length) {
        const $radioInput = $j(`input[name="payment_method"][value="${defaultGateway}"]`);

        if ($radioInput.length) {
            $radioInput.prop('checked', true);
        } else {
            $j('input[name="payment_method"]:first').prop('checked', true);
        }
    }
}

function kandoNotificationAlert() {

    $j('#notification-type').on('change', function () {
        var $type = $j('#notification-type').val();
        if ($type === "alert") {
            $j("#alert-section").slideDown();
        } else {
            $j("#alert-section").slideUp();
        }
    });
}

function kandoChangeLanguage() {

    $j('.kando-language-icon').on('click', function () {
        $j('.kando-language-dropdown').toggleClass('active');
    });

    $j('#kando-language-selector').on('change', function () {
        $j.ajax({
            url: kando_data.ajaxurl,
            type: 'post',
            data: $j('#kando-change-language').serialize(),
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
                        window.location.reload();
                    }, 200);

                }
            },
            error: function () {
            }
        });
    });


    // رویداد کلیک بر روی لینک‌های زبان

}

$j(document).on('click', '#cb-select-all-0,#cb-select-all-1', function () {
    $j('input.kando-cb-checkbox:checkbox').prop('checked', this.checked);
});

function kando_checkbox_category() {
    // انتخاب تمام چک‌بکس‌های اصلی (دسته‌چک‌بکس)

    /** Style 1 **/
    $j(document).on('click', 'thead .kando-cb-checkbox', function () {
        // پیدا کردن کارت سرویس مربوطه
        var serviceCard = $j(this).closest('table.shop_table');

        // فعال یا غیرفعال کردن چک‌باکس‌های سرویس‌های visible داخل این کارت
        serviceCard.find('tbody tr:visible td .kando-cb-checkbox').prop('checked', this.checked);
    });

    $j(document).on('click', 'tbody td .kando-cb-checkbox', function () {
        var serviceCard = $j(this).closest('table.shop_table');
        var allChecked = true;

        // بررسی می‌کنیم که آیا همه چک‌بکس‌های سرویس‌ها فعال هستند یا خیر
        serviceCard.find('tbody td .kando-cb-checkbox:checkbox').each(function () {
            if (!$j(this).prop('checked')) {
                allChecked = false;
                return false; // خارج شدن از حلقه
            }
        });
        // اگر همه چک‌بکس‌های سرویس‌ها فعال باشند، چک‌بکس اصلی را نیز فعال می‌کنیم
        serviceCard.find('thead .kando-cb-checkbox:checkbox').prop('checked', allChecked);
    });


    /** Style 2 **/
    $j(document).on('click', '.card-header .kando-cb-checkbox', function () {
        // پیدا کردن کارت سرویس مربوطه
        var serviceCard = $j(this).closest('.service-card');

        // فعال یا غیرفعال کردن چک‌باکس‌های سرویس‌های visible داخل این کارت
        serviceCard.find('.service-item:visible .kando-cb-checkbox').prop('checked', this.checked);
    });

    // اگر یکی از چک‌بکس‌های سرویس‌ها تغییر کند، بررسی می‌کنیم که آیا همه چک‌بکس‌ها فعال هستند یا خیر

    $j(document).on('click', '.service-item .kando-cb-checkbox', function () {
        var serviceCard = $j(this).closest('.service-card');
        var allChecked = true;

        // بررسی می‌کنیم که آیا همه چک‌بکس‌های سرویس‌ها فعال هستند یا خیر
        serviceCard.find('.service-item .kando-cb-checkbox:checkbox').each(function () {
            if (!$j(this).prop('checked')) {
                allChecked = false;
                return false; // خارج شدن از حلقه
            }
        });
        // اگر همه چک‌بکس‌های سرویس‌ها فعال باشند، چک‌بکس اصلی را نیز فعال می‌کنیم
        serviceCard.find('.card-header .kando-cb-checkbox:checkbox').prop('checked', allChecked);
    });


    /** برای بخش افزودن سرویس از ارائه دهنده **/
    $j(document).on('click', '.bulk-add-service-form .dashboard-posts-title-holder .kando-cb-checkbox', function () {
        // پیدا کردن کارت سرویس مربوطه
        var serviceCard = $j(this).closest('.dashboard-posts-box');

        // فعال یا غیرفعال کردن تمام چک‌بکس‌های سرویس‌های داخل این کارت
        serviceCard.find('tr td .kando-cb-checkbox').prop('checked', this.checked);
    });

    // اگر یکی از چک‌بکس‌های سرویس‌ها تغییر کند، بررسی می‌کنیم که آیا همه چک‌بکس‌ها فعال هستند یا خیر

    $j(document).on('click', 'tr td .kando-cb-checkbox', function () {
        var serviceCard = $j(this).closest('.dashboard-posts-box');
        var allChecked = true;

        // بررسی می‌کنیم که آیا همه چک‌بکس‌های سرویس‌ها فعال هستند یا خیر
        serviceCard.find('tr td .kando-cb-checkbox:checkbox').each(function () {
            if (!$j(this).prop('checked')) {
                allChecked = false;
                return false; // خارج شدن از حلقه
            }
        });

        // اگر همه چک‌بکس‌های سرویس‌ها فعال باشند، چک‌بکس اصلی را نیز فعال می‌کنیم
        serviceCard.find('.dashboard-posts-title-holder .kando-cb-checkbox:checkbox').prop('checked', allChecked);
    });
}

function kandoChangeCurrency() {
// مقداردهی اولیه Select2
//     $j('#currency-select').select2({
//         templateResult: formatCurrency,
//         templateSelection: formatCurrency
//     });

    // تابع برای فرمت‌دهی نماد ارز
    // function formatCurrency(currency) {
    //     if (!currency.id) { return currency.text; }
    //     var $result = $j(
    //         '<span><span class="currency-flag">' + currency.text.substring(0, 1) + '</span>' + currency.text.substring(1) + '</span>'
    //     );
    //     return $result;
    // }

    // ارسال درخواست AJAX هنگام تغییر ارز
    $j('#currency-select').on('change', function () {
        var selectedCurrency = $j(this).val(); // دریافت ارز انتخاب شده

        // ارسال درخواست AJAX
        $j.ajax({
            url: kando_data.ajaxurl, // آدرس AJAX وردپرس
            type: 'POST',
            data: {
                action: 'save_user_currency', // اکشن وردپرس
                currency: selectedCurrency, // ارز انتخاب شده
                save_user_currency_nonce: kando_data.currency_nonce // nonce برای امنیت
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
            },
            error: function () {

            }
        });
    });
}


$j(document).on("click", " .kando-tabs > .tabs-title-holder > .tab-title", function () {
    var Tabs = $j('.kando-tabs'),
        newTabTitle = $j(this),
        currentTab = Tabs.find('> .tabs-content-holder > .tabs-content-inner > .tab-content.active'),
        titles = Tabs.find('> .tabs-title-holder > .tab-title'),
        contentsHolder = Tabs.find('> .tabs-content-holder > .tabs-content-inner'),
        newTab = Tabs.find('.' + newTabTitle.attr('data-tab-id'));

    if (!newTabTitle.hasClass('active')) {
        // contentsHolder.css('height', currentTab.outerHeight());
        currentTab.find('> .tab-content-inner').stop(true, true).animate({
            'display': 'none'
        }, 150, function () {
            currentTab.removeClass('active');
            newTab.addClass('active');
            newTab.find('> .tab-content-inner').stop(true, true).animate({
                'display': 'block'
            }, 300);
        });
        titles.removeClass('active');
        newTabTitle.addClass('active');
        // contentsHolder.css('height', newTab.outerHeight());
        // var timeout = contentsHolder.data("timeout") || 0;
        // clearTimeout(timeout);
        // timeout = setTimeout(function () {
        //     contentsHolder.css('height', 'auto');
        // }, 600);
    }
})


$j(document).on("change", "select[name='kando_select_item_per_page']", function () {
    const selectedValue = $j(this).val();

    $j.post(kando_data.ajaxurl, {
        action: 'save_items_per_page',
        items_per_page: selectedValue
    }, function (response) {
        if (response.success) {
            location.reload();
        }
    });
});

jQuery(document).ready(function ($) {
    $j(document).on('click', '.toggle-head', function (e) {
        e.preventDefault();
        $(this).parent('.toggle-item').toggleClass('active');
    });

    // بستن منو وقتی خارج کلیک شود
    $(document).on('click', function (event) {
        if (!$(event.target).closest('.toggle-item').length) {
            $('.toggle-item').removeClass('active');
        }
    });

    $(document).on('click', '.currencyList .item', function (e) {
        e.preventDefault(); // جلوگیری از رفت به لینک

        // دریافت کد زبان از دیتا-اتributes یا مقدار مشابه
        var selectedLanguageCode = $(this).data('language-code'); // این را تنظیم کنید در HTML

        if (!selectedLanguageCode) {
            // اگر کد زبان وجود نداشت، پیام خطا نمایش دهید
            Swal.fire({
                title: kando_data.langs.an_error,
                icon: 'error',
                html: kando_data.langs.no_language_selected,
                showCloseButton: true,
                confirmButtonText: kando_data.langs.ok,
            });
            return;
        }

        // ارسال درخواست AJAX برای تغییر زبان
        $j.ajax({
            url: kando_data.ajaxurl, // آدرس URL برای درخواست AJAX
            type: 'post',
            data: {
                action: 'kando_change_language', // نام عملیات
                language: selectedLanguageCode, // کد زبان انتخابی
                change_language_nonce: kando_data.change_language_nonce, // Nonce برای امنیت
            },
            success: function (response) {
                if (!response.success) {
                    // نمایش پیام خطا
                    Swal.fire({
                        title: kando_data.langs.an_error,
                        icon: 'error',
                        html: response.data,
                        showCloseButton: true,
                        confirmButtonText: kando_data.langs.ok,
                    });
                } else {
                    // نمایش پیام موفقیت و بازنشانی صفحه
                    setTimeout(function () {
                        Swal.fire({
                            icon: 'success',
                            html: response.data,
                            showCloseButton: true,
                            confirmButtonText: kando_data.langs.ok,
                        }).then(() => {
                            window.location.reload();
                        });
                    }, 200);
                }
            },
            error: function () {
            },
        });
    });

});

jQuery(document).ready(function ($) {
    $(document).on("mouseover", ".custom-popup", function () {
        $(this).find('.popuptext').css("visibility", "visible");
        $(this).find('.popuptext').css("-webkit-animation", "fadeIn 1s");
        $(this).find('.popuptext').css("animation", "fadeIn 1s");
    });

    $(".custom-popup").mouseout(function(){
        $(this).find('.popuptext').css("visibility", "hidden");
        $(this).find('.popuptext').css("-webkit-animation", "fadeOut 1s");
        $(this).find('.popuptext').css("animation", "fadeOut 1s");
    });
});


document.addEventListener('DOMContentLoaded', function() {
    // const $trigger = $('.custom-popup-icon');
    // const $popup = $('.popuptext');

    const trigger = document.querySelector('.custom-popup-icon');
    const popup = document.querySelector('.popuptext');
    let delayTimer;
    const delayTime = 300;

    if (trigger && popup) {
        trigger.addEventListener('mouseenter', () => {
            clearTimeout(delayTimer);
            popup.style.display = 'block';
            popup.style.opacity = '1';
        });

        trigger.addEventListener('mouseleave', () => {
            delayTimer = setTimeout(() => {
                popup.style.opacity = '0';
                setTimeout(() => {
                    popup.style.display = 'none';
                }, 200);
            }, delayTime);
        });

        popup.addEventListener('mouseenter', () => {
            clearTimeout(delayTimer);
        });

        popup.addEventListener('mouseleave', () => {
            popup.style.opacity = '0';
            setTimeout(() => {
                popup.style.display = 'none';
            }, 200);
        });
    }
});