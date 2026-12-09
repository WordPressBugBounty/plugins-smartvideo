<?php

namespace Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ElementorSmartvideo extends \Elementor\Widget_Base {

	/**
	 * Get the unique widget machine name used by Elementor.
	 *
	 * @return string Widget identifier.
	 */
	public function get_name() {
		return 'smartvideo';
	}

	/**
	 * Get the human-readable widget title shown in the Elementor panel.
	 *
	 * @return string Localized widget title.
	 */
	public function get_title() {
		return esc_html__( 'SmartVideo', 'swarmify' );
	}

	/**
	 * Get the Elementor panel icon CSS class for this widget.
	 *
	 * @return string Icon class name.
	 */
	public function get_icon() {
		return 'smartvideo-icon';
	}

	/**
	 * Get the categories the widget appears under in the Elementor panel.
	 *
	 * @return string[] Category slugs.
	 */
	public function get_categories() {
		return array( 'Smart_video', 'basic' );
	}

	/**
	 * Get search keywords for the Elementor widget panel.
	 *
	 * @return string[] Keyword list used to surface this widget via search.
	 */
	public function get_keywords() {
		return array( 'video', 'player', 'embed', 'youtube', 'vimeo', 'smartvideo' );
	}

	/**
	 * Declare frontend script dependencies for this Elementor widget.
	 *
	 * @return string[] Registered script handles.
	 */
	public function get_script_depends() {
		return array( 'smartvideo-elementor-frontend' );
	}

