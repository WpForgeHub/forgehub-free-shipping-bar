(function () {
	'use strict';

	function updatePreview() {
		var bar = document.querySelector('#wpfh-fsb-live-preview .wpfh-fsb-bar');
		if (!bar) {
			return;
		}
		var bg = document.getElementById('wpfh-fsb-bg');
		var text = document.getElementById('wpfh-fsb-text');
		var track = document.getElementById('wpfh-fsb-track');
		var fill = document.getElementById('wpfh-fsb-fill');
		var radius = document.getElementById('wpfh-fsb-radius');
		var height = document.getElementById('wpfh-fsb-height');
		var msgInput = document.getElementById('wpfh-fsb-progress-msg');
		var thresholdInput = document.getElementById('wpfh-fsb-threshold');

		if (bg) {
			bar.style.setProperty('--wpfh-fsb-bg', bg.value);
		}
		if (text) {
			bar.style.setProperty('--wpfh-fsb-text', text.value);
		}
		if (track) {
			bar.style.setProperty('--wpfh-fsb-track', track.value);
		}
		if (fill) {
			bar.style.setProperty('--wpfh-fsb-fill', fill.value);
		}
		if (radius) {
			bar.style.setProperty('--wpfh-fsb-radius', radius.value + 'px');
		}
		if (height) {
			bar.style.setProperty('--wpfh-fsb-height', height.value + 'px');
		}
		if (msgInput && thresholdInput) {
			var th = parseFloat(thresholdInput.value) || 50;
			var rem = (th * 0.35).toFixed(2);
			var msgEl = bar.querySelector('.wpfh-fsb-message');
			if (msgEl) {
				msgEl.textContent = msgInput.value
					.replace(/\{amount\}/g, '$' + rem)
					.replace(/\{threshold\}/g, '$' + th.toFixed(2));
			}
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		var ids = [
			'wpfh-fsb-bg',
			'wpfh-fsb-text',
			'wpfh-fsb-track',
			'wpfh-fsb-fill',
			'wpfh-fsb-radius',
			'wpfh-fsb-height',
			'wpfh-fsb-progress-msg',
			'wpfh-fsb-threshold'
		];
		ids.forEach(function (id) {
			var el = document.getElementById(id);
			if (el) {
				el.addEventListener('input', updatePreview);
				el.addEventListener('change', updatePreview);
			}
		});
	});
})();
