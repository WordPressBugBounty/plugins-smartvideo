(function () {
	const migrated = {};
	let gateObserver = null;
	let gateFrame = 0;

	function waitForElementor() {
		if (typeof elementor === 'undefined' || !elementor.hooks) {
			setTimeout(waitForElementor, 500);
			return;
		}

		elementor.hooks.addAction(
			'panel/open_editor/widget/smartvideo',
			function (panel, model) {
				observeGatedControls();

				const elId = model.get('id') || model.id;

				if (migrated[elId]) {
					return;
				}

				// Short delay so the panel controls exist in DOM, then migrate.
				setTimeout(function () {
					const result = migrateSettings(model, elId);
					if (result) {
						// Update the DOM input directly since Elementor's
						// panel doesn't re-read from the model automatically.
						setTimeout(function () {
							if (result.video_url) {
								const input = document.querySelector(
									'.elementor-control-video_url input[data-setting="video_url"]'
								);
								if (input) {
									input.value = result.video_url;
								}
							}
							if (result.video_source_type) {
								const select = document.querySelector(
									'.elementor-control-video_source_type select[data-setting="video_source_type"]'
								);
								if (select) {
									select.value = result.video_source_type;
								}
							}
						}, 50);
					}
				}, 100);
			}
		);
	}

	function migrateSettings(model, elId) {
		const settings = model.get('settings');
		if (!settings) {
			migrated[elId] = true;
			return false;
		}

		if (
			String(settings.get('video_url') || '').trim() ||
			(settings.get('__dynamic__') || {}).video_url ||
			'media_library' === settings.get('video_source_type')
		) {
			migrated[elId] = true;
			return false;
		}

		const media = settings.get('media_library');
		const videoType =
			settings.get('video_type') ||
			(media && media.url ? 'media_library' : '');
		let derived = '';
		let newSourceType = 'url';

		switch (videoType) {
			case 'youtube':
				derived = settings.get('youtube') || '';
				break;
			case 'vimeo':
				derived = settings.get('vimeo') || '';
				break;
			case 'swarmify_url':
				derived = settings.get('swarmify_url') || '';
				break;
			case 'another_source': {
				const another = settings.get('another_source');
				derived = another && another.url ? another.url : '';
				break;
			}
			case 'media_library':
				newSourceType = 'media_library';
				break;
		}

		let newSettings = {};
		if ('media_library' === newSourceType) {
			newSettings = { video_source_type: 'media_library' };
		} else if (derived) {
			newSettings = { video_source_type: 'url', video_url: derived };
		} else {
			migrated[elId] = true;
			return false;
		}

		// Use Elementor's command API for proper per-element scoping.
		if (typeof $e !== 'undefined' && $e.run) {
			try {
				const container = model.getContainer
					? model.getContainer()
					: elementor.getContainer(elId);

				if (container) {
					$e.run('document/elements/settings', {
						container,
						settings: newSettings,
					});
					migrated[elId] = true;
					return newSettings;
				}
			} catch (e) {
				if (window.console && window.console.warn) {
					console.warn(
						'[SmartVideo] Elementor $e.run migration failed:',
						e
					);
				}
			}
		}

		for (const key in newSettings) {
			settings.set(key, newSettings[key]);
		}
		migrated[elId] = true;
		return newSettings;
	}

	// Elementor has no `disabled` argument on switcher, select, color or slider
	// controls, so the panel disables the fields the widget tagged in PHP.
	function disableGatedControls(controls) {
		controls.querySelectorAll('.sv-cta-gated').forEach(function (control) {
			control
				.querySelectorAll('input, select, textarea, button')
				.forEach(function (field) {
					field.disabled = true;
				});
			control
				.querySelectorAll('[tabindex]:not([tabindex="-1"])')
				.forEach(function (field) {
					field.setAttribute('tabindex', '-1');
					field.setAttribute('aria-disabled', 'true');
				});
		});
	}

	// #elementor-controls is rebuilt on every panel tab switch without another
	// open_editor hook, so the observer watches the whole panel.
	function observeGatedControls() {
		const panel = document.getElementById('elementor-panel');
		if (gateObserver || !panel) {
			return;
		}

		disableGatedControls(panel);

		gateObserver = new MutationObserver(function () {
			if (gateFrame) {
				return;
			}
			gateFrame = requestAnimationFrame(function () {
				gateFrame = 0;
				disableGatedControls(panel);
			});
		});
		gateObserver.observe(panel, { childList: true, subtree: true });
	}

	if (document.readyState === 'complete') {
		waitForElementor();
	} else {
		window.addEventListener('load', waitForElementor);
	}
})();
