/* Keep the bag and its accessible label in sync with the WooCommerce Cart block. */
(function (data, labels) {
	'use strict';
	if (!data || !labels || !document.querySelector('.header-cart__count')) {
		return;
	}
	var store = 'wc/store/cart';
	var last;
	function formatLabel(count) {
		if (labels.forms && labels.map) {
			var form = labels.forms[+labels.map.charAt(count < 200 ? count : 100 + count % 100)];
			return form ? form.replace(/%(1\$)?d/, String(count)) : '';
		}
		var fallback = count === 1 ? labels.one : labels.many;
		return fallback ? fallback.replace(/%(1\$)?d/, String(count)) : '';
	}
	function update() {
		var cart = data.select(store);
		if (!cart || !cart.getCartData || (cart.hasFinishedResolution && !cart.hasFinishedResolution('getCartData', []))) {
			return;
		}
		var state = cart.getCartData();
		var count = state && state.itemsCount;
		if (!Number.isInteger(count) || count < 0 || count === last) {
			return;
		}
		last = count;
		var label = formatLabel(count);
		document.querySelectorAll('.header-cart .header-cart__count').forEach(function (badge) {
			badge.textContent = String(count);
			badge.classList.toggle('is-empty', count === 0);
			var link = badge.closest('.header-cart');
			if (link && label) {
				link.setAttribute('aria-label', label);
			}
		});
	}
	data.subscribe(update, store);
	update();
})(window.wp && window.wp.data, window.stacklessWooCart);
