/* Keep the bag and its accessible label in sync with the WooCommerce Cart block. */
(function (data, labels) {
	'use strict';
	if (!data || !labels || !document.querySelector('.header-cart__count')) {
		return;
	}
	var store = 'wc/store/cart';
	var last;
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
		document.querySelectorAll('.header-cart .header-cart__count').forEach(function (badge) {
			badge.textContent = String(count);
			badge.classList.toggle('is-empty', count === 0);
			badge.closest('.header-cart').setAttribute('aria-label', (count === 1 ? labels.one : labels.many).replace('%d', count));
		});
	}
	data.subscribe(update, store);
	update();
})(window.wp && window.wp.data, window.stacklessWooCart);
