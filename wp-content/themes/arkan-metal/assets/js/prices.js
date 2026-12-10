/* Arkan Metal – price history chart (dependency-free SVG). Data from /wp-json/arkan/v1/prices/{id}/history */
(function () {
	'use strict';
	var root = document.querySelector('[data-am-chart]');
	if (!root || !window.ArkanPrices) { return; }
	var sel = root.querySelector('[data-am-chart-inst]');
	var fromEl = root.querySelector('[data-am-chart-from]');
	var toEl = root.querySelector('[data-am-chart-to]');
	var canvas = root.querySelector('[data-am-chart-canvas]');
	var note = root.querySelector('[data-am-chart-note]');
	if (!sel || !sel.options.length) { return; }

	var fmt = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
	var dateFmt = new Intl.DateTimeFormat('ar-EG', { day: 'numeric', month: 'short' });
	var fullFmt = new Intl.DateTimeFormat('ar-EG', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });

	function iso(d) { return d.toISOString().slice(0, 10); }

	function empty(msg) {
		canvas.innerHTML = '<div class="am-chart__empty"></div>';
		canvas.firstChild.textContent = msg;
	}

	function draw(data) {
		var pts = data.points;
		if (!pts.length) { empty('لا توجد أسعار مسجلة لهذا المؤشر في الفترة المحددة.'); note.textContent = ''; return; }
		var W = 900, H = 320, P = { t: 16, r: 16, b: 34, l: 64 };
		var xs = pts.map(function (p) { return new Date(p.t).getTime(); });
		var ys = pts.map(function (p) { return p.v; });
		var minX = Math.min.apply(null, xs), maxX = Math.max.apply(null, xs);
		var minY = Math.min.apply(null, ys), maxY = Math.max.apply(null, ys);
		if (minX === maxX) { minX -= 43200000; maxX += 43200000; }
		var pad = (maxY - minY) * 0.12 || maxY * 0.02 || 1;
		minY -= pad; maxY += pad;
		var rtl = document.documentElement.dir === 'rtl';
		function x(v) { var r = (v - minX) / (maxX - minX); return rtl ? W - P.r - r * (W - P.l - P.r) : P.l + r * (W - P.l - P.r); }
		function y(v) { return P.t + (1 - (v - minY) / (maxY - minY)) * (H - P.t - P.b); }

		var up = ys[ys.length - 1] >= ys[0];
		var color = up ? '#12814A' : '#C2362F';
		var line = pts.map(function (p, i) { return (i ? 'L' : 'M') + x(xs[i]).toFixed(1) + ' ' + y(p.v).toFixed(1); }).join(' ');
		var area = line + ' L' + x(xs[xs.length - 1]).toFixed(1) + ' ' + (H - P.b) + ' L' + x(xs[0]).toFixed(1) + ' ' + (H - P.b) + ' Z';

		var grid = '', i, v, gy;
		for (i = 0; i <= 4; i++) {
			v = minY + (maxY - minY) * i / 4; gy = y(v);
			grid += '<line x1="' + P.l + '" x2="' + (W - P.r) + '" y1="' + gy + '" y2="' + gy + '" stroke="#E2E6EA"/>';
			grid += '<text x="' + (rtl ? W - 4 : 4) + '" y="' + (gy + 4) + '" font-size="12" fill="#5F6B77" text-anchor="' + (rtl ? 'end' : 'start') + '">' + fmt.format(v) + '</text>';
		}
		var ticks = '', n = Math.min(6, pts.length);
		for (i = 0; i < n; i++) {
			var idx = Math.round(i * (pts.length - 1) / Math.max(1, n - 1));
			ticks += '<text x="' + x(xs[idx]) + '" y="' + (H - 10) + '" font-size="12" fill="#5F6B77" text-anchor="middle">' + dateFmt.format(new Date(xs[idx])) + '</text>';
		}
		var dots = pts.length <= 60 ? pts.map(function (p, i) {
			return '<circle cx="' + x(xs[i]) + '" cy="' + y(p.v) + '" r="3.5" fill="#fff" stroke="' + color + '" stroke-width="2"/>';
		}).join('') : '';

		canvas.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="رسم بياني لتاريخ سعر ' + data.instrument.title.replace(/"/g, '') + '">' +
			'<defs><linearGradient id="amg" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity=".18"/><stop offset="1" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>' +
			grid + '<path d="' + area + '" fill="url(#amg)"/><path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="2.5" stroke-linejoin="round"/>' + dots + ticks +
			'<line data-cursor x1="0" x2="0" y1="' + P.t + '" y2="' + (H - P.b) + '" stroke="#AEB6BF" stroke-dasharray="4 4" visibility="hidden"/></svg>' +
			'<div class="am-chart__tip" hidden></div>';

		var svg = canvas.querySelector('svg'), tip = canvas.querySelector('.am-chart__tip'), cursor = svg.querySelector('[data-cursor]');
		svg.addEventListener('mousemove', function (e) {
			var rect = svg.getBoundingClientRect();
			var mx = (e.clientX - rect.left) / rect.width * W;
			var best = 0, bd = Infinity;
			xs.forEach(function (xv, k) { var d = Math.abs(x(xv) - mx); if (d < bd) { bd = d; best = k; } });
			var px = x(xs[best]), py = y(ys[best]);
			cursor.setAttribute('x1', px); cursor.setAttribute('x2', px); cursor.setAttribute('visibility', 'visible');
			tip.hidden = false;
			tip.textContent = fmt.format(ys[best]) + ' ' + data.unit_label + ' – ' + fullFmt.format(new Date(xs[best]));
			tip.style.left = (px / W * rect.width) + 'px';
			tip.style.top = (py / H * rect.height) + 'px';
		});
		svg.addEventListener('mouseleave', function () { tip.hidden = true; cursor.setAttribute('visibility', 'hidden'); });

		var first = ys[0], last = ys[ys.length - 1];
		var pct = first ? ((last - first) / first * 100) : 0;
		note.textContent = 'عدد السجلات: ' + pts.length + ' · التغير في الفترة: ' + (pct >= 0 ? '+' : '') + pct.toFixed(2) + '% · الوحدة: ' + data.unit_label +
			(data.converted ? ' (قيم محوّلة حسابيًا)' : '') + ' · الحالة: ' + data.instrument.status_label;
	}

	function load() {
		var url = window.ArkanPrices.rest + 'prices/' + encodeURIComponent(sel.value) + '/history?from=' + fromEl.value + '&to=' + toEl.value;
		if (root.dataset.unit) { url += '&unit=' + root.dataset.unit; }
		if (root.dataset.currency) { url += '&currency=' + root.dataset.currency; }
		empty('جارٍ تحميل البيانات...');
		fetch(url, { credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
			.then(draw)
			.catch(function () { empty('تعذر تحميل البيانات. حاول مرة أخرى.'); });
	}

	root.querySelectorAll('input[name=am-range]').forEach(function (r) {
		r.addEventListener('change', function () {
			var to = new Date(); var from = new Date(Date.now() - parseInt(r.value, 10) * 86400000);
			toEl.value = iso(to); fromEl.value = iso(from); load();
		});
	});
	[sel, fromEl, toEl].forEach(function (el) { el.addEventListener('change', load); });

	// Pre-select instrument from ?metal= when present.
	load();
})();
