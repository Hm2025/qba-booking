/* QBA Booking: live availability check and AJAX submit (vanilla JS). */
(function () {
	'use strict';

	var form = document.getElementById('qba-form');
	if (!form) {
		return;
	}

	// Settings are printed on the form as data attributes by the shortcode.
	var qbaBooking = {
		ajaxUrl: form.dataset.ajaxUrl,
		nonce: form.dataset.nonce,
		today: form.dataset.today,
		checking: form.dataset.checking,
		sending: form.dataset.sending,
		error: form.dataset.error
	};

	var room = form.querySelector('#qba-room');
	var inEl = form.querySelector('#qba-in');
	var outEl = form.querySelector('#qba-out');
	var availEl = document.getElementById('qba-availability');
	var msgEl = document.getElementById('qba-message');
	var btn = document.getElementById('qba-submit');
	var timer = null;
	var available = false;

	inEl.min = qbaBooking.today;
	outEl.min = qbaBooking.today;

	function post(action, data) {
		var body = new URLSearchParams(data);
		body.append('action', action);
		body.append('nonce', qbaBooking.nonce);

		return fetch(qbaBooking.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (r) { return r.json(); });
	}

	function setStatus(el, text, ok) {
		el.textContent = text;
		el.className = el.className.replace(/\bqba-(ok|bad)\b/g, '').trim();
		if (text) {
			el.className += ' ' + (ok ? 'qba-ok' : 'qba-bad');
		}
	}

	function nextDay(dateStr) {
		var d = new Date(dateStr + 'T00:00:00');
		d.setDate(d.getDate() + 1);
		var m = String(d.getMonth() + 1).padStart(2, '0');
		var day = String(d.getDate()).padStart(2, '0');
		return d.getFullYear() + '-' + m + '-' + day;
	}

	function check() {
		available = false;
		if (!inEl.value || !outEl.value) {
			setStatus(availEl, '', true);
			return;
		}
		setStatus(availEl, qbaBooking.checking, true);

		post('qba_check', {
			room_type: room.value,
			check_in: inEl.value,
			check_out: outEl.value
		}).then(function (res) {
			if (res && res.success) {
				available = true;
				setStatus(availEl, res.data.message, true);
			} else {
				setStatus(availEl, res && res.data ? res.data.message : qbaBooking.error, false);
			}
		}).catch(function () {
			setStatus(availEl, qbaBooking.error, false);
		});
	}

	function scheduleCheck() {
		clearTimeout(timer);
		timer = setTimeout(check, 400);
	}

	inEl.addEventListener('change', function () {
		if (inEl.value) {
			outEl.min = nextDay(inEl.value);
			if (outEl.value && outEl.value <= inEl.value) {
				outEl.value = '';
			}
		}
		scheduleCheck();
	});
	outEl.addEventListener('change', scheduleCheck);
	room.addEventListener('change', scheduleCheck);

	form.addEventListener('submit', function (e) {
		e.preventDefault();

		if (!form.checkValidity()) {
			form.reportValidity();
			return;
		}
		if (!available) {
			setStatus(msgEl, availEl.textContent || qbaBooking.error, false);
			return;
		}

		btn.disabled = true;
		setStatus(msgEl, qbaBooking.sending, true);

		var data = {};
		new FormData(form).forEach(function (value, key) { data[key] = value; });

		post('qba_submit', data).then(function (res) {
			if (res && res.success) {
				setStatus(msgEl, res.data.message, true);
				form.reset();
				setStatus(availEl, '', true);
				available = false;
			} else {
				setStatus(msgEl, res && res.data ? res.data.message : qbaBooking.error, false);
				check();
			}
		}).catch(function () {
			setStatus(msgEl, qbaBooking.error, false);
		}).then(function () {
			btn.disabled = false;
		});
	});
})();
