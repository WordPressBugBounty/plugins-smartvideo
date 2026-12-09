<?php

class SmartvideoDiviWidget extends ET_Builder_Module {

	public $slug       = 'smartvideo_divi_module';
	public $vb_support = 'on';

	protected $module_credits = array(
		'module_uri' => '',
		'author'     => 'Swarmify',
		'author_uri' => 'https://swarmify.com',
	);

	/**
	 * Initialize the Divi module by setting its display name.
	 *
	 * @return void
	 */
	public function init() {
		$this->name = esc_html__( 'SmartVideo', 'swarmify' );
	}

	/**
	 * Configure the Divi advanced fields panel for this module.
	 *
	 * @return array<string, mixed> Advanced field configuration consumed by Divi.
	 */
	public function get_advanced_fields_config() {
		return array(
			'background'   => array(
				'css'                  => array(
					'important' => false,
				),
				'use_background_video' => false,
			),
			'button'       => false,
			'fonts'        => false,
			'link_options' => false,
			'text'         => false,
			'text_shadow'  => false,
		);
	}

	private static function is_painting_settings() {
		global $pagenow;

		// The post edit screens carry the classic builder; admin-ajax carries the
		// definitions both builders paint from, but also heartbeat and autosave.
		return et_core_is_fb_enabled()
			|| et_builder_is_loading_data()
			|| et_builder_is_loading_data( 'bb' )
			|| ( is_admin() && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) );
	}

	/**
	 * Define the editor fields exposed by this Divi module.
	 *
	 * @return array<string, mixed> Divi field definitions.
	 */
	public function get_fields() {
		$gate = \Swarmify\Smartvideo\CtaGate::resolve( self::is_painting_settings() );

		// 'gated' never matches overlay_enabled ('on'/'off'), which hides the dependent
		// controls — Divi's `readonly` flag never reaches their colour pickers.
		$cta_visible_when = $gate['disabled'] ? 'gated' : 'on';

		return array(
			'video_src'          => array(
				'label'            => esc_html__( 'Video source', 'swarmify' ),
				'description'      => esc_html__( 'Choose Video URL to paste a link from YouTube, Vimeo, or any direct video file (.mp4), or pick a video from your Media Library.', 'swarmify' ),
				'type'             => 'select',
				'options'          => array(
					'media_library'  => esc_html__( 'Media Library', 'swarmify' ),
					'another_source' => esc_html__( 'Video URL', 'swarmify' ),
					'youtube'        => esc_html__( 'YouTube (legacy)', 'swarmify' ),
					'vimeo'          => esc_html__( 'Vimeo (legacy)', 'swarmify' ),
				),
				'default'          => 'media_library',
				'default_on_front' => 'media_library',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'source',
			),

			'media_library'      => array(
				'label'              => esc_html__( 'Video File', 'swarmify' ),
				'type'               => 'upload',
				'option_category'    => 'basic_option',
				'data_type'          => 'video',
				'upload_button_text' => esc_attr__( 'Upload a video', 'swarmify' ),
				'choose_text'        => esc_attr__( 'Choose a Video File', 'swarmify' ),
				'update_text'        => esc_attr__( 'Set As Video', 'swarmify' ),
				'description'        => esc_html__( 'Upload a video from your media library.', 'swarmify' ),
				'default'            => 'https://swarmify.com/wp-content/uploads/SmartVideoIntroMain.mp4',
				'computed_affects'   => array(
					'__video',
				),
				'show_if'            => array(
					'video_src' => 'media_library',
				),
				'toggle_slug'        => 'smartvideo',
				'sub_toggle'         => 'source',
			),

			'youtube'            => array(
				'label'           => esc_html__( 'Youtube link', 'swarmify' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'show_if'         => array(
					'video_src' => 'youtube',
				),
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'source',
			),

			'vimeo'              => array(
				'label'           => esc_html__( 'Vimeo link', 'swarmify' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'show_if'         => array(
					'video_src' => 'vimeo',
				),
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'source',
			),

			'another_source'     => array(
				'label'           => esc_html__( 'Video URL', 'swarmify' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'description'     => esc_html__( 'Paste a YouTube, Vimeo, or direct video URL. YouTube links are converted to embed format automatically.', 'swarmify' ),
				'show_if'         => array(
					'video_src' => 'another_source',
				),
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'source',
			),

			// Not a video_src select option — hidden in the VB, kept only for old shortcode content.
			'swarmify_url'       => array(
				'label'           => esc_html__( 'Video URL', 'swarmify' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'show_if'         => array(
					'video_src' => 'swarmify_url',
				),
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'source',
			),

			'poster_src'         => array(
				'label'            => esc_html__( 'Poster source', 'swarmify' ),
				'type'             => 'select',
				'options'          => array(
					'none'           => esc_html__( 'Automatic', 'swarmify' ),
					'media_library'  => esc_html__( 'Media library', 'swarmify' ),
					'another_source' => esc_html__( 'Other', 'swarmify' ),
				),
				'default'          => 'none',
				'default_on_front' => 'none',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'source',
			),

			'internal_poster'    => array(
				'label'              => esc_html__( 'Poster image', 'swarmify' ),
				'type'               => 'upload',
				'option_category'    => 'basic_option',
				'data_type'          => 'image',
				'upload_button_text' => esc_attr__( 'Upload an image', 'swarmify' ),
				'choose_text'        => esc_attr__( 'Choose an image file', 'swarmify' ),
				'update_text'        => esc_attr__( 'Set as poster image', 'swarmify' ),
				'show_if'            => array(
					'poster_src' => 'media_library',
				),
				'toggle_slug'        => 'smartvideo',
				'sub_toggle'         => 'source',
			),

			'external_poster'    => array(
				'label'           => esc_html__( 'Poster URL', 'swarmify' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'show_if'         => array(
					'poster_src' => 'another_source',
				),
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'source',
			),

			// basic options
			'aspect_ratio'       => array(
				'label'           => esc_html__( 'Aspect Ratio', 'swarmify' ),
				'description'     => esc_html__( 'Select a standard aspect ratio or choose Custom to set exact dimensions.', 'swarmify' ),
				'type'            => 'select',
				'options'         => \Swarmify\Smartvideo\AspectRatio::get_options(),
				// Divi drops a value equal to the default on save, so presets must differ from it; an unset ratio keeps the stored width and height.
				'default'         => 'custom',
				'option_category' => 'basic_option',
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'basic',
			),

			'video_height'       => array(
				'label'           => esc_html__( 'Height', 'swarmify' ),
				'type'            => 'range',
				'default'         => '720',
				'unitless'        => true,
				'range_settings'  => array(
					'min'  => '0',
					'max'  => '900',
					'step' => '1',
				),
				'show_if'         => array(
					'aspect_ratio' => 'custom',
				),
				'option_category' => 'basic_option',
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'basic',
			),

			'video_width'        => array(
				'label'           => esc_html__( 'Width', 'swarmify' ),
				'type'            => 'range',
				'default'         => '1280',
				'unitless'        => true,
				'range_settings'  => array(
					'min'  => '0',
					'max'  => '1920',
					'step' => '1',
				),
				'show_if'         => array(
					'aspect_ratio' => 'custom',
				),
				'option_category' => 'basic_option',
				'toggle_slug'     => 'smartvideo',
				'sub_toggle'      => 'basic',
			),
			'autoplay'           => array(
				'label'            => esc_html__( 'Autoplay', 'swarmify' ),
				'type'             => 'yes_no_button',
				'options'          => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default_on_front' => 'off',
				'depends_show_if'  => 'on',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'basic',
			),
			'muted'              => array(
				'label'            => esc_html__( 'Muted', 'swarmify' ),
				'type'             => 'yes_no_button',
				'options'          => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default_on_front' => 'off',
				'depends_show_if'  => 'on',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'basic',
			),
			'loop'               => array(
				'label'            => esc_html__( 'Loop', 'swarmify' ),
				'type'             => 'yes_no_button',
				'options'          => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default_on_front' => 'off',
				'depends_show_if'  => 'on',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'basic',
			),

			// advanced options
			'controls'           => array(
				'label'            => esc_html__( 'Controls', 'swarmify' ),
				'type'             => 'yes_no_button',
				'options'          => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default_on_front' => 'on',
				'depends_show_if'  => 'on',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'advanced',
			),
			'playsinline'        => array(
				'label'            => esc_html__( 'Play inline', 'swarmify' ),
				'type'             => 'yes_no_button',
				'options'          => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default_on_front' => 'off',
				'depends_show_if'  => 'on',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'advanced',
			),
			'responsive'         => array(
				'label'            => esc_html__( 'Responsive', 'swarmify' ),
				'type'             => 'yes_no_button',
				'options'          => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default_on_front' => 'on',
				'depends_show_if'  => 'on',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'advanced',
			),

			'cta_gate'           => array(
				'type'        => 'warning',
				'value'       => $gate['disabled'],
				'display_if'  => true,
				'message'     => \Swarmify\Smartvideo\CtaGate::html( $gate ),
				'className'   => 'sv-cta-gate',
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_enabled'    => array(
				'label'            => esc_html__( 'Enable call to action', 'swarmify' ),
				'description'      => esc_html__( 'Show a text or link overlay on this video.', 'swarmify' ),
				'type'             => 'yes_no_button',
				'options'          => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default'          => 'off',
				'default_on_front' => 'off',
				'readonly'         => $gate['disabled'],
				'className'        => $gate['disabled'] ? 'sv-cta-gated' : '',
				'toggle_slug'      => 'smartvideo',
				'sub_toggle'       => 'call_to_action',
			),
			'overlay_text'       => array(
				'label'       => esc_html__( 'Text', 'swarmify' ),
				'description' => esc_html__( 'Plain text only, 200 characters max.', 'swarmify' ),
				'type'        => 'text',
				'maxlength'   => 200,
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_url'        => array(
				'label'       => esc_html__( 'Link URL (optional)', 'swarmify' ),
				'description' => esc_html__( 'Opens in a new tab. Leave blank for text-only. Very long URLs are shortened when the video renders.', 'swarmify' ),
				'type'        => 'text',
				'placeholder' => 'https://example.com/sale',
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_color'      => array(
				'label'       => esc_html__( 'Text color', 'swarmify' ),
				'type'        => 'color-alpha',
				'default'     => '#ffffff',
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_align'      => array(
				'label'       => esc_html__( 'Position', 'swarmify' ),
				'type'        => 'select',
				'options'     => array(
					'top'          => esc_html__( 'Top', 'swarmify' ),
					'top-left'     => esc_html__( 'Top left', 'swarmify' ),
					'top-right'    => esc_html__( 'Top right', 'swarmify' ),
					'bottom'       => esc_html__( 'Bottom', 'swarmify' ),
					'bottom-left'  => esc_html__( 'Bottom left', 'swarmify' ),
					'bottom-right' => esc_html__( 'Bottom right', 'swarmify' ),
				),
				'default'     => 'bottom',
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_start'      => array(
				'label'       => esc_html__( 'Show from', 'swarmify' ),
				'type'        => 'select',
				// Divi hands the option map to the Visual Builder as a JS object, which
				// lists integer-like keys first; the suffix keeps the declared order.
				'options'     => array(
					'play' => esc_html__( 'On play', 'swarmify' ),
					'3s'   => esc_html__( '3 seconds', 'swarmify' ),
					'5s'   => esc_html__( '5 seconds', 'swarmify' ),
					'10s'  => esc_html__( '10 seconds', 'swarmify' ),
				),
				'default'     => '3s',
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_end'        => array(
				'label'       => esc_html__( 'Hide after', 'swarmify' ),
				'description' => esc_html__( 'Ignored when it is at or before the show-from time.', 'swarmify' ),
				'type'        => 'select',
				'options'     => array(
					'until_end' => esc_html__( 'Until end', 'swarmify' ),
					'10s'       => esc_html__( '10 seconds', 'swarmify' ),
					'15s'       => esc_html__( '15 seconds', 'swarmify' ),
					'20s'       => esc_html__( '20 seconds', 'swarmify' ),
				),
				'default'     => 'until_end',
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_bg'         => array(
				'label'       => esc_html__( 'Background', 'swarmify' ),
				'description' => esc_html__( 'Show a solid background behind the text.', 'swarmify' ),
				'type'        => 'yes_no_button',
				'options'     => array(
					'off' => esc_html__( 'No', 'swarmify' ),
					'on'  => esc_html__( 'Yes', 'swarmify' ),
				),
				'default'     => 'on',
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_bg_color'   => array(
				'label'       => esc_html__( 'Background color', 'swarmify' ),
				'type'        => 'color-alpha',
				'default'     => '#000000',
				'show_if'     => array(
					'overlay_enabled' => $cta_visible_when,
					'overlay_bg'      => 'on',
				),
				'toggle_slug' => 'smartvideo',
				'sub_toggle'  => 'call_to_action',
			),
			'overlay_bg_opacity' => array(
				'label'          => esc_html__( 'Background opacity', 'swarmify' ),
				'type'           => 'range',
				'default'        => '75',
				'unitless'       => true,
				'range_settings' => array(
					'min'  => '0',
					'max'  => '100',
					'step' => '1',
				),
				'show_if'        => array(
					'overlay_enabled' => $cta_visible_when,
					'overlay_bg'      => 'on',
				),
				'toggle_slug'    => 'smartvideo',
				'sub_toggle'     => 'call_to_action',
			),
		);
	}

	/**
	 * Define the settings-modal toggles (tabs) for this Divi module.
	 *
	 * @return array<string, mixed> Toggle configuration for the Divi settings modal.
	 */
	public function get_settings_modal_toggles() {
		return array(
			'advanced' => array(
				'toggles' => array(
					'smartvideo' => array(
						'priority'          => 24,
						'sub_toggles'       => array(
							'source'         => array(
								'name' => __( 'Source', 'swarmify' ),
							),
							'basic'          => array(
								'name' => __( 'Basic', 'swarmify' ),
							),
							'advanced'       => array(
								'name' => __( 'Advanced', 'swarmify' ),
							),
							'call_to_action' => array(
								'name' => __( 'Call to action', 'swarmify' ),
							),
						),
						'tabbed_subtoggles' => true,
						'title'             => __( 'SmartVideo settings', 'swarmify' ),
					),
				),
			),
		);
	}

	/**
	 * Render the SmartVideo Divi module to a <smartvideo> HTML string.
	 *
	 * @param  array       $attrs       Module attributes from the builder.
	 * @param  string|null $content     Inner content (unused).
	 * @param  string|null $render_slug Render slug (unused).
	 * @return string|void Rendered markup, or nothing when no video URL is configured.
	 */
	public function render( $attrs, $content = null, $render_slug = null ) {
		// Resolve video URL from the selected source type
		$swarmify_url = '';
		if ( 'media_library' === $this->props['video_src'] && $this->props['media_library'] ) {
			$swarmify_url = $this->props['media_library'];
		} elseif ( 'youtube' === $this->props['video_src'] && $this->props['youtube'] ) {
			$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $this->props['youtube'], false );
		} elseif ( 'vimeo' === $this->props['video_src'] && $this->props['vimeo'] ) {
			$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $this->props['vimeo'], false );
		} elseif ( 'another_source' === $this->props['video_src'] && $this->props['another_source'] ) {
			$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $this->props['another_source'], false );
		} elseif ( 'swarmify_url' === $this->props['video_src'] && $this->props['swarmify_url'] ) {
			// As saved, as in 2.4.9: the player names the CDN file after src.
			$swarmify_url = $this->props['swarmify_url'];
		}

		if ( empty( $swarmify_url ) ) {
			return;
		}

		$poster_url = 'media_library' === $this->props['poster_src'] ? $this->props['internal_poster'] : $this->props['external_poster'];
		$has_poster = 'none' !== $this->props['poster_src'] && ! empty( $poster_url );

		list( $width, $height ) = \Swarmify\Smartvideo\AspectRatio::resolve(
			$this->props['aspect_ratio'] ?? '',
			absint( $this->props['video_width'] ),
			absint( $this->props['video_height'] )
		);

		$schema_poster = 'none' !== $this->props['poster_src'] ? $poster_url : '';
		\Swarmify\Smartvideo\SchemaCollector::add( $swarmify_url, $schema_poster );

		// Build attribute list — empty/disabled attrs are skipped so we never
		// emit double-space runs inside the tag. Canonical order:
		// src, poster, autoplay, muted, loop, controls, playsinline, width, height, class.
		$attrs   = array();
		$attrs[] = 'src="' . esc_url( $swarmify_url, array_merge( wp_allowed_protocols(), array( 'swarmify' ) ) ) . '"';
		if ( $has_poster ) {
			$attrs[] = 'poster="' . esc_url( $poster_url ) . '"';
		}
		if ( 'on' === $this->props['autoplay'] ) {
			$attrs[] = 'autoplay';
		}
		if ( 'on' === $this->props['muted'] ) {
			$attrs[] = 'muted';
		}
		if ( 'on' === $this->props['loop'] ) {
			$attrs[] = 'loop';
		}
		if ( 'on' === $this->props['controls'] ) {
			$attrs[] = 'controls';
		}
		if ( 'on' === $this->props['playsinline'] ) {
			$attrs[] = 'playsinline';
		}
		$attrs[] = 'width="' . esc_attr( $width ) . '"';
		$attrs[] = 'height="' . esc_attr( $height ) . '"';
		if ( 'on' === $this->props['responsive'] ) {
			$attrs[] = 'class="swarm-fluid"';
			$style   = \Swarmify\Smartvideo\AspectRatio::style( $width, $height );
			if ( '' !== $style ) {
				$attrs[] = 'style="' . $style . '"';
			}
		}

		$setup = \Swarmify\Smartvideo\OverlayMarkup::setup_attr(
			array(
				'overlayEnabled'   => 'on' === ( $this->props['overlay_enabled'] ?? 'off' ),
				'overlayText'      => $this->props['overlay_text'] ?? '',
				'overlayUrl'       => $this->props['overlay_url'] ?? '',
				'overlayColor'     => $this->props['overlay_color'] ?? '',
				'overlayAlign'     => $this->props['overlay_align'] ?? '',
				'overlayStart'     => $this->props['overlay_start'] ?? '',
				'overlayEnd'       => $this->props['overlay_end'] ?? '',
				'overlayBg'        => 'on' === ( $this->props['overlay_bg'] ?? 'on' ),
				'overlayBgColor'   => $this->props['overlay_bg_color'] ?? '',
				'overlayBgOpacity' => $this->props['overlay_bg_opacity'] ?? '',
			)
		);
		if ( ! empty( $setup ) ) {
			$attrs[] = 'data-swarm-setup="' . $setup . '"';
		}

		$smartvideo = '<smartvideo ' . implode( ' ', $attrs ) . '></smartvideo>';

		return \Swarmify\Smartvideo\Facade::wrap(
			$smartvideo,
			array(
				'src'        => $swarmify_url,
				'poster'     => $has_poster ? $poster_url : '',
				'width'      => $width,
				'height'     => $height,
				'autoplay'   => 'on' === $this->props['autoplay'],
				'responsive' => 'on' === $this->props['responsive'],
			)
		);
	}
}

new SmartvideoDiviWidget();
