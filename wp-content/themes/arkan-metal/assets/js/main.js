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

	// Mobile navigation + filters drawer.
	toggler('.am-menu-toggle', function () { return document.getElementById('am-nav'); });
	toggler('.am-filters__toggle', function () { return document.getElementById('am-filters'); });

	// Close the mobile menu with Escape.
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		var nav = document.getElementById('am-nav');
		if (nav && nav.classList.contains('is-open')) {
			nav.classList.remove('is-open');
			var b = document.querySelector('.am-menu-toggle');
			if (b) { b.setAttribute('aria-expanded', 'false'); b.focus(); }
		}
	});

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
})();
