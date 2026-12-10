/* Arkan Core – front-end behaviours (no dependencies). */
(function () {
	'use strict';
	var C = window.ArkanCore || {};

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', C.nonce);
		Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json().then(function (j) { j.status = r.status; return j; }); });
	}

	function toast(msg) {
		var el = document.createElement('div');
		el.className = 'am-toast';
		el.setAttribute('role', 'status');
		el.textContent = msg;
		document.body.appendChild(el);
		setTimeout(function () { el.classList.add('is-in'); }, 10);
		setTimeout(function () { el.classList.remove('is-in'); setTimeout(function () { el.remove(); }, 300); }, 2200);
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-am-toggle]');
		if (btn) {
			e.preventDefault();
			if (!C.loggedIn) { window.location.href = C.login + (C.login.indexOf('?') > -1 ? '&' : '?') + 'redirect_to=' + encodeURIComponent(window.location.href); return; }
			var kind = btn.getAttribute('data-am-toggle');
			btn.disabled = true;
			post(kind === 'save' ? 'arkan_toggle_save' : 'arkan_toggle_fav', { id: btn.getAttribute('data-id') })
				.then(function (j) {
					btn.disabled = false;
					if (!j.success) { toast(C.i18n.error); return; }
					var on = j.data.active;
					btn.classList.toggle('is-active', on);
					btn.setAttribute('aria-pressed', on ? 'true' : 'false');
					var label = btn.querySelector('span');
					if (label) { label.textContent = kind === 'save' ? (on ? 'محفوظ' : 'حفظ') : (on ? 'في المفضلة' : 'أضف للمفضلة'); }
					toast(on ? C.i18n.saved : C.i18n.removed);
				})
				.catch(function () { btn.disabled = false; toast(C.i18n.error); });
			return;
		}
		var confirmLink = e.target.closest('[data-am-confirm]');
		if (confirmLink && !window.confirm(C.i18n.confirm)) { e.preventDefault(); }
	});

	// Mark inquiries read when they are displayed.
	document.querySelectorAll('[data-am-inquiry].is-unread').forEach(function (el) {
		post('arkan_inquiry_read', { id: el.getAttribute('data-am-inquiry') });
	});

	// Enforce max number of images client-side (also enforced server-side).
	document.querySelectorAll('input[type=file][data-am-max]').forEach(function (input) {
		input.addEventListener('change', function () {
			var max = parseInt(input.getAttribute('data-am-max'), 10);
			if (input.files.length > max) {
				toast('الحد الأقصى ' + max + ' صور');
				input.value = '';
			}
		});
	});
})();
