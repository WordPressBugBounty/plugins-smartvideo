import {
	youtubeParser,
	vimeoParser,
} from '../../../src/gutenberg-block/youtube-parser';

jQuery(document).ready(function ($) {
	'use strict';

	$(function () {
		const colorOptions = {
			width: 250,
			palettes: true,
		};
		$('.color-field').wpColorPicker(colorOptions);
	});

	// WordPress cannot escape attribute quotes or shortcode brackets, but stripcslashes() consumes literal backslashes.
	function escShortcodeAttr(val) {
		return val
			.replace(/\\/g, '\\\\')
			.replace(/"/g, '%22')
			.replace(/\]/g, '%5D');
	}

	// Mirrors the server's URL rules (Swarmify.php): the swarmify: scheme is valid
	// for video src but not posters — their bare esc_url would silently drop it.
	// Site- and protocol-relative values pass too: the Media Library returns them,
	// and `new URL()` rejects them without a base.
	function isValidUrl(str, allowSwarmify) {
		if (typeof str !== 'string' || str.trim() === '') {
			return false;
		}
		const value = str.trim();
		if (value.indexOf('/') === 0) {
			return true;
		}
		try {
			const u = new URL(value);
			return (
				u.protocol === 'http:' ||
				u.protocol === 'https:' ||
				(allowSwarmify && u.protocol === 'swarmify:')
			);
		} catch (e) {
			return false;
		}
	}

	function showFieldError($field, message) {
		const errorId = $field.attr('id') + '-error';
		$('#' + errorId)
			.text(message)
			.prop('hidden', false);
		$field
			.attr({ 'aria-invalid': 'true', 'aria-describedby': errorId })
			.trigger('focus');
	}

	function clearFieldErrors($fields) {
		$fields
			.filter('[aria-invalid]')
			.each(function () {
				document.getElementById(
					this.getAttribute('aria-describedby')
				).hidden = true;
			})
			.removeAttr('aria-invalid aria-describedby');
	}

	const svIcon =
		'<svg class="sv-preview-icon" width="48" height="48" viewBox="0 0 47 47" xmlns="http://www.w3.org/2000/svg" fill-rule="evenodd" clip-rule="evenodd" stroke-linejoin="round" stroke-miterlimit="2" aria-hidden="true">' +
		'<path d="M23.04 0l21 11.52v23.04l-21 11.52-21-11.52V11.52L23.05 0z" fill="#FFD84D"/>' +
		'<path d="M15.52 13.43c0-2.01 1.32-2.88 2.93-1.93l17.05 9.92c1.62.94 1.62 2.46 0 3.4l-17.05 9.93c-1.61.94-2.93.07-2.93-1.93v-19.4z" fill="#333"/>' +
		'</svg>';

	function showEmptyPreview($preview) {
		$preview
			.removeClass('has-thumbnail')
			.html(svIcon)
			.append(
				$('<span>').text(
					wp.i18n.__(
						'Paste a video URL or choose from Media Library',
						'swarmify'
					)
				)
			);
	}

	const previewStates = new WeakMap();

	function previewState($dialog) {
		const dialog = $dialog[0];
		if (!previewStates.has(dialog)) {
			previewStates.set(dialog, {
				videoGeneration: 0,
				posterGeneration: 0,
				videoTimer: null,
				posterTimer: null,
			});
		}
		return previewStates.get(dialog);
	}

	function updatePreview($dialog, url, generation) {
		const $preview = $dialog.find('#sv-video-preview');

		if (!url) {
			showEmptyPreview($preview);
			return;
		}
		const state = previewState($dialog);

		const ytId = youtubeParser(url);
		if (ytId) {
			const img = new Image();
			img.alt = '';
			img.src = 'https://img.youtube.com/vi/' + ytId + '/mqdefault.jpg';
			img.onerror = function () {
				if (state.videoGeneration !== generation) {
					return;
				}
				showEmptyPreview($preview);
			};
			$preview.addClass('has-thumbnail').html('').append(img);
		} else {
			const vimeoId = vimeoParser(url);
			if (vimeoId) {
				$preview
					.removeClass('has-thumbnail')
					.html(svIcon)
					.append(
						$('<span class="sv-preview-filename">').text(
							wp.i18n.__('Loading…', 'swarmify')
						)
					);
				const fallbackTitle = wp.i18n.sprintf(
					/* translators: %s: Vimeo video ID. */
					wp.i18n.__('Vimeo #%s', 'swarmify'),
					vimeoId
				);
				$.getJSON(
					'https://vimeo.com/api/oembed.json?url=' +
						encodeURIComponent(url)
				)
					.done(function (data) {
						if (state.videoGeneration !== generation) {
							return;
						}
						if (data.thumbnail_url) {
							const img = new Image();
							img.alt = data.title || '';
							img.src = data.thumbnail_url;
							img.onerror = function () {
								if (state.videoGeneration !== generation) {
									return;
								}
								const title = data.title || fallbackTitle;
								$preview
									.removeClass('has-thumbnail')
									.html(svIcon);
								$preview.append(
									$(
										'<span class="sv-preview-filename">'
									).text(title)
								);
							};
							$preview
								.addClass('has-thumbnail')
								.html('')
								.append(img);
						} else {
							const title = data.title || fallbackTitle;
							$preview.html(svIcon);
							$preview.append(
								$('<span class="sv-preview-filename">').text(
									title
								)
							);
						}
					})
					.fail(function () {
						if (state.videoGeneration !== generation) {
							return;
						}
						$preview.html(svIcon);
						$preview.append(
							$('<span class="sv-preview-filename">').text(
								fallbackTitle
							)
						);
					});
			} else {
				const filename = url.split('/').pop().split('?')[0];
				const $hint = filename
					? $('<span class="sv-preview-filename">').text(filename)
					: null;
				$preview.removeClass('has-thumbnail').html(svIcon);
				if ($hint) {
					$preview.append($hint);
				}
			}
		}
	}

	$(document).on('click', '#swarmify-dialog .sv-tab', function () {
		const $dialog = $(this).closest('.sv-dialog');
		$dialog
			.find('.sv-tab')
			.removeClass('active')
			.attr('aria-selected', 'false')
			.attr('tabindex', '-1');
		$dialog.find('.sv-panel').removeClass('active');
		$(this)
			.addClass('active')
			.attr('aria-selected', 'true')
			.attr('tabindex', '0');

		if ($(this).hasClass('sv-tab-video')) {
			$dialog.find('.sv-panel-video').addClass('active');
		} else if ($(this).hasClass('sv-tab-options')) {
			$dialog.find('.sv-panel-options').addClass('active');
		} else if ($(this).hasClass('sv-tab-advanced')) {
			$dialog.find('.sv-panel-advanced').addClass('active');
		}
		$dialog.find('.sv-dialog-body').scrollTop(0);
	});

	$(document).on(
		'keydown',
		'#swarmify-dialog .sv-tab, .swarmify-tabs [role="tab"]',
		function (e) {
			if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(e.key)) {
				return;
			}
			const $tabs = $(this)
				.closest('[role="tablist"]')
				.find('.sv-tab, [role="tab"]');
			const idx = $tabs.index(this);
			let next;
			if (e.key === 'Home') {
				next = 0;
			} else if (e.key === 'End') {
				next = $tabs.length - 1;
			} else {
				next =
					e.key === 'ArrowRight'
						? (idx + 1) % $tabs.length
						: (idx - 1 + $tabs.length) % $tabs.length;
			}
			$tabs.eq(next).focus().trigger('click');
			e.preventDefault();
		}
	);

	$(document).on('change', '.sv-dialog .swarmify_aspect_ratio', function () {
		const $dialog = $(this).closest('.sv-dialog');
		if ($(this).val() === 'custom') {
			$dialog.find('.swarmify_custom_dimensions').show();
		} else {
			$dialog.find('.swarmify_custom_dimensions').hide();
		}
	});

	$(document).on('change', '.sv-dialog .sv-poster-source', function () {
		const $dialog = $(this).closest('.sv-dialog');
		const val = $(this).val();
		if (val === 'none') {
			$dialog.find('.sv-poster-media-library').hide();
			$dialog.find('.sv-poster-other').hide();
		} else if (val === 'media_library') {
			$dialog.find('.sv-poster-media-library').show();
			$dialog.find('.sv-poster-other').hide();
		} else if (val === 'another_source') {
			$dialog.find('.sv-poster-other').show();
			$dialog.find('.sv-poster-media-library').hide();
		}
	});

	$(document).on('input', '#swarmify-dialog .swarmify_url', function () {
		const $dialog = $(this).closest('.sv-dialog');
		const state = previewState($dialog);
		const generation = ++state.videoGeneration;
		const url = $(this).val();
		clearFieldErrors($(this));
		clearTimeout(state.videoTimer);
		state.videoTimer = setTimeout(function () {
			if (state.videoGeneration === generation) {
				updatePreview($dialog, url, generation);
			}
		}, 300);
	});

	$(document).on('input', '#swarmify-dialog .swarmify_poster', function () {
		const posterUrl = $(this).val();
		clearFieldErrors($(this));
		const $dialog = $(this).closest('.sv-dialog');
		const state = previewState($dialog);
		const generation = ++state.posterGeneration;
		const $posterPreview = $dialog.find('.sv-poster-preview');
		clearTimeout(state.posterTimer);
		state.posterTimer = setTimeout(function () {
			if (state.posterGeneration !== generation) {
				return;
			}
			if (isValidUrl(posterUrl, false)) {
				const $img = $('<img>')
					.attr({ src: posterUrl, alt: '' })
					.on('error', function () {
						if (state.posterGeneration !== generation) {
							return;
						}
						$(this).parent().hide();
					});
				$posterPreview.html('').append($img).show();
			} else {
				$posterPreview.hide().html('');
			}
		}, 300);
	});

	function openMediaFrame(element, type, onSelect) {
		const button = $(element);
		const dialog = document.getElementById('swarmify-dialog');
		const insideDialog = dialog && dialog.contains(element);
		const $container = button.closest('.sv-dialog, .swarmify-widget-div');

		if (element._svMediaWindow === undefined) {
			const frame = wp.media({
				title:
					type === 'video'
						? wp.i18n.__('Insert a video', 'swarmify')
						: wp.i18n.__('Insert an image', 'swarmify'),
				library: { type },
				multiple: false,
				button: { text: wp.i18n.__('Insert', 'swarmify') },
			});
			element._svMediaWindow = frame;
			frame.on('select', function () {
				const selected = frame
					.state()
					.get('selection')
					.first()
					.toJSON();
				let generation = null;
				if (insideDialog) {
					const state = previewState($container);
					generation =
						type === 'video'
							? ++state.videoGeneration
							: ++state.posterGeneration;
				}
				onSelect(button, $container, selected, generation);
				if (insideDialog && !dialog.open) {
					dialog.showModal();
				}
			});
			frame.on('close', function () {
				if (insideDialog && !dialog.open) {
					dialog.showModal();
				}
			});
		}
		if (insideDialog) {
			dialog.close();
		}
		element._svMediaWindow.open();
	}

	$(document).on('click', '.swarmify_add_video', function () {
		openMediaFrame(
			this,
			'video',
			function (button, $container, video, generation) {
				clearFieldErrors(
					$container
						.find('.swarmify_url')
						.val(video.url)
						.trigger('change')
				);
				if (generation !== null) {
					updatePreview($container, video.url, generation);
				}
			}
		);
		return false;
	});

	$(document).on('click', '.swarmify_add_image', function () {
		openMediaFrame(this, 'image', function (button, $container, image) {
			clearFieldErrors(
				$container
					.find('.swarmify_poster')
					.val(image.url)
					.trigger('change')
			);
			button.text(wp.i18n.__('Replace image', 'swarmify'));
			const $posterPreview = $container.find('.sv-poster-preview');
			const $img = $('<img>').attr({ src: image.url, alt: '' });
			$posterPreview.html('').append($img).show();
		});
		return false;
	});

	$(document).on('click', '.swarmify_insert_button', function () {
		const $dialog = $(this).closest('.sv-dialog');

		const $url = $dialog.find('.swarmify_url');
		const url = $url.val();
		if (!url) {
			$dialog.find('.sv-tab-video').trigger('click');
			showFieldError(
				$url,
				wp.i18n.__('Video URL is required.', 'swarmify')
			);
			return;
		}
		if (!youtubeParser(url) && !isValidUrl(url, true)) {
			$dialog.find('.sv-tab-video').trigger('click');
			showFieldError(
				$url,
				wp.i18n.__('Please enter a valid URL.', 'swarmify')
			);
			return;
		}

		const parts = ['[smartvideo src="' + escShortcodeAttr(url) + '"'];

		const posterSource = $dialog.find('.sv-poster-source').val();
		const $poster = $dialog.find('.swarmify_poster');
		const poster = $poster.val().trim();
		if (posterSource !== 'none' && poster) {
			if (!isValidUrl(poster, false)) {
				$dialog.find('.sv-tab-video').trigger('click');
				$dialog
					.find('.sv-poster-source')
					.val('another_source')
					.trigger('change');
				showFieldError(
					$poster,
					wp.i18n.__(
						'Poster must be a valid URL (http or https).',
						'swarmify'
					)
				);
				return;
			}
			parts.push('poster="' + escShortcodeAttr(poster) + '"');
		}

		const validRatios = ['16:9', '4:3', '1:1', '21:9', '9:16', 'custom'];
		const ratio = $dialog.find('.swarmify_aspect_ratio').val();
		if (ratio && ratio !== '16:9' && validRatios.indexOf(ratio) !== -1) {
			parts.push('aspect_ratio="' + ratio + '"');
		}
		if (ratio === 'custom') {
			const w = $dialog.find('.swarmify_width').val() || '1280';
			const h = $dialog.find('.swarmify_height').val() || '720';
			parts.push('width="' + escShortcodeAttr(w) + '"');
			parts.push('height="' + escShortcodeAttr(h) + '"');
		}

		const defaults = window.smartvideoDefaults;
		[
			['autoplay', 'autoplay'],
			['muted', 'muted'],
			['loop', 'loop'],
			['controls', 'controls'],
			['video_inline', 'playsinline'],
			['unresponsive', 'responsive'],
		].forEach(([cls, attr]) => {
			if ($dialog.find('.swarmify_' + cls).is(':checked')) {
				parts.push(attr + '="true"');
			} else if (defaults[attr]) {
				parts.push(attr + '="false"');
			}
		});

		const shortcode = parts.join(' ') + ']';
		wp.media.editor.insert(shortcode);
		reset_form_elements($dialog);
		const d = document.getElementById('swarmify-dialog');
		if (d) {
			d.close();
		}
	});

	$(document).on('click', '.sv-dialog-close', function () {
		const d = document.getElementById('swarmify-dialog');
		if (d) {
			d.close();
		}
	});

	function reset_form_elements(modal) {
		const state = previewState(modal);
		++state.videoGeneration;
		++state.posterGeneration;
		clearTimeout(state.videoTimer);
		clearTimeout(state.posterTimer);
		const defaults = window.smartvideoDefaults || {};

		clearFieldErrors(modal.find('.sv-input'));
		modal.find('input[type="text"]').val('');
		modal.find('.swarmify_width').val('1280');
		modal.find('.swarmify_height').val('720');

		modal.find('select').each(function () {
			this.selectedIndex = 0;
		});

		modal.find('.swarmify_autoplay').prop('checked', !!defaults.autoplay);
		modal.find('.swarmify_muted').prop('checked', !!defaults.muted);
		modal.find('.swarmify_loop').prop('checked', !!defaults.loop);
		modal.find('.swarmify_controls').prop('checked', !!defaults.controls);
		modal
			.find('.swarmify_video_inline')
			.prop('checked', !!defaults.playsinline);
		modal
			.find('.swarmify_unresponsive')
			.prop('checked', !!defaults.responsive);

		modal.find('.swarmify_custom_dimensions').hide();
		modal.find('.sv-poster-media-library').hide();
		modal.find('.sv-poster-other').hide();

		showEmptyPreview(modal.find('#sv-video-preview'));

		modal
			.find('.swarmify_add_image')
			.text(wp.i18n.__('Select poster image', 'swarmify'));
		modal.find('.sv-poster-preview').hide().html('');
	}

	(function () {
		const $dialog = $('.sv-dialog');
		if ($dialog.length) {
			reset_form_elements($dialog);
		}
	})();

	$(document).on('click', '.swarmify-tabs button', function () {
		const parent = $(this).parent().parent();
		$('.swarmify-tabs button', parent)
			.removeClass('active')
			.attr('aria-selected', 'false')
			.attr('tabindex', '-1');
		$(this)
			.addClass('active')
			.attr('aria-selected', 'true')
			.attr('tabindex', '0');
		if ($(this).hasClass('swarmify-main-tab')) {
			$('.swarmify-basic,.swarmify-advanced', parent).hide();
			$('.swarmify-main', parent).show();
		} else if ($(this).hasClass('swarmify-basic-tab')) {
			$('.swarmify-main,.swarmify-advanced', parent).hide();
			$('.swarmify-basic', parent).show();
		} else if ($(this).hasClass('swarmify-advanced-tab')) {
			$('.swarmify-basic,.swarmify-main', parent).hide();
			$('.swarmify-advanced', parent).show();
		}
	});

	$(document).on(
		'change',
		'.swarmify-widget-div .swarmify_aspect_ratio',
		function () {
			const parent = $(this).closest('.swarmify-widget-div');
			if ($(this).val() === 'custom') {
				parent.find('.swarmify_custom_dimensions').show();
			} else {
				parent.find('.swarmify_custom_dimensions').hide();
			}
		}
	);

	$(document).on('click', '.swarmify_add_youtube', function () {
		const parent = $(this).closest('.swarmify-widget-div');
		if (!parent.length) {
			return;
		}
		parent.find('.video_url_fancybox').show();
		parent.find('.video_url_fancybox .yt').show();
		parent.find('.video_url_fancybox .other').hide();
	});

	$(document).on(
		'click',
		'.swarmify-widget-div .swarmify_add_source',
		function () {
			const parent = $(this).closest('.swarmify-widget-div');
			parent.find('.video_url_fancybox').show();
			parent.find('.video_url_fancybox .yt').hide();
			parent.find('.video_url_fancybox .other').show();
		}
	);

	$(document).on(
		'click',
		'.swarmify-widget-div .swarmify_add_image_source',
		function () {
			const parent = $(this).closest('.swarmify-widget-div');
			parent.find('.image_url_fancybox').show();
		}
	);

	function update_swarmify_video(main) {
		const div_id = main.prev().parent().attr('id');
		const title = $('#' + div_id + '_title').find('.swarmify_title');
		title.trigger('keyup');
		main.closest('.video_url_fancybox, .image_url_fancybox').hide();
	}

	$(document).on('click', '.swarmify-lightbox-button', function () {
		update_swarmify_video($(this));
	});

	$(document).on('click', '.swarmify-lightbox-button-img', function () {
		update_swarmify_video($(this));
	});

	function setInfoTooltip(button, open) {
		clearTimeout(button.data('swarmifyHideTimer'));
		button.attr('aria-expanded', String(open));
		button.next('.swarmify_info_tooltip').toggle(open);
	}

	function infoButton(element) {
		const el = $(element);
		return el.is('.swarmify_info') ? el : el.prev('.swarmify_info');
	}

	function closeInfoTooltips(buttons) {
		buttons.data('swarmifyPinned', false);
		buttons.each(function () {
			setInfoTooltip($(this), false);
		});
	}

	function isInsideInfo(button, node) {
		return (
			$(node).closest(button.add(button.next('.swarmify_info_tooltip')))
				.length > 0
		);
	}

	$(document).on(
		'mouseenter',
		'.swarmify_info, .swarmify_info_tooltip',
		function () {
			setInfoTooltip(infoButton(this), true);
		}
	);

	$(document).on(
		'mouseleave',
		'.swarmify_info, .swarmify_info_tooltip',
		function () {
			const button = infoButton(this);
			if (button.data('swarmifyPinned')) {
				return;
			}
			clearTimeout(button.data('swarmifyHideTimer'));
			button.data(
				'swarmifyHideTimer',
				setTimeout(() => setInfoTooltip(button, false), 150)
			);
		}
	);

	$(document).on('click', '.swarmify_info', function () {
		const button = $(this);
		const pin = !button.data('swarmifyPinned');
		button.data('swarmifyPinned', pin);
		setInfoTooltip(button, pin);
	});

	// mousedown, not click: the media-library buttons' click handlers return false and stop propagation.
	$(document).on('mousedown', function (event) {
		closeInfoTooltips(
			$('.swarmify_info[aria-expanded="true"]').filter(function () {
				return !isInsideInfo($(this), event.target);
			})
		);
	});

	$(document).on('focusout', '.swarmify_info', function (event) {
		const button = $(this);
		if (!event.relatedTarget || isInsideInfo(button, event.relatedTarget)) {
			return;
		}
		// Native matches(): jQuery's selector engine rejects :hover.
		if (
			!button.data('swarmifyPinned') &&
			button
				.add(button.next('.swarmify_info_tooltip'))
				.toArray()
				.some((el) => el.matches(':hover'))
		) {
			return;
		}
		closeInfoTooltips(button);
	});

	// A click inside the Customizer preview iframe never reaches this document.
	$(window).on('blur', function () {
		closeInfoTooltips($('.swarmify_info[aria-expanded="true"]'));
	});

	// Capture phase: the Customizer's own Escape handler would collapse the widget first.
	document.addEventListener(
		'keydown',
		function (event) {
			if (event.defaultPrevented || event.key !== 'Escape') {
				return;
			}
			const open = $('.swarmify_info[aria-expanded="true"]').filter(
				':visible'
			);
			if (open.length) {
				event.preventDefault();
				event.stopPropagation();
				closeInfoTooltips(open);
			}
		},
		true
	);
});
