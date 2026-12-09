(function ($) {
	const textInputSelector = '.smartvideo-wpb-text-input';
	const selectVideoSelector = '.smartvideo-wpb-select-video';
	const removeVideoSelector = '.smartvideo-wpb-remove-video';

	$(document)
		.off('input.smartvideoWpb change.smartvideoWpb', textInputSelector)
		.on(
			'input.smartvideoWpb change.smartvideoWpb',
			textInputSelector,
			function () {
				$(this)
					.siblings('.wpb_vc_param_value')
					.val(encodeURIComponent(this.value))
					.trigger('change');
			}
		);

	$(document)
		.off('click.smartvideoWpb', selectVideoSelector)
		.on('click.smartvideoWpb', selectVideoSelector, function (event) {
			event.preventDefault();

			const button = this;
			const $wrapper = $(button).closest('.smartvideo-wpb-media');
			const $value = $wrapper.find('.wpb_vc_param_value');
			const frame = window.wp.media({
				title: button.dataset.title,
				button: { text: button.dataset.button },
				library: { type: 'video' },
				multiple: false,
			});

			frame.on('open', function () {
				const currentId = Number($value.val());
				if (currentId) {
					frame
						.state()
						.get('selection')
						.add(window.wp.media.attachment(currentId));
				}
			});

			frame.on('select', function () {
				const video = frame.state().get('selection').first().toJSON();
				$value.val(video.id).trigger('change');
				$wrapper.find('.smartvideo-wpb-media-name')[0].textContent =
					video.filename || video.title || '';
			});

			frame.open();
		});

	$(document)
		.off('click.smartvideoWpb', removeVideoSelector)
		.on('click.smartvideoWpb', removeVideoSelector, function (event) {
			event.preventDefault();

			const $wrapper = $(this).closest('.smartvideo-wpb-media');
			$wrapper.find('.wpb_vc_param_value').val('').trigger('change');
			$wrapper.find('.smartvideo-wpb-media-name')[0].textContent = '';
		});
})(window.jQuery);
