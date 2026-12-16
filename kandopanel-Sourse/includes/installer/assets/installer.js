/* Kando installer wizard - vanilla js, no dependencies. */
(function () {
	'use strict';

	var C = window.KandoInst || {};
	var T = C.i18n || {};

	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

	var stepIds = $$('#kinst-steps li').map(function (li) { return li.getAttribute('data-step'); });
	var visited = {};
	var busy = false;
	var current = '';
	var finished = false;
	var pollTimer = null;
	var pollCount = 0;

	var state = {
		license: !$('#kinst-license-ok').hidden,
		demo: '',
		imported: false,
		cron: false
	};

	/* ---------------------------------------------------------------- helpers */

	function post(action, data) {
		var fd = new FormData();
		fd.append('action', 'kando_inst_' + action);
		fd.append('nonce', C.nonce);

		Object.keys(data || {}).forEach(function (k) {
			var v = data[k];
			if (Array.isArray(v)) {
				v.forEach(function (x) { fd.append(k + '[]', x); });
			} else {
				fd.append(k, v);
			}
		});

		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.text(); })
			.then(function (t) {
				try { return JSON.parse(t); } catch (e) { return { success: false, data: { message: T.networkErr } }; }
			})
			.catch(function () { return { success: false, data: { message: T.networkErr } }; });
	}

	function msgOf(res) {
		return (res && res.data && res.data.message) || T.networkErr;
	}

	function setMsg(el, text, kind) {
		el.textContent = text || '';
		el.className = 'k-msg' + (kind ? ' is-' + kind : '');
	}

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}
		return new Promise(function (resolve, reject) {
			var ta = document.createElement('textarea');
			ta.value = text;
			ta.style.cssText = 'position:fixed;top:-100px;opacity:0';
			document.body.appendChild(ta);
			ta.select();
			try { document.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
			document.body.removeChild(ta);
		});
	}

	function flash(btn, text) {
		var old = btn.getAttribute('data-old') || btn.textContent;
		btn.setAttribute('data-old', old);
		btn.textContent = text;
		clearTimeout(btn._t);
		btn._t = setTimeout(function () { btn.textContent = old; btn.removeAttribute('data-old'); }, 1400);
	}

	/* ---------------------------------------------------------------- navigation */

	function go(id) {
		if (stepIds.indexOf(id) < 0 || busy) { return; }

		current = id;
		visited[id] = true;

		$$('.k-step').forEach(function (s) { s.hidden = s.getAttribute('data-step') !== id; });

		var idx = stepIds.indexOf(id);
		$$('#kinst-steps li').forEach(function (li, i) {
			li.classList.toggle('is-current', i === idx);
			li.classList.toggle('is-done', i < idx);
			li.classList.toggle('is-seen', !!visited[li.getAttribute('data-step')]);
		});
		$('#kinst-bar').style.width = ((idx + 1) / stepIds.length * 100) + '%';

		var cur = $('#kinst-steps li.is-current');
		if (cur && cur.scrollIntoView) { cur.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' }); }

		try { history.replaceState(null, '', '#' + id); } catch (e) { /* ignore */ }
		window.scrollTo(0, 0);

		stopPolling();
		if (id === 'cron') { startPolling(); }
		if (id === 'ready') { buildSummary(); }
	}

	function move(dir) {
		go(stepIds[stepIds.indexOf(current) + dir]);
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-go]');
		if (b) { e.preventDefault(); move(b.getAttribute('data-go') === 'next' ? 1 : -1); return; }

		var li = e.target.closest('#kinst-steps li');
		if (li && visited[li.getAttribute('data-step')]) { go(li.getAttribute('data-step')); }
	});

	window.addEventListener('beforeunload', function (e) {
		if (busy) { e.preventDefault(); e.returnValue = T.leave; return T.leave; }
	});

	/* ---------------------------------------------------------------- license */

	(function () {
		var input = $('#kinst-license');
		var btn = $('#kinst-license-btn');
		var msg = $('#kinst-license-msg');

		function activate() {
			var key = input.value.replace(/\s+/g, '');
			if (!key) { input.focus(); return; }

			btn.disabled = true;
			setMsg(msg, T.working);

			post('license', { license_key: key }).then(function (res) {
				btn.disabled = false;

				if (res.success) {
					state.license = true;
					setMsg(msg, res.data.message, 'ok');
					$('#kinst-license-ok').hidden = false;
					$('#kinst-license-form').hidden = true;
					btn.hidden = true;
					$('#kinst-license-skip').hidden = true;
					$('#kinst-license-next').hidden = false;
				} else {
					setMsg(msg, msgOf(res), 'bad');
				}
			});
		}

		btn.addEventListener('click', activate);
		input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); activate(); } });
	})();

	/* ---------------------------------------------------------------- plugins */

	(function () {
		var list = $('#kinst-plugins');
		var installBtn = $('#kinst-plugins-btn');
		var skipBtn = $('#kinst-plugins-skip');
		var items = $$('li', list);

		function label(li) {
			var s = li.getAttribute('data-state');
			var el = $('.k-state', li);
			el.textContent = T[s] || (s === 'failed' ? T.failed : '');
			el.className = 'k-state is-' + s;
		}

		function pending() {
			return items.filter(function (li) {
				return $('input', li).checked && li.getAttribute('data-state') !== 'active';
			});
		}

		function refresh() {
			var p = pending();
			installBtn.hidden = p.length === 0;
			skipBtn.textContent = p.length === 0 ? T.next : skipBtn.getAttribute('data-skip');
			skipBtn.className = 'k-btn' + (p.length === 0 ? ' k-primary' : '');
		}

		skipBtn.setAttribute('data-skip', skipBtn.textContent);
		items.forEach(label);
		refresh();
		list.addEventListener('change', refresh);

		installBtn.addEventListener('click', function () {
			var queue = pending();
			var failed = 0;
			if (!queue.length) { return; }

			busy = true;
			installBtn.disabled = true;
			skipBtn.disabled = true;
			$$('input', list).forEach(function (i) { i.disabled = true; });

			(function next() {
				var li = queue.shift();

				if (!li) {
					busy = false;
					installBtn.disabled = false;
					skipBtn.disabled = false;
					items.forEach(function (x) { $('input', x).disabled = x.getAttribute('data-required') === '1'; });
					installBtn.textContent = failed ? T.retry : installBtn.textContent;
					refresh();
					return;
				}

				var err = $('.k-err', li);
				err.hidden = true;
				li.setAttribute('data-state', 'working');
				$('.k-state', li).textContent = T.installing;
				$('.k-state', li).className = 'k-state is-working';

				post('plugin', { slug: li.getAttribute('data-slug') }).then(function (res) {
					if (res.success) {
						li.setAttribute('data-state', 'active');
					} else {
						failed++;
						li.setAttribute('data-state', 'failed');
						err.textContent = msgOf(res);
						err.hidden = false;
					}
					label(li);
					next();
				});
			})();
		});
	})();

	/* ---------------------------------------------------------------- demo */

	(function () {
		var grid = $('#kinst-demos');
		if (!grid) { return; }

		var parts = $('#kinst-parts');
		var warn = $('#kinst-demo-warn');
		var importBtn = $('#kinst-import-btn');
		var skipBtn = $('#kinst-demo-skip');
		var nextBtn = $('#kinst-demo-next');
		var backBtn = $('#kinst-demo-back');
		var progress = $('#kinst-import');
		var msg = $('#kinst-import-msg');
		var chips = $('#kinst-chips');

		function selected() {
			var r = $('input[name="kinst-demo"]:checked', grid);
			return r ? r.value : '';
		}

		function onSelect() {
			var r = $('input[name="kinst-demo"]:checked', grid);
			$$('.k-demo', grid).forEach(function (c) { c.classList.toggle('is-on', c.contains(r)); });
			if (!r) { return; }

			var card = r.closest('.k-demo');
			var hasEl = card.getAttribute('data-home') === '1' || card.getAttribute('data-footer') === '1';
			var hasPages = card.getAttribute('data-pages') === '1';

			$('[data-part="elementor"]', parts).hidden = !hasEl;
			$('[data-part="pages"]', parts).hidden = !hasPages;

			parts.hidden = false;
			warn.hidden = false;
			importBtn.disabled = false;
		}

		grid.addEventListener('change', onSelect);

		if (chips) {
			chips.addEventListener('click', function (e) {
				var b = e.target.closest('button');
				if (!b) { return; }
				var tag = b.getAttribute('data-tag');

				$$('button', chips).forEach(function (x) { x.classList.toggle('is-on', x === b); });
				$$('.k-demo', grid).forEach(function (c) {
					var tags = (c.getAttribute('data-tags') || '').split(',');
					c.hidden = !!tag && tags.indexOf(tag) < 0;
				});
			});
		}

		function lock(on) {
			busy = on;
			importBtn.disabled = on;
			skipBtn.disabled = on;
			backBtn.disabled = on;
			$$('input', grid).forEach(function (i) { i.disabled = on; });
			parts.disabled = on;
		}

		function chosenParts() {
			return $$('label:not([hidden]) input:checked', parts).map(function (i) { return i.value; });
		}

		function setRow(li, status, text) {
			li.className = 'is-' + status;
			var s = $('small', li);
			s.textContent = text || '';
		}

		function run(demo, ps, ids, i) {
			if (i >= ids.length) {
				lock(false);
				importBtn.hidden = true;
				skipBtn.hidden = true;
				nextBtn.hidden = false;
				state.imported = true;
				state.demo = $('.k-demo.is-on strong', grid).textContent;
				setMsg(msg, T.done, 'ok');
				return;
			}

			var li = $('li[data-id="' + ids[i] + '"]', progress);
			setRow(li, 'work', T.working);

			post('import', { demo: demo, parts: ps, step: ids[i] }).then(function (res) {
				if (res.success) {
					setRow(li, 'ok', res.data.note || '');
					run(demo, ps, ids, i + 1);
				} else {
					setRow(li, 'bad', msgOf(res));
					lock(false);
					importBtn.textContent = T.retry;
					importBtn._resume = { demo: demo, ps: ps, ids: ids, i: i };
					setMsg(msg, T.failed, 'bad');
				}
			});
		}

		importBtn.addEventListener('click', function () {
			setMsg(msg, '');

			if (importBtn._resume) {
				var r = importBtn._resume;
				importBtn._resume = null;
				lock(true);
				run(r.demo, r.ps, r.ids, r.i);
				return;
			}

			var demo = selected();
			if (!demo) { setMsg(msg, T.pickDemo, 'bad'); return; }

			var ps = chosenParts();
			lock(true);

			post('import', { demo: demo, parts: ps }).then(function (res) {
				if (!res.success) { lock(false); setMsg(msg, msgOf(res), 'bad'); return; }

				var steps = res.data.steps || {};
				var ids = Object.keys(steps);

				if (!ids.length) { lock(false); setMsg(msg, T.pickDemo, 'bad'); return; }

				progress.innerHTML = '';
				ids.forEach(function (id) {
					var li = document.createElement('li');
					li.setAttribute('data-id', id);
					li.className = 'is-wait';
					var b = document.createElement('b');
					var t = document.createElement('span');
					t.textContent = steps[id];
					var s = document.createElement('small');
					li.appendChild(b); li.appendChild(t); li.appendChild(s);
					progress.appendChild(li);
				});
				progress.hidden = false;

				run(demo, ps, ids, 0);
			});
		});
	})();

	/* ---------------------------------------------------------------- cron */

	(function () {
		var list = $('#kinst-cron');
		var modeBox = $('#kinst-mode');
		var statusBox = $('#kinst-cron-status');

		function mode() { return list.getAttribute('data-mode'); }

		function valueOf(li, kind) {
			if (kind === 'schedule') { return li.getAttribute('data-schedule'); }
			return li.getAttribute(mode() === 'cmd' ? 'data-cmd' : 'data-url');
		}

		function render() {
			$$('li', list).forEach(function (li) {
				$('[data-value]', li).textContent = valueOf(li, 'value');
			});
		}

		modeBox.addEventListener('click', function (e) {
			var b = e.target.closest('button');
			if (!b) { return; }
			$$('button', modeBox).forEach(function (x) { x.classList.toggle('is-on', x === b); });
			list.setAttribute('data-mode', b.getAttribute('data-mode'));
			render();
		});

		list.addEventListener('click', function (e) {
			var b = e.target.closest('[data-copy]');
			if (!b) { return; }
			var li = b.closest('li');
			copyText(valueOf(li, b.getAttribute('data-copy'))).then(function () { flash(b, T.copied); });
		});

		$('#kinst-cron-copyall').addEventListener('click', function () {
			var btn = this;
			var lines = $$('li', list).map(function (li) {
				return mode() === 'cmd' ? li.getAttribute('data-schedule') + ' ' + li.getAttribute('data-cmd') : '# ' + li.getAttribute('data-label') + '\n' + li.getAttribute('data-url');
			});
			copyText(lines.join('\n')).then(function () { flash(btn, T.copied); });
		});

		$('#kinst-cron-newkey').addEventListener('click', function () {
			if (!window.confirm(T.confirmKey)) { return; }
			var btn = this;
			btn.disabled = true;

			post('cron_key').then(function (res) {
				if (res.success) { window.location.hash = 'cron'; window.location.reload(); return; }
				btn.disabled = false;
				window.alert(msgOf(res));
			});
		});

		$('#kinst-hosts').addEventListener('click', function (e) {
			var b = e.target.closest('button');
			if (!b) { return; }
			var host = b.getAttribute('data-host');
			$$('#kinst-hosts button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
			$$('.k-tabpane').forEach(function (p) { p.hidden = p.getAttribute('data-host') !== host; });
		});

		window.kinstPoll = function () {
			post('cron_status').then(function (res) {
				if (!res.success) { return; }
				var seen = res.data.seen || [];

				$$('li', list).forEach(function (li) {
					$('.k-dot', li).classList.toggle('is-on', seen.indexOf(li.getAttribute('data-type')) >= 0);
				});

				if (seen.length) {
					state.cron = true;
					statusBox.classList.add('k-ok');
					$('[data-text]', statusBox).textContent = T.cronOk;
					$('.k-spin', statusBox).hidden = true;
				}
			});
		};
	})();

	function startPolling() {
		pollCount = 0;
		window.kinstPoll();
		pollTimer = setInterval(function () {
			if (++pollCount > 60) { stopPolling(); return; }
			window.kinstPoll();
		}, 10000);
	}

	function stopPolling() {
		if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
	}

	/* ---------------------------------------------------------------- ready */

	function buildSummary() {
		var box = $('#kinst-summary');
		var elementor = $('#kinst-plugins li[data-slug="elementor"]');
		var rows = [
			[T.sumLicense, state.license],
			[T.sumPlugins, !!elementor && elementor.getAttribute('data-state') === 'active'],
			[state.imported ? T.sumDemo + ': ' + state.demo : T.sumDemo, state.imported],
			[T.sumCron, state.cron]
		];

		box.innerHTML = '';
		rows.forEach(function (r) {
			var li = document.createElement('li');
			li.className = r[1] ? 'is-ok' : 'is-skip';
			var i = document.createElement('i');
			var s = document.createElement('span');
			s.textContent = r[0];
			var e = document.createElement('em');
			e.textContent = r[1] ? T.done : T.skipped;
			li.appendChild(i); li.appendChild(s); li.appendChild(e);
			box.appendChild(li);
		});

		$$('[data-needs-license]').forEach(function (a) { a.hidden = !state.license; });

		if (!finished) {
			finished = true;
			post('finish');
		}
	}

	/* ---------------------------------------------------------------- start */

	var start = (window.location.hash || '').replace('#', '');
	stepIds.forEach(function (id) { if (stepIds.indexOf(id) <= stepIds.indexOf(start)) { visited[id] = true; } });
	go(stepIds.indexOf(start) >= 0 ? start : stepIds[0]);
})();
