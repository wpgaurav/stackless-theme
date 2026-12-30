/**
 * The theme's currency switcher (inc/currency.php): selects the visitor's live currency, since cached
 * pages print one copy for everyone, and switches it through the provider's REST endpoint.
 *
 * That endpoint cannot be cached, so asking it on every page view costs the server one uncached request
 * per visitor per page. When the provider names what a price page prints (config.prices), only those
 * pages ask on load. Every other page shows the last answer this browser got, and asks when the visitor
 * reaches for the switcher.
 */
(function () {
	'use strict';

	var config = window.stacklessThemeCurrency || {};
	var selects = document.querySelectorAll('[data-st-currency-select]');
	if (!config.endpoint || !selects.length) {
		return;
	}
	var busy = false;
	var asked = false;
	var current = selects[0].value;
	var STORE = 'st-currency';
	var KEEP = 86400000; // A day: long enough to cover a visit, short enough to pick up a change made elsewhere.

	function remembered() {
		try {
			var saved = JSON.parse(window.localStorage.getItem(STORE) || 'null');
			return saved && typeof saved.c === 'string' && Date.now() - Number(saved.t) < KEEP ? saved.c : '';
		} catch (error) {
			return '';
		}
	}

	function remember(code) {
		try {
			window.localStorage.setItem(STORE, JSON.stringify({ c: code, t: Date.now() }));
		} catch (error) {
			// Private mode or a full store: the next page asks again.
		}
	}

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

	function hasOption(select, value) {
		for (var i = 0; i < select.options.length; i++) {
			if (select.options[i].value === value) {
				return true;
			}
		}
		return false;
	}

	function show(next) {
		var matched = false;
		each(function (select) {
			if (hasOption(select, next)) {
				select.value = next;
				matched = true;
			}
		});
		if (matched) {
			current = next;
		}
		return matched;
	}

	function syncCurrent() {
		asked = true;
		var query = new URLSearchParams({ st_currency: Date.now().toString() });
		if (cartHash()) {
			query.set('cart_hash', cartHash());
		}
		fetch(config.endpoint + (config.endpoint.indexOf('?') === -1 ? '?' : '&') + query.toString(), { credentials: 'same-origin', cache: 'no-store' })
			.then(function (response) { return response.ok ? response.json() : null; })
			.then(function (data) {
				if (!data || !data.current || busy) {
					return;
				}
				if (show(String(data.current))) {
					remember(current);
				}
			})
			.catch(function () {});
	}

	// A page that shows prices in the visitor's currency must show the same currency in the switcher.
	function showsPrices() {
		if (!config.prices || config.eager || cartHash()) {
			return true;
		}
		try {
			return !!document.querySelector(config.prices);
		} catch (error) {
			return true;
		}
	}

	function refresh() {
		if (showsPrices()) {
			syncCurrent();
			return;
		}
		var saved = remembered();
		if (saved) {
			show(saved);
		}
	}
	refresh();

	// Elsewhere the switcher is only a control: ask once, when the visitor reaches for it.
	function reach(event) {
		if (asked || busy || !event.target || !event.target.closest || !event.target.closest('[data-st-currency]')) {
			return;
		}
		syncCurrent();
	}
	document.addEventListener('pointerover', reach, { passive: true });
	document.addEventListener('focusin', reach);
	document.addEventListener('touchstart', reach, { passive: true });

	function resetBusy(revert) {
		busy = false;
		each(function (field) {
			field.disabled = false;
			if (revert && hasOption(field, current)) {
				field.value = current;
			}
			status(field, '');
		});
	}

	window.addEventListener('pageshow', function (event) {
		if (busy) {
			resetBusy(false);
		}
		if (event && event.persisted) {
			asked = false;
			refresh();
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
				remember(body.currency);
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
