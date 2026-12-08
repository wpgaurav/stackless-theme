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
		fetch(config.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(body)
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error('switch failed');
				}
				window.location.reload();
			})
			.catch(function () {
				busy = false;
				each(function (field) { field.disabled = false; field.value = current; });
				status(select, config.error || '');
			});
	});
})();
