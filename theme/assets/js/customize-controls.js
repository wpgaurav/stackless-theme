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
		});
	}
	api.control.bind('add', maybe);
	api.bind('ready', function () {
		api.control.each(maybe);
	});
})(window.wp && window.wp.customize);
