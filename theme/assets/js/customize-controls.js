/**
 * Customizer controls: the custom font stack fields follow their font choice at once, and the
 * Stackless sliders (Stackless_Theme_Range_Control) stay in step with their number field, with a
 * reset button that empties the setting so the theme default applies again.
 */
(function (api) {
	'use strict';

	if (!api) {
		return;
	}

	['body', 'heading'].forEach(function (where) {
		var id = 'stackless_font_' + where;
		api(id, function (setting) {
			api.control(id + '_custom', function (control) {
				var sync = function () {
					control.active.set(setting.get() === 'custom');
				};
				setting.bind(sync);
			});
		});
	});

	function range(control) {
		var box = control.container[0].querySelector('.stl-range');
		if (!box || !control.setting) {
			return;
		}
		var slider = box.querySelector('.stl-range__slider');
		var number = box.querySelector('.stl-range__number');
		var reset = box.querySelector('.stl-reset');
		var start = slider.getAttribute('data-start') || slider.min;

		var zero = slider.hasAttribute('data-empty-zero');
		var show = function (value) {
			var empty = value === '' || value === null || value === undefined || (zero && String(value) === '0');
			box.classList.toggle('is-default', empty);
			slider.value = empty ? start : value;
			if (document.activeElement !== number) {
				number.value = empty ? '' : value;
			}
		};

		slider.addEventListener('input', function () {
			control.setting.set(slider.value);
		});
		number.addEventListener('input', function () {
			if (number.value !== '') {
				slider.value = number.value;
			}
		});
		reset.addEventListener('click', function () {
			control.setting.set('');
			number.focus();
		});
		control.setting.bind(show);
		show(control.setting.get());

		/* The size an empty field gets by itself: the field's placeholder and the slider's place. */
		control.stlAuto = function (px) {
			var step = Number(number.step) || 1;
			start = String(Math.round(px / step) * step);
			number.placeholder = start;
			show(control.setting.get());
		};
	}

	/* Sizes that follow the text size (type-scale.js): each empty field shows its own, and every size shows what phones get. */
	var scale = window.stacklessThemeTypeScale;
	function showSizes() {
		var sizes = scale.sizes(function (key) {
			var setting = api('stackless_type_' + key);
			return setting && setting.get() !== null && setting.get() !== undefined ? setting.get() : '';
		});
		Object.keys(sizes).forEach(function (key) {
			var control = api.control('stackless_type_' + key);
			if (!control || !control.stlAuto) {
				return;
			}
			control.stlAuto(sizes[key].px);
			var box = control.container[0].querySelector('.stl-range');
			var note = box.querySelector('.stl-range__phone');
			if (!note) {
				note = document.createElement('span');
				note.className = 'stl-range__phone';
				box.querySelector('.stl-range__row').insertAdjacentElement('afterend', note);
			}
			note.hidden = !sizes[key].set;
			note.textContent = scale.phoneText.replace('%s', String(Math.round(sizes[key].phone * 10) / 10));
		});
	}
	if (scale) {
		api.bind('ready', function () {
			api.each(function (setting) {
				if (/^stackless_type_(body_size|post_title_size|h[1-6]_size|heading_scale)$/.test(setting.id)) {
					setting.bind(showSizes);
				}
			});
		});
	}

	/* The heading level picker: shows one level's controls at a time and dots the levels with changes. */
	var LEVEL = /^stackless_type_h([1-6])_(size|weight|leading|tracking)$/;
	var current = 1;
	function levelOf(id) {
		var m = LEVEL.exec(id);
		return m ? Number(m[1]) : 0;
	}
	function showLevel() {
		api.control.each(function (control) {
			var n = levelOf(control.id);
			if (n) {
				control.container.addClass('stl-level-item').toggleClass('stl-level-off', n !== current);
			}
		});
		var picker = api.control('stackless_type_level');
		if (picker) {
			picker.container.find('.stl-levels__button').each(function () {
				this.setAttribute('aria-pressed', Number(this.getAttribute('data-level')) === current ? 'true' : 'false');
			});
		}
	}
	function markLevels() {
		var picker = api.control('stackless_type_level');
		if (!picker) {
			return;
		}
		picker.container.find('.stl-levels__button').each(function () {
			var n = this.getAttribute('data-level');
			var changed = ['size', 'weight', 'leading', 'tracking'].some(function (part) {
				var setting = api('stackless_type_h' + n + '_' + part);
				return setting && String(setting.get() || '') !== '';
			});
			this.classList.toggle('has-changes', changed);
		});
	}
	api.control('stackless_type_level', function (picker) {
		picker.deferred.embedded.done(function () {
			picker.container.on('click', '.stl-levels__button', function () {
				current = Number(this.getAttribute('data-level'));
				showLevel();
			});
			showLevel();
			markLevels();
		});
	});
	api.bind('ready', function () {
		api.each(function (setting) {
			if (LEVEL.test(setting.id)) {
				setting.bind(markLevels);
			}
		});
	});
	api.control.bind('add', function (control) {
		if (levelOf(control.id)) {
			control.deferred.embedded.done(showLevel);
		}
	});

	function maybe(control) {
		if (!control.params || control.params.type !== 'stackless-range' || control.stlRange) {
			return;
		}
		control.stlRange = true;
		control.deferred.embedded.done(function () {
			range(control);
			if (scale && scale.sizes && (control.id === 'stackless_type_body_size' || scale.levels[control.id.replace('stackless_type_', '')])) {
				showSizes();
			}
		});
	}
	api.control.bind('add', maybe);
	api.bind('ready', function () {
		api.control.each(maybe);
		initSectionTools();
		initDependentControls();
	});

	/* One-click color palette and font pairing presets. */
	function bindPresets(control) {
		if (!control.params || control.params.type !== 'stackless-presets' || control.stlPresets) {
			return;
		}
		control.stlPresets = true;
		control.deferred.embedded.done(function () {
			control.container.on('click', '.stl-preset', function () {
				var raw = this.getAttribute('data-values');
				if (!raw) {
					return;
				}
				var values;
				try {
					values = JSON.parse(raw);
				} catch (e) {
					return;
				}
				Object.keys(values).forEach(function (id) {
					var setting = api(id);
					if (setting) {
						setting.set(values[id]);
					}
				});
			});
		});
	}
	api.control.bind('add', bindPresets);
	api.bind('ready', function () {
		api.control.each(bindPresets);
	});

	/* Live WCAG 2.1 contrast calculation for the Colors section. */
	function parseHex(hex) {
		var h = String(hex || '').replace('#', '').trim();
		if (h.length === 3) {
			h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
		}
		if (!/^[0-9a-f]{6}$/i.test(h)) {
			return null;
		}
		return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
	}

	function luminance(rgb) {
		var c = rgb.map(function (ch) {
			var v = ch / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		});
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	}

	function contrastRatio(fg, bg) {
		var a = parseHex(fg);
		var b = parseHex(bg);
		if (!a || !b) {
			return 0;
		}
		var l1 = luminance(a);
		var l2 = luminance(b);
		return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
	}

	function valOr(id, fallback) {
		var s = api(id);
		var v = s ? String(s.get() || '').trim() : '';
		return v !== '' ? v : fallback;
	}

	function updateContrast() {
		var box = document.querySelector('[data-stl-contrast]');
		if (!box) {
			return;
		}
		var pairs = {
			body: [valOr('stackless_color_text', '#262626'), valOr('stackless_color_bg', '#fafafa')],
			heading: [valOr('stackless_color_heading', '#171717'), valOr('stackless_color_surface', '#ffffff')]
		};
		Object.keys(pairs).forEach(function (key) {
			var badge = box.querySelector('[data-stl-pair="' + key + '"] .stl-contrast__badge');
			if (!badge) {
				return;
			}
			var ratio = contrastRatio(pairs[key][0], pairs[key][1]);
			if (!ratio) {
				badge.textContent = '';
				return;
			}
			var ok = ratio >= 4.5;
			badge.textContent = ratio.toFixed(1) + ':1 ' + (ok ? 'AA' : 'Low');
			badge.classList.toggle('is-pass', ok);
			badge.classList.toggle('is-warn', !ok);
		});
	}

	function initSectionTools() {
		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.stl-section-reset');
			if (!btn) {
				return;
			}
			var raw = btn.getAttribute('data-reset-ids');
			if (!raw) {
				return;
			}
			var list;
			try {
				list = JSON.parse(raw);
			} catch (err) {
				return;
			}
			list.forEach(function (id) {
				var setting = api(id);
				if (setting) {
					setting.set('');
				}
			});
		});

		['stackless_color_text', 'stackless_color_bg', 'stackless_color_heading', 'stackless_color_surface'].forEach(function (id) {
			api(id, function (setting) {
				setting.bind(updateContrast);
			});
		});
		api.control('stackless_colors_tools', function (ctrl) {
			ctrl.deferred.embedded.done(updateContrast);
		});
	}

	/* Instant dependent-control visibility (avoids waiting on preview round-trip). */
	function initDependentControls() {
		function syncHeader() {
			var layout = valOr('stackless_header_layout', 'default');
			var rail = layout === 'sidebar';
			var sticky = api('stackless_header_sticky') ? !!api('stackless_header_sticky').get() : true;
			var collapse = valOr('stackless_header_rail_collapse', 'icons');
			var accIn = valOr('stackless_header_account_in', 'full');
			var accOut = valOr('stackless_header_account_out', 'signin');
			var trans = valOr('stackless_header_transparent', 'off');

			var states = {
				stackless_header_sticky: !rail,
				stackless_header_hide_on_scroll: sticky || rail,
				stackless_header_height: !rail,
				stackless_header_width: !rail,
				stackless_header_border: !rail,
				stackless_header_blur: !rail,
				stackless_group_header_rail: rail,
				stackless_header_rail_width: rail,
				stackless_header_rail_collapse: rail,
				stackless_header_rail_default: rail && collapse !== 'off',
				stackless_header_rail_search: rail,
				stackless_header_rail_list_title: rail,
				stackless_group_header_account: rail,
				stackless_header_account_in: rail,
				stackless_header_account_role: rail && accIn !== 'off' && accIn !== 'avatar',
				stackless_header_account_dashboard: rail && accIn !== 'off',
				stackless_header_account_profile: rail && accIn !== 'off',
				stackless_header_account_extras: rail && accIn !== 'off',
				stackless_header_account_logout: rail && accIn !== 'off',
				stackless_header_account_out: rail,
				stackless_header_account_signin_label: rail && accOut !== 'off',
				stackless_header_account_signin_url: rail && accOut !== 'off',
				stackless_group_header_transparent: !rail,
				stackless_header_transparent: !rail,
				stackless_header_transparent_text: !rail && trans !== 'off'
			};
			Object.keys(states).forEach(function (id) {
				var ctrl = api.control(id);
				if (ctrl) {
					ctrl.active.set(states[id]);
				}
			});
		}

		['stackless_header_layout', 'stackless_header_sticky', 'stackless_header_rail_collapse', 'stackless_header_account_in', 'stackless_header_account_out', 'stackless_header_transparent'].forEach(function (id) {
			api(id, function (setting) {
				setting.bind(syncHeader);
			});
		});
		syncHeader();

		api('stackless_footer_text', function (setting) {
			var sync = function () {
				var ctrl = api.control('stackless_footer_credit');
				if (ctrl) {
					ctrl.active.set(String(setting.get() || '').trim() === '');
				}
			};
			setting.bind(sync);
			sync();
		});

		api('stackless_single_layout', function (setting) {
			var sync = function () {
				var ctrl = api.control('stackless_single_sidebar_sticky');
				if (ctrl) {
					ctrl.active.set(setting.get() !== 'centered');
				}
			};
			setting.bind(sync);
			sync();
		});

		api('stackless_single_original_date', function (setting) {
			var sync = function () {
				var ctrl = api.control('stackless_single_original_date_text');
				if (ctrl) {
					ctrl.active.set(setting.get() === 'content' || setting.get() === 'footer');
				}
			};
			setting.bind(sync);
			sync();
		});

		api('stackless_archive_read_more', function (setting) {
			var sync = function () {
				var ctrl = api.control('stackless_archive_read_more_text');
				if (ctrl) {
					ctrl.active.set(!!setting.get());
				}
			};
			setting.bind(sync);
			sync();
		});
	}
})(window.wp && window.wp.customize);
