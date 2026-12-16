(function ($) {
    'use strict';

    var D = window.kandoMobileMenu;
    if (!D) { return; }

    var T = D.i18n;
    var items = (D.state.items || []).map(function (it) { return $.extend({}, it); });
    var target = null;
    var $list = $('#kpma-list');

    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function notify(msg, status) {
        if (window.UIkit) { UIkit.notification({ message: esc(msg), status: status || 'primary', pos: 'bottom-center' }); }
        else { window.alert(msg); }
    }

    function iconHtml(it) {
        if (it.svg) { return it.svg; }
        if (it.lucide && D.icons[it.lucide]) { return D.icons[it.lucide]; }
        if (it.type === 'panel') {
            if (it.default_svg) { return it.default_svg; }
            if (it.fa) { return '<i class="' + esc(it.fa) + '"></i>'; }
        }
        return D.icons.link || '';
    }

    function cleanSvg(str) {
        str = $.trim(str || '');
        if (!str) { return ''; }
        var doc = new DOMParser().parseFromString(str, 'image/svg+xml');
        var svg = doc.documentElement;
        if (!svg || svg.nodeName.toLowerCase() !== 'svg' || doc.getElementsByTagName('parsererror').length) { return ''; }
        $(svg).find('script,foreignObject,style').remove();
        svg.querySelectorAll('*').forEach(function (el) {
            [].slice.call(el.attributes).forEach(function (a) {
                if (/^on/i.test(a.name)) { el.removeAttribute(a.name); }
            });
        });
        svg.setAttribute('width', '20');
        svg.setAttribute('height', '20');
        return new XMLSerializer().serializeToString(svg);
    }

    var SVG_DRAG = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>';
    var SVG_TRASH = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>';
    var SVG_UP = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>';
    var SVG_DOWN = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';

    function chk(f, label, it) {
        return '<label class="kpma-chk"><span class="kpma-switch"><input type="checkbox" class="kpma-switch-input" data-f="' + f + '"' + (it[f] ? ' checked' : '') + '><span class="kpma-switch-ui"></span></span><span>' + esc(label) + '</span></label>';
    }

    function rowHtml(it, i) {
        var panel = it.type === 'panel';
        var h = '<li class="kpma-row' + (it.enable ? '' : ' is-off') + (it.missing ? ' is-missing' : '') + '" data-i="' + i + '">';
        h += '<span class="kpma-handle">' + SVG_DRAG + '</span>';
        h += '<span class="kpma-mv"><button type="button" class="kpma-up" title="' + esc(T.move_up) + '">' + SVG_UP + '</button><button type="button" class="kpma-down" title="' + esc(T.move_down) + '">' + SVG_DOWN + '</button></span>';
        h += '<button type="button" class="kpma-icon" title="' + esc(T.choose_icon) + '">' + iconHtml(it) + '</button>';
        h += '<input type="text" class="uk-input kpma-title" data-f="title" maxlength="40" value="' + esc(it.title) + '" placeholder="' + esc(panel ? it.default_title : T.title) + '">';
        if (panel) {
            h += '<span class="kpma-url uk-text-small uk-text-danger">' + (it.missing ? esc(T.missing) : '') + '</span>';
        } else {
            h += '<input type="url" dir="ltr" class="uk-input kpma-url" data-f="url" value="' + esc(it.url) + '" placeholder="https://">';
        }
        h += chk('enable', T.enable, it) + chk('new_tab', T.new_tab, it) + chk('admin_only', T.admin_only, it);
        h += '<button type="button" class="kpma-del" title="' + esc(T.remove) + '">' + SVG_TRASH + '</button>';
        return h + '</li>';
    }
    var moreOpen = false;
    function drawPreview() {
        var vis = items.filter(function (it) { return it.enable && !it.missing; });
        var max = Math.max(3, Math.min(5, parseInt(D.slots, 10) || 5));
        var main = vis, more = [];
        if (vis.length > max) {
            main = vis.slice(0, max - 1);
            more = vis.slice(max - 1);
        }
        function pi(it) {
            var label = it.title || it.default_title || '';
            return '<div class="kpma-pi' + (it.admin_only ? ' is-admin' : '') + '">' + iconHtml(it) + '<span>' + esc(label) + '</span></div>';
        }
        var h = main.map(pi).join('');
        if (more.length) {
            h += '<div class="kpma-pi kpma-pi-more' + (moreOpen ? ' is-open' : '') + '"><svg viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg><span>' + esc(T.more) + '</span></div>';
        }
        $('#kpma-preview').html(h);
        if (!more.length) { moreOpen = false; }
        $('#kpma-more-panel').html(more.map(pi).join('')).toggleClass('is-open', moreOpen);
        $('#kpma-more-note').text(more.length ? T.in_more + ': ' + more.map(function (it) { return it.title || it.default_title; }).join('، ') : '');
    }

    function fillChoices() {
        var used = {};
        items.forEach(function (it) { if (it.type === 'panel') { used[it.key] = 1; } });
        var h = '';
        D.state.choices.forEach(function (c) {
            if (!used[c.key]) { h += '<option value="' + esc(c.key) + '">' + esc(c.name) + '</option>'; }
        });
        $('#kpma-choice').html(h || '<option value="">' + esc(T.none_left) + '</option>');
        $('#kpma-add-panel').prop('disabled', !h);
    }

    function render() {
        var h = items.map(rowHtml).join('');
        $list.html(h || '<li class="uk-text-muted">' + esc(T.empty) + '</li>');
        fillChoices();
        drawPreview();
    }

    function blank(type) {
        return { type: type, key: '', title: '', url: '', lucide: '', svg: '', enable: 1, new_tab: 0, admin_only: 0, default_title: '', fa: '', default_svg: '', missing: 0 };
    }

    function canAdd() {
        if (items.length >= D.max) { notify(T.max, 'warning'); return false; }
        return true;
    }

    if ($.fn.sortable) {
        $list.sortable({
            handle: '.kpma-handle',
            items: '> .kpma-row',
            axis: 'y',
            tolerance: 'pointer',
            placeholder: 'kpma-placeholder',
            forcePlaceholderSize: true,
            update: function () {
                var order = $list.children('.kpma-row').map(function () { return parseInt($(this).attr('data-i'), 10); }).get();
                items = order.map(function (i) { return items[i]; });
                setTimeout(render, 0);
            }
        });
    }

    $list.on('click', '.kpma-up, .kpma-down', function () {
        var i = $(this).closest('.kpma-row').index();
        var j = $(this).hasClass('kpma-up') ? i - 1 : i + 1;
        if (i < 0 || j < 0 || j >= items.length) { return; }
        var t = items[i]; items[i] = items[j]; items[j] = t;
        render();
    });

    $list.on('input change', '[data-f]', function () {
        var $el = $(this), $row = $el.closest('.kpma-row'), i = $row.data('i'), f = $el.data('f');
        items[i][f] = $el.is(':checkbox') ? ($el.is(':checked') ? 1 : 0) : $el.val();
        if (f === 'enable') { $row.toggleClass('is-off', !items[i].enable); fillChoices(); }
        drawPreview();
    });

    $list.on('click', '.kpma-del', function (e) {
        e.preventDefault();
        var i = $(this).closest('.kpma-row').index();
        if (i < 0) { return; }
        items.splice(i, 1);
        render();
    });

    $list.on('click', '.kpma-icon', function () {
        target = $(this).closest('.kpma-row').data('i');
        $('#kpma-svg').val(items[target].svg || '');
        $('#kpma-search').val('').trigger('input');
        UIkit.modal('#kpma-modal').show();
    });

    $('#kpma-add-panel').on('click', function () {
        var key = $('#kpma-choice').val();
        if (!key || !canAdd()) { return; }
        var c = D.state.choices.filter(function (x) { return x.key === key; })[0];
        if (!c) { return; }
        var it = blank('panel');
        it.key = c.key; it.default_title = c.name; it.fa = c.fa; it.default_svg = c.default_svg;
        items.push(it);
        render();
    });

    $('#kpma-add-custom').on('click', function () {
        if (!canAdd()) { return; }
        var it = blank('custom');
        it.lucide = 'link';
        items.push(it);
        render();
    });
    $('#kpma-preview').on('click', '.kpma-pi-more', function () {
        moreOpen = !moreOpen;
        drawPreview();
    });
    // ----- icon modal -----
    var grid = '';
    $.each(D.icons, function (name, svg) {
        grid += '<button type="button" class="kpma-ic" data-n="' + esc(name) + '" title="' + esc(name) + '">' + svg + '</button>';
    });
    $('#kpma-grid').html(grid);

    $('#kpma-search').on('input', function () {
        var q = $.trim($(this).val()).toLowerCase();
        $('#kpma-grid .kpma-ic').each(function () {
            $(this).toggle(q === '' || String($(this).data('n')).indexOf(q) !== -1);
        });
    });

    $('#kpma-grid').on('click', '.kpma-ic', function () {
        if (target === null) { return; }
        items[target].lucide = $(this).data('n');
        items[target].svg = '';
        UIkit.modal('#kpma-modal').hide();
        render();
    });

    $('#kpma-icon-default').on('click', function () {
        if (target === null) { return; }
        items[target].lucide = items[target].type === 'custom' ? 'link' : '';
        items[target].svg = '';
        UIkit.modal('#kpma-modal').hide();
        render();
    });

    $('#kpma-svg-apply').on('click', function () {
        if (target === null) { return; }
        var svg = cleanSvg($('#kpma-svg').val());
        if (!svg) { notify(T.bad_svg, 'danger'); return; }
        items[target].svg = svg;
        items[target].lucide = '';
        UIkit.modal('#kpma-modal').hide();
        render();
    });

    // ----- save / reset -----
    function post(action, data, done, $btn) {
        var $all = $('#kpma-save, #kpma-reset');
        var old = '';
        if ($btn) {
            old = $btn.html();
            $all.prop('disabled', true);
            $btn.html('<span class="kpma-spin"></span>' + esc(T.saving));
        }
        $.post(D.ajax_url, $.extend({ action: action, nonce: D.nonce }, data))
            .done(function (r) {
                notify((r && r.data && r.data.message) || '', r && r.success ? 'success' : 'danger');
                if (r && r.success && done) { done(); }
            })
            .fail(function (x) {
                var m = x.responseJSON && x.responseJSON.data && x.responseJSON.data.message;
                notify(m || T.failed, 'danger');
            })
            .always(function () {
                if ($btn) { $btn.html(old); $all.prop('disabled', false); }
            });
    }

    $('#kpma-save').on('click', function () {
        for (var n = 0; n < items.length; n++) {
            if (items[n].type === 'custom' && (!$.trim(items[n].title) || !$.trim(items[n].url))) {
                notify(T.need_fields, 'danger');
                return;
            }
        }
        var payload = items.map(function (it) {
            return { type: it.type, key: it.key, title: it.title, url: it.url, lucide: it.lucide, svg: it.svg, enable: it.enable, new_tab: it.new_tab, admin_only: it.admin_only };
        });
        post('kando_mobile_menu_save', { items: JSON.stringify(payload) }, null, $(this));
    });

    $('#kpma-reset').on('click', function () {
        if (!window.confirm(T.confirm_reset)) { return; }
        post('kando_mobile_menu_reset', {}, function () { window.location.reload(); }, $(this));
    });

    render();
})(jQuery);