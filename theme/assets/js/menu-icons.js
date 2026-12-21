/**
 * Appearance > Menus: the icon picker behind each menu item's Icon field. One shared <dialog>
 * lists the theme's icons with search, a large preview and a preview of the item as it will read
 * in the menu. The choice is written to the field's hidden input, which core saves with the menu.
 */
(function () {
	'use strict';

	var data = window.stacklessMenuIcons;
	if (!data || !data.icons) {
		return;
	}
	var t = data.i18n || {};
	var names = Object.keys(data.icons).sort();
	var svgNS = 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';
	var dialog, grid, search, count, bigPreview, rowIcon, rowLabel, nameOut, useBtn;
	var field = null;
	var opener = null;
	var pending = '';

	function svg(name, size) {
		return Object.prototype.hasOwnProperty.call(data.icons, name) && data.icons[name]
			? '<svg ' + svgNS + ' width="' + size + '" height="' + size + '">' + data.icons[name] + '</svg>'
			: '';
	}

	function esc(text) {
		return String(text == null ? '' : text).replace(/[&<>"']/g, function (ch) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
		});
	}

	function build() {
		dialog = document.createElement('dialog');
		dialog.className = 'st-icon-picker';
		dialog.setAttribute('aria-labelledby', 'st-icon-picker-title');
		var tiles = '<button type="button" class="st-icon-picker__tile st-icon-picker__tile--none" data-icon="" aria-pressed="false" data-terms="none no icon"><span class="st-icon-picker__none" aria-hidden="true"></span><span class="st-icon-picker__tile-name">' + esc(t.none) + '</span></button>';
		names.forEach(function (name) {
			var safe = esc(name);
			var terms = esc(name.replace(/-/g, ' ') + ' ' + name);
			tiles += '<button type="button" class="st-icon-picker__tile" data-icon="' + safe + '" data-terms="' + terms + '" aria-pressed="false" title="' + safe + '">' + svg(name, 24) + '<span class="st-icon-picker__tile-name">' + safe + '</span></button>';
		});
		dialog.innerHTML =
			'<form method="dialog" class="st-icon-picker__frame">' +
				'<header class="st-icon-picker__header">' +
					'<h2 id="st-icon-picker-title">' + esc(t.title) + '</h2>' +
					'<button type="button" class="st-icon-picker__close" data-st-close aria-label="' + esc(t.close) + '">' + (svg('x', 20) || '&times;') + '</button>' +
				'</header>' +
				'<div class="st-icon-picker__body">' +
					'<div class="st-icon-picker__browse">' +
						'<div class="st-icon-picker__search"><input type="search" class="st-icon-picker__search-input" placeholder="' + esc(t.search) + '" aria-label="' + esc(t.search) + '" autocomplete="off" spellcheck="false"><span class="st-icon-picker__count" aria-live="polite"></span></div>' +
						'<div class="st-icon-picker__grid" role="group" aria-label="' + esc(t.title) + '">' + tiles + '</div>' +
						'<p class="st-icon-picker__empty" hidden>' + esc(t.empty) + '</p>' +
					'</div>' +
					'<aside class="st-icon-picker__preview" aria-live="polite">' +
						'<div class="st-icon-picker__big"></div>' +
						'<code class="st-icon-picker__picked"></code>' +
						'<p class="st-icon-picker__preview-label">' + esc(t.preview) + '</p>' +
						'<div class="st-icon-picker__menu-row"><span class="st-icon-picker__row-icon"></span><span class="st-icon-picker__row-label"></span></div>' +
						'<div class="st-icon-picker__menu-row st-icon-picker__menu-row--dark"><span class="st-icon-picker__row-icon"></span><span class="st-icon-picker__row-label"></span></div>' +
					'</aside>' +
				'</div>' +
				'<footer class="st-icon-picker__footer">' +
					'<button type="button" class="button" data-st-close>' + esc(t.cancel) + '</button>' +
					'<button type="button" class="button button-primary" data-st-use>' + esc(t.use) + '</button>' +
				'</footer>' +
			'</form>';
		document.body.appendChild(dialog);

		grid = dialog.querySelector('.st-icon-picker__grid');
		search = dialog.querySelector('.st-icon-picker__search-input');
		count = dialog.querySelector('.st-icon-picker__count');
		bigPreview = dialog.querySelector('.st-icon-picker__big');
		nameOut = dialog.querySelector('.st-icon-picker__picked');
		rowIcon = dialog.querySelectorAll('.st-icon-picker__row-icon');
		rowLabel = dialog.querySelectorAll('.st-icon-picker__row-label');
		useBtn = dialog.querySelector('[data-st-use]');

		grid.addEventListener('click', function (event) {
			var tile = event.target.closest('.st-icon-picker__tile');
			if (tile) {
				pick(tile.getAttribute('data-icon'));
			}
		});
		grid.addEventListener('dblclick', function (event) {
			var tile = event.target.closest('.st-icon-picker__tile');
			if (tile) {
				pick(tile.getAttribute('data-icon'));
				apply();
			}
		});
		grid.addEventListener('keydown', moveFocus);
		search.addEventListener('input', filter);
		search.addEventListener('keydown', function (event) {
			if (event.key === 'Enter') {
				event.preventDefault();
				var first = visibleTiles()[0];
				if (first) {
					pick(first.getAttribute('data-icon'));
					first.focus();
				}
			} else if (event.key === 'ArrowDown') {
				event.preventDefault();
				var tile = grid.querySelector('[aria-pressed="true"]:not([hidden])') || visibleTiles()[0];
				if (tile) {
					tile.focus();
				}
			}
		});
		useBtn.addEventListener('click', apply);
		dialog.querySelectorAll('[data-st-close]').forEach(function (button) {
			button.addEventListener('click', function () {
				dialog.close();
			});
		});
		dialog.addEventListener('click', function (event) {
			if (event.target === dialog) {
				dialog.close(); // A click on the backdrop.
			}
		});
		dialog.addEventListener('close', function () {
			if (opener && document.body.contains(opener)) {
				opener.focus();
			}
			field = opener = null;
		});
	}

	function visibleTiles() {
		return Array.prototype.filter.call(grid.children, function (tile) {
			return !tile.hidden;
		});
	}

	function filter() {
		var words = search.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
		var shown = 0;
		var visible = 0;
		Array.prototype.forEach.call(grid.children, function (tile) {
			var terms = (tile.getAttribute('data-terms') || '').toLowerCase();
			var match = words.every(function (word) {
				return terms.indexOf(word) !== -1;
			});
			tile.hidden = !match;
			if (match) {
				visible++;
				if (tile.getAttribute('data-icon')) {
					shown++;
				}
			}
		});
		count.textContent = (t.count || '%d').replace('%d', shown);
		dialog.querySelector('.st-icon-picker__empty').hidden = visible > 0 || !words.length;
	}

	function moveFocus(event) {
		var keys = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: 'up', ArrowDown: 'down', Home: 'home', End: 'end' };
		if (!(event.key in keys)) {
			if (event.key === 'Enter' && event.target.closest('.st-icon-picker__tile')) {
				event.preventDefault();
				pick(event.target.closest('.st-icon-picker__tile').getAttribute('data-icon'));
				apply();
			}
			return;
		}
		var tiles = visibleTiles();
		var index = tiles.indexOf(document.activeElement);
		if (index === -1) {
			return;
		}
		event.preventDefault();
		var columns = 1;
		while (columns < tiles.length && tiles[columns].offsetTop === tiles[0].offsetTop) {
			columns++;
		}
		var step = keys[event.key];
		var next = step === 'up' ? index - columns : step === 'down' ? index + columns : step === 'home' ? 0 : step === 'end' ? tiles.length - 1 : index + step;
		if (next < 0) {
			search.focus();
			return;
		}
		next = Math.min(next, tiles.length - 1);
		tiles[next].focus();
		pick(tiles[next].getAttribute('data-icon'));
	}

	function pick(name) {
		pending = name || '';
		Array.prototype.forEach.call(grid.children, function (tile) {
			tile.setAttribute('aria-pressed', tile.getAttribute('data-icon') === pending ? 'true' : 'false');
		});
		bigPreview.innerHTML = pending ? svg(pending, 56) : '<span class="st-icon-picker__none st-icon-picker__none--big" aria-hidden="true"></span>';
		nameOut.textContent = pending || t.noneName;
		rowIcon.forEach(function (el) {
			el.innerHTML = pending ? svg(pending, 18) : '';
			el.hidden = !pending;
		});
		useBtn.textContent = pending ? t.use : t.remove;
	}

	function itemLabel(fieldEl) {
		var item = fieldEl.closest('.menu-item');
		var input = item && item.querySelector('.edit-menu-item-title');
		var title = item && item.querySelector('.menu-item-title');
		return (input && input.value.trim()) || (title && title.textContent.trim()) || t.item;
	}

	function open(fieldEl, button) {
		if (!dialog) {
			build();
		}
		field = fieldEl;
		opener = button;
		var label = itemLabel(fieldEl);
		rowLabel.forEach(function (el) {
			el.textContent = label;
		});
		search.value = '';
		filter();
		pick(fieldEl.querySelector('[data-st-icon-input]').value);
		dialog.showModal();
		var current = grid.querySelector('[aria-pressed="true"]');
		if (current && current.getAttribute('data-icon')) {
			current.scrollIntoView({ block: 'center' });
		} else {
			grid.scrollTop = 0;
		}
		search.focus();
	}

	function setValue(fieldEl, name) {
		var input = fieldEl.querySelector('[data-st-icon-input]');
		if (input.value === name) {
			return;
		}
		input.value = name;
		fieldEl.querySelector('[data-st-icon-preview]').innerHTML = name ? svg(name, 20) : '';
		fieldEl.querySelector('[data-st-icon-name]').textContent = name || t.noneName;
		fieldEl.querySelector('[data-st-icon-open]').textContent = name ? t.change : t.choose;
		fieldEl.querySelector('[data-st-icon-clear]').hidden = !name;
		// Lets core's nav-menu.js see an unsaved change.
		input.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function apply() {
		if (field) {
			setValue(field, pending);
		}
		dialog.close();
	}

	// Delegated, so items added to the menu after load work too.
	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-st-icon-open], [data-st-icon-clear]');
		var fieldEl = button && button.closest('[data-st-icon-field]');
		if (!fieldEl) {
			return;
		}
		event.preventDefault();
		if (button.hasAttribute('data-st-icon-open')) {
			open(fieldEl, button);
		} else {
			setValue(fieldEl, '');
			fieldEl.querySelector('[data-st-icon-open]').focus();
		}
	});
})();
