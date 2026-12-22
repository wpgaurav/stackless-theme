/* Stackless theme: mobile menu, full-screen search with live product results. */
(function () {
	'use strict';

	var html = document.documentElement;
	var config = window.stacklessTheme || {};
	html.classList.add('js');

	var lastToggle = null;
	var inerted = [];
	var closeRail = function () {};

	function parseColor(value) {
		var match = /^rgba?\(([^)]+)\)/.exec(value || '');
		var scale = 1;
		if (!match) {
			match = /^color\(srgb\s+([^)]+)\)/.exec(value || '');
			scale = 255;
		}
		if (!match) {
			return null;
		}
		var parts = match[1].split(/[\s,\/]+/).filter(Boolean).map(parseFloat);
		if (parts.length < 3 || isNaN(parts[0]) || isNaN(parts[1]) || isNaN(parts[2])) {
			return null;
		}
		var alpha = parts.length > 3 && !isNaN(parts[3]) ? parts[3] : 1;
		return { r: parts[0] * scale, g: parts[1] * scale, b: parts[2] * scale, a: alpha };
	}

	// Author archive: on phones the bio is clamped to five lines; Read more shows when it is cut off.
	var authorBio = document.querySelector('[data-author-bio]');
	var authorMore = authorBio && authorBio.parentNode ? authorBio.parentNode.querySelector('.author-header__more') : null;
	if (authorBio && authorMore) {
		var checkBio = function () {
			if (authorBio.classList.contains('is-open')) {
				return;
			}
			authorMore.hidden = authorBio.scrollHeight <= authorBio.clientHeight + 2;
		};
		authorMore.addEventListener('click', function () {
			var open = authorBio.classList.toggle('is-open');
			authorMore.setAttribute('aria-expanded', open ? 'true' : 'false');
			authorMore.hidden = !open && authorBio.scrollHeight <= authorBio.clientHeight + 2;
			if (open) {
				authorMore.hidden = true;
			}
		});
		checkBio();
		window.addEventListener('resize', checkBio, { passive: true });
	}

	// Browser chrome: <meta name="theme-color"> follows the color painted at the top of the screen
	// (the header, a hero under a clear header, the page) through color scheme switches, header
	// state changes and scrolling, so the address bar matches the page in light and dark.
	var chromeMeta = document.querySelector('meta[name="theme-color"]:not([media])');
	if (chromeMeta && document.elementsFromPoint && window.requestAnimationFrame) {
		var chromeLast = chromeMeta.getAttribute('content') || '';
		var chromeQueued = false;
		var chromeSync = function () {
			chromeQueued = false;
			if (!document.body) {
				return;
			}
			var out = parseColor(getComputedStyle(document.body).backgroundColor);
			if (!out || out.a < 0.5) {
				out = parseColor(getComputedStyle(html).backgroundColor) || { r: 255, g: 255, b: 255, a: 1 };
			}
			// Composite every background stacked under the top-center pixel, bottom to top. A near-opaque
			// glass header reads as solid, so the bar does not flicker over the content scrolling under it.
			var stack = document.elementsFromPoint(window.innerWidth / 2, 1);
			for (var i = stack.length - 1; i >= 0; i--) {
				if (stack[i] === html || stack[i] === document.body) {
					continue;
				}
				var c = parseColor(getComputedStyle(stack[i]).backgroundColor);
				if (!c || c.a <= 0.01) {
					continue;
				}
				var a = c.a >= 0.8 ? 1 : c.a;
				out = { r: c.r * a + out.r * (1 - a), g: c.g * a + out.g * (1 - a), b: c.b * a + out.b * (1 - a) };
			}
			var hex = '#' + [out.r, out.g, out.b].map(function (v) {
				return ('0' + Math.round(Math.max(0, Math.min(255, v))).toString(16)).slice(-2);
			}).join('');
			if (hex !== chromeLast) {
				chromeLast = hex;
				chromeMeta.setAttribute('content', hex);
			}
		};
		var chromeQueue = function () {
			if (!chromeQueued) {
				chromeQueued = true;
				window.requestAnimationFrame(chromeSync);
			}
		};
		// Color transitions settle after a scheme switch or a header state change; read again then.
		var chromeQueueTwice = function () {
			chromeQueue();
			setTimeout(chromeQueue, 320);
		};
		chromeQueue();
		window.addEventListener('scroll', chromeQueue, { passive: true });
		window.addEventListener('resize', chromeQueue, { passive: true });
		window.addEventListener('load', chromeQueue);
		window.addEventListener('pageshow', chromeQueue);
		if (window.MutationObserver) {
			new window.MutationObserver(chromeQueueTwice).observe(html, { attributes: true, attributeFilter: ['class', 'data-theme'] });
			var chromeHeader = document.querySelector('.site-header');
			if (chromeHeader) {
				new window.MutationObserver(chromeQueueTwice).observe(chromeHeader, { attributes: true, attributeFilter: ['class', 'style'] });
			}
		}
	}

	function setOverlayInert(target, active) {
		if (!('inert' in HTMLElement.prototype) || !target || !target.parentNode) {
			return;
		}
		if (active) {
			if (inerted.length) {
				return;
			}
			Array.prototype.forEach.call(target.parentNode.children, function (el) {
				if (el !== target && !el.inert) {
					el.inert = true;
					el.setAttribute('data-st-inert', '');
					inerted.push(el);
				}
			});
		} else {
			inerted.forEach(function (el) {
				if (el.hasAttribute('data-st-inert')) {
					el.inert = false;
					el.removeAttribute('data-st-inert');
				}
			});
			inerted = [];
		}
	}

	function panelFor(button) {
		var id = button && button.getAttribute('aria-controls');
		return id ? document.getElementById(id) : null;
	}

	function setOpen(button, open) {
		var target = panelFor(button);
		if (!target) {
			return;
		}
		if (open) {
			document.querySelectorAll('[data-st-toggle][aria-expanded="true"]').forEach(function (other) {
				if (other !== button) {
					setOpen(other, false);
				}
			});
			closeRail();
		}
		button.setAttribute('aria-expanded', open ? 'true' : 'false');
		if (button.dataset.stToggle === 'search') {
			target.hidden = !open;
			html.classList.toggle('search-open', open);
			setOverlayInert(target, open);
			if (open) {
				lastToggle = button;
				var field = target.querySelector('input[type="search"]');
				if (field) {
					field.focus();
					field.select();
				}
			} else if (lastToggle) {
				lastToggle.focus();
			}
		} else {
			var wasOpen = html.classList.contains('nav-open');
			html.classList.toggle('nav-open', open);
			// The drawer starts below the header wherever the header sits now, so an announcement bar
			// or a scrolled page never puts the first menu item under the logo.
			if (open) {
				var header = document.querySelector('.site-header');
				if (header) {
					var bottom = Math.round(header.getBoundingClientRect().bottom);
					html.style.setProperty('--st-drawer-top', Math.max(bottom, header.offsetHeight) + 'px');
				}
			}
			// The menu sits before its toggle in the source, so move focus into it on open and back to Menu on close.
			if (open) {
				var first = navLinks(target)[0];
				if (first) {
					first.focus();
				}
			} else if (wasOpen && target.contains(document.activeElement)) {
				button.focus();
			}
		}
	}

	function navLinks(nav) {
		if (!nav) {
			return [];
		}
		return Array.prototype.filter.call(nav.querySelectorAll('a[href], button:not([disabled]), select:not([disabled]), input:not([type="hidden"]):not([disabled])'), function (el) {
			return el.offsetParent !== null;
		});
	}

	function closeAll() {
		document.querySelectorAll('[data-st-toggle][aria-expanded="true"]').forEach(function (button) {
			setOpen(button, false);
		});
	}

	document.addEventListener('click', function (event) {
		var targetEl = event.target && event.target.closest ? event.target : null;
		var button = targetEl && targetEl.closest('[data-st-toggle]');
		if (button) {
			setOpen(button, button.getAttribute('aria-expanded') !== 'true');
			return;
		}
		if (targetEl && targetEl.closest('[data-st-close]')) {
			closeAll();
			return;
		}
		// A click outside the mobile menu closes it. The search overlay covers the page, so only its close button or Esc close it.
		var navToggle = document.querySelector('[data-st-toggle="nav"][aria-expanded="true"]');
		var navPanel = navToggle && panelFor(navToggle);
		if (navToggle && (!navPanel || !navPanel.contains(event.target))) {
			setOpen(navToggle, false);
		}
	});

	// Store archive sort select: submits its own form without an inline onchange handler.
	document.addEventListener('change', function (event) {
		var select = event.target && event.target.closest ? event.target.closest('[data-st-auto-submit]') : null;
		if (select && select.form) {
			select.form.submit();
		}
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			var openNav = document.querySelector('[data-st-toggle="nav"][aria-expanded="true"]');
			var hadOpen = Boolean(openNav || html.classList.contains('search-open'));
			closeAll();
			if (openNav) {
				openNav.focus();
			}
			if (!hadOpen) {
				// Dismiss open desktop dropdown submenus on Escape (WCAG 1.4.13).
				var dropdowns = document.querySelectorAll('.site-nav li.menu-item-has-children:hover, .site-nav li.page_item_has_children:hover, .site-nav li.menu-item-has-children:focus-within, .site-nav li.page_item_has_children:focus-within');
				if (dropdowns.length) {
					dropdowns.forEach(function (li) {
						li.classList.add('is-dismissed');
						var submenu = li.querySelector('.sub-menu, .children');
						if (submenu && submenu.contains(document.activeElement)) {
							var parentLink = li.querySelector(':scope > a');
							if (parentLink) {
								parentLink.focus();
							}
						}
					});
				}
			}
			return;
		}
		// In the open mobile menu, Tab past the last link or Shift+Tab before the first returns to Menu.
		var navToggle = event.key === 'Tab' && document.querySelector('[data-st-toggle="nav"][aria-expanded="true"]');
		if (navToggle) {
			var navPanel = panelFor(navToggle);
			var links = navPanel ? navLinks(navPanel) : [];
			if (links.length) {
				if (event.shiftKey && document.activeElement === links[0]) {
					event.preventDefault();
					navToggle.focus();
					return;
				}
				if (event.shiftKey && document.activeElement === navToggle) {
					event.preventDefault();
					links[links.length - 1].focus();
					return;
				}
				if (!event.shiftKey && document.activeElement === links[links.length - 1]) {
					event.preventDefault();
					navToggle.focus();
					return;
				}
				if (!event.shiftKey && document.activeElement === navToggle) {
					// From Menu, Tab re-enters the list rather than jumping to the page behind it.
					event.preventDefault();
					links[0].focus();
					return;
				}
			}
		}
		// Keep keyboard focus inside the open search overlay.
		if (event.key === 'Tab' && html.classList.contains('search-open')) {
			var searchOverlay = document.querySelector('[data-st-search]');
			if (!searchOverlay) {
				return;
			}
			var focusable = Array.prototype.filter.call(
				searchOverlay.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
				function (el) {
					return el.offsetParent !== null;
				}
			);
			if (!focusable.length) {
				return;
			}
			var first = focusable[0];
			var last = focusable[focusable.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});

	// Clear Escape-dismissed state once the pointer or focus leaves the menu item.
	['mouseout', 'focusout'].forEach(function (type) {
		document.addEventListener(type, function (event) {
			var li = event.target && event.target.closest ? event.target.closest('.site-nav li.is-dismissed') : null;
			if (li && !li.contains(event.relatedTarget)) {
				li.classList.remove('is-dismissed');
			}
		});
	});

	var wide = window.matchMedia('(min-width: 1080px)');
	function onWideChange(handler) {
		if (wide.addEventListener) {
			wide.addEventListener('change', handler);
		} else if (wide.addListener) {
			wide.addListener(handler);
		}
	}

	// Single-row desktop header guard: if a top-bar menu overflows its single row at any desktop
	// width (many links, zoomed text, wide logo or CTA), collapse cleanly to the menu button instead
	// of dropping onto two rows, and expand back once there is comfortable room.
	var topHeader = !document.getElementById('site-rail') && document.querySelector('.site-header');
	var headerInner = topHeader && topHeader.querySelector('.site-header__inner');
	var navToggleBtn = topHeader && topHeader.querySelector('[data-st-toggle="nav"]');
	var headerNavs = topHeader ? Array.prototype.slice.call(topHeader.querySelectorAll('.site-nav')) : [];
	var collapseUntil = 0;
	var navMeasureQueued = false;

	function navOverflowPx() {
		if (!headerInner) {
			return 0;
		}
		var over = Math.max(0, headerInner.scrollWidth - headerInner.clientWidth);
		for (var i = 0; i < headerNavs.length; i++) {
			var nav = headerNavs[i];
			if (!nav.offsetParent) {
				continue;
			}
			var list = nav.querySelector(':scope > ul, :scope > div > ul');
			if (!list) {
				continue;
			}
			over = Math.max(over, list.scrollWidth - nav.clientWidth);
			var items = list.children;
			var firstTop = null;
			for (var j = 0; j < items.length; j++) {
				var item = items[j];
				if (item.offsetParent === null) {
					continue;
				}
				if (firstTop === null) {
					firstTop = item.offsetTop;
				} else if (Math.abs(item.offsetTop - firstTop) > 4) {
					over = Math.max(over, 24);
				}
				var link = item.querySelector(':scope > a');
				if (link) {
					var cs = getComputedStyle(link);
					var lh = parseFloat(cs.lineHeight) || (parseFloat(cs.fontSize) || 15) * 1.5;
					var pad = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
					if (link.getBoundingClientRect().height > pad + lh * 1.65) {
						over = Math.max(over, 24);
					}
				}
			}
		}
		return over;
	}

	function syncNavCollapse() {
		navMeasureQueued = false;
		if (!headerInner || !navToggleBtn || !headerNavs.length) {
			return;
		}
		if (!wide.matches) {
			collapseUntil = 0;
			html.classList.remove('is-nav-collapsed');
			return;
		}
		var innerWidth = headerInner.clientWidth;
		if (html.classList.contains('is-nav-collapsed')) {
			if (collapseUntil && innerWidth < collapseUntil) {
				return;
			}
			html.classList.remove('is-nav-collapsed');
			var stillOver = navOverflowPx();
			if (stillOver > 2) {
				collapseUntil = innerWidth + stillOver + 24;
				html.classList.add('is-nav-collapsed');
				return;
			}
			collapseUntil = 0;
			if (html.classList.contains('nav-open')) {
				setOpen(navToggleBtn, false);
			}
			return;
		}
		var over = navOverflowPx();
		if (over > 2) {
			collapseUntil = innerWidth + over + 24;
			html.classList.add('is-nav-collapsed');
		}
	}

	function queueNavCollapse() {
		if (!navMeasureQueued) {
			navMeasureQueued = true;
			window.requestAnimationFrame(syncNavCollapse);
		}
	}

	if (headerInner && navToggleBtn && headerNavs.length) {
		syncNavCollapse();
		window.addEventListener('resize', queueNavCollapse, { passive: true });
		window.addEventListener('load', queueNavCollapse);
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(queueNavCollapse);
		}
		if (window.ResizeObserver) {
			new window.ResizeObserver(queueNavCollapse).observe(headerInner);
		}
	}

	onWideChange(function (query) {
		syncNavCollapse();
		var toggle = document.querySelector('[data-st-toggle="nav"]');
		if (query.matches && toggle && !html.classList.contains('is-nav-collapsed')) {
			setOpen(toggle, false);
		}
	});

	// A clear header with no text color chosen for it (no has-header-on-dark or -light from PHP) reads
	// the section under it: white text over a dark hero (a Page Blocks section, a dark image) in both
	// color schemes, dark text over a light one where the dark color scheme made the text light.
	var clearHeader = document.body && document.body.classList.contains('has-transparent-header')
		&& !document.body.classList.contains('has-header-on-dark')
		&& !document.body.classList.contains('has-header-on-light')
		&& document.elementsFromPoint
		&& document.querySelector('.site-header');
	if (clearHeader) {
		var luminance = function (c) {
			var ch = [c.r, c.g, c.b].map(function (v) {
				v /= 255;
				return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
			});
			return 0.2126 * ch[0] + 0.7152 * ch[1] + 0.0722 * ch[2];
		};
		// 'dark', 'light' or '' for the first painted surface under a point of the header. A photo or
		// video without a solid color of its own counts as dark, as heroes usually are.
		var toneAt = function (x, y) {
			var stack = document.elementsFromPoint(x, y);
			for (var i = 0; i < stack.length; i++) {
				if (clearHeader.contains(stack[i])) {
					continue;
				}
				var style = getComputedStyle(stack[i]);
				var bg = parseColor(style.backgroundColor);
				if (bg && bg.a >= 0.5) {
					return luminance(bg) < 0.179 ? 'dark' : 'light';
				}
				if (stack[i].tagName === 'IMG' || stack[i].tagName === 'VIDEO' || /url\(/.test(style.backgroundImage)) {
					return 'dark';
				}
			}
			return '';
		};
		var tonePending = false;
		var applyTone = function () {
			tonePending = false;
			// Only the top of the page shows the first section under the header; once scrolled the
			// header is solid and the last reading stays.
			if (window.scrollY > 8) {
				return;
			}
			document.body.classList.remove('has-header-on-dark', 'has-header-on-light');
			var box = clearHeader.getBoundingClientRect();
			var y = box.top + box.height / 2;
			var votes = { dark: 0, light: 0 };
			[0.25, 0.5, 0.75].forEach(function (f) {
				var tone = toneAt(window.innerWidth * f, y);
				if (tone) {
					votes[tone]++;
				}
			});
			var text = parseColor(getComputedStyle(clearHeader).color);
			if (!text || votes.dark === votes.light) {
				return;
			}
			var textIsLight = luminance(text) > 0.179;
			// A dark hero always gets the white hero text, in either color scheme, so the header reads
			// the same over it; a light hero only needs dark text where the scheme made the text light.
			if (votes.dark > votes.light) {
				document.body.classList.add('has-header-on-dark');
			} else if (votes.light > votes.dark && textIsLight) {
				document.body.classList.add('has-header-on-light');
			}
		};
		var queueTone = function () {
			if (!tonePending) {
				tonePending = true;
				window.requestAnimationFrame(applyTone);
			}
		};
		applyTone();
		window.addEventListener('load', queueTone);
		window.addEventListener('resize', queueTone, { passive: true });
		// Color scheme switches (the dark mode toggle, the system setting) and the return to the top.
		if (window.MutationObserver) {
			new window.MutationObserver(queueTone).observe(html, { attributes: true, attributeFilter: ['class', 'data-theme', 'style'] });
		}
		if (window.matchMedia) {
			var schemeQuery = window.matchMedia('(prefers-color-scheme: dark)');
			if (schemeQuery.addEventListener) {
				schemeQuery.addEventListener('change', queueTone);
			}
		}
	}

	// A header laid over the first section turns solid once the page scrolls.
	if (document.body && document.body.classList.contains('has-transparent-header')) {
		var ticking = false;
		var onScroll = function () {
			ticking = false;
			html.classList.toggle('is-scrolled', window.scrollY > 8);
		};
		window.addEventListener('scroll', function () {
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(onScroll);
			}
		}, { passive: true });
		onScroll();
	}

	// --st-header-height follows the header's real height when it differs from the CSS default
	// (a wrapping menu, an announcement bar). Nothing is written while they agree.
	var siteHeader = document.querySelector('.site-header');
	if (siteHeader && window.ResizeObserver && document.body) {
		var rootRem = parseFloat(getComputedStyle(html).fontSize) || 16;
		var cssHeight = (document.body.classList.contains('has-rail') ? 3.5 : 4) * rootRem + 1;
		new window.ResizeObserver(function () {
			var height = siteHeader.offsetHeight;
			if (height && Math.abs(height - cssHeight) > 0.5) {
				html.style.setProperty('--st-header-height', height + 'px');
			} else {
				html.style.removeProperty('--st-header-height');
			}
		}).observe(siteHeader);
	}

	// Account pages on phones (the tab rows in woocommerce-account.css and edd-account.css): the current section's
	// tab is scrolled into the row's view on load and when the window narrows into the row. Only the row scrolls,
	// never the page, and it jumps rather than animates.
	var accountTab = document.querySelector('.woocommerce-MyAccount-navigation li.is-active, .stackless-account__nav a[aria-current="page"]');
	if (accountTab && window.matchMedia) {
		var accountRow = accountTab.closest('ul');
		var accountPhone = window.matchMedia('(max-width: 767.98px)');
		var revealAccountTab = function () {
			if (!accountPhone.matches || !accountRow) {
				return;
			}
			var item = accountTab.closest('li') || accountTab;
			accountRow.scrollLeft = Math.max(0, item.offsetLeft - (accountRow.clientWidth - item.offsetWidth) / 2);
		};
		revealAccountTab();
		if (accountPhone.addEventListener) {
			accountPhone.addEventListener('change', revealAccountTab);
		}
	}

	// Header and menu > Hide the header while scrolling down: it comes back on any scroll up, near
	// the top, and whenever focus enters it. CSS also keeps it while the menu or search is open.
	var autohide = document.body && (document.body.classList.contains('has-header-autohide') ? document.querySelector('.site-header') : document.body.classList.contains('has-bar-autohide') && document.querySelector('.site-bar'));
	if (autohide) {
		var lastY = window.scrollY;
		var hidePending = false;
		var updateHidden = function () {
			hidePending = false;
			var y = Math.max(window.scrollY, 0);
			if (Math.abs(y - lastY) < 6) {
				return;
			}
			var down = y > lastY;
			lastY = y;
			var keep = y <= autohide.offsetHeight || html.classList.contains('nav-open') || html.classList.contains('search-open') || autohide.contains(document.activeElement);
			html.classList.toggle('is-header-hidden', down && !keep);
		};
		window.addEventListener('scroll', function () {
			if (!hidePending) {
				hidePending = true;
				window.requestAnimationFrame(updateHidden);
			}
		}, { passive: true });
		autohide.addEventListener('focusin', function () {
			html.classList.remove('is-header-hidden');
		});
	}

	/* ---------------------------------------------------------------- Sidebar layout */
	// The rail collapses on desktops (remembered per browser) and is a focus-trapped drawer below 1080px.
	var rail = document.getElementById('site-rail');
	// Set by the account menu below: closes it and returns true when it was open.
	var closeAccount = function () {
		return false;
	};
	if (rail) {
		var body = document.body;
		var railToggles = document.querySelectorAll('[data-st-rail-toggle]');
		var railRelease = null;
		var railSync = function () {
			var open = wide.matches ? !body.classList.contains('rail-collapsed') : html.classList.contains('rail-open');
			railToggles.forEach(function (button) {
				button.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		};
		var railDrawer = function (open, from) {
			html.classList.toggle('rail-open', open);
			if (open && window.StacklessFocus) {
				railRelease = window.StacklessFocus.trap(rail, { returnFocus: from, onEscape: function () {
					// Escape closes an open account menu first, then the drawer.
					if (!closeAccount()) {
						railDrawer(false);
					}
				} });
			} else if (!open && railRelease) {
				var release = railRelease;
				railRelease = null;
				release(railToggles[0]);
			}
			railSync();
		};
		closeRail = function () {
			if (html.classList.contains('rail-open')) {
				railDrawer(false);
			}
		};
		// Intercept outside clicks in capture phase while the mobile drawer is open so dimmed page controls do not receive click-through.
		document.addEventListener('click', function (event) {
			if (!html.classList.contains('rail-open')) {
				return;
			}
			var el = event.target && event.target.nodeType === 1 ? event.target : event.target && event.target.parentElement;
			if (rail.contains(event.target) || (el && el.closest('[data-st-rail-toggle]'))) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			railDrawer(false);
		}, true);
		document.addEventListener('click', function (event) {
			var targetEl = event.target && event.target.closest ? event.target : null;
			var button = targetEl && targetEl.closest('[data-st-rail-toggle]');
			if (button && wide.matches) {
				var collapsed = !body.classList.contains('rail-collapsed');
				body.classList.toggle('rail-collapsed', collapsed);
				try {
					window.localStorage.setItem('stacklessRail', collapsed ? 'collapsed' : 'expanded');
				} catch (e) {}
				railSync();
				// The pressed button can vanish with the hidden rail, or the bar's button once it is
				// back; focus moves to the toggle that stays in view.
				if (collapsed && body.classList.contains('rail-collapse-hidden')) {
					var opener = document.querySelector('.site-rail-open');
					if (opener) {
						opener.focus();
					}
				} else if (!collapsed && !rail.contains(button)) {
					// The rail turns visible a frame later (its visibility transition).
					window.requestAnimationFrame(function () {
						window.requestAnimationFrame(function () {
							var toggle = rail.querySelector('[data-st-rail-toggle]');
							if (toggle) {
								toggle.focus();
							}
						});
					});
				}
			} else if (button) {
				railDrawer(!html.classList.contains('rail-open'), button);
			}
		});
		onWideChange(function () {
			if (html.classList.contains('rail-open')) {
				railDrawer(false);
			}
			railSync();
		});
		railSync();

		// The rail's search field hands a product search to the live results overlay, when there is one.
		var railSearch = rail.querySelector('[data-st-rail-search]');
		var overlayToggle = document.querySelector('[data-st-toggle="search"]');
		var overlayField = document.querySelector('[data-st-search] input[type="search"]');
		if (railSearch && overlayToggle && overlayField && config.productsApi) {
			railSearch.addEventListener('input', function () {
				if (railSearch.value.trim().length < 2) {
					return;
				}
				if (html.classList.contains('rail-open')) {
					railDrawer(false);
				}
				setOpen(overlayToggle, true);
				overlayField.value = railSearch.value;
				railSearch.value = '';
				overlayField.dispatchEvent(new Event('input'));
			});
		}
	}

	// Account menu (sidebar layout): opens above its button, closes on Escape or a click elsewhere.
	var account = document.querySelector('[data-st-account]');
	var accountMenuId = account && account.getAttribute('aria-controls');
	var accountMenu = accountMenuId ? document.getElementById(accountMenuId) : null;
	if (account && accountMenu) {
		var accountOpen = function (open) {
			account.setAttribute('aria-expanded', open ? 'true' : 'false');
			accountMenu.hidden = !open;
		};
		document.addEventListener('click', function (event) {
			if (account.contains(event.target)) {
				accountOpen(accountMenu.hidden);
			} else if (!accountMenu.hidden && !accountMenu.contains(event.target)) {
				accountOpen(false);
			}
		});
		closeAccount = function () {
			if (accountMenu.hidden) {
				return false;
			}
			accountOpen(false);
			account.focus();
			return true;
		};
		if (account.parentNode) {
			account.parentNode.addEventListener('keydown', function (event) {
				if (event.key === 'Escape' && closeAccount()) {
					event.stopPropagation();
				}
			});
		}
	}

	/* ---------------------------------------------------------------- Live product search */
	var overlay = document.querySelector('[data-st-search]');
	if (!overlay || !config.productsApi || !window.fetch) {
		return;
	}
	var field = overlay.querySelector('input[type="search"]');
	var results = overlay.querySelector('#search-overlay-results');
	var list = overlay.querySelector('[data-st-results-list]');
	var title = overlay.querySelector('[data-st-results-title]');
	var all = overlay.querySelector('[data-st-results-all]');
	var discover = overlay.querySelector('[data-st-discover]');
	if (!field || !results || !list) {
		return;
	}
	var timer = null;
	var controller = null;
	var i18n = config.i18n || {};

	function format(text, value) {
		return String(text || '').replace('%s', value);
	}

	function safeUrl(raw) {
		if (typeof raw !== 'string' || !raw.trim()) {
			return '';
		}
		try {
			var parsed = new URL(raw, window.location.href);
			return parsed.protocol === 'http:' || parsed.protocol === 'https:' ? parsed.href : '';
		} catch (e) {
			return '';
		}
	}

	var allowedPriceTags = { SPAN: 1, BDI: 1, DEL: 1, INS: 1, SMALL: 1, STRONG: 1, EM: 1, B: 1, SUB: 1, SUP: 1 };

	function appendSafePrice(target, rawHtml) {
		if (!rawHtml) {
			return;
		}
		var doc = new DOMParser().parseFromString(String(rawHtml), 'text/html');
		// Hide Price Until Login's prompt belongs on the product page only.
		if (doc.body.querySelector('.stackless-login-to-see-price')) {
			return;
		}
		(function walk(source, dest) {
			Array.prototype.forEach.call(source.childNodes, function (node) {
				if (node.nodeType === 3) {
					dest.appendChild(document.createTextNode(node.nodeValue));
					return;
				}
				if (node.nodeType !== 1) {
					return;
				}
				var tag = node.tagName;
				if (allowedPriceTags[tag]) {
					var el = document.createElement(tag.toLowerCase());
					if (node.className && typeof node.className === 'string') {
						el.className = node.className;
					}
					if (node.hasAttribute('aria-hidden')) {
						el.setAttribute('aria-hidden', node.getAttribute('aria-hidden'));
					}
					walk(node, el);
					dest.appendChild(el);
				} else if (tag !== 'SCRIPT' && tag !== 'STYLE') {
					// Unwrap links and unknown inline elements to plain text/safe children.
					walk(node, dest);
				}
			});
		})(doc.body, target);
	}

	function item(product) {
		var href = safeUrl(product && product.permalink);
		if (!href) {
			return null;
		}
		var li = document.createElement('li');
		var link = document.createElement('a');
		link.className = 'search-result';
		link.href = href;

		var media = document.createElement('span');
		media.className = 'search-result__image';
		var imgUrl = product.images && product.images[0] ? safeUrl(product.images[0].thumbnail || product.images[0].src) : '';
		if (imgUrl) {
			var img = document.createElement('img');
			img.src = imgUrl;
			img.alt = '';
			img.loading = 'lazy';
			media.appendChild(img);
		}

		var text = document.createElement('span');
		text.className = 'search-result__text';
		var name = document.createElement('span');
		name.className = 'search-result__name';
		// Store API names are HTML-escaped; decode them as text, never as markup.
		name.textContent = new DOMParser().parseFromString(String(product.name || ''), 'text/html').documentElement.textContent;
		var price = document.createElement('span');
		price.className = 'search-result__price';
		appendSafePrice(price, product.price_html);

		text.appendChild(name);
		// Download results name their category (EDD); Store API products carry none here.
		if (product.category) {
			var meta = document.createElement('span');
			meta.className = 'search-result__meta';
			meta.textContent = new DOMParser().parseFromString(String(product.category), 'text/html').documentElement.textContent;
			text.appendChild(meta);
		}
		text.appendChild(price);
		link.appendChild(media);
		link.appendChild(text);
		li.appendChild(link);
		return li;
	}

	function render(term, products) {
		var valid = products.filter(function (product) {
			return Boolean(safeUrl(product && product.permalink));
		});
		list.textContent = '';
		results.hidden = false;
		if (discover) {
			discover.hidden = Boolean(valid.length);
		}
		if (title) {
			title.textContent = format(i18n.results, term);
		}
		if (all) {
			if (config.searchUrl) {
				all.href = config.searchUrl + (config.searchUrl.indexOf('?') === -1 ? '?' : '&') + 's=' + encodeURIComponent(term) + '&post_type=' + encodeURIComponent(config.postType || 'product');
			}
			all.hidden = !valid.length || !config.searchUrl;
		}
		if (!valid.length) {
			var empty = document.createElement('li');
			empty.className = 'search-results__empty';
			empty.textContent = format(i18n.noResults, term);
			list.appendChild(empty);
			return;
		}
		valid.forEach(function (product) {
			var row = item(product);
			if (row) {
				list.appendChild(row);
			}
		});
	}

	function reset() {
		results.hidden = true;
		if (discover) {
			discover.hidden = false;
		}
		list.textContent = '';
	}

	function search(term) {
		if (controller) {
			controller.abort();
		}
		var current = typeof AbortController === 'function' ? new AbortController() : { signal: undefined, abort: function () {} };
		controller = current;
		results.classList.add('is-loading');
		var url = config.productsApi + (config.productsApi.indexOf('?') === -1 ? '?' : '&') + 'per_page=8&search=' + encodeURIComponent(term);
		fetch(url, { signal: current.signal, credentials: 'same-origin' })
			.then(function (response) {
				return response.ok ? response.json() : [];
			})
			.then(function (products) {
				if (controller === current && field.value.trim() === term) {
					render(term, Array.isArray(products) ? products : []);
				}
			})
			.catch(function () {})
			.then(function () {
				if (controller === current) {
					controller = null;
					results.classList.remove('is-loading');
				}
			});
	}

	// Arrow keys move between the field and the results; Escape still closes the overlay.
	overlay.addEventListener('keydown', function (event) {
		if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
			return;
		}
		var scope = results.hidden ? overlay.querySelector('[data-st-discover]') : results;
		var links = Array.prototype.slice.call(scope ? scope.querySelectorAll('a.search-result') : []);
		if (!links.length) {
			return;
		}
		var index = links.indexOf(document.activeElement);
		if (document.activeElement !== field && index === -1) {
			return;
		}
		event.preventDefault();
		if (event.key === 'ArrowDown') {
			links[index === -1 ? 0 : Math.min(index + 1, links.length - 1)].focus();
		} else if (index <= 0) {
			field.focus();
		} else {
			links[index - 1].focus();
		}
	});

	field.addEventListener('input', function () {
		var term = field.value.trim();
		clearTimeout(timer);
		if (term.length < 2) {
			if (controller) {
				controller.abort();
				controller = null;
			}
			results.classList.remove('is-loading');
			reset();
			return;
		}
		timer = setTimeout(function () {
			search(term);
		}, 220);
	});
})();

/* A sticky product summary taller than the window scrolls to its end before it sticks, so its
   buttons are never out of reach. */
(function () {
	var summary = document.querySelector('.woocommerce div.product div.summary');
	if (!summary || !('ResizeObserver' in window)) {
		return;
	}
	function fit() {
		summary.style.removeProperty('--st-summary-top');
		if (getComputedStyle(summary).position !== 'sticky') {
			return;
		}
		var room = window.innerHeight - summary.offsetHeight - 24;
		if (room < parseFloat(getComputedStyle(summary).top)) {
			summary.style.setProperty('--st-summary-top', room + 'px');
		}
	}
	new ResizeObserver(fit).observe(summary);
	window.addEventListener('resize', fit);
})();
