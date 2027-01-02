/**
 * Text and heading sizes from the one text size, for the Customizer: the same sums as
 * stackless_theme_type_size_vars() in inc/design.php. customize-preview.js draws them and
 * customize-controls.js shows them in the size fields left empty.
 */
(function (data) {
	'use strict';

	if (!data) {
		return;
	}

	/* A number for CSS, as stackless_theme_css_number() writes it. */
	function number(n, decimals) {
		return String(parseFloat(n.toFixed(decimals || 3)));
	}

	/* stackless_theme_fluid_between(): min px on a 390px phone, max px on a 1280px screen. */
	function between(min, max) {
		var rem = function (v) {
			return number(v / 16, 4) + 'rem';
		};
		if (max - min < 0.05) {
			return rem(max);
		}
		var slope = (max - min) / (1280 - 390);
		return 'clamp(' + rem(min) + ', ' + rem(min - slope * 390) + ' + ' + number(slope * 100) + 'vw, ' + rem(max) + ')';
	}

	/* stackless_theme_type_phone_size(). */
	function phone(px, text) {
		var phoneText = text > 16 ? 16 + (text - 16) / 2 : text;
		return Math.min(px, phoneText * Math.pow(px / text, 0.7));
	}

	/* stackless_theme_type_saved_size(): null when the setting is empty. */
	function saved(get, key) {
		var raw = String(get(key)).trim();
		var range = data.ranges[key];
		if (!range || raw === '' || isNaN(Number(raw))) {
			return null;
		}
		return Math.max(range[0], Math.min(range[1], Number(raw)));
	}

	/*
	 * Every size as {property, px, phone, set}. get(key) returns the saved stackless_type_{key};
	 * set is false for a size no setting touches, where the stylesheet's own applies.
	 */
	function sizes(get) {
		var typed = saved(get, 'body_size');
		var text = typed === null ? data.text : typed;
		var ratio = data.ratios[get('heading_scale')] || 0;
		var out = { body_size: { property: '--st-content-size', px: text, phone: phone(text, text), set: typed !== null } };
		Object.keys(data.levels).forEach(function (key) {
			var step = ratio > 0 ? data.steps[key] || 0 : 0;
			var px = saved(get, key);
			var set = px !== null || typed !== null || step > 0;
			if (px === null) {
				px = Math.max(12, (step > 0 ? 16 * Math.pow(ratio, step) : data.levels[key][1]) * text / data.text);
			}
			out[key] = { property: data.levels[key][0], px: px, phone: phone(px, text), set: set };
		});
		return out;
	}

	data.number = number;
	data.between = between;
	data.sizes = sizes;
})(window.stacklessThemeTypeScale);
