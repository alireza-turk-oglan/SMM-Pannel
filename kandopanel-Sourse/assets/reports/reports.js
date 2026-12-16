/*! KandoPanel reports — dependency-free (vanilla JS + inline SVG) */
(function () {
  'use strict';

  var C = window.KandoReports || {};
  var I = C.i18n || {};
  var root = document.getElementById('kr-app');
  if (!root) { return; }

  /* ------------------------------------------------------------------ */
  /* helpers                                                             */
  /* ------------------------------------------------------------------ */
  var META = null;      // last meta from server
  var DATA = null;      // last data from server
  var STATE = Object.assign({ tab: 'overview', preset: 'month', y: 0, m: 0, from: '', to: '', cmp: 'prev' }, C.init || {});
  var XHR = null, POLL = null, SEQ = 0;
  var UI = { metric: 'amount', rank: 'amount', heat: 'cnt' };

  function T(k, p) {
    var s = Object.prototype.hasOwnProperty.call(I, k) ? I[k] : k;
    if (p) { s = s.replace(/\{(\w+)\}/g, function (_, n) { return p[n] != null ? p[n] : ''; }); }
    return s;
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function fa() { return !!(META ? META.jalali : C.jalali); }
  function dg(s) {
    s = String(s);
    return fa() ? s.replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.charAt(d); }) : s;
  }
  function group(n, dec, thou, dsep) {
    var neg = n < 0; n = Math.abs(n);
    var s = n.toFixed(dec), p = s.split('.');
    p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, thou);
    return (neg ? '-' : '') + p[0] + (p[1] ? dsep + p[1] : '');
  }
  function num(n, dec) {
    if (n == null || isNaN(n)) { return '—'; }
    return dg(group(+n, dec || 0, ',', '.'));
  }
  function money(n, plain) {
    if (n == null || isNaN(n)) { return '—'; }
    var c = (META && META.currency) || { symbol: '', pos: 'right_space', thou: ',', dsep: '.', dec: 0 };
    var v = c.dec === 0 ? Math.floor(+n) : +n;
    var s = dg(group(v, c.dec, c.thou, c.dsep));
    if (plain) { return s; }
    var sp = /space/.test(c.pos) ? ' ' : '';
    return /^left/.test(c.pos) ? c.symbol + sp + s : s + sp + c.symbol;
  }
  function compact(n) {
    var a = Math.abs(n), s = n < 0 ? '-' : '';
    var u = [[1e9, T('u_b')], [1e6, T('u_m')], [1e3, T('u_k')]];
    for (var i = 0; i < u.length; i++) {
      if (a >= u[i][0]) {
        var v = a / u[i][0];
        return s + dg((v >= 100 ? v.toFixed(0) : v.toFixed(1)).replace(/\.0$/, '')) + ' ' + u[i][1];
      }
    }
    return s + dg(a % 1 ? a.toFixed(1) : String(a));
  }
  function pct(n, d) { return n == null || isNaN(n) ? '—' : dg(n.toFixed(d == null ? 1 : d)) + '%'; }
  function $(sel, el) { return (el || root).querySelector(sel); }
  function $$(sel, el) { return Array.prototype.slice.call((el || root).querySelectorAll(sel)); }
  function h(tag, cls, html) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (html != null) { e.innerHTML = html; } return e; }

  var COL = { blue: '#2563eb', amber: '#d97706', green: '#16a34a', purple: '#7c3aed', red: '#dc2626', teal: '#0891b2', gray: '#64748b', pink: '#db2777' };
  var STATUS_COL = { completed: '#16a34a', partial: '#0891b2', inprogress: '#2563eb', processing: '#7c3aed', pending: '#d97706', canceled: '#dc2626', refunded: '#db2777', failed: '#991b1b' };
  var PALETTE = ['#2563eb', '#d97706', '#16a34a', '#7c3aed', '#0891b2', '#db2777', '#64748b', '#dc2626'];

  /* ------------------------------------------------------------------ */
  /* tiny SVG charts                                                     */
  /* ------------------------------------------------------------------ */
  function niceMax(v) {
    if (v <= 0) { return 1; }
    var p = Math.pow(10, Math.floor(Math.log(v) / Math.LN10)), f = v / p;
    return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10) * p;
  }

  var tip;
  function showTip(ev, html) {
    if (!tip) { tip = h('div', 'kr-tip'); document.body.appendChild(tip); }
    tip.innerHTML = html; tip.style.display = 'block';
    var w = tip.offsetWidth, x = ev.clientX + 14, y = ev.clientY + 14;
    if (x + w > window.innerWidth - 8) { x = ev.clientX - w - 14; }
    tip.style.left = Math.max(4, x) + 'px'; tip.style.top = y + 'px';
  }
  function hideTip() { if (tip) { tip.style.display = 'none'; } }

  /**
   * Line / area / bar chart. o = {labels, titles, series:[{name,color,data,dash,area,bar}], fmt, height}
   * All series share one axis (never dual axis).
   */
  function chart(el, o) {
    el.innerHTML = '';
    var n = o.labels.length;
    if (!n) { el.appendChild(h('div', 'kr-empty', T('no_data'))); return; }
    var W = Math.max(320, el.clientWidth || 600), H = o.height || 260;
    var pl = 56, pr = 12, pt = 12, pb = 28, iw = W - pl - pr, ih = H - pt - pb;
    var max = 0, min = 0;
    o.series.forEach(function (s) { s.data.forEach(function (v) { if (v != null) { max = Math.max(max, v); min = Math.min(min, v); } }); });
    var top = niceMax(max), bot = min < 0 ? -niceMax(-min) : 0, span = (top - bot) || 1;
    var rtl = !!(META && META.rtl);
    function X(i) { var t = n === 1 ? 0.5 : (o.bar ? (i + 0.5) / n : i / (n - 1)); return pl + (rtl ? (1 - t) : t) * iw; }
    function Y(v) { return pt + (1 - (v - bot) / span) * ih; }
    var svg = ['<svg class="kr-svg" viewBox="0 0 ' + W + ' ' + H + '" width="100%" height="' + H + '" role="img">'];
    for (var g = 0; g <= 4; g++) {
      var gv = bot + span * g / 4, gy = Y(gv);
      svg.push('<line x1="' + pl + '" x2="' + (W - pr) + '" y1="' + gy + '" y2="' + gy + '" class="kr-grid"/>');
      svg.push('<text x="' + (rtl ? W - 2 : pl - 6) + '" y="' + (gy + 4) + '" text-anchor="' + (rtl ? 'end' : 'end') + '" class="kr-ax" style="display:none"></text>');
      svg.push('<text x="' + (pl - 6) + '" y="' + (gy + 4) + '" text-anchor="end" class="kr-ax">' + esc(o.axis ? o.axis(gv) : compact(gv)) + '</text>');
    }
    var step = Math.max(1, Math.ceil(n / Math.max(2, Math.floor(iw / 56))));
    for (var i = 0; i < n; i += step) {
      svg.push('<text x="' + X(i) + '" y="' + (H - 8) + '" text-anchor="middle" class="kr-ax">' + esc(o.labels[i]) + '</text>');
    }
    var bw = o.bar ? Math.max(2, Math.min(28, iw / n * 0.62 / (o.series.length))) : 0;
    o.series.forEach(function (s, si) {
      var col = s.color || PALETTE[si];
      if (o.bar) {
        s.data.forEach(function (v, i) {
          if (v == null) { return; }
          var off = (si - (o.series.length - 1) / 2) * bw;
          var y1 = Y(Math.max(v, 0)), y0 = Y(Math.min(v, 0));
          svg.push('<rect x="' + (X(i) + off - bw / 2) + '" y="' + y1 + '" width="' + bw + '" height="' + Math.max(1, y0 - y1) + '" rx="2" fill="' + col + '"' + (s.dash ? ' fill-opacity=".35"' : '') + '/>');
        });
        return;
      }
      var pts = [], seg = [];
      s.data.forEach(function (v, i) {
        if (v == null) { if (seg.length) { pts.push(seg); seg = []; } return; }
        seg.push([X(i), Y(v)]);
      });
      if (seg.length) { pts.push(seg); }
      pts.forEach(function (p) {
        var d = p.map(function (q, k) { return (k ? 'L' : 'M') + q[0].toFixed(1) + ' ' + q[1].toFixed(1); }).join('');
        if (s.area && p.length > 1) {
          svg.push('<path d="' + d + 'L' + p[p.length - 1][0].toFixed(1) + ' ' + Y(0) + 'L' + p[0][0].toFixed(1) + ' ' + Y(0) + 'Z" fill="' + col + '" fill-opacity=".10"/>');
        }
        svg.push('<path d="' + d + '" fill="none" stroke="' + col + '" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"' + (s.dash ? ' stroke-dasharray="5 4" opacity=".75"' : '') + '/>');
        if (p.length === 1) { svg.push('<circle cx="' + p[0][0] + '" cy="' + p[0][1] + '" r="3.5" fill="' + col + '"/>'); }
      });
    });
    svg.push('<line class="kr-cross" y1="' + pt + '" y2="' + (H - pb) + '" x1="0" x2="0" style="display:none"/>');
    svg.push('<rect class="kr-hit" x="' + pl + '" y="' + pt + '" width="' + iw + '" height="' + ih + '" fill="transparent"/>');
    svg.push('</svg>');
    el.innerHTML = svg.join('');
    var hit = $('.kr-hit', el), cross = $('.kr-cross', el), box = $('svg', el);
    function move(ev) {
      var r = box.getBoundingClientRect(), sx = W / r.width;
      var t = ((ev.clientX - r.left) * sx - pl) / iw; t = rtl ? 1 - t : t;
      var i = o.bar ? Math.floor(t * n) : Math.round(t * (n - 1));
      i = Math.max(0, Math.min(n - 1, i));
      cross.setAttribute('x1', X(i)); cross.setAttribute('x2', X(i)); cross.style.display = o.bar ? 'none' : '';
      var rows = o.series.map(function (s, si) {
        if (s.data[i] == null) { return ''; }
        return '<div class="kr-tr"><i style="background:' + (s.color || PALETTE[si]) + '"></i><span>' + esc(s.name) + '</span><b>' + esc(o.fmt ? o.fmt(s.data[i], s) : num(s.data[i])) + '</b></div>';
      }).join('');
      showTip(ev, '<div class="kr-tt">' + esc((o.titles && o.titles[i]) || o.labels[i]) + '</div>' + rows);
    }
    hit.addEventListener('mousemove', move);
    hit.addEventListener('touchmove', function (e) { move(e.touches[0]); }, { passive: true });
    hit.addEventListener('mouseleave', function () { cross.style.display = 'none'; hideTip(); });
    if (o.series.length > 1) { el.appendChild(legend(o.series.map(function (s, i) { return { name: s.name, color: s.color || PALETTE[i], dash: s.dash }; }))); }
  }

  function legend(items) {
    var d = h('div', 'kr-legend');
    items.forEach(function (it) {
      d.appendChild(h('span', 'kr-lg', '<i style="background:' + it.color + (it.dash ? ';opacity:.5' : '') + '"></i>' + esc(it.name)));
    });
    return d;
  }

  function spark(vals, color) {
    var n = vals.length; if (n < 2) { return ''; }
    var W = 96, H = 28, mx = Math.max.apply(null, vals), mn = Math.min.apply(null, vals), sp = (mx - mn) || 1;
    var rtl = META && META.rtl;
    var p = vals.map(function (v, i) {
      var x = (rtl ? (n - 1 - i) : i) / (n - 1) * W, y = H - 3 - (v - mn) / sp * (H - 6);
      return (i ? 'L' : 'M') + x.toFixed(1) + ' ' + y.toFixed(1);
    }).join('');
    return '<svg class="kr-spark" viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '"><path d="' + p + '" fill="none" stroke="' + color + '" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  }

  function donut(el, parts, centerTop, centerBot, fmt) {
    el.innerHTML = '';
    var tot = parts.reduce(function (a, p) { return a + p.value; }, 0);
    if (!tot) { el.appendChild(h('div', 'kr-empty', T('no_data'))); return; }
    var R = 62, r = 40, S = 160, cx = S / 2, cy = S / 2, a0 = -Math.PI / 2, out = ['<svg viewBox="0 0 ' + S + ' ' + S + '" width="160" height="160" class="kr-donut">'];
    parts.forEach(function (p, i) {
      if (p.value <= 0) { return; }
      var f = p.value / tot, a1 = a0 + f * Math.PI * 2;
      if (f > 0.9999) { a1 = a0 + Math.PI * 2 - 0.0001; }
      var big = f > 0.5 ? 1 : 0;
      var d = 'M' + (cx + R * Math.cos(a0)) + ' ' + (cy + R * Math.sin(a0)) + 'A' + R + ' ' + R + ' 0 ' + big + ' 1 ' + (cx + R * Math.cos(a1)) + ' ' + (cy + R * Math.sin(a1)) +
        'L' + (cx + r * Math.cos(a1)) + ' ' + (cy + r * Math.sin(a1)) + 'A' + r + ' ' + r + ' 0 ' + big + ' 0 ' + (cx + r * Math.cos(a0)) + ' ' + (cy + r * Math.sin(a0)) + 'Z';
      out.push('<path d="' + d + '" fill="' + p.color + '" data-i="' + i + '" class="kr-seg"/>');
      a0 = a1;
    });
    out.push('<text x="' + cx + '" y="' + (cy - 2) + '" text-anchor="middle" class="kr-dc1">' + esc(centerTop) + '</text><text x="' + cx + '" y="' + (cy + 14) + '" text-anchor="middle" class="kr-dc2">' + esc(centerBot) + '</text></svg>');
    var wrap = h('div', 'kr-donutwrap', out.join(''));
    var lg = h('div', 'kr-dlegend');
    parts.forEach(function (p) {
      lg.appendChild(h('div', 'kr-dl', '<i style="background:' + p.color + '"></i><span>' + esc(p.label) + '</span><b>' + esc(fmt ? fmt(p) : num(p.value)) + '</b><em>' + pct(p.value / tot * 100, 0) + '</em>'));
    });
    wrap.appendChild(lg); el.appendChild(wrap);
    $$('.kr-seg', el).forEach(function (s) {
      s.addEventListener('mousemove', function (e) { var p = parts[+s.getAttribute('data-i')]; showTip(e, '<div class="kr-tt">' + esc(p.label) + '</div><div class="kr-tr"><b>' + esc(fmt ? fmt(p) : num(p.value)) + '</b> (' + pct(p.value / tot * 100) + ')</div>'); });
      s.addEventListener('mouseleave', hideTip);
    });
  }

  function hbars(el, rows, fmt, color) {
    el.innerHTML = '';
    if (!rows.length) { el.appendChild(h('div', 'kr-empty', T('no_data'))); return; }
    var mx = Math.max.apply(null, rows.map(function (r) { return Math.abs(r.value); })) || 1;
    rows.forEach(function (r, i) {
      var neg = r.value < 0;
      el.appendChild(h('div', 'kr-hb', '<div class="kr-hbl"><span class="kr-rk">' + dg(i + 1) + '</span><span class="kr-hbn" title="' + esc(r.label) + '">' + esc(r.label) + '</span><b>' + esc(fmt(r.value)) + '</b></div>' +
        '<div class="kr-hbt"><div class="kr-hbf" style="width:' + Math.max(1.5, Math.abs(r.value) / mx * 100) + '%;background:' + (neg ? COL.red : (r.color || color || COL.blue)) + '"></div></div>' +
        (r.sub ? '<div class="kr-hbs">' + esc(r.sub) + '</div>' : '')));
    });
  }

  function heatmap(el, H, mode) {
    el.innerHTML = '';
    var M = H[mode], mx = 0;
    M.forEach(function (r) { r.forEach(function (v) { mx = Math.max(mx, v); }); });
    if (!mx) { el.appendChild(h('div', 'kr-empty', T('no_data'))); return; }
    var t = ['<div class="kr-heat"><div class="kr-hrow kr-hhead"><span></span>'];
    for (var hr = 0; hr < 24; hr++) { t.push('<span>' + (hr % 3 === 0 ? dg(hr) : '') + '</span>'); }
    t.push('</div>');
    H.rows.forEach(function (name, ri) {
      t.push('<div class="kr-hrow"><span class="kr-hl">' + esc(name) + '</span>');
      for (var c = 0; c < 24; c++) {
        var v = M[ri][c], a = v / mx;
        t.push('<span class="kr-hc" data-r="' + ri + '" data-c="' + c + '" style="background:rgba(37,99,235,' + (v ? (0.08 + a * 0.92).toFixed(2) : 0.04) + ')"></span>');
      }
      t.push('</div>');
    });
    t.push('</div>');
    el.innerHTML = t.join('');
    $$('.kr-hc', el).forEach(function (c) {
      c.addEventListener('mousemove', function (e) {
        var r = +c.getAttribute('data-r'), k = +c.getAttribute('data-c');
        showTip(e, '<div class="kr-tt">' + esc(H.rows[r]) + ' — ' + dg(k) + ':00</div><div class="kr-tr">' + T('orders') + ': <b>' + num(H.cnt[r][k]) + '</b></div><div class="kr-tr">' + T('sales') + ': <b>' + money(H.amount[r][k]) + '</b></div>');
      });
      c.addEventListener('mouseleave', hideTip);
    });
  }

  /* ------------------------------------------------------------------ */
  /* UI blocks                                                           */
  /* ------------------------------------------------------------------ */
  function card(title, body, cls, actions) {
    var c = h('section', 'kr-card' + (cls ? ' ' + cls : ''));
    var hd = h('div', 'kr-ch', '<h3>' + esc(title) + '</h3>');
    if (actions) { hd.appendChild(actions); }
    c.appendChild(hd);
    if (typeof body === 'string') { c.appendChild(h('div', 'kr-cb', body)); } else if (body) { var b = h('div', 'kr-cb'); b.appendChild(body); c.appendChild(b); }
    return c;
  }
  function seg(opts, cur, cb) {
    var d = h('div', 'kr-seg-ctl');
    opts.forEach(function (o) {
      var b = h('button', cur === o[0] ? 'on' : '', esc(o[1])); b.type = 'button';
      b.addEventListener('click', function () { cb(o[0]); });
      d.appendChild(b);
    });
    return d;
  }
  function delta(v, inv, unit) {
    if (v == null || isNaN(v)) { return '<span class="kr-d kr-d0">—</span>'; }
    var up = v > 0.05, down = v < -0.05;
    var good = inv ? down : up, bad = inv ? up : down;
    var cls = good ? 'kr-dg' : bad ? 'kr-db' : 'kr-d0';
    return '<span class="kr-d ' + cls + '">' + (up ? '▲' : down ? '▼' : '•') + ' ' + dg(Math.abs(v).toFixed(1)) + (unit || '%') + '</span>';
  }

  var KDEF = {
    amount: ['sales', 'money', COL.blue], orders: ['orders', 'num', COL.teal], profit: ['profit', 'money', COL.green], margin: ['margin', 'pct', COL.green],
    avg: ['avg_order', 'money', COL.purple], charges: ['charges', 'money', COL.amber], charge_cnt: ['charge_cnt', 'num', COL.amber], charge_avg: ['charge_avg', 'money', COL.amber],
    new_users: ['new_users', 'num', COL.pink], buyers: ['buyers', 'num', COL.teal], chargers: ['chargers', 'num', COL.amber], charge_success: ['charge_success', 'pct', COL.green],
    pending_amount: ['pending_amt', 'money', COL.amber], wallet_spent: ['wallet_spent', 'money', COL.blue], wallet_gift: ['wallet_gift', 'money', COL.gray], wallet_refund: ['wallet_refund', 'money', COL.gray],
    cost: ['cost', 'money', COL.gray]
  };
  var SPARK = { amount: 'amount', orders: 'orders', profit: 'profit', charges: 'charges', charge_cnt: 'charge_cnt', new_users: 'new_users', cost: 'cost' };

  function kpiCards(keys) {
    var k = DATA.kpi, g = h('div', 'kr-kpis');
    keys.forEach(function (key) {
      var d = KDEF[key], v = k.cur[key], inv = key === 'cost';
      var val = d[1] === 'money' ? money(v) : d[1] === 'pct' ? pct(v) : num(v);
      var dl = k.delta ? delta(k.delta[key], inv, d[1] === 'pct' ? ' ' + T('pts') : '%') : '';
      var sp = SPARK[key] && DATA.series[SPARK[key]] ? spark(DATA.series[SPARK[key]], d[2]) : '';
      var sub = '';
      if (k.prev && k.prev[key]) { sub = '<div class="kr-ksub">' + T('prev') + ': ' + (d[1] === 'money' ? money(k.prev[key]) : d[1] === 'pct' ? pct(k.prev[key]) : num(k.prev[key])) + '</div>'; }
      g.appendChild(h('div', 'kr-kpi', '<div class="kr-kl">' + esc(T(d[0])) + '</div><div class="kr-kv" title="' + esc(val) + '">' + val + '</div><div class="kr-kf">' + dl + sp + '</div>' + sub));
    });
    return g;
  }

  function trendCard() {
    var S = DATA.series, P = S.prev, m = UI.metric;
    var names = { amount: T('sales'), profit: T('profit'), orders: T('orders'), charges: T('charges') };
    var col = { amount: COL.blue, profit: COL.green, orders: COL.teal, charges: COL.amber };
    var ctl = seg([['amount', names.amount], ['profit', names.profit], ['orders', names.orders], ['charges', names.charges]], m, function (v) { UI.metric = v; render(); });
    var el = h('div', 'kr-chart');
    var c = card(T('trend'), el, 'kr-wide', ctl);
    var fmt = (m === 'orders') ? function (v) { return num(v); } : function (v) { return money(v); };
    var series = [{ name: names[m], color: col[m], data: S[m], area: true }];
    if (P && hasData(P[m])) { series.push({ name: names[m] + ' (' + T('prev') + ')', color: COL.gray, data: padPrev(P[m], S.labels.length), dash: true }); }
    setTimeout(function () { chart(el, { labels: S.labels, titles: S.titles, series: series, fmt: fmt }); }, 0);
    return c;
  }
  function hasData(a) { return !!a && a.some(function (v) { return v > 0; }); }
  function padPrev(a, n) { var o = a.slice(0, n); while (o.length < n) { o.push(null); } return o; }

  function table(cols, rows, opt) {
    opt = opt || {};
    var t = h('div', 'kr-tw'), s = ['<table class="kr-t"><thead><tr>'];
    cols.forEach(function (c) { s.push('<th' + (c.num ? ' class="n"' : '') + '>' + esc(c.h) + '</th>'); });
    s.push('</tr></thead><tbody>');
    if (!rows.length) { s.push('<tr><td colspan="' + cols.length + '" class="kr-empty">' + esc(T('no_data')) + '</td></tr>'); }
    rows.forEach(function (r, i) {
      s.push('<tr>');
      cols.forEach(function (c) { var v = c.v(r, i); s.push('<td' + (c.num ? ' class="n"' : '') + '>' + (c.raw ? v : esc(v)) + '</td>'); });
      s.push('</tr>');
    });
    s.push('</tbody></table>'); t.innerHTML = s.join('');
    return t;
  }

  var EXPORT = [];   // tables registered for CSV
  function reg(title, cols, rows) { EXPORT.push({ title: title, head: cols.map(function (c) { return c.h; }), rows: rows.map(function (r, i) { return cols.map(function (c) { return c.x ? c.x(r, i) : c.v(r, i); }); }) }); }
  function tbl(title, cols, rows) { reg(title, cols, rows); return table(cols, rows); }

  function svcCols() {
    return [
      { h: '#', v: function (r, i) { return dg(i + 1); } },
      { h: T('service'), v: function (r) { return (r.name || ('#' + r.id)); } },
      { h: T('category'), v: function (r) { return r.category || '—'; } },
      { h: T('orders'), num: 1, v: function (r) { return num(r.cnt); }, x: function (r) { return r.cnt; } },
      { h: T('qty'), num: 1, v: function (r) { return num(r.qty); }, x: function (r) { return r.qty; } },
      { h: T('sales'), num: 1, v: function (r) { return money(r.amount); }, x: function (r) { return r.amount; } },
      { h: T('cost'), num: 1, v: function (r) { return money(r.cost); }, x: function (r) { return r.cost; } },
      { h: T('profit'), num: 1, raw: 1, v: function (r) { return '<span class="' + (r.profit < 0 ? 'kr-neg' : '') + '">' + money(r.profit) + '</span>'; }, x: function (r) { return r.profit; } },
      { h: T('margin'), num: 1, v: function (r) { return r.amount > 0 ? pct(r.profit / r.amount * 100) : '—'; }, x: function (r) { return r.amount > 0 ? +(r.profit / r.amount * 100).toFixed(2) : ''; } }
    ];
  }
  function userCols(chg) {
    var c = [
      { h: '#', v: function (r, i) { return dg(i + 1); } },
      { h: T('user'), raw: 1, v: function (r) { return esc(r.name || ('#' + r.uid)) + '<small>' + esc(r.mobile || r.email || '') + '</small>'; }, x: function (r) { return (r.name || '') + ' ' + (r.mobile || r.email || ''); } },
      { h: chg ? T('charge_cnt') : T('orders'), num: 1, v: function (r) { return num(r.cnt); }, x: function (r) { return r.cnt; } },
      { h: chg ? T('charges') : T('sales'), num: 1, v: function (r) { return money(r.amount); }, x: function (r) { return r.amount; } }
    ];
    if (!chg) { c.push({ h: T('profit'), num: 1, v: function (r) { return money(r.profit); }, x: function (r) { return r.profit; } }); }
    return c;
  }

  function statusCard() {
    var parts = DATA.status.map(function (s) { return { label: T('st_' + s.k) === 'st_' + s.k ? s.k : T('st_' + s.k), value: s.cnt, amount: s.amount, color: STATUS_COL[s.k] || COL.gray, sale: s.sale }; });
    var el = h('div', '');
    var tot = parts.reduce(function (a, p) { return a + p.value; }, 0);
    var c = card(T('order_status'), el, '');
    setTimeout(function () { donut(el, parts, num(tot), T('orders'), function (p) { return num(p.value) + ' · ' + money(p.amount); }); }, 0);
    c.appendChild(h('div', 'kr-note', T('sale_note')));
    reg(T('order_status'), [{ h: T('status'), v: function (r) { return r.label; } }, { h: T('orders'), v: function (r) { return r.value; } }, { h: T('sales'), v: function (r) { return r.amount; } }, { h: T('counted_sale'), v: function (r) { return r.sale ? 1 : 0; } }], parts);
    return c;
  }

  function goalCard() {
    var g = DATA.goal, el = h('div', 'kr-goal');
    var edit = h('button', 'kr-btn kr-btn-s', esc(T('set_goal'))); edit.type = 'button';
    var c = card(T('goal') + ' — ' + g.label, el, '', edit);
    edit.addEventListener('click', function () { goalDialog(g); });
    if (!g.sales && !g.profit) {
      el.innerHTML = '<p class="kr-muted">' + esc(T('goal_empty')) + '</p><div class="kr-gnow">' + esc(T('achieved')) + ': <b>' + money(g.achieved_sales) + '</b> · ' + esc(T('projection')) + ': <b>' + money(g.proj_sales) + '</b></div>';
      return c;
    }
    function bar(label, got, goal, proj, color) {
      if (!goal) { return ''; }
      var p = got / goal * 100, pp = proj / goal * 100;
      return '<div class="kr-gb"><div class="kr-gbl"><span>' + esc(label) + '</span><b>' + pct(p, 0) + '</b></div><div class="kr-gbt"><div class="kr-gbp" style="width:' + Math.min(100, pp) + '%"></div><div class="kr-gbf" style="width:' + Math.min(100, p) + '%;background:' + color + '"></div></div>' +
        '<div class="kr-gbs">' + money(got) + ' / ' + money(goal) + ' · ' + esc(T('projection')) + ': <b class="' + (proj >= goal ? 'kr-pos' : 'kr-neg') + '">' + money(proj) + '</b></div></div>';
    }
    el.innerHTML = bar(T('sales'), g.achieved_sales, g.sales, g.proj_sales, COL.blue) + bar(T('profit'), g.achieved_profit, g.profit, g.proj_profit, COL.green) +
      '<div class="kr-gnow">' + esc(T('day_x_of_y', { x: dg(g.elapsed), y: dg(g.total) })) + '</div><div class="kr-chart kr-goalchart"></div>';
    setTimeout(function () {
      var cum = g.cum_sales, lab = g.labels, series = [{ name: T('achieved'), color: COL.blue, data: cum, area: true }];
      if (g.sales) { series.push({ name: T('goal'), color: COL.amber, data: lab.map(function (_, i) { return g.sales * (i + 1) / g.total; }), dash: true }); }
      chart($('.kr-goalchart', el), { labels: lab.map(function (x) { return dg(x); }), series: series, fmt: function (v) { return money(v); }, height: 180 });
    }, 0);
    return c;
  }

  function goalDialog(g) {
    var d = h('div', 'kr-modal', '<div class="kr-mb"><h3>' + esc(T('set_goal')) + '</h3><p class="kr-muted">' + esc(T('goal_help')) + '</p>' +
      '<label>' + esc(T('sales_goal')) + '<input type="number" min="0" step="any" id="kr-g1" value="' + (g.sales || '') + '"></label>' +
      '<label>' + esc(T('profit_goal')) + '<input type="number" min="0" step="any" id="kr-g2" value="' + (g.profit || '') + '"></label>' +
      '<div class="kr-mf"><button class="kr-btn kr-btn-p" id="kr-gs" type="button">' + esc(T('save')) + '</button><button class="kr-btn" id="kr-gc" type="button">' + esc(T('cancel')) + '</button></div></div>');
    document.body.appendChild(d);
    function close() { d.parentNode && d.parentNode.removeChild(d); }
    $('#kr-gc', d).onclick = close;
    d.addEventListener('click', function (e) { if (e.target === d) { close(); } });
    $('#kr-gs', d).onclick = function () {
      post('kando_report_goal', { sales: $('#kr-g1', d).value || 0, profit: $('#kr-g2', d).value || 0 }).then(function () { close(); load(); }).catch(function (e) { alert(e.message || T('error')); });
    };
  }

  function walletCard() {
    var w = DATA.wallet, k = DATA.kpi.cur;
    var rows = [
      [T('wallet_balance'), money(w.balance)], [T('wallet_holders'), num(w.holders) + ' / ' + num(w.users)],
      [T('pending_c2c'), num(w.pending_cnt) + ' · ' + money(w.pending_amount)], [T('stuck_orders'), num(w.stuck)]
    ];
    return card(T('wallet'), '<dl class="kr-dl">' + rows.map(function (r) { return '<dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd>'; }).join('') + '</dl><div class="kr-note">' + esc(T('wallet_note')) + '</div>', '');
  }

  function bestCard() {
    var b = DATA.best;
    function one(t, x, cls) { return x ? '<div class="kr-bd ' + cls + '"><span>' + esc(t) + '</span><b>' + esc(x.label) + '</b><em>' + money(x.amount) + ' · ' + num(x.orders) + ' ' + esc(T('orders')) + '</em></div>' : ''; }
    return card(T('best_worst'), one(T('best_day'), b.best, 'kr-bdg') + one(T('worst_day'), b.worst, 'kr-bdb'), '');
  }

  function alertsBar() {
    var a = DATA.alerts || [];
    if (!a.length) { return null; }
    var d = h('div', 'kr-alerts');
    a.forEach(function (x) {
      var p = {}; Object.keys(x.p || {}).forEach(function (k) { p[k] = (k === 'money') ? money(x.p[k]) : (typeof x.p[k] === 'number' ? dg(x.p[k] % 1 ? x.p[k].toFixed(1) : x.p[k]) : x.p[k]); });
      d.appendChild(h('div', 'kr-al kr-al-' + x.level, '<span class="kr-ic">' + ({ good: '✔', warn: '!', bad: '✖', info: 'i' }[x.level] || 'i') + '</span>' + esc(T('al_' + x.k, p))));
    });
    return d;
  }

  /* ------------------------------------------------------------------ */
  /* tabs                                                                */
  /* ------------------------------------------------------------------ */
  var TABS = {
    overview: function (box) {
      var al = alertsBar(); if (al) { box.appendChild(al); }
      box.appendChild(kpiCards(['amount', 'orders', 'profit', 'margin', 'avg', 'charges', 'new_users', 'buyers']));
      box.appendChild(trendCard());
      var g = h('div', 'kr-grid2');
      g.appendChild(goalCard()); g.appendChild(statusCard()); box.appendChild(g);
      g = h('div', 'kr-grid2'); g.appendChild(walletCard()); g.appendChild(bestCard()); box.appendChild(g);
      g = h('div', 'kr-grid2');
      g.appendChild(card(T('top_services'), tbl(T('top_services'), svcCols().slice(0, 2).concat(svcCols().slice(3, 4), svcCols().slice(5, 6), svcCols().slice(7, 8)), DATA.top_services)));
      g.appendChild(card(T('top_buyers'), tbl(T('top_buyers'), userCols(false), DATA.top_buyers)));
      box.appendChild(g);
    },
    sales: function (box) {
      box.appendChild(kpiCards(['amount', 'orders', 'profit', 'margin', 'avg', 'cost']));
      box.appendChild(trendCard());
      var S = DATA.series, ob = h('div', 'kr-chart');
      box.appendChild(card(T('orders_per_period'), ob, 'kr-wide'));
      setTimeout(function () {
        var ser = [{ name: T('orders'), color: COL.teal, data: S.orders }];
        if (S.prev && hasData(S.prev.orders)) { ser.push({ name: T('orders') + ' (' + T('prev') + ')', color: COL.gray, data: padPrev(S.prev.orders, S.labels.length), dash: true }); }
        chart(ob, { labels: S.labels, titles: S.titles, series: ser, bar: true, fmt: num, height: 220 });
      }, 0);
      var g = h('div', 'kr-grid2'); g.appendChild(statusCard()); g.appendChild(bestCard()); box.appendChild(g);
      var hm = h('div', ''), ctl = seg([['cnt', T('orders')], ['amount', T('sales')]], UI.heat, function (v) { UI.heat = v; render(); });
      box.appendChild(card(T('heatmap'), hm, 'kr-wide', ctl));
      setTimeout(function () { heatmap(hm, DATA.heat, UI.heat); }, 0);
      reg(T('heatmap'), [{ h: T('day'), v: function (r) { return r.n; } }].concat(Array.apply(null, Array(24)).map(function (_, i) { return { h: String(i), v: function (r) { return r.v[i]; } }; })), DATA.heat.rows.map(function (n, i) { return { n: n, v: DATA.heat.cnt[i] }; }));
      box.appendChild(goalCard());
    },
    charges: function (box) {
      box.appendChild(kpiCards(['charges', 'charge_cnt', 'charge_avg', 'charge_success', 'pending_amount', 'wallet_spent', 'wallet_gift', 'wallet_refund']));
      var el = h('div', 'kr-chart'), S = DATA.series;
      box.appendChild(card(T('charges_vs_sales'), el, 'kr-wide'));
      setTimeout(function () {
        chart(el, { labels: S.labels, titles: S.titles, fmt: money, series: [{ name: T('sales'), color: COL.blue, data: S.amount }, { name: T('charges'), color: COL.amber, data: S.charges }] });
      }, 0);
      var g = h('div', 'kr-grid2'), gw = h('div', '');
      g.appendChild(card(T('gateways'), gw));
      hbars(gw, DATA.gateways.map(function (x) { return { label: T('gw_' + x.k) === 'gw_' + x.k ? x.k : T('gw_' + x.k), value: x.amount, sub: num(x.cnt) + ' ' + T('tx') }; }), money, COL.amber);
      g.appendChild(walletCard()); box.appendChild(g);
      box.appendChild(card(T('top_chargers'), tbl(T('top_chargers'), userCols(true), DATA.top_chargers)));
      var LT = function (t) { var k = 'lt_' + t; return T(k) === k ? t : T(k); };
      var cols = [
        { h: T('type'), v: function (r) { return LT(r.type); } }, { h: T('order_type'), v: function (r) { return r.order_type || '—'; } },
        { h: T('gateway'), v: function (r) { var k = 'gw_' + r.gateway; return r.gateway ? (T(k) === k ? r.gateway : T(k)) : '—'; } },
        { h: T('status'), raw: 1, v: function (r) { return '<span class="kr-pill kr-ps' + r.status + '">' + esc(T('ps_' + (r.status === 1 || r.status === 2 ? r.status : 0))) + '</span>'; }, x: function (r) { return T('ps_' + (r.status === 1 || r.status === 2 ? r.status : 0)); } },
        { h: T('count'), num: 1, v: function (r) { return num(r.cnt); }, x: function (r) { return r.cnt; } },
        { h: T('amount'), num: 1, v: function (r) { return money(r.amount); }, x: function (r) { return r.amount; } }
      ];
      box.appendChild(card(T('ledger'), table(cols, DATA.ledger), 'kr-wide')); reg(T('ledger'), cols, DATA.ledger);
      box.appendChild(h('div', 'kr-note', T('ledger_note')));
    },
    services: function (box) {
      box.appendChild(kpiCards(['amount', 'orders', 'profit', 'margin']));
      var map = { amount: DATA.by_amount, profit: DATA.by_profit, qty: DATA.by_qty };
      var el = h('div', '');
      var ctl = seg([['amount', T('by_sales')], ['profit', T('by_profit')], ['qty', T('by_qty')]], UI.rank, function (v) { UI.rank = v; render(); });
      box.appendChild(card(T('top_services'), el, 'kr-wide', ctl));
      var rows = map[UI.rank] || [];
      hbars(el, rows.map(function (r) { return { label: r.name || ('#' + r.id), value: UI.rank === 'qty' ? r.qty : r[UI.rank], sub: (r.category || '') + ' · ' + num(r.cnt) + ' ' + T('orders') }; }), UI.rank === 'qty' ? num : money, COL.blue);
      var g = h('div', 'kr-grid2'), cat = h('div', '');
      g.appendChild(card(T('categories'), cat));
      setTimeout(function () { donut(cat, DATA.categories.slice(0, 8).map(function (c, i) { return { label: c.name || T('uncategorized'), value: c.amount, cnt: c.cnt, profit: c.profit, color: PALETTE[i % 8] }; }), compact(DATA.categories.reduce(function (a, c) { return a + c.amount; }, 0)), T('sales'), function (p) { return money(p.value); }); }, 0);
      var cc = [{ h: T('category'), v: function (r) { return r.name || T('uncategorized'); } }, { h: T('orders'), num: 1, v: function (r) { return num(r.cnt); }, x: function (r) { return r.cnt; } }, { h: T('sales'), num: 1, v: function (r) { return money(r.amount); }, x: function (r) { return r.amount; } }, { h: T('profit'), num: 1, v: function (r) { return money(r.profit); }, x: function (r) { return r.profit; } }];
      g.appendChild(card(T('categories'), tbl(T('categories'), cc, DATA.categories)));
      box.appendChild(g);
      box.appendChild(card(T('best_services'), tbl(T('best_services'), svcCols(), DATA.by_amount), 'kr-wide'));
      if (DATA.losers && DATA.losers.length) { box.appendChild(card(T('losers'), tbl(T('losers'), svcCols(), DATA.losers), 'kr-wide kr-warn')); }
    },
    users: function (box) {
      box.appendChild(kpiCards(['new_users', 'buyers', 'chargers', 'avg']));
      var el = h('div', 'kr-chart'), S = DATA.series;
      box.appendChild(card(T('new_users_trend'), el, 'kr-wide'));
      setTimeout(function () { chart(el, { labels: S.labels, titles: S.titles, series: [{ name: T('new_users'), color: COL.pink, data: S.new_users }], bar: true, fmt: num, height: 200 }); }, 0);
      var L = DATA.loyalty, lc = h('div', '');
      if (L.available) {
        lc.innerHTML = '<div class="kr-loy"><div><b>' + num(L['new']) + '</b><span>' + esc(T('first_time_buyers')) + '</span></div><div><b>' + num(L.returning) + '</b><span>' + esc(T('returning_buyers')) + '</span></div><div><b>' + (L.retention == null ? '—' : pct(L.retention)) + '</b><span>' + esc(T('retention')) + '</span></div></div><div class="kr-note">' + esc(T('retention_note')) + '</div>';
      } else {
        lc.innerHTML = '<p class="kr-muted">' + esc(T('loyalty_wait')) + '</p>';
      }
      box.appendChild(card(T('loyalty'), lc));
      var g = h('div', 'kr-grid2');
      g.appendChild(card(T('top_buyers'), tbl(T('top_buyers'), userCols(false), DATA.top_buyers)));
      g.appendChild(card(T('top_chargers'), tbl(T('top_chargers'), userCols(true), DATA.top_chargers)));
      box.appendChild(g);
    }
  };

  /* ------------------------------------------------------------------ */
  /* filter bar + shell                                                  */
  /* ------------------------------------------------------------------ */
  function filterBar() {
    var m = META, r = m.range, jal = m.jalali;
    var bar = h('div', 'kr-filter');
    var presets = [['today', 'p_today'], ['yesterday', 'p_yesterday'], ['7d', 'p_7d'], ['30d', 'p_30d'], ['month', 'p_month'], ['last_month', 'p_last_month'], ['year', 'p_year'], ['last_year', 'p_last_year']];
    var pw = h('div', 'kr-presets');
    presets.forEach(function (p) {
      var b = h('button', 'kr-chip' + (STATE.preset === p[0] ? ' on' : ''), esc(T(p[1]))); b.type = 'button';
      b.onclick = function () { STATE.preset = p[0]; load(); }; pw.appendChild(b);
    });
    bar.appendChild(pw);
    var row = h('div', 'kr-frow');
    // year / month
    var ys = '<option value="">' + esc(T('year')) + '</option>', ms = '<option value="">' + esc(T('month')) + '</option><option value="0">' + esc(T('whole_year')) + '</option>';
    m.years.forEach(function (y) { ys += '<option value="' + y.y + '"' + (+r.y === y.y && (STATE.preset === 'ym' || r.kind === 'month' || r.kind === 'year') ? ' selected' : '') + '>' + dg(y.y) + '</option>'; });
    m.months.forEach(function (n, i) { ms += '<option value="' + (i + 1) + '"' + (+r.m === i + 1 && r.kind === 'month' ? ' selected' : '') + '>' + esc(n) + '</option>'; });
    var sy = h('select', 'kr-sel', ys), sm = h('select', 'kr-sel', ms);
    function applyYM() { if (!sy.value) { return; } STATE.preset = 'ym'; STATE.y = +sy.value; STATE.m = sm.value === '' ? (+r.m || 1) : +sm.value; load(); }
    sy.onchange = applyYM; sm.onchange = applyYM;
    var g1 = h('div', 'kr-fg'); g1.appendChild(sy); g1.appendChild(sm); row.appendChild(g1);
    // custom range
    var f = h('input', 'kr-in'), t = h('input', 'kr-in');
    f.id = 'kr-from'; t.id = 'kr-to';
    if (jal) { f.type = t.type = 'text'; f.placeholder = t.placeholder = '1405/01/01'; f.value = r.a_in; t.value = r.b_in; f.dir = t.dir = 'ltr'; f.autocomplete = t.autocomplete = 'off'; } else { f.type = t.type = 'date'; f.value = r.a; t.value = r.b; }
    var go = h('button', 'kr-btn kr-btn-p', esc(T('apply'))); go.type = 'button';
    go.onclick = function () { STATE.preset = 'custom'; STATE.from = f.value; STATE.to = t.value; load(); };
    var g2 = h('div', 'kr-fg'); g2.appendChild(h('span', 'kr-lbl', esc(T('from')))); g2.appendChild(f); g2.appendChild(h('span', 'kr-lbl', esc(T('to')))); g2.appendChild(t); g2.appendChild(go); row.appendChild(g2);
    // compare
    var cs = h('select', 'kr-sel', '<option value="prev">' + esc(T('cmp_prev')) + '</option><option value="yoy">' + esc(T('cmp_yoy')) + '</option><option value="none">' + esc(T('cmp_none')) + '</option>');
    cs.value = STATE.cmp || 'prev'; cs.onchange = function () { STATE.cmp = cs.value; load(); };
    var g3 = h('div', 'kr-fg'); g3.appendChild(h('span', 'kr-lbl', esc(T('compare')))); g3.appendChild(cs); row.appendChild(g3);
    bar.appendChild(row);
    var info = '<b>' + esc(dg(r.label)) + '</b>';
    if (r.through && r.through < r.b) { info += ' <span class="kr-muted">(' + esc(T('until_today', { d: dg(META.today) })) + ')</span>'; }
    if (m.compare) { info += ' <span class="kr-muted">· ' + esc(T('vs')) + ' ' + esc(dg(m.compare.label)) + '</span>'; }
    bar.appendChild(h('div', 'kr-range', info));
    return bar;
  }

  /* دیت‌پیکر شمسی قالب (<samyar-datepicker>): مقدار شمسی در همان input دیده می‌شود، پس فیلد مخفی لازم نیست */
  function initPickers() {
    if (!META || !META.jalali || !window.customElements || !customElements.get('samyar-datepicker')) { return; }
    [['#kr-from', 'kr-from-h'], ['#kr-to', 'kr-to-h']].forEach(function (p) {
      var el = document.createElement('samyar-datepicker');
      el.setAttribute('target', p[0]); el.setAttribute('format', 'YYYY/MM/DD'); el.setAttribute('hide-sub-dates', '');
      var hid = document.createElement('input'); hid.type = 'hidden'; hid.id = p[1];
      el.setAttribute('hidden-target', '#' + p[1]);
      var host = document.querySelector(p[0]); if (host && host.parentNode) { host.parentNode.appendChild(hid); host.parentNode.appendChild(el); }
    });
  }

  function header() {
    var d = h('div', 'kr-head');
    var tabs = h('nav', 'kr-tabs');
    ['overview', 'sales', 'charges', 'services', 'users'].forEach(function (k) {
      var b = h('button', 'kr-tab' + (STATE.tab === k ? ' on' : ''), esc(T('tab_' + k))); b.type = 'button';
      b.onclick = function () { STATE.tab = k; load(); }; tabs.appendChild(b);
    });
    d.appendChild(tabs);
    var act = h('div', 'kr-acts');
    var csv = h('button', 'kr-btn', esc(T('csv'))); csv.type = 'button'; csv.onclick = exportCsv;
    var pr = h('button', 'kr-btn', esc(T('print'))); pr.type = 'button'; pr.onclick = function () { window.print(); };
    var rb = h('button', 'kr-btn', esc(T('rebuild'))); rb.type = 'button'; rb.title = T('rebuild_help'); rb.onclick = rebuild;
    act.appendChild(csv); act.appendChild(pr); act.appendChild(rb); d.appendChild(act);
    return d;
  }

  function exportCsv() {
    var out = [];
    function cell(v) { v = v == null ? '' : String(v); return /[",\n;]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }
    out.push([T('tab_' + STATE.tab), META.range.label, META.range.a + ' → ' + (META.range.through || META.range.b)].map(cell).join(','));
    var k = DATA.kpi.cur; out.push('');
    out.push(Object.keys(KDEF).filter(function (x) { return k[x] != null; }).map(function (x) { return cell(T(KDEF[x][0])); }).join(','));
    out.push(Object.keys(KDEF).filter(function (x) { return k[x] != null; }).map(function (x) { return cell(typeof k[x] === 'number' ? +k[x].toFixed(2) : k[x]); }).join(','));
    var S = DATA.series; out.push(''); out.push(cell(T('trend')));
    out.push([T('date'), T('orders'), T('sales'), T('cost'), T('profit'), T('charges'), T('new_users')].map(cell).join(','));
    S.titles.forEach(function (tt, i) { out.push([tt, S.orders[i], S.amount[i], S.cost[i], S.profit[i], S.charges[i], S.new_users[i]].map(cell).join(',')); });
    EXPORT.forEach(function (t) {
      out.push(''); out.push(cell(t.title)); out.push(t.head.map(cell).join(','));
      t.rows.forEach(function (r) { out.push(r.map(cell).join(',')); });
    });
    var blob = new Blob(['﻿' + out.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'report-' + STATE.tab + '-' + META.range.a + '_' + (META.range.through || META.range.b) + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  }

  function pendingView(p) {
    var done = p.total ? Math.round((p.total - p.missing) / p.total * 100) : 0;
    var d = h('div', 'kr-pending', '<div class="kr-spin"></div><h3>' + esc(T('building')) + '</h3><p>' + esc(T('building_help')) + '</p><div class="kr-pbar"><div style="width:' + done + '%"></div></div><small>' + esc(T('days_left', { n: dg(p.missing) })) + '</small>');
    return d;
  }

  function render() {
    hideTip();
    EXPORT = [];
    root.className = 'kr-root' + (META && META.rtl ? ' kr-rtl' : '');
    root.setAttribute('dir', META && META.rtl ? 'rtl' : 'ltr');
    root.innerHTML = '';
    root.appendChild(header());
    root.appendChild(filterBar());
    initPickers();
    var box = h('div', 'kr-body');
    root.appendChild(box);
    if (DATA && DATA.pending) { box.appendChild(pendingView(DATA.pending)); return; }
    if (!DATA || !DATA.kpi) { box.appendChild(h('div', 'kr-loading', esc(T('loading')))); return; }
    if (!META.history_done) { box.appendChild(h('div', 'kr-al kr-al-info', '<span class="kr-ic">i</span>' + esc(T('history_running')))); }
    (TABS[STATE.tab] || TABS.overview)(box);
  }

  /* ------------------------------------------------------------------ */
  /* data                                                                */
  /* ------------------------------------------------------------------ */
  function post(action, data) {
    var fd = new FormData();
    fd.append('action', action); fd.append('nonce', C.nonce);
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j || !j.success) { throw new Error((j && j.data && j.data.message) || T('error')); }
      return j.data;
    });
  }

  function syncUrl() {
    try {
      var u = new URL(window.location.href), q = u.searchParams;
      ['tab', 'preset', 'y', 'm', 'from', 'to', 'cmp'].forEach(function (k) { q.delete('r_' + k); });
      q.set('r_tab', STATE.tab); q.set('r_preset', STATE.preset); q.set('r_cmp', STATE.cmp);
      if (STATE.preset === 'ym') { q.set('r_y', STATE.y); q.set('r_m', STATE.m); }
      if (STATE.preset === 'custom') { q.set('r_from', STATE.from); q.set('r_to', STATE.to); }
      history.replaceState(null, '', u.toString());
    } catch (e) { /* ignore */ }
  }

  function load(quiet) {
    clearTimeout(POLL);
    var id = ++SEQ;
    if (!quiet) { DATA = null; if (META) { render(); } else { root.innerHTML = '<div class="kr-loading">' + esc(T('loading')) + '</div>'; } }
    syncUrl();
    post('kando_report_data', { tab: STATE.tab, preset: STATE.preset, y: STATE.y, m: STATE.m, from: STATE.from, to: STATE.to, cmp: STATE.cmp }).then(function (d) {
      if (id !== SEQ) { return; }
      META = d.meta; DATA = d;
      // keep the filter state in sync with what the server actually resolved
      STATE.preset = d.meta.range.preset; if (d.meta.range.kind === 'month' || d.meta.range.kind === 'year') { STATE.y = d.meta.range.y; STATE.m = d.meta.range.m; }
      if (d.pending) { render(); POLL = setTimeout(function () { load(true); }, 1500); return; }
      render();
    }).catch(function (e) {
      if (id !== SEQ) { return; }
      root.innerHTML = '<div class="kr-al kr-al-bad">' + esc(e.message || T('error')) + ' <button class="kr-btn" type="button" id="kr-retry">' + esc(T('retry')) + '</button></div>';
      var b = $('#kr-retry'); if (b) { b.onclick = function () { load(); }; }
    });
  }

  function rebuild() {
    if (!window.confirm(T('rebuild_confirm'))) { return; }
    post('kando_report_rebuild', { preset: STATE.preset, y: STATE.y, m: STATE.m, from: STATE.from, to: STATE.to }).then(function () { load(); }).catch(function (e) { alert(e.message); });
  }

  window.addEventListener('resize', (function () { var t; return function () { clearTimeout(t); t = setTimeout(function () { if (DATA && DATA.kpi) { render(); } }, 200); }; })());
  load();
})();
