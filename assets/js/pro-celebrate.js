(function () {
	'use strict';

	function launchConfetti(bar) {
		if (!bar || bar.dataset.wpfhConfettiDone === '1') {
			return;
		}
		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			return;
		}
		bar.dataset.wpfhConfettiDone = '1';
		var colors = ['#c2410c', '#15803d', '#0284c7', '#eab308', '#7c3aed'];
		for (var i = 0; i < 18; i++) {
			var piece = document.createElement('span');
			piece.className = 'wpfh-fsb-confetti-piece';
			piece.style.left = Math.floor(Math.random() * 96 + 2) + '%';
			piece.style.backgroundColor = colors[i % colors.length];
			piece.style.animationDelay = (Math.random() * 0.35).toFixed(2) + 's';
			bar.appendChild(piece);
			(function (node) {
				window.setTimeout(function () {
					if (node && node.parentNode) {
						node.parentNode.removeChild(node);
					}
				}, 1800);
			})(piece);
		}
	}

	function scanBars() {
		if (window.wpfhFsbPro && window.wpfhFsbPro.confetti) {
			var triggers = document.querySelectorAll('.wpfh-fsb-confetti-trigger');
			triggers.forEach(function (t) {
				launchConfetti(t.closest('.wpfh-fsb-bar'));
			});
		}
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.wpfh-fsb-copy-coupon');
		if (!btn) {
			return;
		}
		var code = btn.getAttribute('data-coupon') || '';
		if (!code) {
			return;
		}
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(code);
		}
		var orig = btn.textContent;
		btn.textContent = (window.wpfhFsbPro && window.wpfhFsbPro.copied) ? window.wpfhFsbPro.copied : 'Copied!';
		window.setTimeout(function () {
			btn.textContent = orig;
		}, 1600);
	});

	document.addEventListener('DOMContentLoaded', scanBars);
	if (window.jQuery) {
		window.jQuery(document.body).on('wc_fragments_refreshed wc_fragments_loaded updated_wc_div', scanBars);
	}
})();
