/* Arkan Metal theme – UI behaviours. */
(function () {
	'use strict';

	function toggler(btnSel, targetFn, cls) {
		document.querySelectorAll(btnSel).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var target = targetFn(btn);
				if (!target) { return; }
				var open = target.classList.toggle(cls || 'is-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});
	}

	// Mobile navigation drawer.
	var nav = document.getElementById('am-nav');
	var navBtn = document.querySelector('.am-menu-toggle');
	function setNav(open, focusBtn) {
		if (!nav || !navBtn) { return; }
		nav.classList.toggle('is-open', open);
		document.body.classList.toggle('am-nav-open', open);
		navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
		navBtn.setAttribute('aria-label', open ? 'إغلاق القائمة' : 'فتح القائمة');
		if (!open && focusBtn) { navBtn.focus(); }
	}
	if (nav && navBtn) {
		navBtn.addEventListener('click', function () { setNav(!nav.classList.contains('is-open')); });
		nav.addEventListener('click', function (e) { if (e.target.closest('a')) { setNav(false); } });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) { setNav(false, true); }
		});
		window.matchMedia('(min-width: 1181px)').addEventListener('change', function (m) { if (m.matches) { setNav(false); } });
	}

	// Filters drawer.
	toggler('.am-filters__toggle', function () { return document.getElementById('am-filters'); });

	// Sort select navigates to the pre-built URL.
	document.querySelectorAll('[data-am-sort]').forEach(function (sel) {
		sel.addEventListener('change', function () { window.location.href = sel.value; });
	});

	// Listing gallery.
	document.querySelectorAll('[data-am-gallery]').forEach(function (g) {
		var main = g.querySelector('[data-am-main]');
		g.querySelectorAll('.am-gallery__thumbs button').forEach(function (b) {
			b.addEventListener('click', function () {
				if (!main) { return; }
				main.removeAttribute('srcset');
				main.src = b.getAttribute('data-full');
				g.querySelectorAll('.am-gallery__thumbs button').forEach(function (x) { x.classList.remove('is-active'); });
				b.classList.add('is-active');
			});
		});
	});

	// Price inputs: hide "negotiable" requirement hint when a price is typed (progressive enhancement).
	var price = document.querySelector('.am-form--listing input[name=price]');
	var neg = document.querySelector('.am-form--listing input[name=negotiable]');
	if (price && neg) {
		var sync = function () { if (!price.value) { neg.checked = true; } };
		price.addEventListener('change', sync);
	}

	// Live global prices in the top bar: refresh every 60 s from REST /ticker
	// (which also pulls a fresh quote from the provider when one is due).
	var track = document.querySelector('[data-am-ticker-track]');
	var core = window.ArkanCore;
	if (track && core && core.rest && window.fetch) {
		var esc = function (s) {
			return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
				return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
			});
		};
		var fmt = function (v) {
			return Number(v).toLocaleString('en-US', { maximumFractionDigits: v < 1000 ? 2 : 0, minimumFractionDigits: v < 1000 ? 2 : 0 });
		};
		var change = function (pct) {
			if (pct === null || pct === undefined) { return ''; }
			if (Number(pct) === 0) { return '<span class="am-change am-change--flat">0.00%</span>'; }
			var up = pct > 0;
			return '<span class="am-change am-change--' + (up ? 'up' : 'down') + '">' + (up ? '▲' : '▼') + ' ' + Math.abs(pct).toFixed(2) + '%</span>';
		};
		var refresh = function () {
			if (document.hidden) { return; }
			fetch(core.rest + 'ticker', { credentials: 'same-origin', cache: 'no-store' })
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (data) {
					if (!data || !data.items) { return; }
					// Every metal stays listed; one with no price yet says so instead of showing a number.
					var html = data.items.map(function (s) {
						var head = '<span class="am-ticker__item">' + (s.image ? '<img class="am-ticker__img" src="' + esc(s.image) + '" alt="" width="18" height="18"> ' : '') + '<span title="' + esc(s.title) + '">' + esc(s.metal_label || s.title) + '</span> ';
						if (s.price === null || s.price === undefined) {
							return head + '<span class="am-live am-live--none">بانتظار السعر</span></span>';
						}
						return head + '<b class="num">' + esc(fmt(s.price)) + '</b> <small>' + esc(s.unit_label) + '</small> ' + change(s.change) +
							' <span class="am-live am-live--' + esc(s.status) + '">' + esc(s.status_label) + '</span></span>';
					}).join('');
					if (html) { track.innerHTML = html; }
				})
				.catch(function () { /* keep the last prices shown */ });
		};
		setInterval(refresh, 30000);
	}
})();
