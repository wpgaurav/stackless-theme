/*
 * Stackless blocks: Tabs.
 * Switches panels from the row of tabs (arrow keys, Home and End included) and from the buttons
 * the accordion form shows on a phone, and opens the tab that holds a link's target.
 */
(function () {
	'use strict';

	function indexOf(list, item) {
		return Array.prototype.indexOf.call(list, item);
	}

	function select(root, index, focus) {
		var tabs = root.querySelectorAll(':scope > .stb-tabs-list > .stb-tabs-tab');
		var items = root.querySelectorAll(':scope > .stb-tabs-panels > .stb-tab');
		if (index < 0 || index >= items.length) {
			return;
		}
		Array.prototype.forEach.call(items, function (item, i) {
			var on = i === index;
			var panel = item.querySelector(':scope > .stb-tab-panel');
			var toggle = item.querySelector(':scope > .stb-tab-toggle');
			var tab = tabs[i];
			item.classList.toggle('is-active', on);
			if (panel) {
				panel.hidden = !on;
			}
			if (toggle) {
				toggle.setAttribute('aria-expanded', on ? 'true' : 'false');
			}
			if (tab) {
				tab.classList.toggle('is-active', on);
				tab.setAttribute('aria-selected', on ? 'true' : 'false');
				if (on) {
					tab.removeAttribute('tabindex');
				} else {
					tab.setAttribute('tabindex', '-1');
				}
			}
		});
		if (focus && tabs[index]) {
			tabs[index].focus();
		}
	}

	document.addEventListener('click', function (event) {
		var target = event.target.closest ? event.target.closest('.stb-tabs-tab, .stb-tab-toggle') : null;
		var root = target ? target.closest('.stb-tabs') : null;
		if (!root) {
			return;
		}
		if (target.classList.contains('stb-tabs-tab')) {
			select(root, indexOf(target.parentNode.children, target));
			return;
		}
		// An accordion button. Closing the panel above can push this one out of view.
		var item = target.parentNode;
		select(root, indexOf(item.parentNode.children, item));
		if (target.getBoundingClientRect().top < 0) {
			target.scrollIntoView({ block: 'start' });
		}
	});

	document.addEventListener('keydown', function (event) {
		var tab = event.target;
		if (!tab.classList || !tab.classList.contains('stb-tabs-tab')) {
			return;
		}
		var tabs = tab.parentNode.children;
		var current = indexOf(tabs, tab);
		var rtl = getComputedStyle(tab.parentNode).direction === 'rtl';
		var next = null;
		if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
			// The far end wraps round to the other one.
			next = current + ((event.key === 'ArrowRight') !== rtl ? 1 : -1);
		} else if (event.key === 'Home') {
			next = 0;
		} else if (event.key === 'End') {
			next = tabs.length - 1;
		}
		if (next === null) {
			return;
		}
		event.preventDefault();
		select(tab.closest('.stb-tabs'), (next + tabs.length) % tabs.length, true);
	});

	// A link to something inside a closed tab opens that tab, and every tab around it.
	function fromHash() {
		var id = '';
		try {
			id = decodeURIComponent(location.hash.slice(1));
		} catch (e) {}
		var target = id ? document.getElementById(id) : null;
		var item = target ? target.closest('.stb-tab') : null;
		if (!item) {
			return;
		}
		var chain = [];
		while (item) {
			chain.unshift(item);
			item = item.parentNode.closest('.stb-tab');
		}
		chain.forEach(function (entry) {
			var root = entry.closest('.stb-tabs');
			if (root && !entry.classList.contains('is-active')) {
				select(root, indexOf(entry.parentNode.children, entry));
			}
		});
		target.scrollIntoView();
	}

	window.addEventListener('hashchange', fromHash);
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', fromHash);
	} else {
		fromHash();
	}
})();