	/**
	 * Register editor controls (settings sections and fields) for this widget.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$playback_defaults = \Swarmify\Smartvideo\Settings::create()->playback_defaults();

		$this->start_controls_section(
			'section_video',
			array(
				'label' => __( 'Video', 'swarmify' ),
			)
		);

		// Legacy controls — HIDDEN so Elementor preserves old saved values
		// in the settings model for backward compat + JS migration.
		foreach ( array( 'video_type', 'youtube', 'vimeo', 'swarmify_url' ) as $legacy ) {
			$this->add_control( $legacy, array(
				'type'    => Controls_Manager::HIDDEN,
				'default' => '',
			) );
		}
		$this->add_control( 'another_source', array(
			'type'    => Controls_Manager::HIDDEN,
			'default' => '',
		) );

		$this->add_control(
			'video_source_type',
			array(
				'label'   => __( 'Source', 'swarmify' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'url',
				'options' => array(
					'url'           => __( 'URL', 'swarmify' ),
					'media_library' => __( 'Media Library', 'swarmify' ),
				),
			)
		);

		$this->add_control(
			'video_url',
			array(
				'label'       => __( 'Video URL', 'swarmify' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'https://www.youtube.com/watch?v=... or any video URL', 'swarmify' ),
				'description' => __( 'YouTube, Vimeo, Swarmify, or direct video URL', 'swarmify' ),
				'label_block' => true,
				'dynamic'     => array(
					'active' => true,
				),
				'condition'   => array(
					'video_source_type' => 'url',
				),
			)
		);

		$this->add_control(
			'media_library',
			array(
				'label'      => __( 'Choose Video', 'swarmify' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => 'video',
				'dynamic'    => array(
					'active' => true,
				),
				'condition'  => array(
					'video_source_type' => 'media_library',
				),
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Video title', 'swarmify' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( "Used in this video's search-engine markup. Leave blank to use the page title.", 'swarmify' ),
				'label_block' => true,
				'dynamic'     => array(
					'active' => true,
				),
			)
		);

		$this->add_control(
			'poster_options',
			array(
				'label'     => __( 'Poster', 'swarmify' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'poster',
			array(
				'label'   => __( 'Poster source', 'swarmify' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'           => __( 'Automatic', 'swarmify' ),
					'media_library'  => __( 'Media library', 'swarmify' ),
					'another_source' => __( 'Other', 'swarmify' ),
				),
			)
		);

		$this->add_control(
			'poster_media_library',
			array(
				'label'      => __( 'Poster image', 'swarmify' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => 'image',
				'condition'  => array(
					'poster' => 'media_library',
				),
				'dynamic'    => array(
					'active' => true,
				),
			)
		);

		$this->add_control(
			'poster_another_src',
			array(
				'label'         => __( 'Poster URL', 'swarmify' ),
				'type'          => Controls_Manager::URL,
				'autocomplete'  => false,
				'show_external' => false,
				'label_block'   => true,
				'media_type'    => 'image',
				'placeholder'   => __( 'https://example.com/poster.jpg', 'swarmify' ),
				'condition'     => array(
					'poster' => 'another_source',
				),
				'dynamic'       => array(
					'active' => true,
				),
			)
		);

		$this->add_control(
			'aspect_ratio',
			array(
				'label'     => __( 'Aspect Ratio', 'swarmify' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16:9',
				'options'   => \Swarmify\Smartvideo\AspectRatio::get_options(),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'video_width',
			array(
				'label'     => __( 'Width', 'swarmify' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '1280',
				'condition' => array(
					'aspect_ratio' => 'custom',
				),
			)
		);

		$this->add_control(
			'video_height',
			array(
				'label'     => __( 'Height', 'swarmify' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '720',
				'condition' => array(
					'aspect_ratio' => 'custom',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'Basic_setting',
			array(
				'label' => __( 'Basic options', 'swarmify' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'swarmify' ),
				'description'  => __( "Automatically start playing when the video is visible. Most browsers require 'Muted' to be enabled.", 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => $playback_defaults['autoplay'] ? 'yes' : 'no',
				// Elementor drops values equal to the default on save, and this default is the live site option.
				'save_default' => true,
			)
		);

		$this->add_control(
			'muted',
			array(
				'label'        => __( 'Muted', 'swarmify' ),
				'description'  => __( 'Start playback with audio muted.', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => $playback_defaults['muted'] ? 'yes' : 'no',
				'save_default' => true,
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'swarmify' ),
				'description'  => __( 'Restart the video automatically when it reaches the end.', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => $playback_defaults['loop'] ? 'yes' : 'no',
				'save_default' => true,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'advance_setting',
			array(
				'label' => __( 'Advanced options', 'swarmify' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'controls',
			array(
				'label'        => __( 'Controls', 'swarmify' ),
				'description'  => __( 'Show player controls (play, pause, volume, etc.).', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => $playback_defaults['controls'] ? 'yes' : 'no',
				'save_default' => true,
			)
		);

		$this->add_control(
			'playsinline',
			array(
				'label'        => __( 'Play inline', 'swarmify' ),
				'description'  => __( 'Keep the video inline on iOS instead of opening in fullscreen.', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => $playback_defaults['playsinline'] ? 'yes' : 'no',
				'save_default' => true,
			)
		);
		$this->add_control(
			'responsive',
			array(
				'label'        => __( 'Responsive', 'swarmify' ),
				'description'  => __( 'Make the video responsive to fill its container width while maintaining aspect ratio.', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => $playback_defaults['responsive'] ? 'yes' : 'no',
				'save_default' => true,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_captions', array( 'label' => __( 'Captions', 'swarmify' ) ) );
		$tracks = new Repeater();
		$tracks->add_control(
			'src',
			array(
				'label'       => __( 'WebVTT file', 'swarmify' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'text/vtt' ),
			)
		);
		foreach ( array(
			'srclang' => __( 'Language', 'swarmify' ),
			'label'   => __( 'Label', 'swarmify' ),
		) as $key => $label ) {
			$tracks->add_control( $key, array(
				'label' => $label,
				'type'  => Controls_Manager::TEXT,
			) );
		}
		$tracks->add_control(
			'kind',
			array(
				'label'   => __( 'Kind', 'swarmify' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'subtitles',
				'options' => array(
					'captions'  => __( 'Captions', 'swarmify' ),
					'subtitles' => __( 'Subtitles', 'swarmify' ),
				),
			)
		);
		$tracks->add_control(
			'default',
			array(
				'label'        => __( 'Default', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'true',
				'default'      => '',
			)
		);
		$this->add_control(
			'tracks',
			array(
				'label'       => __( 'Tracks', 'swarmify' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $tracks->get_controls(),
				'default'     => array(),
				'title_field' => '{{ label }}',
				'description' => __( 'Use .vtt files. Cross-origin hosts must allow anonymous CORS requests.', 'swarmify' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_cta',
			array(
				'label' => __( 'Call to action', 'swarmify' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		// register_controls() also runs on public renders, so the blocking tier
		// lookup is spent only where the panel's control stack is built.
		$ajax_data = \Elementor\Plugin::$instance->common
			? \Elementor\Plugin::$instance->common->get_component( 'ajax' )->get_current_action_data()
			: false;
		$in_panel  = \Elementor\Plugin::$instance->editor->is_edit_mode()
			|| ( $ajax_data && in_array( $ajax_data['action'], array( 'get_widgets_config', 'refresh_widgets_config' ), true ) );

		$cta_gate  = \Swarmify\Smartvideo\CtaGate::resolve( $in_panel );
		$cta_gated = $cta_gate['disabled'] ? 'sv-cta-gated' : '';

		if ( $cta_gate['disabled'] ) {
			$this->add_control(
				'sv_cta_gate',
				array(
					'type' => Controls_Manager::RAW_HTML,
					'raw'  => \Swarmify\Smartvideo\CtaGate::html( $cta_gate ),
				)
			);
		}

		$this->add_control(
			'overlay_enabled',
			array(
				'label'        => __( 'Enable call to action', 'swarmify' ),
				'description'  => __( 'Show a text or link overlay on this video.', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => '',
				'classes'      => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_text',
			array(
				'label'       => __( 'Text', 'swarmify' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Plain text only, 200 characters max.', 'swarmify' ),
				'input_attrs' => array(
					'maxlength' => 200,
				),
				'condition'   => array(
					'overlay_enabled' => 'yes',
				),
				'classes'     => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_url',
			array(
				'label'       => __( 'Link URL (optional)', 'swarmify' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://example.com/sale',
				'description' => __( 'Opens in a new tab. Leave blank for text-only. Very long URLs are shortened when the video renders.', 'swarmify' ),
				'label_block' => true,
				'condition'   => array(
					'overlay_enabled' => 'yes',
				),
				'classes'     => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Text color', 'swarmify' ),
				'type'      => Controls_Manager::COLOR,
				'alpha'     => false,
				'global'    => array(
					'active' => false,
				),
				'default'   => '#ffffff',
				'condition' => array(
					'overlay_enabled' => 'yes',
				),
				'classes'   => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_align',
			array(
				'label'     => __( 'Position', 'swarmify' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bottom',
				'options'   => array(
					'top'          => __( 'Top', 'swarmify' ),
					'top-left'     => __( 'Top left', 'swarmify' ),
					'top-right'    => __( 'Top right', 'swarmify' ),
					'bottom'       => __( 'Bottom', 'swarmify' ),
					'bottom-left'  => __( 'Bottom left', 'swarmify' ),
					'bottom-right' => __( 'Bottom right', 'swarmify' ),
				),
				'condition' => array(
					'overlay_enabled' => 'yes',
				),
				'classes'   => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_start',
			array(
				'label'     => __( 'Show from', 'swarmify' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '3',
				'options'   => array(
					'play' => __( 'On play', 'swarmify' ),
					'3'    => __( '3 seconds', 'swarmify' ),
					'5'    => __( '5 seconds', 'swarmify' ),
					'10'   => __( '10 seconds', 'swarmify' ),
				),
				'condition' => array(
					'overlay_enabled' => 'yes',
				),
				'classes'   => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_end',
			array(
				'label'       => __( 'Hide after', 'swarmify' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''   => __( 'Until end', 'swarmify' ),
					'10' => __( '10 seconds', 'swarmify' ),
					'15' => __( '15 seconds', 'swarmify' ),
					'20' => __( '20 seconds', 'swarmify' ),
				),
				'description' => __( 'Ignored when it is at or before the show-from time.', 'swarmify' ),
				'condition'   => array(
					'overlay_enabled' => 'yes',
				),
				'classes'     => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_bg',
			array(
				'label'        => __( 'Background', 'swarmify' ),
				'description'  => __( 'Show a solid background behind the text.', 'swarmify' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'swarmify' ),
				'label_off'    => __( 'No', 'swarmify' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'overlay_enabled' => 'yes',
				),
				'classes'      => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_bg_color',
			array(
				'label'     => __( 'Background color', 'swarmify' ),
				'type'      => Controls_Manager::COLOR,
				'alpha'     => false,
				'global'    => array(
					'active' => false,
				),
				'default'   => '#000000',
				'condition' => array(
					'overlay_enabled' => 'yes',
					'overlay_bg'      => 'yes',
				),
				'classes'   => $cta_gated,
			)
		);

		$this->add_control(
			'overlay_bg_opacity',
			array(
				'label'     => __( 'Background opacity', 'swarmify' ),
				'type'      => Controls_Manager::SLIDER,
				'default'   => array(
					'size' => 75,
				),
				'range'     => array(
					'px' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					),
				),
				'condition' => array(
					'overlay_enabled' => 'yes',
					'overlay_bg'      => 'yes',
				),
				'classes'   => $cta_gated,
			)
		);

		$this->end_controls_section();
	}
	/**
	 * Render the SmartVideo Elementor widget on the front end and in the editor.
	 *
	 * @return void
	 */
	protected function render() {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- EditorNotice::render() escapes its output.
			echo \Swarmify\Smartvideo\EditorNotice::render( \Swarmify\Smartvideo\Settings::create(), current_user_can( 'manage_options' ) );
		}

