/**
 * Customizer preview: redraws the color and font custom properties as their settings change, so
 * those settings skip the preview reload, and swaps the clear header's text color the same way. Mirrors stackless_theme_design_vars() in inc/design.php
 * for the properties in stackless_theme_design_live_properties(). Bundled fonts get their
 * @font-face rules only once picked, so nothing loads that is not in use.
 */
(function (api, data, scale) {
	'use strict';

	if (!api || !data || !scale) {
		return;
	}

	var ids = ['stackless_font_body', 'stackless_font_body_custom', 'stackless_font_heading', 'stackless_font_heading_custom', 'stackless_heading_case'];
	Object.keys(data.colors).forEach(function (key) {
		ids.push('stackless_color_' + key);
	});
	ids.push('stackless_type_heading_scale', 'stackless_type_heading_weight', 'stackless_type_body_weight_custom', 'stackless_font_mono_custom', 'stackless_type_link_underline', 'stackless_type_control_height', 'stackless_type_button_case', 'stackless_type_quote_heading_font', 'stackless_logo_width', 'stackless_header_height', 'stackless_header_nav_size', 'stackless_header_nav_case', 'stackless_header_rail_width', 'stackless_archive_image_ratio', 'stackless_single_image_ratio', 'stackless_related_columns', 'stackless_store_card_ratio', 'stackless_store_card_fit');
	Object.keys(data.weights || {}).forEach(function (key) {
		ids.push('stackless_type_' + key);
	});
	Object.keys(data.layout || {}).forEach(function (key) {
		ids.push('stackless_layout_' + key);
	});
	Object.keys(data.widths || {}).forEach(function (key) {
		ids.push('stackless_width_' + key);
	});
	ids.push('stackless_layout_corners', 'stackless_layout_shadows', 'stackless_layout_density', 'stackless_layout_borders');
	Object.keys(data.type || {}).forEach(function (key) {
		ids.push('stackless_type_' + key);
	});

	var cssNumber = scale.number;

	/* A px size as a fluid clamp(), as stackless_theme_fluid_size() writes it: full size at 1280px, three quarters at 390px. */
	function fluid(px) {
		return scale.between(px <= 16 ? px : Math.max(16, px * 0.75), px);
	}

	/* A font stack as stackless_theme_sanitize_font_stack() keeps it. */
	function cleanStack(raw) {
		var custom = raw.replace(/[^A-Za-z0-9 ,"'_-]/g, '').trim();
		if ((custom.split('"').length - 1) % 2 !== 0) {
			custom = custom.replace(/"/g, '');
		}
		if ((custom.split("'").length - 1) % 2 !== 0) {
			custom = custom.replace(/'/g, '');
		}
		return custom.slice(0, 300).trim();
	}

	function value(id) {
		var setting = api(id);
		var current = setting ? setting.get() : '';
		return current === null || current === undefined ? '' : String(current);
	}

	function hex(color) {
		return /^#([0-9a-f]{3}){1,2}$/i.test(color) ? color : '';
	}

	function rgb(color) {
		var h = color.replace('#', '');
		if (h.length === 3) {
			h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
		}
		return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
	}

	/* Mixes two hex colors; weight is the share of a (0-1). Same as stackless_theme_mix_hex(). */
	function mix(a, b, weight) {
		var x = rgb(a);
		var y = rgb(b);
		return '#' + x.map(function (channel, i) {
			return ('0' + Math.round(channel * weight + y[i] * (1 - weight)).toString(16)).slice(-2);
		}).join('');
	}

	/* High-contrast foreground (#ffffff or #171717) for a hex background. Same as stackless_theme_contrast_color(). */
	function contrastColor(color) {
		var channels = rgb(color).map(function (c) {
			var v = c / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		});
		var lum = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
		return (1.05 / (lum + 0.05)) >= ((lum + 0.05) / 0.05) ? '#ffffff' : '#171717';
	}

	/* The bundled font picked for 'body' or 'heading', or ''. Display faces never set body text. */
	function bundled(where) {
		var choice = value('stackless_font_' + where);
		if (choice.indexOf('font-') !== 0) {
			return '';
		}
		var slug = choice.slice(5);
		var font = data.fonts[slug];
		return font && (where === 'heading' || font.use === 'both') ? slug : '';
	}

	function stack(where) {
		var choice = value('stackless_font_' + where);
		if (!Object.prototype.hasOwnProperty.call(data.stacks, choice)) {
			return '';
		}
		if (choice === 'custom') {
			var custom = value('stackless_font_' + where + '_custom').replace(/[^A-Za-z0-9 ,"'_-]/g, '').trim().slice(0, 300);
			if ((custom.split('"').length - 1) % 2 !== 0) {
				custom = custom.replace(/"/g, '');
			}
			if ((custom.split("'").length - 1) % 2 !== 0) {
				custom = custom.replace(/'/g, '');
			}
			return custom;
		}
		if (choice.indexOf('font-') === 0 && bundled(where) === '') {
			return '';
		}
		return data.stacks[choice] || '';
	}

	function vars() {
		var out = {};
		Object.keys(data.colors).forEach(function (key) {
			var property = data.colors[key][0];
			var color = hex(value('stackless_color_' + key));
			if (color !== '' && color.toLowerCase() !== data.colors[key][1]) {
				out[property] = color;
			}
		});
		var primary = out['--st-primary'];
		if (primary) {
			var channels = rgb(primary);
			var hover = mix(primary, '#000000', 0.85);
			out['--st-primary-hover'] = hover;
			out['--st-primary-light'] = mix(primary, '#ffffff', 0.1);
			out['--st-primary-text'] = mix(primary, '#000000', 0.65);
			out['--st-on-primary'] = contrastColor(primary);
			out['--st-on-primary-hover'] = contrastColor(hover);
			out['--st-ring'] = '0 0 0 3px rgba(' + channels.join(', ') + ', .25)';
		}
		if (out['--st-link']) {
			out['--st-link-hover'] = mix(out['--st-link'], '#000000', 0.85);
		}
		if (out['--st-border']) {
			out['--st-border-strong'] = mix(out['--st-border'], '#000000', 0.92);
		}
		if (out['--st-surface']) {
			out['--st-surface-muted'] = mix(out['--st-surface'], '#000000', 0.965);
		}
		var headerH = parseInt(value('stackless_header_height'), 10);
		if (headerH >= 48 && headerH <= 96 && headerH !== 64) {
			out['--st-header-bar-h'] = headerH + 'px';
			out['--st-header-height'] = 'calc(' + headerH + 'px + 1px)';
		}
		var navSize = parseInt(value('stackless_header_nav_size'), 10);
		if (navSize >= 13 && navSize <= 18 && navSize !== 15) {
			out['--st-nav-size'] = navSize + 'px';
		}
		if (value('stackless_header_nav_case') === 'uppercase') {
			out['--st-nav-transform'] = 'uppercase';
		}
		var railW = parseInt(value('stackless_header_rail_width'), 10);
		if (railW >= 240 && railW <= 320) {
			out['--st-rail'] = railW + 'px';
		}
		var cardRatio = value('stackless_archive_image_ratio');
		if (['16/9', '4/3', '3/2', '1/1', 'auto'].indexOf(cardRatio) !== -1) {
			out['--st-card-ratio'] = cardRatio;
		}
		var singleRatio = value('stackless_single_image_ratio');
		if (['16/9', '21/9', '4/3', '3/2'].indexOf(singleRatio) !== -1) {
			out['--st-single-media-ratio'] = singleRatio;
		}
		var relCols = parseInt(value('stackless_related_columns'), 10);
		if (relCols === 2 || relCols === 4) {
			out['--st-related-cols'] = String(relCols);
		}
		var prodRatio = value('stackless_store_card_ratio');
		if (['1/1', '4/3', '3/4', '16/10'].indexOf(prodRatio) !== -1) {
			out['--st-product-card-ratio'] = prodRatio;
		}
		var prodFit = value('stackless_store_card_fit');
		if (prodFit === 'cover' || prodFit === 'contain') {
			out['--st-product-card-fit'] = prodFit;
		}
		var body = stack('body');
		if (body !== '') {
			out['--st-font'] = body;
		}
		var heading = stack('heading');
		if (heading !== '') {
			out['--st-font-heading'] = heading;
		}
		var slug = bundled('heading');
		var tuning = slug !== '' ? data.fonts[slug].heading || {} : {};
		if (tuning.weight !== undefined) {
			out['--st-heading-weight'] = String(parseInt(tuning.weight, 10));
		}
		if (tuning.tracking !== undefined) {
			out['--st-heading-tracking'] = String(tuning.tracking).replace(/[^0-9.em-]/g, '');
		}
		if (value('stackless_heading_case') === 'uppercase') {
			out['--st-heading-transform'] = 'uppercase';
		}
		/* The text size and everything that follows it, as stackless_theme_type_size_vars(). */
		var sizes = scale.sizes(function (key) {
			return value('stackless_type_' + key);
		});
		Object.keys(sizes).forEach(function (key) {
			if (sizes[key].set) {
				out[sizes[key].property] = scale.between(sizes[key].phone, sizes[key].px);
			}
		});
		if (sizes.body_size.set) {
			out['--st-text-base'] = out['--st-content-size'];
		}
		/* The type settings, as stackless_theme_type_vars(): they win over the heading font's own. */
		var type = data.type || {};
		Object.keys(type).forEach(function (key) {
			if (sizes[key]) {
				return;
			}
			var setting = type[key];
			var raw = value('stackless_type_' + key).trim();
			if (raw === '' || isNaN(Number(raw))) {
				return;
			}
			var n = Math.min(setting[2], Math.max(setting[1], Number(raw)));
			if (key === 'body_leading') {
				out['--st-content-leading'] = cssNumber(n);
			}
			if (setting[3] !== null && Math.abs(n - setting[3]) < 0.0001) {
				return;
			}
			out[setting[0]] = setting[5] && setting[4] === 'px' ? fluid(n) : cssNumber(n) + setting[4];
		});
		var weights = data.weights || {};
		Object.keys(weights).forEach(function (key) {
			var chosen = value('stackless_type_' + key);
			if (weights[key].allowed.indexOf(chosen) !== -1) {
				out[weights[key].property] = chosen;
			}
		});
		/* A custom text weight wins over the Light / Medium buttons, as in stackless_theme_type_vars(). */
		var custom = value('stackless_type_body_weight_custom').trim();
		if (custom !== '' && !isNaN(Number(custom))) {
			var w = Math.min(900, Math.max(100, Math.round(Number(custom))));
			if (w === 400) {
				delete out['--st-body-weight'];
			} else {
				out['--st-body-weight'] = String(w);
			}
		}
		/* Layout, as stackless_theme_layout_vars() and the width settings in stackless_theme_design_vars(). */
		var layout = data.layout || {};
		Object.keys(layout).forEach(function (key) {
			var setting = layout[key];
			var raw = value('stackless_layout_' + key).trim();
			if (raw === '' || isNaN(Number(raw))) {
				return;
			}
			var n = Math.min(setting[2], Math.max(setting[1], Number(raw)));
			if (setting[3] !== null && Math.abs(n - setting[3]) < 0.0001) {
				return;
			}
			if (setting[5] === 'fluid' && setting[4] === 'px') {
				out[setting[0]] = fluid(n);
			} else if (setting[5] === 'gutter' && setting[4] === 'px') {
				out[setting[0]] = 'clamp(' + cssNumber(Math.min(16, n)) + 'px, 4vw, ' + cssNumber(n) + 'px)';
			} else {
				out[setting[0]] = cssNumber(n) + setting[4];
			}
		});
		Object.keys(data.widths || {}).forEach(function (key) {
			var range = data.widths[key];
			var n = parseInt(value('stackless_width_' + key), 10);
			if (n > 0) {
				n = Math.min(range[1], Math.max(range[0], n));
				if (n !== range[2]) {
					out['--st-' + key] = n + 'px';
				}
			}
		});
		[['corners', 'stackless_layout_corners'], ['shadows', 'stackless_layout_shadows'], ['densities', 'stackless_layout_density'], ['borders', 'stackless_layout_borders']].forEach(function (pair) {
			var set = (data[pair[0]] || {})[value(pair[1])];
			if (set) {
				Object.keys(set).forEach(function (property) {
					out[property] = set[property];
				});
			}
		});
		var controlH = (data.controlHeights || {})[value('stackless_type_control_height')];
		if (controlH && value('stackless_type_control_height') !== '') {
			out['--st-control-h'] = controlH;
		}
		var mono = cleanStack(value('stackless_font_mono_custom'));
		if (mono !== '') {
			out['--st-font-mono'] = mono;
		}
		var weight = value('stackless_type_heading_weight');
		if (/^[3-9]00$/.test(weight)) {
			out['--st-heading-weight'] = weight;
		}
		return out;
	}

	function root(properties, selector) {
		var keys = Object.keys(properties);
		return keys.length ? (selector || ':root') + '{' + keys.map(function (property) {
			return property + ':' + properties[property] + ';';
		}).join('') + '}' : '';
	}

	function faces() {
		var css = '';
		[bundled('body'), bundled('heading')].filter(function (slug, i, list) {
			return slug !== '' && list.indexOf(slug) === i;
		}).forEach(function (slug) {
			var font = data.fonts[slug];
			font.faces.forEach(function (face) {
				css += '@font-face{font-family:"' + font.name + '";src:url("' + face[0] + '") format("woff2");font-weight:' + face[1] + ';font-style:' + face[2] + ';font-display:swap' + (face[3] ? ';unicode-range:' + face[3] : '') + '}';
			});
		});
		return css;
	}

	function element() {
		var style = document.getElementById('stackless-theme-live-design-inline-css');
		if (!style) {
			style = document.createElement('style');
			style.id = 'stackless-theme-live-design-inline-css';
			document.head.appendChild(style);
		}
		return style;
	}

	var queued = false;
	function render() {
		if (queued) {
			return;
		}
		queued = true;
		window.requestAnimationFrame(function () {
			queued = false;
			document.body.classList.toggle('has-cards-original', value('stackless_archive_image_ratio') === 'auto');
			var palette = {};
			Object.keys(data.palette).forEach(function (property) {
				palette['--wp--preset--color--' + data.palette[property]] = 'var(' + property + ')';
			});
			var links = value('stackless_type_link_underline') === 'hover' ? (data.linkUnderline || '') : '';
			var logoW = parseInt(value('stackless_logo_width'), 10);
			var logoCss = (logoW >= 40 && logoW <= 400) ? '.custom-logo-link .custom-logo{width:min(' + logoW + 'px,60vw);max-height:none;height:auto}' : '';
			var extra = '';
			if (api('stackless_type_quote_heading_font') && api('stackless_type_quote_heading_font').get()) {
				extra += ':where(.entry-content blockquote, .post-standfirst, .entry-standfirst){font-family:var(--st-font-heading,inherit)}';
			}
			if (value('stackless_type_button_case') === 'uppercase') {
				extra += ':where(.button, button[type="submit"], .wp-element-button, .wp-block-button__link){text-transform:uppercase;letter-spacing:.04em}';
			}
			var pRatio = value('stackless_store_card_ratio');
			if (['1/1', '4/3', '3/4', '16/10'].indexOf(pRatio) !== -1) {
				extra += 'body.stackless-theme :is(.fct-product-card-image-wrap, .fct-product-card-image-wrap img, img.fct-product-card-image, .st-download-card__media, .st-download-card__media img, .woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail),body.stackless-theme.woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail{aspect-ratio:' + pRatio + '}';
			}
			var pFit = value('stackless_store_card_fit');
			if (pFit === 'cover' || pFit === 'contain') {
				extra += 'body.stackless-theme :is(.fct-product-card-image-wrap img, img.fct-product-card-image, .st-download-card__media img, .woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail),body.stackless-theme.woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail{object-fit:' + pFit + '}';
			}
			/* Layout properties print as :root:root, as stackless_theme_design_split_layout() does. */
			var all = vars();
			var general = {};
			var layout = {};
			Object.keys(all).forEach(function (property) {
				((data.layoutProperties || []).indexOf(property) !== -1 ? layout : general)[property] = all[property];
			});
			element().textContent = (faces() + root(general) + root(layout, ':root:root') + root(palette) + links + logoCss + extra).replace(/[<>]/g, '');
		});
	}

	ids.forEach(function (id) {
		api(id, function (setting) {
			setting.bind(render);
		});
	});

	// Header text over the first section: swaps the clear header's text color on views that
	// Header over the first section lays the header over (window.stacklessThemeHeaderAuto).
	api('stackless_header_transparent_text', function (setting) {
		setting.bind(function (text) {
			if (!window.stacklessThemeHeaderAuto || !document.body.classList.contains('has-transparent-header')) {
				return;
			}
			document.body.classList.toggle('has-header-on-light', text === 'dark');
			document.body.classList.toggle('has-header-on-dark', text !== 'dark');
		});
	});

	api('stackless_footer_layout', function (setting) {
		setting.bind(function (val) {
			document.body.classList.toggle('has-footer-centered', val === 'centered');
		});
	});

	api('stackless_footer_tone', function (setting) {
		setting.bind(function (val) {
			document.body.classList.toggle('has-footer-dark', val === 'dark');
		});
	});
})(window.wp && window.wp.customize, window.stacklessThemePreview, window.stacklessThemeTypeScale);
