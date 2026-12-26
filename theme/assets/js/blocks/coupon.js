/*
 * Stackless blocks: Coupon.
 * Copies the code, and marks or hides a coupon whose last day has passed. PHP does the same when
 * it builds the page; this covers a page served from a cache.
 */
(function () {
	'use strict';

	function sweep() {
		var now = Date.now() / 1000;
		Array.prototype.forEach.call(document.querySelectorAll('.stb-coupon[data-expires]:not(.is-expired)'), function (coupon) {
			var ends = Number(coupon.getAttribute('data-expires'));
			if (!ends || now <= ends) {
				return;
			}
			if (coupon.getAttribute('data-when-expired') === 'hide') {
				coupon.hidden = true;
				return;
			}
			coupon.classList.add('is-expired');
			var expiry = coupon.querySelector('.stb-coupon-expiry');
			var text = coupon.querySelector('.stb-coupon-expiry-text');
			if (expiry && text && expiry.getAttribute('data-expired-label')) {
				text.textContent = expiry.getAttribute('data-expired-label');
			}
		});
	}

	// The old copy command, through a field that is on the page for a moment.
	function legacyCopy(text) {
		var area = document.createElement('textarea');
		var done = false;
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild(area);
		area.select();
		try {
			done = document.execCommand('copy');
		} catch (e) {}
		document.body.removeChild(area);
		return done;
	}

	// The clipboard API needs a secure page and the browser's leave. Where it is missing or
	// refuses, the old command is tried before giving up.
	function copy(text) {
		var fallback = function () {
			return legacyCopy(text) ? Promise.resolve() : Promise.reject();
		};
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text).catch(fallback);
		}
		return fallback();
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest ? event.target.closest('.stb-coupon-copy') : null;
		if (!button) {
			return;
		}
		var label = button.querySelector('.stb-coupon-copy-label');
		copy(button.getAttribute('data-code') || '').then(function () {
			button.classList.add('is-copied');
			if (label) {
				label.textContent = button.getAttribute('data-copied') || label.textContent;
			}
			clearTimeout(button.stbTimer);
			button.stbTimer = setTimeout(function () {
				button.classList.remove('is-copied');
				if (label) {
					label.textContent = button.getAttribute('data-label') || label.textContent;
				}
			}, 2000);
		}, function () {
			// Copying was refused: select the code so it can be copied by hand.
			var code = button.parentNode.querySelector('.stb-coupon-code-text');
			if (code && window.getSelection) {
				var range = document.createRange();
				range.selectNodeContents(code);
				var selection = window.getSelection();
				selection.removeAllRanges();
				selection.addRange(range);
			}
		});
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', sweep);
	} else {
		sweep();
	}
})();
