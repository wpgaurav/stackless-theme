/*
 * Stackless blocks: FAQ accordion.
 * Opens and closes answers, keeping the active class, the hidden attribute and aria-expanded in
 * step. One answer is open at a time unless the FAQ carries data-accordion-multi.
 *
 * A closed answer carries hidden="until-found", so find-in-page and links to a text fragment can
 * reach it. The browser then fires beforematch on the answer and reveals it; the listener below
 * opens its item properly, so the button and the other items agree. Browsers without it read the
 * attribute as plain hidden.
 */
(function () {
	'use strict';

	function set(item, open) {
		var button = item.querySelector('.accordion-title');
		var panel = item.querySelector('.accordion-content');
		item.classList.toggle('active', open);
		if (button) {
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
		if (panel) {
			if (open) {
				panel.removeAttribute('hidden');
			} else {
				panel.setAttribute('hidden', 'until-found');
			}
		}
	}

	function open(item, faq) {
		if (!faq.hasAttribute('data-accordion-multi')) {
			Array.prototype.forEach.call(faq.querySelectorAll('.accordion-group.active'), function (other) {
				if (other !== item) {
					set(other, false);
				}
			});
		}
		set(item, true);
	}

	document.addEventListener('beforematch', function (event) {
		var item = event.target && event.target.closest ? event.target.closest('.faq-accordion .accordion-group') : null;
		var faq = item ? item.closest('.faq-accordion') : null;
		if (item && faq) {
			open(item, faq);
		}
	}, true);

	document.addEventListener('click', function (event) {
		var button = event.target.closest ? event.target.closest('.faq-accordion .accordion-title') : null;
		if (!button) {
			return;
		}
		var item = button.closest('.accordion-group');
		var faq = button.closest('.faq-accordion');
		if (!item || !faq) {
			return;
		}
		if (item.classList.contains('active')) {
			set(item, false);
		} else {
			open(item, faq);
		}
	});
})();
