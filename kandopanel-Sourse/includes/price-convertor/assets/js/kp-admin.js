/* KandoPanel price settings (admin) — tabs, validation, live preview, save. Vanilla JS.
   All user-facing texts come from price_convertor_params.texts (translated in PHP). */
(function () {
    'use strict';

    var P = window.price_convertor_params || {};
    var T = P.texts || {};
    var root = document.getElementById('kp-root');
    if (!root) { return; }
    var form = root.querySelector('#kando_price_settings_form');
    var tabs = [].slice.call(root.querySelectorAll('[data-kp-tab]'));
    var panels = [].slice.call(root.querySelectorAll('[data-kp-panel]'));
    var saveBtn = root.querySelector('#kp-save');
    var barMsg = root.querySelector('.kp-bar-msg');
    var sample = root.querySelector('#kp-sample');
    var busy = false, dirty = false, toastTimer;

    function t(key, fallback) { return T[key] || fallback || ''; }

    function field(name) { return form.querySelector('[name="' + name + '"]'); }
    function val(name) { var el = field(name); return el ? String(el.value).trim() : ''; }
    function num(name) { var v = parseFloat(val(name)); return isNaN(v) ? 0 : v; }

    /* ---------- tabs ---------- */
    function showTab(id) {
        var found = false;
        tabs.forEach(function (tab) {
            var on = tab.getAttribute('data-kp-tab') === id;
            found = found || on;
            tab.classList.toggle('is-active', on);
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        if (!found) { return showTab('currency'); }
        panels.forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-kp-panel') === id); });
        var box = tabs[0] && tabs[0].parentNode;
        var activeTab = box && box.querySelector('.kp-tab.is-active');
        if (box && activeTab && box.scrollWidth > box.clientWidth) {
            activeTab.scrollIntoView({inline: 'center', block: 'nearest', behavior: 'smooth'});
        }
        if (window.history && history.replaceState) { history.replaceState(null, '', '#' + id); }
    }
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () { showTab(tab.getAttribute('data-kp-tab')); });
    });

    /* ---------- validation (same rules as the old wizard) ---------- */
    var RULES = [
        {fields: ['public-profit-fix', 'public-profit-percent'], msg: 'pair', test: function () { return val('public-profit-fix') !== '' || val('public-profit-percent') !== ''; }},
        {fields: ['gold_discount'], msg: 'gold', test: function () { return val('gold_discount') !== ''; }},
        {fields: ['silver_discount'], msg: 'silver', test: function () { return val('silver_discount') !== ''; }},
        {fields: ['bronze_discount'], msg: 'bronze', test: function () { return val('bronze_discount') !== ''; }}
    ];

    function clearErrors() {
        form.querySelectorAll('.kp-error').forEach(function (n) { n.remove(); });
        form.querySelectorAll('.is-invalid').forEach(function (n) { n.classList.remove('is-invalid'); });
    }

    function validate(focusFirst) {
        clearErrors();
        var firstBad = null, shown = {};
        RULES.forEach(function (rule) {
            if (rule.test()) { return; }
            var text = t(rule.msg);
            rule.fields.forEach(function (name) {
                var el = field(name);
                if (!el) { return; }
                el.classList.add('is-invalid');
                firstBad = firstBad || el;
                if (shown[rule.msg]) { return; }
                shown[rule.msg] = true;
                var holder = el.closest('.kp-field') || el.parentNode;
                var e = document.createElement('div');
                e.className = 'kp-error';
                e.textContent = text;
                holder.appendChild(e);
            });
        });
        if (firstBad && focusFirst) {
            var panel = firstBad.closest('[data-kp-panel]');
            if (panel) { showTab(panel.getAttribute('data-kp-panel')); }
            firstBad.focus({preventScroll: true});
            firstBad.scrollIntoView({block: 'center', behavior: 'smooth'});
        }
        return !firstBad;
    }

    /* ---------- live preview (mirrors priceController + kando_round_price) ---------- */
    function roundPrice(n, cur) {
        var cb = form.querySelector('input[type="checkbox"][name="round-price"]');
        var stepEl = form.querySelector('input[name="round-price-number"]:checked');
        if (cur !== 'IRT' || !cb || !cb.checked) { return n; }
        n = Math.floor(n);
        var step = stepEl ? parseInt(stepEl.value, 10) : 10;
        return Math.ceil(n / step) * step;
    }
    function fmt(n, cur) {
        var locale = P.locale || undefined;
        try {
            if (cur === 'IRT') { return Math.floor(n).toLocaleString(locale); }
            return Number(n.toFixed(4)).toLocaleString(locale, {maximumFractionDigits: 4});
        } catch (e) {
            return String(cur === 'IRT' ? Math.floor(n) : Number(n.toFixed(4)));
        }
    }
    function renderPreview() {
        if (!sample) { return; }
        var cur = root.getAttribute('data-cur');
        var base = parseFloat(sample.value) || 0;
        var final = base * (1 + num('public-profit-percent') / 100) + num('public-profit-fix');
        var out = {public: final};
        ['gold', 'silver', 'bronze'].forEach(function (k) {
            out[k] = final * (1 - num(k + '_discount') / 100);
        });
        Object.keys(out).forEach(function (k) {
            var el = root.querySelector('[data-prev="' + k + '"]');
            if (!el) { return; }
            el.textContent = fmt(roundPrice(out[k], cur), cur);
            if (k !== 'public') { el.parentNode.classList.toggle('is-off', root.getAttribute('data-representation') !== '1'); }
        });
    }

    function syncRoundOptions() {
        var cb = form.querySelector('input[type="checkbox"][name="round-price"]');
        var box = root.querySelector('#kp-round-options');
        if (box && cb) { box.classList.toggle('is-open', cb.checked); }
    }

    /* ---------- dirty state ---------- */
    function setDirty(on) {
        dirty = on;
        barMsg.textContent = on ? t('dirty') : '';
        barMsg.className = 'kp-bar-msg' + (on ? ' is-dirty' : '');
    }
    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });

    form.addEventListener('input', function (e) {
        if (e.target === sample) { renderPreview(); return; }
        setDirty(true);
        if (form.querySelector('.kp-error')) { validate(false); }
        renderPreview();
    });
    form.addEventListener('change', function (e) {
        if (e.target.name === 'site_currency') { root.setAttribute('data-cur', e.target.value); }
        if (e.target.name === 'round-price') { syncRoundOptions(); }
        renderPreview();
    });

    /* ---------- provider search ---------- */
    var search = root.querySelector('#kp-provider-search');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            root.querySelectorAll('.kp-prow').forEach(function (r) {
                r.classList.toggle('is-hidden', q !== '' && (r.getAttribute('data-name') || '').indexOf(q) === -1);
            });
        });
    }

    /* ---------- toast + save ---------- */
    function toast(text, isError) {
        var old = document.querySelector('.kp-toast');
        if (old) { old.remove(); }
        var el = document.createElement('div');
        el.className = 'kp-toast' + (isError ? ' error' : '');
        el.setAttribute('role', 'alert');
        el.textContent = text;
        document.body.appendChild(el);
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.remove(); }, 4000);
    }
    function setBusy(on) {
        busy = on;
        saveBtn.disabled = on;
        saveBtn.classList.toggle('is-busy', on);
    }
    function save() {
        if (busy) { return; }
        if (!validate(true)) { toast(t('fix'), true); return; }
        setBusy(true);
        var body = new URLSearchParams();
        body.set('data', new URLSearchParams(new FormData(form)).toString());
        body.set('action', 'price_convertor_save_settings');
        body.set('wpnonce', P.wpnonce || '');
        fetch(P.ajaxurl, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'}, body: body.toString()})
            .then(function (r) { return r.json(); })
            .then(function (res) {
                setBusy(false);
                if (res && res.success) {
                    setDirty(false);
                    barMsg.textContent = t('saved');
                    barMsg.className = 'kp-bar-msg is-ok';
                    toast(typeof res.data === 'string' ? res.data : t('saved'), false);
                } else {
                    toast(typeof (res && res.data) === 'string' ? res.data : t('something_went_wrong', 'Error'), true);
                }
            })
            .catch(function () {
                setBusy(false);
                toast(t('something_went_wrong', 'Error'), true);
            });
    }
    saveBtn.addEventListener('click', save);
    form.addEventListener('submit', function (e) { e.preventDefault(); save(); });

    /* ---------- init ---------- */
    syncRoundOptions();
    renderPreview();
    showTab((location.hash || '').replace('#', '') || 'currency');
})();