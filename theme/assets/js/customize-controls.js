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

		var show = function (value) {
			var empty = value === '' || value === null || value === undefined;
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