		$settings     = $this->get_settings_for_display();
		$swarmify_url = '';
		$raw_settings = $this->get_data( 'settings' );

		// Elementor strips the 'url' default, so only a dynamic URL tells a URL widget from one saved before the Source control.
		if ( ! array_key_exists( 'video_source_type', $raw_settings ) && ! isset( $raw_settings['__dynamic__']['video_url'] ) && 'media_library' === ( $raw_settings['video_type'] ?? 'media_library' ) ) {
			$swarmify_url = $raw_settings['media_library']['url'] ?? '';
		}

		$source_type = $settings['video_source_type'] ?? '';
		if ( 'url' === $source_type && ! empty( $settings['video_url'] ) ) {
			$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings['video_url'], false );
		} elseif ( 'media_library' === $source_type && ! empty( $settings['media_library']['url'] ) ) {
			$swarmify_url = $settings['media_library']['url'];
		}

		// Backward compat: old 5-option video_type field.
		if ( empty( $swarmify_url ) && ! empty( $settings['video_type'] ) ) {
			$video_type = $settings['video_type'];
			if ( 'youtube' === $video_type && ! empty( $settings['youtube'] ) ) {
				$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings['youtube'], false );
			} elseif ( 'vimeo' === $video_type && ! empty( $settings['vimeo'] ) ) {
				$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings['vimeo'], false );
			} elseif ( 'swarmify_url' === $video_type && ! empty( $settings['swarmify_url'] ) ) {
				$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings['swarmify_url'], false );
			} elseif ( 'another_source' === $video_type && ! empty( $settings['another_source']['url'] ) ) {
				$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings['another_source']['url'], false );
			}
		}

		if ( empty( $swarmify_url ) ) {
			// Show the "No video selected" placeholder only in the Elementor
			// editor. Frontend visitors must not see authoring chrome on
			// empty widgets.
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static self-built markup; the only dynamic value is escaped via esc_html__() in empty_placeholder(), and wp_kses would lowercase the SVG viewBox.
				echo \Swarmify\Smartvideo\AspectRatio::empty_placeholder();
			}
			return;
		}

		// Elementor strips conditional control values from get_settings_for_display()
		// when their condition isn't met (video_width/video_height require
		// aspect_ratio=custom; switchers may also be absent on legacy saves), so
		// every read here needs a ?? default to avoid PHP 8 undefined-key warnings.
		$aspect_ratio           = $settings['aspect_ratio'] ?? '';
		list( $width, $height ) = \Swarmify\Smartvideo\AspectRatio::resolve(
			$aspect_ratio,
			$settings['video_width'] ?? 1280,
			$settings['video_height'] ?? 720
		);
		$poster_url             = null;
		$poster_type            = $settings['poster'] ?? 'none';
		if ( 'none' !== $poster_type ) {
			$poster_url = 'media_library' === $poster_type
				? ( $settings['poster_media_library']['url'] ?? null )
				: ( $settings['poster_another_src']['url'] ?? null );
		}
		$atts = array(
			'src'                => $swarmify_url,
			'poster'             => $poster_url ?: '',
			'title'              => $settings['title'] ?? '',
			'width'              => $width,
			'height'             => $height,
			'tracks'             => \Swarmify\Smartvideo\CaptionTracks::from_builder( $settings['tracks'] ?? array() ),
			'overlay_enabled'    => 'yes' === ( $settings['overlay_enabled'] ?? '' ) ? 'true' : 'false',
			'overlay_text'       => $settings['overlay_text'] ?? '',
			'overlay_url'        => $settings['overlay_url'] ?? '',
			'overlay_color'      => $settings['overlay_color'] ?? '',
			'overlay_align'      => $settings['overlay_align'] ?? '',
			'overlay_start'      => $settings['overlay_start'] ?? '',
			'overlay_end'        => $settings['overlay_end'] ?? '',
			'overlay_bg'         => 'yes' === ( $settings['overlay_bg'] ?? 'yes' ) ? 'true' : 'false',
			'overlay_bg_color'   => $settings['overlay_bg_color'] ?? '',
			'overlay_bg_opacity' => $settings['overlay_bg_opacity']['size'] ?? '',
		);
		foreach ( array( 'autoplay', 'muted', 'loop', 'controls', 'playsinline', 'responsive' ) as $flag ) {
			$atts[ $flag ] = 'yes' === ( $settings[ $flag ] ?? '' ) ? 'true' : 'false';
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_tag() escapes its output.
		echo \Swarmify\Smartvideo\Swarmify::render_tag( $atts, \Swarmify\Smartvideo\Settings::create(), array(), true );
	}
}
