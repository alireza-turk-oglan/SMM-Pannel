/* Kando mobile menu — جابه‌جایی حباب آیتم فعال + باز/بسته شدن پنل «بیشتر» */
(function () {
    'use strict';

    var nav = document.getElementById('kpm-nav');
    if (!nav) return;

    var bar = document.getElementById('kpm-bar');
    var ind = document.getElementById('kpm-ind');
    var more = document.getElementById('kpm-more');
    var sheet = document.getElementById('kpm-sheet');
    var scrim = document.getElementById('kpm-scrim');

    // آیتم‌های داخل نوار (شامل دکمه «بیشتر») به ترتیب DOM
    var slots = Array.prototype.slice.call(bar.querySelectorAll('.kpm-item'));

    function placeIndicator() {
        if (!ind) return;
        var active = bar.querySelector('.kpm-item.is-active');
        var idx = active ? slots.indexOf(active) : -1;
        if (idx < 0) {
            ind.classList.remove('has-active');
            return;
        }
        var w = (bar.clientWidth - 12) / slots.length;
        ind.style.insetInlineStart = (6 + idx * w) + 'px';
        ind.classList.add('has-active');
    }

    // بار اول بدون انیمیشن جایگذاری شود
    placeIndicator();
    requestAnimationFrame(function () {
        nav.classList.add('kpm-ready');
    });
    window.addEventListener('resize', placeIndicator);

    function setOpen(state) {
        if (!more) return;
        nav.classList.toggle('is-open', state);
        if (scrim) scrim.classList.toggle('is-show', state);
        more.setAttribute('aria-expanded', state ? 'true' : 'false');
    }

    if (more) {
        more.addEventListener('click', function (e) {
            e.preventDefault();
            setOpen(!nav.classList.contains('is-open'));
        });
        if (scrim) scrim.addEventListener('click', function () {
            setOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setOpen(false);
        });
        // با لمس هر آیتم داخل پنل، پنل بسته شود (صفحه در حال رفتن به لینک است)
        if (sheet) sheet.addEventListener('click', function (e) {
            if (e.target.closest('a')) setOpen(false);
        });
    }
})();
