/* global jQuery, pagelayer_ajax_url, pagelayer_ajax_nonce, pagelayer_postID */

window.pagelayer_render_html_pl_smartvideo = function (el) {
	const previous = el.$.data('smartvideo-preview-request');
	if (previous) {
		previous.abort();
	}
	const request = jQuery.ajax({
		/* eslint-disable camelcase */
		url: pagelayer_ajax_url,
		type: 'POST',
		data: {
			action: 'smartvideo_pagelayer_preview',
			pagelayer_nonce: pagelayer_ajax_nonce,
			post_id: pagelayer_postID,
			atts: el.atts,
		},
		/* eslint-enable camelcase */
		success(response) {
			if (response.success) {
				el.$.find('.smartvideo-pagelayer').html(response.data);
			}
		},
	});
	el.$.data('smartvideo-preview-request', request);
};
