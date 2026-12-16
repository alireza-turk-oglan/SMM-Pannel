<?php
$enable_show_chart_user = (bool) kando_get_option( 'enable-show-chart-user', 1 );
if ( $enable_show_chart_user ):
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-12">
            <div class="dashboard-posts-box dashboard-tickets-box">
                <div class="dashboard-posts-title-holder">
                    <i class="elegant-icon icon_piechart"></i>
                    <h5 class="dashboard-posts-title"><?php _e( "Chart", SAMYAR_TEXT_DOMAIN ); ?></h5>
                </div>
                <div class="dashboard-posts-list">
                    <div class="kando-chart-toolbar">
                        <div class="kando-chart-ranges" id="kando-chart-ranges"></div>
                    </div>
                    <div class="kando-chart-summary" id="kando-chart-summary"></div>
                    <div class="kando-chart-wrap">
                        <div class="kando-chart-main chart-box">
                            <div id="chart"></div>
                        </div>
                        <div class="kando-chart-side">
                            <div class="kando-chart-side-title" id="kando-status-title"></div>
                            <div id="chart-status"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        jQuery(document).ready(function ($) {
            const isFa = kando_data.language === 'fa_IR';
            const isRtl = ['fa', 'ar', 'he', 'ur', 'ps', 'sd', 'ku', 'dv'].indexOf(String(kando_data.language).slice(0, 2)) !== -1;
            $('.kando-chart-wrap').toggleClass('kando-rtl', isRtl);
            const font = isFa ? 'IRANSans, Arial, sans-serif' : 'Arial, sans-serif';
            const L = kando_data.langs;
            const T = {
                m6: L.chart_range_6, m12: L.chart_range_12, year: L.chart_range_year,
                total: L.chart_total, orders: L.chart_orders, avg: L.chart_avg,
                prev: L.chart_prev, vs: L.chart_vs, status: L.chart_status,
                noData: L.chart_no_data, all: L.chart_all,
                thousand: L.chart_thousand, million: L.chart_million, billion: L.chart_billion
            };

            const statusColors = {
                completed: '#8ED557', pending: '#F5B544', awaiting: '#F5B544', processing: '#89B0FA',
                inprogress: '#89B0FA', active: '#6C8EF5', partial: '#A78BFA', canceled: '#9AA3B2',
                refunded: '#9AA3B2', error: '#EF6B6B', fail: '#EF6B6B', awaiting_cancel: '#F59E0B',
                awaiting_action: '#F59E0B'
            };

            let currentRange = '12';
            let lastData = null;
            let mainChart = null;
            let statusChart = null;
            let xhr = null;
            let cur = {symbol: '', decimal_sep: '.', thousand_sep: ',', decimal_place: 0, currency_pos: 'left'};

            const isDark = () => document.documentElement.getAttribute('data-kmp-theme') === 'dark' || $('body').hasClass('dark-theme');
            const isMobile = () => ($('.kando-chart-main').width() || window.innerWidth) < 560;
            const digits = s => {
                const latin = String(s)
                    .replace(/[۰-۹]/g, d => d.charCodeAt(0) - 1776)
                    .replace(/[٠-٩]/g, d => d.charCodeAt(0) - 1632);
                return isFa ? latin.replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]) : latin;
            };

            // در موبایل سال از برچسب ماه حذف می‌شود (در tooltip کامل می‌ماند)
            const shortLabel = v => {
                const parts = String(v).trim().split(/\s+/);
                if (parts.length > 1) { parts.pop(); }
                const m = parts.join(' ');
                return isFa ? m : m.slice(0, 3);
            };

            const num = (v, places) => {
                const parts = Math.abs(v).toFixed(places).split('.');
                const int = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, cur.thousand_sep);
                return (v < 0 ? '-' : '') + int + (parts[1] ? cur.decimal_sep + parts[1] : '');
            };

            const money = v => {
                const n = digits(num(v, cur.decimal_place));
                const s = cur.symbol || '';
                switch (cur.currency_pos) {
                    case 'right': return n + s;
                    case 'left_space': return s + ' ' + n;
                    case 'right_space': return n + ' ' + s;
                    default: return s + n;
                }
            };

            const compact = v => {
                const a = Math.abs(v);
                let s;
                const withUnit = (n, suffix) => n.toFixed(1).replace(/\.0$/, '') + (suffix.length > 2 ? ' ' : '') + suffix;
                if (a >= 1e9) s = withUnit(v / 1e9, T.billion);
                else if (a >= 1e6) s = withUnit(v / 1e6, T.million);
                else if (a >= 1e3) s = withUnit(v / 1e3, T.thousand);
                else s = cur.decimal_place > 0 ? String(parseFloat(v.toFixed(2))) : String(Math.round(v));
                return digits(s);
            };

            const badge = p => {
                if (p === null || p === undefined) return '<span class="kando-badge neutral">—</span>';
                const up = p >= 0;
                return '<span class="kando-badge ' + (up ? 'up' : 'down') + '">' + (up ? '▲ ' : '▼ ') + digits(Math.abs(p)) + '%</span>';
            };

            // ApexCharts میله‌ها را روی خط‌ها می‌کشد؛ اینجا گروه خط‌ها به بالا منتقل می‌شود
            function bringLinesToFront() {
                const inner = document.querySelector('#chart .apexcharts-inner');
                if (!inner) { return; }
                ['.apexcharts-area-series', '.apexcharts-line-series'].forEach(function (sel) {
                    const g = inner.querySelector(':scope > ' + sel);
                    if (g) { inner.appendChild(g); }
                });
                inner.querySelectorAll(':scope > .apexcharts-series-markers-wrap').forEach(function (g) {
                    inner.appendChild(g);
                });
            }

            function renderRanges() {
                const ranges = [['6', T.m6], ['12', T.m12], ['year', T.year]];
                $('#kando-chart-ranges').html(ranges.map(r =>
                    '<button type="button" class="kando-range-btn' + (r[0] === currentRange ? ' active' : '') + '" data-range="' + r[0] + '">' + r[1] + '</button>'
                ).join(''));
            }

            function renderSummary(s) {
                const cards = [
                    [T.total, money(s.total_amount), s.change_amount],
                    [T.orders, digits(num(s.total_count, 0)), s.change_count],
                    [T.avg, money(s.avg_amount), s.change_avg]
                ];
                $('#kando-chart-summary').html(cards.map(c =>
                    '<div class="kando-chart-card">' +
                    '<div class="kando-chart-card-title">' + c[0] + '</div>' +
                    '<div class="kando-chart-card-value">' + c[1] + '</div>' +
                    '<div>' + badge(c[2]) + '<span class="kando-chart-card-sub">' + T.vs + '</span></div>' +
                    '</div>'
                ).join(''));
            }

            function renderMain(d) {
                if (mainChart) { mainChart.destroy(); mainChart = null; }
                $('#chart').empty();

                const dark = isDark();
                const mobile = isMobile();
                const textColor = dark ? '#aab1bd' : '#6b7280';
                const labels = d.labels.map(digits);
                const prevLabels = d.prev_labels.map(digits);
                const nameCount = kando_data.langs.number_purchases;
                const nameAmount = kando_data.langs.purchase_amount;
                const axisTitleStyle = {color: textColor, fontFamily: font, fontWeight: 400, fontSize: '12px'};

                const options = {
                    chart: {
                        type: 'line',
                        height: mobile ? 300 : 360,
                        width: '100%',
                        background: 'transparent',
                        fontFamily: font,
                        zoom: {enabled: false},
                        toolbar: {
                            show: true,
                            tools: {download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false}
                        },
                        animations: {enabled: true, easing: 'easeinout', speed: 600},
                        events: {mounted: bringLinesToFront, updated: bringLinesToFront}
                    },
                    theme: {mode: dark ? 'dark' : 'light'},
                    series: [
                        {name: nameCount, type: 'column', data: d.counts},
                        {name: nameAmount, type: 'area', data: d.amounts},
                        {name: T.prev, type: 'line', data: d.prev_amounts}
                    ],
                    colors: ['#8ED557', '#89B0FA', '#F5B544'],
                    stroke: {curve: 'smooth', width: [0, 3, 2], dashArray: [0, 0, 5]},
                    fill: {
                        type: ['solid', 'gradient', 'solid'],
                        opacity: [0.9, 1, 1],
                        gradient: {shadeIntensity: 1, opacityFrom: 0.2, opacityTo: 0.02, stops: [0, 95, 100]}
                    },
                    plotOptions: {bar: {columnWidth: mobile ? '60%' : '38%', borderRadius: 6}},
                    markers: {size: [0, 4, 3], strokeWidth: 2, hover: {size: 6}},
                    dataLabels: {enabled: false},
                    xaxis: {
                        categories: labels,
                        tickAmount: mobile ? Math.min(labels.length, 6) : undefined,
                        labels: {
                            rotate: 0,
                            hideOverlappingLabels: true,
                            trim: true,
                            formatter: v => mobile ? shortLabel(v) : v,
                            style: {colors: textColor, fontSize: mobile ? '10px' : '11px', fontFamily: font, fontWeight: 400}
                        },
                        axisBorder: {show: false},
                        axisTicks: {show: false},
                        tooltip: {enabled: false}
                    },
                    yaxis: [
                        {
                            min: 0,
                            forceNiceScale: true,
                            decimalsInFloat: 0,
                            title: {text: mobile ? undefined : nameCount, style: axisTitleStyle},
                            labels: {style: {colors: textColor, fontFamily: font}, formatter: v => digits(Math.round(v))}
                        },
                        {
                            opposite: true,
                            show: !mobile,
                            min: 0,
                            title: {text: mobile ? undefined : nameAmount + (cur.symbol ? ' (' + cur.symbol + ')' : ''), style: axisTitleStyle},
                            labels: {style: {colors: textColor, fontFamily: font}, formatter: compact}
                        },
                        {opposite: true, show: false, min: 0, seriesName: nameAmount}
                    ],
                    legend: {show: true, position: 'top', horizontalAlign: 'center', fontFamily: font, labels: {colors: textColor}},
                    grid: {
                        show: true,
                        borderColor: dark ? '#3a3f4b' : '#eceef2',
                        strokeDashArray: 4,
                        xaxis: {lines: {show: false}},
                        padding: {left: mobile ? 0 : 10, right: mobile ? 0 : 10}
                    },
                    tooltip: {
                        enabled: true,
                        shared: true,
                        intersect: false,
                        theme: dark ? 'dark' : 'light',
                        style: {fontSize: '13px', fontFamily: font},
                        x: {formatter: (val, opts) => (opts && labels[opts.dataPointIndex]) || val},
                        y: [
                            {formatter: v => digits(num(v, 0))},
                            {formatter: v => money(v)},
                            {
                                formatter: v => money(v),
                                title: {
                                    formatter: (name, opts) => {
                                        const i = opts && opts.dataPointIndex;
                                        return (i !== undefined && i !== null && prevLabels[i]) ? name + ' (' + prevLabels[i] + ')' : name;
                                    }
                                }
                            }
                        ]
                    },
                    noData: {text: T.noData}
                };

                mainChart = new ApexCharts(document.querySelector('#chart'), options);
                mainChart.render();
            }

            function renderStatus(list) {
                if (statusChart) { statusChart.destroy(); statusChart = null; }
                $('#kando-status-title').text(T.status);
                const $el = $('#chart-status').empty();

                if (!list || !list.length) {
                    $el.html('<div class="kando-chart-empty">' + T.noData + '</div>');
                    return;
                }

                const dark = isDark();
                const textColor = dark ? '#aab1bd' : '#6b7280';

                statusChart = new ApexCharts(document.querySelector('#chart-status'), {
                    chart: {type: 'donut', height: 300, background: 'transparent', fontFamily: font},
                    theme: {mode: dark ? 'dark' : 'light'},
                    series: list.map(i => i.count),
                    labels: list.map(i => L['chart_st_' + i.status] || i.label),
                    colors: list.map(i => statusColors[i.status] || '#9AA3B2'),
                    stroke: {width: 0},
                    dataLabels: {enabled: true, formatter: v => digits(Math.round(v)) + '%'},
                    legend: {position: 'bottom', fontFamily: font, labels: {colors: textColor}},
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '68%',
                                labels: {
                                    show: true,
                                    value: {formatter: v => digits(v), color: textColor},
                                    total: {
                                        show: true,
                                        label: T.all,
                                        color: textColor,
                                        formatter: w => digits(w.globals.seriesTotals.reduce((a, b) => a + b, 0))
                                    }
                                }
                            }
                        }
                    },
                    tooltip: {y: {formatter: v => digits(v)}}
                });
                statusChart.render();
            }

            function renderAll(d) {
                cur = $.extend(cur, d.currency || {});
                renderSummary(d.summary);
                renderMain(d);
                renderStatus(d.statuses);
            }

            function showError() {
                if (mainChart) { mainChart.destroy(); mainChart = null; }
                if (statusChart) { statusChart.destroy(); statusChart = null; }
                $('#chart').html("<div class='alert alert-warning'>" + kando_data.langs.An_error_occurred + "</div>");
            }

            function load(range) {
                if (xhr) { xhr.abort(); }
                xhr = $.ajax({
                    url: kando_data.ajaxurl,
                    type: 'GET',
                    dataType: 'json',
                    data: {action: 'get_user_orders_chart_data', nonce: kando_data.nonce, range: range},
                    beforeSend: function () {
                        $('.chart-box .is-loading').remove();
                        $('.chart-box').append("<span class='is-loading'><div class='samyar-form-loading' style='display: block;'></div></span>");
                    },
                    success: function (response) {
                        if (response.status) {
                            lastData = response.data;
                            renderAll(lastData);
                        } else {
                            showError();
                        }
                    },
                    error: function (x, status) {
                        if (status !== 'abort') { showError(); }
                    },
                    complete: function () {
                        $('.chart-box .is-loading').remove();
                    }
                });
            }

            $(document).on('click', '.kando-range-btn', function () {
                const r = String($(this).data('range'));
                if (r === currentRange) { return; }
                currentRange = r;
                renderRanges();
                load(currentRange);
            });

            // تغییر حالت تاریک/روشن بدون رفرش
            let lastDark = isDark();
            const themeObserver = new MutationObserver(function () {
                const d = isDark();
                if (d !== lastDark) {
                    lastDark = d;
                    if (lastData) { renderAll(lastData); }
                }
            });
            themeObserver.observe(document.body, {attributes: true, attributeFilter: ['class']});
            themeObserver.observe(document.documentElement, {attributes: true, attributeFilter: ['data-kmp-theme']});

            // رسم مجدد فقط وقتی از حالت موبایل به دسکتاپ (یا برعکس) رفتیم
            let lastMobile = isMobile();
            let resizeTimer;
            $(window).on('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function () {
                    const m = isMobile();
                    if (m !== lastMobile) {
                        lastMobile = m;
                        if (lastData) { renderAll(lastData); }
                    }
                }, 250);
            });

            renderRanges();
            load(currentRange);
        });
    </script>

    <style id="apexcharts-css">
        @keyframes opaque {
            0% {
                opacity: 0
            }

            to {
                opacity: 1
            }
        }

        @keyframes resizeanim {

            0%,
            to {
                opacity: 0
            }
        }

        .apexcharts-legend {
            display: flex;
            overflow: auto;
            padding: 0 10px;
        }

        .apexcharts-legend.apx-legend-position-top {
            flex-wrap: wrap;
        }

        .apexcharts-legend.apx-legend-position-top.apexcharts-align-center {
            justify-content: center;
        }

        .apexcharts-legend-series {
            cursor: pointer;
            line-height: normal;
        }

        .apexcharts-legend.apx-legend-position-top .apexcharts-legend-series {
            display: flex;
            align-items: center;
        }

        .apexcharts-legend-text {
            position: relative;
            font-size: 14px;
        }

        .apexcharts-legend-marker {
            position: relative;
            display: inline-block;
            cursor: pointer;
            margin-right: 3px;
            border-style: solid;
        }

        /*! CSS Used from: Embedded */
        .apexcharts-canvas {
            position: relative;
            user-select: none;
        }

        .apexcharts-canvas ::-webkit-scrollbar {
            -webkit-appearance: none;
            width: 6px;
        }

        .apexcharts-canvas ::-webkit-scrollbar-thumb {
            border-radius: 4px;
            background-color: rgba(0, 0, 0, .5);
            box-shadow: 0 0 1px rgba(255, 255, 255, .5);
            -webkit-box-shadow: 0 0 1px rgba(255, 255, 255, .5);
        }

        .apexcharts-inner {
            position: relative;
        }

        .apexcharts-text tspan {
            font-family: inherit;
        }

        .legend-mouseover-inactive circle {
            transition: .15s ease all;
            opacity: .2;
        }

        .apexcharts-legend-text {
            padding-left: 15px;
            margin-left: -15px;
        }

        .apexcharts-tooltip {
            border-radius: 5px;
            box-shadow: 2px 2px 6px -4px #999;
            cursor: default;
            font-size: 14px;
            left: 62px;
            opacity: 0;
            pointer-events: none;
            position: absolute;
            top: 20px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            white-space: nowrap;
            z-index: 12;
            transition: .15s ease all;
        }

        .apexcharts-tooltip.apexcharts-theme-light {
            border: 1px solid #e3e3e3;
            background: rgba(255, 255, 255, .96);
        }

        .apexcharts-tooltip * {
            font-family: inherit;
        }

        .apexcharts-tooltip-text-goals-value, .apexcharts-tooltip-text-y-value, .apexcharts-tooltip-text-z-value {
            display: inline-block;
            margin-left: 5px;
            font-weight: 600;
        }

        .apexcharts-tooltip-text-goals-label:empty, .apexcharts-tooltip-text-goals-value:empty, .apexcharts-tooltip-text-y-label:empty, .apexcharts-tooltip-text-y-value:empty, .apexcharts-tooltip-text-z-value:empty {
            display: none;
        }

        .apexcharts-tooltip-text-goals-label, .apexcharts-tooltip-text-goals-value {
            padding: 6px 0 5px;
        }

        .apexcharts-tooltip-goals-group, .apexcharts-tooltip-text-goals-label, .apexcharts-tooltip-text-goals-value {
            display: flex;
        }

        .apexcharts-tooltip-text-goals-label:not(:empty), .apexcharts-tooltip-text-goals-value:not(:empty) {
            margin-top: -6px;
        }

        .apexcharts-tooltip-marker {
            width: 12px;
            height: 12px;
            position: relative;
            top: 0;
            margin-right: 10px;
            border-radius: 50%;
        }

        .apexcharts-tooltip-series-group {
            padding: 0 10px;
            display: none;
            text-align: left;
            justify-content: left;
            align-items: center;
        }

        .apexcharts-tooltip-series-group.apexcharts-active .apexcharts-tooltip-marker {
            opacity: 1;
        }

        .apexcharts-tooltip-series-group.apexcharts-active, .apexcharts-tooltip-series-group:last-child {
            padding-bottom: 4px;
        }

        .apexcharts-tooltip-y-group {
            padding: 6px 0 5px;
        }

        .apexcharts-xaxistooltip, .apexcharts-yaxistooltip {
            opacity: 0;
            pointer-events: none;
            color: #373d3f;
            font-size: 13px;
            text-align: center;
            border-radius: 2px;
            position: absolute;
            z-index: 10;
            background: #eceff1;
            border: 1px solid #90a4ae;
        }

        .apexcharts-xaxistooltip {
            padding: 9px 10px;
            transition: .15s ease all;
        }

        .apexcharts-xaxistooltip:after, .apexcharts-xaxistooltip:before {
            left: 50%;
            border: solid transparent;
            content: " ";
            height: 0;
            width: 0;
            position: absolute;
            pointer-events: none;
        }

        .apexcharts-xaxistooltip:after {
            border-color: transparent;
            border-width: 6px;
            margin-left: -6px;
        }

        .apexcharts-xaxistooltip:before {
            border-color: transparent;
            border-width: 7px;
            margin-left: -7px;
        }

        .apexcharts-xaxistooltip-bottom:after, .apexcharts-xaxistooltip-bottom:before {
            bottom: 100%;
        }

        .apexcharts-xaxistooltip-bottom:after {
            border-bottom-color: #eceff1;
        }

        .apexcharts-xaxistooltip-bottom:before {
            border-bottom-color: #90a4ae;
        }

        .apexcharts-yaxistooltip {
            padding: 4px 10px;
        }

        .apexcharts-yaxistooltip:after, .apexcharts-yaxistooltip:before {
            top: 50%;
            border: solid transparent;
            content: " ";
            height: 0;
            width: 0;
            position: absolute;
            pointer-events: none;
        }

        .apexcharts-yaxistooltip:after {
            border-color: transparent;
            border-width: 6px;
            margin-top: -6px;
        }

        .apexcharts-yaxistooltip:before {
            border-color: transparent;
            border-width: 7px;
            margin-top: -7px;
        }

        .apexcharts-yaxistooltip-left:after, .apexcharts-yaxistooltip-left:before {
            left: 100%;
        }

        .apexcharts-yaxistooltip-right:after, .apexcharts-yaxistooltip-right:before {
            right: 100%;
        }

        .apexcharts-yaxistooltip-left:after {
            border-left-color: #eceff1;
        }

        .apexcharts-yaxistooltip-left:before {
            border-left-color: #90a4ae;
        }

        .apexcharts-yaxistooltip-right:after {
            border-right-color: #eceff1;
        }

        .apexcharts-yaxistooltip-right:before {
            border-right-color: #90a4ae;
        }

        .apexcharts-xcrosshairs, .apexcharts-ycrosshairs {
            pointer-events: none;
            opacity: 0;
            transition: .15s ease all;
        }

        .apexcharts-ycrosshairs-hidden {
            opacity: 0;
        }

        .apexcharts-selection-rect {
            cursor: move;
        }

        .apexcharts-svg.apexcharts-zoomable.hovering-zoom {
            cursor: crosshair;
        }

        .apexcharts-datalabels {
            cursor: default;
            pointer-events: none;
        }

        .apexcharts-gridline, .apexcharts-zoom-rect {
            pointer-events: none;
        }

        .apexcharts-marker {
            transition: .15s ease all;
        }

        .apexcharts-bar-goals-markers {
            pointer-events: none;
        }

        .chart-box {
            overflow-x: auto; /* فعال‌سازی اسکرول افقی */
            overflow-y: hidden; /* مخفی کردن اسکرول عمودی */

            /* --- استایل اسکرول برای فایرفاکس --- */
            scrollbar-width: thin; /* اسکرول را نازک می‌کند */
            scrollbar-color: #AAB1BD #f1f1f1; /* رنگ دستگیره و رنگ پس‌زمینه اسکرول */
        }

        /* --- استایل اسکرول برای مرورگرهای کروم، سافاری و اج --- */

        /* کل اسکرول */
        .chart-box::-webkit-scrollbar {
            height: 6px; /* ارتفاع اسکرول افقی (برای اسکرول عمودی از width استفاده می‌شود) */
        }

        /* پس‌زمینه یا ترک اسکرول */
        .chart-box::-webkit-scrollbar-track {
            background: #f1f1f1; /* یک رنگ خاکستری بسیار روشن */
            border-radius: 10px;
        }

        /* دستگیره اسکرول (قسمتی که حرکت می‌کند) */
        .chart-box::-webkit-scrollbar-thumb {
            background: #AAB1BD; /* یک رنگ خاکستری ملایم */
            border-radius: 10px; /* گرد کردن گوشه‌های دستگیره */
        }

        /* تغییر رنگ دستگیره هنگام هاور کردن موس */
        .chart-box::-webkit-scrollbar-thumb:hover {
            background: #9199a6; /* کمی تیره‌تر کردن رنگ هنگام هاور */
        }

        .kando-chart-toolbar {
            display: flex;
            padding: 4px 0 8px;
        }

        .kando-chart-ranges {
            display: inline-flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .kando-range-btn {
            border: 1px solid rgba(128, 128, 128, .3);
            background: transparent;
            color: inherit;
            border-radius: 8px;
            padding: 6px 14px;
            font-size: 12px;
            cursor: pointer;
            font-family: inherit;
            transition: .2s;
        }

        .kando-range-btn:hover {
            border-color: #89B0FA;
        }

        .kando-range-btn.active {
            background: #89B0FA;
            border-color: #89B0FA;
            color: #fff;
        }

        .kando-chart-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin: 8px 0 16px;
        }

        .kando-chart-card {
            border: 1px solid rgba(128, 128, 128, .2);
            background: rgba(128, 128, 128, .06);
            border-radius: 12px;
            padding: 14px 16px;
        }

        .kando-chart-card-title {
            font-size: 12px;
            opacity: .7;
            margin-bottom: 6px;
        }

        .kando-chart-card-value {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 6px;
            word-break: break-word;
        }

        .kando-chart-card-sub {
            font-size: 11px;
            opacity: .6;
            margin-inline-start: 6px;
        }

        .kando-badge {
            display: inline-block;
            font-size: 11px;
            border-radius: 6px;
            padding: 2px 8px;
        }

        .kando-badge.up {
            background: rgba(34, 197, 94, .15);
            color: #16a34a;
        }

        .kando-badge.down {
            background: rgba(239, 68, 68, .15);
            color: #dc2626;
        }

        .kando-badge.neutral {
            background: rgba(128, 128, 128, .15);
        }

        .kando-chart-wrap {
            display: flex;
            gap: 16px;
            align-items: flex-start;
        }

        .kando-chart-main {
            flex: 1 1 auto;
            min-width: 0;
        }

        .kando-chart-side {
            flex: 0 0 300px;
            max-width: 100%;
        }

        .apexcharts-legend-marker {
            margin-left: 8px !important;
            margin-right: 8px !important;
        }

        .apexcharts-area-series,
        .apexcharts-line-series {
            pointer-events: none;
        }

        .kando-rtl .apexcharts-tooltip,
        .kando-rtl .apexcharts-tooltip-title {
            direction: rtl;
            text-align: right;
        }

        .kando-rtl .apexcharts-tooltip-series-group {
            text-align: right;
            justify-content: flex-start;
        }

        .kando-rtl .apexcharts-tooltip-marker {
            margin-right: 0 !important;
            margin-left: 10px !important;
        }

        .apexcharts-tooltip-text-y-label {
            margin-inline-end: 6px;
        }

        .kando-chart-side-title {
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 8px;
        }

        .kando-chart-empty {
            text-align: center;
            opacity: .6;
            padding: 60px 0;
            font-size: 13px;
        }

        @media (max-width: 991px) {
            .kando-chart-wrap {
                flex-direction: column;
                align-items: stretch;
            }

            .kando-chart-main {
                width: 100%;
            }

            .kando-chart-side {
                flex: 1 1 auto;
                width: 100%;
            }

            .kando-chart-summary {
                grid-template-columns: 1fr;
            }
        }
    </style>
<?php endif; ?>