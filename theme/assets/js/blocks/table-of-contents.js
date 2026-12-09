/*
 * Stackless blocks: Table of Contents.
 * A collapsible table of contents opens and closes from its title row, and the link of the section
 * being read is marked (aria-current="location") while the list is open.
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var head = event.target.closest ? event.target.closest('.stb-toc-collapsible .stb-toc-head') : null;
		var toc = head ? head.closest('.stb-toc') : null;
		var toggle = toc ? toc.querySelector('.stb-toc-toggle') : null;
		var body = toc ? toc.querySelector('.stb-toc-body') : null;
		if (!toggle || !body) {
			return;
		}
		var open = body.hidden;
		body.hidden = !open;
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		toc.classList.toggle('is-collapsed', !open);
		mark();
	});

	// Every list's links and the headings they lead to, in document order.
	var lists = [];
	Array.prototype.forEach.call(document.querySelectorAll('nav.stb-toc'), function (toc) {
		var items = [];
		Array.prototype.forEach.call(toc.querySelectorAll('a.stb-toc-link[href^="#"]'), function (link) {
			var id = link.getAttribute('href').slice(1);
			var target = document.getElementById(id);
			if (!target) {
				try {
					target = document.getElementById(decodeURIComponent(id));
				} catch (e) {}
			}
			if (target) {
				items.push({ link: link, target: target });
			}
		});
		if (items.length) {
			lists.push({ toc: toc, items: items, current: null });
		}
	});
	if (!lists.length) {
		return;
	}

	// The section being read: the last heading above a line 30% down the screen.
	function mark() {
		var line = Math.max(120, window.innerHeight * 0.3);
		lists.forEach(function (list) {
			var body = list.toc.querySelector('.stb-toc-body');
			var active = null;
			if (!body || !body.hidden) {
				for (var i = 0; i < list.items.length; i++) {
					if (list.items[i].target.getBoundingClientRect().top > line) {
						break;
					}
					active = list.items[i];
				}
			}
			if (active === list.current) {
				return;
			}
			if (list.current) {
				list.current.link.removeAttribute('aria-current');
			}
			list.current = active;
			if (active) {
				active.link.setAttribute('aria-current', 'location');
			}
		});
	}

	var queued = false;
	window.addEventListener('scroll', function () {
		if (!queued) {
			queued = true;
			window.requestAnimationFrame(function () {
				queued = false;
				mark();
			});
		}
	}, { passive: true });
	window.addEventListener('resize', mark, { passive: true });
	mark();
})();
