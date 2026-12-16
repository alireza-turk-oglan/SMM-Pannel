/* Kandopanel settings UI: جستجوی داخل تب، نمایش شرطی، منوی دسته‌ای، جستجوی سراسری، نشانگر تغییر ذخیره‌نشده */
(function ($) {
    'use strict';

    $(function () {
        var $form = $('#samyar-settings-form');
        if (!$form.length) {
            return;
        }

        // Strings are localized in PHP (settings-page.php) via wp_localize_script
        var T = $.extend({dirty: '', saved: '', noResult: ''}, window.kpSettingsUi || {});


        /* ---------------- اکاردئون کارت‌های تکرارشونده: کلیک روی هدر (نه فقط فلش) ---------------- */
        $form.on('click', '.kp-collapsible > .kp-card-head', function (e) {
            if ($(e.target).closest('.samyar-actions').length) {
                return; // کلیک روی دکمهٔ حذف، باز/بسته نکند
            }
            $(this).parent().toggleClass('kp-collapsed');
        });

        /* ---------------- نمایش شرطی: data-kp-depends="name:v1,v2" ---------------- */
        function fieldValue(name) {
            var $cb = $form.find('input[type="checkbox"][name="' + name + '"]');
            if ($cb.length) {
                return $cb.is(':checked') ? '1' : '0';
            }
            var $f = $form.find('[name="' + name + '"]').not('[type="hidden"]').first();
            if (!$f.length) {
                $f = $form.find('[name="' + name + '"]').first();
            }
            return $f.length ? String($f.val()) : '';
        }

        // یک عنصر می‌تواند چند شرط داشته باشد که با "|" جدا شده‌اند؛ کافی‌ست یکی از آن‌ها برقرار باشد (OR) —
        // مثلاً کارت یک افزونه‌ی پنل که باید با انتخاب آن پنل از select_user_panel یا select_admin_panel نمایش داده شود.
        function applyDeps() {
            $form.find('[data-kp-depends]').each(function () {
                var spec = String($(this).attr('data-kp-depends'));
                var clauses = spec.split('|');
                var hasValidClause = false;
                var visible = false;
                for (var c = 0; c < clauses.length; c++) {
                    var i = clauses[c].indexOf(':');
                    if (i < 1) {
                        continue;
                    }
                    hasValidClause = true;
                    var name = clauses[c].slice(0, i);
                    var vals = clauses[c].slice(i + 1).split(',');
                    if (vals.indexOf(fieldValue(name)) !== -1) {
                        visible = true;
                        break;
                    }
                }
                if (!hasValidClause) {
                    return;
                }
                $(this).toggleClass('kp-dep-hidden', !visible);
            });
            applyCards();
            setTimeout(applyCards, 60);
        }

        // کارتی که همهٔ ردیف‌هایش مخفی است، کلا مخفی شود (نه اینکه خالی بماند)
        function applyCards() {
            $form.find('.kp-card').each(function () {
                var $kids = $(this).children('.kp-card-body').children()
                    .not('input[type="hidden"], script, style, template');
                var hide = $kids.length > 0 && $kids.filter(function () {
                    return !$(this).hasClass('kp-dep-hidden') && $(this).css('display') !== 'none';
                }).length === 0;
                $(this).toggleClass('kp-card-dep-hidden', hide);
            });
        }

        $form.on('change input', 'input, select, textarea', applyDeps);
        applyDeps();

        /* ---------------- جستجوی داخل تب ---------------- */
        function norm(s) {
            return String(s || '').toLowerCase().replace(/ي/g, 'ی').replace(/ك/g, 'ک');
        }

        $form.on('input', '[data-kp-search]', function () {
            var $area = $(this).closest('.kp-searchable');
            var q = norm($.trim($(this).val()));
            var $none = $area.find('.kp-no-result');

            $area.find('.kp-hide').removeClass('kp-hide');

            if (!q) {
                $area.removeClass('kp-searching');
                $none.prop('hidden', true);
                return;
            }

            $area.addClass('kp-searching');
            var found = 0;

            $area.find('.kp-card').each(function () {
                var $card = $(this);
                var cardMatch = norm($card.find('.kp-card-title').first().text()).indexOf(q) !== -1;
                var visible = 0;

                $card.find('.kp-row').each(function () {
                    var $row = $(this);
                    var names = $row.find('[name]').map(function () {
                        return this.name;
                    }).get().join(' ');
                    var text = norm($row.find('.kp-row-info').text() + ' ' + names);
                    var ok = cardMatch || text.indexOf(q) !== -1;
                    $row.toggleClass('kp-hide', !ok);
                    if (ok) {
                        visible++;
                    }
                });

                $card.toggleClass('kp-hide', visible === 0);
                found += visible;
            });

            // بخش‌های پیشرفته: اگر نتیجه دارند باز شوند، وگرنه مخفی
            $area.find('details.kp-advanced').each(function () {
                var has = $(this).find('.kp-card:not(.kp-hide)').length > 0;
                if (has) {
                    this.open = true;
                }
                $(this).toggleClass('kp-hide', !has);
            });

            $none.prop('hidden', found > 0);
        });

        // Enter در کادر جستجو نباید فرم را ذخیره کند
        $form.on('keydown', '[data-kp-search]', function (e) {
            if (e.which === 13) {
                e.preventDefault();
            }
        });

        /* ---------------- منوی دسته‌ای: فقط دسته‌ی آیتم فعال باز است ---------------- */
        var $menu = $('.samyar-side-menu-list');

        function menuLink(name) {
            return $menu.find('a[data-toggle]').filter(function () {
                return $(this).attr('data-toggle') === name;
            }).first();
        }

        function syncCategories(name) {
            var $a = name ? menuLink(name) : $menu.find('a.samyar-active').first();
            if (!$a.length) {
                return;
            }
            if (name) {
                $a.addClass('samyar-active'); // e.g. when the top "Help Section" link was clicked
            }
            var cat = $a.closest('details.kp-cat')[0];
            $menu.find('details.kp-cat').each(function () {
                this.open = (this === cat);
            });
        }

        if ($menu.length) {
            syncCategories();
            // Runs after the old handler of admin-scripts.js (direct handler fires before a delegated one)
            $(document).on('click', '.samyar-settings .samyar-menu-item a[data-toggle]', function () {
                syncCategories($(this).attr('data-toggle'));
            });
        }

        /* ---------------- جستجوی سراسری روی همه‌ی تنظیمات ---------------- */
        var $gsInput = $('#samyar-menu-search-input');
        var $gsList = $menu.find('[data-kp-gsearch-list]');
        var gsIndex = null;
        var GS_MAX = 30;

        function gnorm(s) {
            return norm(s).replace(/\u200c/g, ' ');
        }

        function txt($el) {
            return $.trim($el.text().replace(/\s+/g, ' '));
        }

        function fieldNames($scope) {
            var seen = {}, list = [];
            $scope.find('[name]').each(function () {
                var n = this.getAttribute('name');
                if (n && !seen[n]) {
                    seen[n] = 1;
                    list.push(n);
                }
            });
            return list.join(' ');
        }

        // Sub-tab (ul.kp-tabs + ul.uk-switcher) that holds $el, or null
        function subTabOf($el) {
            var $sw = $el.parents('ul.uk-switcher').first();
            if (!$sw.length) {
                return null;
            }
            var $pane = $el.parentsUntil($sw).last();
            var $tabs = $sw.prevAll('ul.kp-tabs').first();
            var index = $pane.index();
            return {$tabs: $tabs, index: index, label: $tabs.length ? txt($tabs.children('li').eq(index)) : ''};
        }

        function buildIndex() {
            var out = [];

            function add(entry) {
                entry.own = gnorm(entry.own);
                entry.ctx = gnorm(entry.path.join(' '));
                entry.pos = out.length;
                out.push(entry);
            }

            $menu.find('details.kp-cat').each(function () {
                var catTitle = txt($(this).find('.kp-cat-title').first());

                $(this).find('li.samyar-menu-item > a[data-toggle]').each(function () {
                    var link = this;
                    var toggle = $(link).attr('data-toggle');
                    var tabTitle = txt($(link).find('.samyar-menu-title'));
                    var tabDesc = txt($(link).find('.samyar-menu-description'));
                    var $area = $('.samyar-settings-area').filter(function () {
                        return this.classList.contains('samyar-settings-' + toggle);
                    }).first();
                    if (!$area.length) {
                        return;
                    }
                    var $head = $area.find('.samyar-settings-title').first();

                    add({type: 0, link: link, $area: $area, $target: $head.length ? $head : $area, sub: null,
                        title: tabTitle, path: [catTitle], own: tabTitle + ' ' + tabDesc});

                    var base = [catTitle, tabTitle];

                    $area.find('.kp-card').each(function () {
                        var $card = $(this);
                        var title = txt($card.find('.kp-card-title').first());
                        if (!title) {
                            return;
                        }
                        var sub = subTabOf($card);
                        add({type: 1, link: link, $area: $area, $target: $card, sub: sub, title: title,
                            path: base.concat(sub && sub.label ? [sub.label] : []),
                            own: title + ' ' + txt($card.find('.kp-card-desc').first())});
                    });

                    if ($area.find('.kp-row').length) {
                        $area.find('.kp-row').each(function () {
                            var $row = $(this);
                            var $card = $row.closest('.kp-card');
                            var sub = subTabOf($row);
                            var label = txt($row.find('.kp-row-label').first());
                            var names = fieldNames($row);
                            var cardTitle = $card.length ? txt($card.find('.kp-card-title').first()) : '';
                            if (!label && !names) {
                                return;
                            }
                            add({type: 2, link: link, $area: $area, $target: $row, sub: sub, title: label || names,
                                path: base.concat(sub && sub.label ? [sub.label] : [], cardTitle ? [cardTitle] : []),
                                own: label + ' ' + txt($row.find('.kp-row-desc').first()) + ' ' + names});
                        });
                    } else {
                        // Areas without .kp-row (e.g. add-ons from kando_add_settings_content)
                        $area.find('.uk-form-label, th').each(function () {
                            var $label = $(this);
                            var label = txt($label);
                            if (!label) {
                                return;
                            }
                            var $scope = $label.is('th') ? $label.closest('tr') : $label.parent();
                            var sub = subTabOf($label);
                            add({type: 2, link: link, $area: $area, $target: $label.is('th') ? $scope : $label, sub: sub,
                                title: label, path: base.concat(sub && sub.label ? [sub.label] : []),
                                own: label + ' ' + fieldNames($scope)});
                        });
                    }
                });
            });
            return out;
        }

        function searchIndex(q) {
            var words = $.grep(gnorm($.trim(q)).split(/\s+/), Boolean);
            var res = [];
            if (!words.length) {
                return res;
            }
            if (!gsIndex) {
                gsIndex = buildIndex();
            }
            $.each(gsIndex, function (i, e) {
                var hay = e.own + ' ' + e.ctx;
                var hits = 0;
                for (var w = 0; w < words.length; w++) {
                    if (hay.indexOf(words[w]) === -1) {
                        return;
                    }
                    if (e.own.indexOf(words[w]) !== -1) {
                        hits++;
                    }
                }
                res.push({e: e, hits: hits});
            });
            res.sort(function (a, b) {
                return (b.hits - a.hits) || (a.e.type - b.e.type) || (a.e.pos - b.e.pos);
            });
            return res.slice(0, GS_MAX);
        }

        function renderResults(list) {
            $gsList.empty();
            if (!list.length) {
                $('<li class="kp-gs-empty"></li>').text(T.noResult).appendTo($gsList);
                return;
            }
            $.each(list, function (i, r) {
                var $a = $('<a href="#" class="kp-gs-link"></a>').data('kpGs', r.e);
                var $path = $('<span class="kp-gs-path"></span>');
                $('<span class="kp-gs-title"></span>').text(r.e.title).appendTo($a);
                $.each(r.e.path, function (j, part) {
                    if (j) {
                        $('<i class="kp-gs-sep" aria-hidden="true"></i>').text('\u203A').appendTo($path);
                    }
                    $('<span></span>').text(part).appendTo($path);
                });
                $a.append($path);
                $('<li class="kp-gs-item"></li>').append($a).appendTo($gsList);
            });
        }

        function closeSearch(clearInput) {
            if (clearInput) {
                $gsInput.val('');
            }
            $menu.removeClass('kp-gs-active');
            $gsList.empty();
        }

        function showSubTab(sub) {
            var inst = (window.UIkit && typeof UIkit.tab === 'function') ? UIkit.tab(sub.$tabs[0]) : null;
            if (inst && typeof inst.show === 'function') {
                inst.show(sub.index);
            } else {
                sub.$tabs.children('li').eq(sub.index).children('a').trigger('click');
            }
        }

        function reveal(e) {
            var el = e.$target[0];
            if (!el || !$.contains(document.documentElement, el)) {
                return;
            }
            if (!el.offsetParent) {
                // Row hidden by a dependency: highlight its card instead
                el = e.$target.closest('.kp-card')[0];
                if (!el || !el.offsetParent) {
                    return;
                }
            }
            var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            el.scrollIntoView({block: 'center', behavior: calm ? 'auto' : 'smooth'});
            $(el).removeClass('kp-flash');
            void el.offsetWidth; // restart the animation
            $(el).addClass('kp-flash');
            clearTimeout(el.kpFlashTimer);
            el.kpFlashTimer = setTimeout(function () {
                $(el).removeClass('kp-flash');
            }, 2000);
        }

        function openEntry(e) {
            // A running in-tab search could hide the target
            e.$area.find('[data-kp-search]').each(function () {
                if (this.value) {
                    this.value = '';
                    $(this).trigger('input');
                }
            });
            e.link.click(); // runs the old tab/hash logic of admin-scripts.js
            if (e.sub && e.sub.$tabs.length) {
                showSubTab(e.sub);
            }
            e.$target.parents('details.kp-advanced').each(function () {
                this.open = true;
            });
            closeSearch(true);
            setTimeout(function () {
                reveal(e);
            }, 80);
        }

        if ($menu.length && $gsInput.length) {
            $gsInput.on('input', function () {
                var q = $.trim(this.value);
                if (!q) {
                    closeSearch(false);
                    return;
                }
                renderResults(searchIndex(q));
                $menu.addClass('kp-gs-active');
            });

            $gsInput.on('keydown', function (e) {
                if (e.which === 27) {
                    e.preventDefault();
                    closeSearch(true);
                } else if (e.which === 13) {
                    e.preventDefault(); // never submit/save the form
                    $gsList.find('.kp-gs-link').first().trigger('click');
                }
            });

            $gsList.on('click', '.kp-gs-link', function (e) {
                e.preventDefault();
                var entry = $(this).data('kpGs');
                if (entry) {
                    openEntry(entry);
                }
            });
        }

        /* ---------------- نشانگر تغییر ذخیره‌نشده ---------------- */
        var dirty = false;
        var $status = $form.find('[data-kp-status]');
        var clearTimer = null;

        function setDirty() {
            if (dirty) {
                return;
            }
            dirty = true;
            clearTimeout(clearTimer);
            $status.removeClass('is-saved').addClass('is-dirty').text(T.dirty);
        }

        $form.on('change input', 'input[name], select[name], textarea[name]', setDirty);
        $form.on('click', '.samyar-remove, .iris-picker, .wp-picker-clear', setDirty);

        // Clear button of uploaders inside repeaters (array-style field names)
        $form.on('click', '.kp-upload-clear', function (e) {
            e.preventDefault();
            var $wrap = $(this).closest('.samyar-upload-file-wrapper');
            $wrap.find('input').val('');
            $wrap.find('.samyar-url').attr('href', '');
            setDirty();
        });

        $(document).ajaxSuccess(function (e, xhr, settings, data) {
            if (settings && typeof settings.data === 'string'
                && settings.data.indexOf('action=samyar_update_settings') !== -1
                && data && data.success === true) {
                dirty = false;
                $status.removeClass('is-dirty').addClass('is-saved').text(T.saved);
                clearTimeout(clearTimer);
                clearTimer = setTimeout(function () {
                    $status.removeClass('is-saved').text('');
                }, 4000);
            }
        });

        window.addEventListener('beforeunload', function (e) {
            if (!dirty) {
                return;
            }
            e.preventDefault();
            e.returnValue = '';
        });
    });
})(jQuery);
