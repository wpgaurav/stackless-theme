/**
 * The theme's currency switcher (inc/currency.php): selects the visitor's live currency on load, since
 * cached pages print one copy for everyone, and switches it through the provider's REST endpoint.
 */
(function () {
	'use strict';

	var config = window.stacklessThemeCurrency || {};
	var selects = document.querySelectorAll('[data-st-currency-select]');
	if (!config.endpoint || !selects.length) {
		return;
	}
	var busy = false;
	var current = selects[0].value;

	function cartHash() {
		return new URLSearchParams(window.location.search).get('fct_cart_hash') || '';
	}

	function each(fn) {
		Array.prototype.forEach.call(selects, fn);
	}

	function status(select, text) {
		var box = select.closest('[data-st-currency]');
		var node = box && box.querySelector('.stackless-currency-selector__status');
		if (node) {
			node.textContent = text || '';
		}
		if (box) {
			box.classList.toggle('is-busy', busy);
		}
	}

	var query = new URLSearchParams({ st_currency: Date.now().toString() });
	if (cartHash()) {
		query.set('cart_hash', cartHash());
	}
	fetch(config.endpoint + (config.endpoint.indexOf('?') === -1 ? '?' : '&') + query.toString(), { credentials: 'same-origin', cache: 'no-store' })
		.then(function (response) { return response.ok ? response.json() : null; })
		.then(function (data) {
			if (data && data.current && !busy) {
				current = data.current;
				each(function (select) { select.value = current; });
			}
		})
		.catch(function () {});

	function resetBusy(revert) {
		busy = false;
		each(function (field) {
			field.disabled = false;
			if (revert) {
				field.value = current;
			}
		});
		each(function (field) {
			var box = field.closest('[data-st-currency]');
			if (box) {
				box.classList.remove('is-busy');
			}
		});
	}

	window.addEventListener('pageshow', function () {
		if (busy) {
			resetBusy(false);
		}
	});

	document.addEventListener('change', function (event) {
		var select = event.target;
		if (!select || !select.matches || !select.matches('[data-st-currency-select]') || busy) {
			return;
		}
		busy = true;
		each(function (field) { field.disabled = true; });
		status(select, config.switching || '');
		var body = { currency: select.value };
		if (cartHash()) {
			body.cart_hash = cartHash();
		}
		var controller = typeof AbortController === 'function' ? new AbortController() : null;
		var timer = controller ? window.setTimeout(function () { controller.abort(); }, 10000) : null;
		var opts = {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(body)
		};
		if (controller) {
			opts.signal = controller.signal;
		}
		fetch(config.endpoint, opts)
			.then(function (response) {
				if (timer) {
					window.clearTimeout(timer);
				}
				if (!response.ok) {
					throw new Error('switch failed');
				}
				window.location.reload();
			})
			.catch(function () {
				if (timer) {
					window.clearTimeout(timer);
				}
				resetBusy(true);
				status(select, config.error || '');
			});
	});
})();
