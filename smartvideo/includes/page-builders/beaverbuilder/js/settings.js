/* global FLBuilder, jQuery */

/* No Beaver field type takes a `disabled` flag, so the gated controls are locked here. */
(function () {
	const CTA_FIELDS = [
		'overlay_enabled',
		'overlay_text',
		'overlay_url',
		'overlay_color',
		'overlay_align',
		'overlay_start',
		'overlay_end',
		'overlay_bg',
		'overlay_bg_color',
		'overlay_bg_opacity',
	];

	FLBuilder.addHook('settings-form-init', function () {
		const form = jQuery(
			'.fl-builder-settings:visible',
			window.parent.document
		);
		form.find('.sv-caption-choose')
			.off('click.svCaptions')
			.on('click.svCaptions', function () {
				const button = jQuery(this);
				const input = button.closest('.sv-caption-file').find('input');
				const picker = window.parent.wp.media({
					title: button.attr('data-title'),
					button: { text: button.attr('data-select') },
					library: { type: 'text/vtt' },
					multiple: false,
				});
				picker.on('select', function () {
					const selected = picker
						.state()
						.get('selection')
						.first()
						.toJSON();
					input.val(selected.url).trigger('change');
				});
				picker.open();
			});
	});

	FLBuilder.addHook('settings-form-init', function () {
		const form = jQuery(
			'.fl-builder-settings:visible',
			window.parent.document
		);

		if (!form.find('.sv-cta-gate').length) {
			return;
		}

		CTA_FIELDS.forEach(function (name) {
			form.find('#fl-field-' + name)
				.addClass('sv-cta-gated')
				.find('input:not([type="hidden"]), select, textarea, button')
				.filter(':enabled')
				.each(function () {
					const field = jQuery(this);
					// serializeArray() skips disabled fields; the hidden twin keeps the saved value in the form.
					if (this.name) {
						jQuery('<input type="hidden">')
							.attr('name', this.name)
							.val(field.val())
							.insertAfter(field);
					}
					field.prop('disabled', true);
				});
		});
	});

	/* Beaver's `toggle`/`show` only exist on select, button-group, icon and photo fields, not text. */
	FLBuilder.addHook('settings-form-init', function () {
		const form = jQuery(
			'.fl-builder-class-beaverbuilder-smartvideo-settings:visible',
			window.parent.document
		);
		const url = form.find('#fl-field-video_url input');

		if (!url.length) {
			return;
		}
		const picker = form.find('#fl-field-video');

		const sync = function () {
			picker.toggle('' === url.val().trim());
		};

		url.off('input.svSource').on('input.svSource', sync);
		sync();
	});
})();
