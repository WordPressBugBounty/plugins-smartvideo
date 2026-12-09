<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Smartvideo_Element_Bricks extends \Bricks\Element {

	public $category = 'basic';
	public $name     = 'smartvideo';
	public $icon     = 'smartvideo-bricks-icon';

	/**
	 * Get the human-readable label shown in the Bricks element picker.
	 *
	 * @return string Localized element label.
	 */
	public function get_label() {
		return esc_html__( 'SmartVideo', 'swarmify' );
	}

	/**
	 * Get search keywords for the Bricks element picker.
	 *
	 * @return string[] Keyword list used to surface this element via search.
	 */
	public function get_keywords() {
		return array( 'video', 'player', 'embed', 'youtube', 'vimeo', 'smartvideo' );
	}

	/**
	 * Define control groups (tabs/sections) for this Bricks element.
	 *
	 * @return void
	 */
	public function set_control_groups() {
		$this->control_groups['source'] = array(
			'title' => esc_html__( 'Video source', 'swarmify' ),
			'tab'   => 'content',
		);

		$this->control_groups['poster'] = array(
			'title' => esc_html__( 'Poster', 'swarmify' ),
			'tab'   => 'content',
		);

		$this->control_groups['dimensions'] = array(
			'title' => esc_html__( 'Dimensions', 'swarmify' ),
			'tab'   => 'content',
		);

		$this->control_groups['playback'] = array(
			'title' => esc_html__( 'Playback', 'swarmify' ),
			'tab'   => 'content',
		);

		$this->control_groups['captions'] = array(
			'title' => esc_html__( 'Captions', 'swarmify' ),
			'tab'   => 'content',
		);

		$this->control_groups['cta'] = array(
			'title' => esc_html__( 'Call to action', 'swarmify' ),
			'tab'   => 'content',
		);
	}

	/**
	 * Define individual editor controls (fields) for this Bricks element.
	 *
	 * @return void
	 */
	public function set_controls() {
		$playback_defaults = \Swarmify\Smartvideo\Settings::create()->playback_defaults();

		$this->controls['video_url'] = array(
			'tab'         => 'content',
			'group'       => 'source',
			'label'       => esc_html__( 'Video URL', 'swarmify' ),
			'type'        => 'text',
			'placeholder' => esc_html__( 'https://www.youtube.com/watch?v=... or any video URL', 'swarmify' ),
			'description' => esc_html__( 'Paste a YouTube, Vimeo, Swarmify, or direct video URL. To use a file from your Media Library, clear this field.', 'swarmify' ),
		);

		$this->controls['media_library'] = array(
			'tab'      => 'content',
			'group'    => 'source',
			'label'    => esc_html__( 'Choose from Media Library', 'swarmify' ),
			'type'     => 'video',
			'required' => array( 'video_url', '=', '' ),
		);

		$this->controls['title'] = array(
			'tab'         => 'content',
			'group'       => 'source',
			'label'       => esc_html__( 'Video title', 'swarmify' ),
			'type'        => 'text',
			'description' => esc_html__( "Used in this video's search-engine markup. Leave blank to use the page title.", 'swarmify' ),
		);

		$this->controls['poster_source'] = array(
			'tab'       => 'content',
			'group'     => 'poster',
			'label'     => esc_html__( 'Poster source', 'swarmify' ),
			'type'      => 'select',
			'options'   => array(
				'none'           => esc_html__( 'Automatic', 'swarmify' ),
				'media_library'  => esc_html__( 'Media library', 'swarmify' ),
				'another_source' => esc_html__( 'Other', 'swarmify' ),
			),
			'default'   => 'none',
			'clearable' => false,
		);

		$this->controls['poster_image'] = array(
			'tab'      => 'content',
			'group'    => 'poster',
			'label'    => esc_html__( 'Poster image', 'swarmify' ),
			'type'     => 'image',
			'required' => array( 'poster_source', '=', 'media_library' ),
		);

		$this->controls['poster_url'] = array(
			'tab'         => 'content',
			'group'       => 'poster',
			'label'       => esc_html__( 'Poster URL', 'swarmify' ),
			'type'        => 'text',
			'placeholder' => 'https://example.com/poster.jpg',
			'required'    => array( 'poster_source', '=', 'another_source' ),
		);

		$this->controls['aspect_ratio'] = array(
			'tab'       => 'content',
			'group'     => 'dimensions',
			'label'     => esc_html__( 'Aspect Ratio', 'swarmify' ),
			'type'      => 'select',
			'options'   => \Swarmify\Smartvideo\AspectRatio::get_options(),
			'default'   => '16:9',
			'clearable' => false,
		);

		$this->controls['video_width'] = array(
			'tab'      => 'content',
			'group'    => 'dimensions',
			'label'    => esc_html__( 'Width', 'swarmify' ),
			'type'     => 'number',
			'default'  => 1280,
			'required' => array( 'aspect_ratio', '=', 'custom' ),
		);

		$this->controls['video_height'] = array(
			'tab'      => 'content',
			'group'    => 'dimensions',
			'label'    => esc_html__( 'Height', 'swarmify' ),
			'type'     => 'number',
			'default'  => 720,
			'required' => array( 'aspect_ratio', '=', 'custom' ),
		);

		$this->controls['autoplay'] = array(
			'tab'         => 'content',
			'group'       => 'playback',
			'label'       => esc_html__( 'Autoplay', 'swarmify' ),
			'type'        => 'checkbox',
			'default'     => $playback_defaults['autoplay'],
			'description' => esc_html__( "Automatically start playing when the video is visible. Most browsers require 'Muted' to be enabled.", 'swarmify' ),
		);

		$this->controls['muted'] = array(
			'tab'         => 'content',
			'group'       => 'playback',
			'label'       => esc_html__( 'Muted', 'swarmify' ),
			'type'        => 'checkbox',
			'default'     => $playback_defaults['muted'],
			'description' => esc_html__( 'Start playback with audio muted.', 'swarmify' ),
		);

		$this->controls['loop'] = array(
			'tab'         => 'content',
			'group'       => 'playback',
			'label'       => esc_html__( 'Loop', 'swarmify' ),
			'type'        => 'checkbox',
			'default'     => $playback_defaults['loop'],
			'description' => esc_html__( 'Restart the video automatically when it reaches the end.', 'swarmify' ),
		);

		$this->controls['show_controls'] = array(
			'tab'         => 'content',
			'group'       => 'playback',
			'label'       => esc_html__( 'Controls', 'swarmify' ),
			'type'        => 'checkbox',
			'default'     => $playback_defaults['controls'],
			'description' => esc_html__( 'Show player controls (play, pause, volume, etc.).', 'swarmify' ),
		);

		$this->controls['playsinline'] = array(
			'tab'         => 'content',
			'group'       => 'playback',
			'label'       => esc_html__( 'Play inline', 'swarmify' ),
			'type'        => 'checkbox',
			'default'     => $playback_defaults['playsinline'],
			'description' => esc_html__( 'Keep the video inline on iOS instead of opening in fullscreen.', 'swarmify' ),
		);

		$this->controls['responsive'] = array(
			'tab'         => 'content',
			'group'       => 'playback',
			'label'       => esc_html__( 'Responsive', 'swarmify' ),
			'type'        => 'checkbox',
			'default'     => $playback_defaults['responsive'],
			'description' => esc_html__( 'Make the video responsive to fill its container width while maintaining aspect ratio.', 'swarmify' ),
		);

		$this->controls['tracks'] = array(
			'tab'           => 'content',
			'group'         => 'captions',
			'label'         => esc_html__( 'Tracks', 'swarmify' ),
			'type'          => 'repeater',
			'titleProperty' => 'label',
			'default'       => array(),
			'description'   => esc_html__( 'Choose .vtt files. Cross-origin hosts must allow anonymous CORS requests.', 'swarmify' ),
			'fields'        => array(
				'src'     => array(
					'label' => esc_html__( 'WebVTT file', 'swarmify' ),
					'type'  => 'file',
				),
				'srclang' => array(
					'label' => esc_html__( 'Language', 'swarmify' ),
					'type'  => 'text',
				),
				'label'   => array(
					'label' => esc_html__( 'Label', 'swarmify' ),
					'type'  => 'text',
				),
				'kind'    => array(
					'label'   => esc_html__( 'Kind', 'swarmify' ),
					'type'    => 'select',
					'default' => 'subtitles',
					'options' => array(
						'captions'  => esc_html__( 'Captions', 'swarmify' ),
						'subtitles' => esc_html__( 'Subtitles', 'swarmify' ),
					),
				),
				'default' => array(
					'label'   => esc_html__( 'Default', 'swarmify' ),
					'type'    => 'checkbox',
					'default' => false,
				),
			),
		);

		// Bricks loads every element's controls on `wp`, so only the builder window may spend the tier lookup.
		$gate = \Swarmify\Smartvideo\CtaGate::resolve( function_exists( 'bricks_is_builder_main' ) && bricks_is_builder_main() );

		if ( $gate['disabled'] ) {
			$this->controls['cta_gate'] = array(
				'tab'     => 'content',
				'group'   => 'cta',
				'type'    => 'info',
				'class'   => 'sv-cta-gate',
				'content' => \Swarmify\Smartvideo\CtaGate::html( $gate ),
			);
		}

		$this->controls['overlay_enabled'] = array(
			'tab'         => 'content',
			'group'       => 'cta',
			'label'       => esc_html__( 'Enable call to action', 'swarmify' ),
			'type'        => 'checkbox',
			'default'     => false,
			'description' => esc_html__( 'Show a text or link overlay on this video.', 'swarmify' ),
			'readonly'    => $gate['disabled'],
			'class'       => $gate['disabled'] ? 'sv-cta-locked' : '',
		);

		// Bricks 2.2 has no per-control disabled flag, so gated panels omit the dependents entirely.
		if ( $gate['disabled'] ) {
			return;
		}

		$this->controls['overlay_text'] = array(
			'tab'         => 'content',
			'group'       => 'cta',
			'label'       => esc_html__( 'Text', 'swarmify' ),
			'type'        => 'text',
			'maxlength'   => 200,
			'description' => esc_html__( 'Plain text only, 200 characters max.', 'swarmify' ),
			'required'    => array( 'overlay_enabled', '=', true ),
		);

		$this->controls['overlay_url'] = array(
			'tab'         => 'content',
			'group'       => 'cta',
			'label'       => esc_html__( 'Link URL (optional)', 'swarmify' ),
			'type'        => 'text',
			'placeholder' => 'https://example.com/sale',
			'description' => esc_html__( 'Opens in a new tab. Leave blank for text-only. Very long URLs are shortened when the video renders.', 'swarmify' ),
			'required'    => array( 'overlay_enabled', '=', true ),
		);

		$this->controls['overlay_color'] = array(
			'tab'      => 'content',
			'group'    => 'cta',
			'label'    => esc_html__( 'Text color', 'swarmify' ),
			'type'     => 'color',
			'default'  => '#ffffff',
			'required' => array( 'overlay_enabled', '=', true ),
		);

		$this->controls['overlay_align'] = array(
			'tab'      => 'content',
			'group'    => 'cta',
			'label'    => esc_html__( 'Position', 'swarmify' ),
			'type'     => 'select',
			'options'  => array(
				'top'          => esc_html__( 'Top', 'swarmify' ),
				'top-left'     => esc_html__( 'Top left', 'swarmify' ),
				'top-right'    => esc_html__( 'Top right', 'swarmify' ),
				'bottom'       => esc_html__( 'Bottom', 'swarmify' ),
				'bottom-left'  => esc_html__( 'Bottom left', 'swarmify' ),
				'bottom-right' => esc_html__( 'Bottom right', 'swarmify' ),
			),
			'default'  => 'bottom',
			'required' => array( 'overlay_enabled', '=', true ),
		);

		$this->controls['overlay_start'] = array(
			'tab'      => 'content',
			'group'    => 'cta',
			'label'    => esc_html__( 'Show from', 'swarmify' ),
			'type'     => 'select',
			'options'  => array(
				'play' => esc_html__( 'On play', 'swarmify' ),
				'3'    => esc_html__( '3 seconds', 'swarmify' ),
				'5'    => esc_html__( '5 seconds', 'swarmify' ),
				'10'   => esc_html__( '10 seconds', 'swarmify' ),
			),
			'default'  => '3',
			'required' => array( 'overlay_enabled', '=', true ),
		);

		$this->controls['overlay_end'] = array(
			'tab'         => 'content',
			'group'       => 'cta',
			'label'       => esc_html__( 'Hide after', 'swarmify' ),
			'type'        => 'select',
			'options'     => array(
				''   => esc_html__( 'Until end', 'swarmify' ),
				'10' => esc_html__( '10 seconds', 'swarmify' ),
				'15' => esc_html__( '15 seconds', 'swarmify' ),
				'20' => esc_html__( '20 seconds', 'swarmify' ),
			),
			'default'     => '',
			'description' => esc_html__( 'Ignored when it is at or before the show-from time.', 'swarmify' ),
			'required'    => array( 'overlay_enabled', '=', true ),
		);

		$this->controls['overlay_bg_mode'] = array(
			'tab'         => 'content',
			'group'       => 'cta',
			'label'       => esc_html__( 'Background', 'swarmify' ),
			'type'        => 'select',
			'options'     => array(
				'show' => esc_html__( 'Show', 'swarmify' ),
				'hide' => esc_html__( 'Hide', 'swarmify' ),
			),
			'placeholder' => esc_html__( 'Show', 'swarmify' ),
			'required'    => array( 'overlay_enabled', '=', true ),
		);

		$this->controls['overlay_bg_color'] = array(
			'tab'      => 'content',
			'group'    => 'cta',
			'label'    => esc_html__( 'Background color', 'swarmify' ),
			'type'     => 'color',
			'default'  => '#000000',
			'required' => array(
				array( 'overlay_enabled', '=', true ),
				array( 'overlay_bg_mode', '!=', 'hide' ),
			),
		);

		$this->controls['overlay_bg_opacity'] = array(
			'tab'      => 'content',
			'group'    => 'cta',
			'label'    => esc_html__( 'Background opacity', 'swarmify' ),
			'type'     => 'number',
			'min'      => 0,
			'max'      => 100,
			'default'  => 75,
			'required' => array(
				array( 'overlay_enabled', '=', true ),
				array( 'overlay_bg_mode', '!=', 'hide' ),
			),
		);
	}

	/**
	 * @param mixed $color Bricks color control value — an array or a string.
	 */
	private function normalize_color( $color ) {
		if ( is_string( $color ) ) {
			$color = $this->render_dynamic_data( $color );
		} elseif ( is_array( $color ) ) {
			$raw   = $color['raw'] ?? $color['rgb'] ?? $color['hex'] ?? '';
			$color = is_string( $raw ) ? $this->render_dynamic_data( $raw ) : $raw;
		}
		if ( ! is_string( $color ) ) {
			return '';
		}
		$color = trim( $color );
		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $color, $match ) ) {
			return "#{$match[1]}{$match[1]}{$match[2]}{$match[2]}{$match[3]}{$match[3]}";
		}
		if ( preg_match( '/^#[0-9a-f]{6}$/i', $color ) ) {
			return $color;
		}
		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*1(?:\.0+)?\s*)?\)$/i', $color, $match ) ) {
			if ( $match[1] <= 255 && $match[2] <= 255 && $match[3] <= 255 ) {
				return sprintf( '#%02x%02x%02x', $match[1], $match[2], $match[3] );
			}
			return '';
		}
		if ( preg_match( '/^hsla?\(\s*(-?\d+(?:\.\d+)?)\s*,\s*(\d+(?:\.\d+)?)%\s*,\s*(\d+(?:\.\d+)?)%\s*(?:,\s*1(?:\.0+)?\s*)?\)$/i', $color, $match ) && $match[2] <= 100 && $match[3] <= 100 ) {
			$hue       = fmod( fmod( (float) $match[1], 360 ) + 360, 360 ) / 30;
			$lightness = (float) $match[3] / 100;
			$amplitude = (float) $match[2] / 100 * min( $lightness, 1 - $lightness );
			$channels  = array();
			foreach ( array( 0, 8, 4 ) as $offset ) {
				$position = fmod( $hue + $offset, 12 );
				$channel  = 255 * ( $lightness - $amplitude * max( -1, min( $position - 3, 9 - $position, 1 ) ) );
				// Six-digit hex cannot preserve fractional RGB channels.
				if ( abs( round( $channel ) - $channel ) > 0.000001 ) {
					return '';
				}
				$channels[] = (int) round( $channel );
			}
			return vsprintf( '#%02x%02x%02x', $channels );
		}
		return '';
	}

	private function resolve_tracks( $raw_tracks ) {
		if ( ! is_array( $raw_tracks ) ) {
			return array();
		}
		$tracks = array();
		foreach ( $raw_tracks as $track ) {
			$item = is_object( $track ) ? get_object_vars( $track ) : $track;
			if ( ! is_array( $item ) ) {
				continue;
			}
			foreach ( array( 'label', 'srclang' ) as $field ) {
				if ( isset( $item[ $field ] ) && is_string( $item[ $field ] ) ) {
					$item[ $field ] = $this->render_dynamic_data( $item[ $field ] );
				}
			}
			if ( isset( $item['src'] ) ) {
				if ( is_string( $item['src'] ) ) {
					$item['src'] = $this->render_dynamic_data( $item['src'] );
				} elseif ( is_array( $item['src'] ) && isset( $item['src']['url'] ) && is_string( $item['src']['url'] ) ) {
					$item['src']['url'] = $this->render_dynamic_data( $item['src']['url'] );
				}
			}
			$tracks[] = $item;
		}
		return \Swarmify\Smartvideo\CaptionTracks::from_builder( $tracks );
	}

	/**
	 * Render the SmartVideo element on the front end and in the Bricks editor.
	 *
	 * @return void
	 */
	public function render() {
		$settings = $this->settings;

		if ( bricks_is_builder() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- EditorNotice::render() escapes its output.
			echo \Swarmify\Smartvideo\EditorNotice::render( \Swarmify\Smartvideo\Settings::create(), current_user_can( 'manage_options' ) );
		}

		$video_url = '';
		if ( ! empty( $settings['video_url'] ) ) {
			$raw_url   = $this->render_dynamic_data( $settings['video_url'] );
			$video_url = \Swarmify\Smartvideo\VideoUrl::normalize( $raw_url, false );
		}

		// Backward compat: old source-type fields.
		if ( empty( $video_url ) ) {
			$source = isset( $settings['video_source'] ) ? $settings['video_source'] : 'media_library';
			if ( 'media_library' === $source ) {
				$video_url = isset( $settings['media_library']['url'] ) ? $settings['media_library']['url'] : '';
			} elseif ( 'youtube' === $source && ! empty( $settings['youtube_url'] ) ) {
				$video_url = \Swarmify\Smartvideo\VideoUrl::normalize( $this->render_dynamic_data( $settings['youtube_url'] ), false );
			} elseif ( 'vimeo' === $source && ! empty( $settings['vimeo_url'] ) ) {
				$video_url = \Swarmify\Smartvideo\VideoUrl::normalize( $this->render_dynamic_data( $settings['vimeo_url'] ), false );
			} elseif ( 'swarmify_url' === $source && ! empty( $settings['swarmify_url'] ) ) {
				$video_url = \Swarmify\Smartvideo\VideoUrl::normalize( $this->render_dynamic_data( $settings['swarmify_url'] ), false );
			} elseif ( 'another_source' === $source && ! empty( $settings['another_source_url'] ) ) {
				$video_url = \Swarmify\Smartvideo\VideoUrl::normalize( $this->render_dynamic_data( $settings['another_source_url'] ), false );
			}
		}

		if ( empty( $video_url ) && ! empty( $settings['media_library']['url'] ) ) {
			$video_url = $settings['media_library']['url'];
		}

		if ( empty( $video_url ) ) {
			// Show the "No video selected" placeholder only in the Bricks
			// builder. Frontend visitors must not see authoring chrome on
			// empty elements.
			if ( function_exists( 'bricks_is_builder' ) && bricks_is_builder() ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static self-built markup; the only dynamic value is escaped via esc_html__() in empty_placeholder(), and wp_kses would lowercase the SVG viewBox.
				echo \Swarmify\Smartvideo\AspectRatio::empty_placeholder();
			}
			return;
		}

		$poster_source = isset( $settings['poster_source'] ) ? $settings['poster_source'] : 'none';
		$poster_url    = '';

		if ( 'media_library' === $poster_source && ! empty( $settings['poster_image'] ) ) {
			$image = $settings['poster_image'];
			$size  = ! empty( $image['size'] ) ? $image['size'] : 'full';
			if ( ! empty( $image['useDynamicData'] ) ) {
				$images = $this->render_dynamic_data_tag( $image['useDynamicData'], 'image', array( 'size' => $size ) );
				$image  = array();
				if ( ! empty( $images[0] ) ) {
					$image[ is_numeric( $images[0] ) ? 'id' : 'url' ] = $images[0];
				}
			}
			if ( ! empty( $image['id'] ) ) {
				$poster_url = wp_get_attachment_image_url( $image['id'], $size );
			} elseif ( ! empty( $image['url'] ) ) {
				$poster_url = $this->render_dynamic_data( $image['url'] );
			}
		} elseif ( 'another_source' === $poster_source && ! empty( $settings['poster_url'] ) ) {
			$poster_url = $this->render_dynamic_data( $settings['poster_url'] );
		}

		$aspect_ratio           = isset( $settings['aspect_ratio'] ) ? $settings['aspect_ratio'] : '';
		list( $width, $height ) = \Swarmify\Smartvideo\AspectRatio::resolve(
			$aspect_ratio,
			isset( $settings['video_width'] ) ? $settings['video_width'] : 1280,
			isset( $settings['video_height'] ) ? $settings['video_height'] : 720
		);

		$overlay_bg_hidden = isset( $settings['overlay_bg_mode'] )
			? 'hide' === $settings['overlay_bg_mode']
			: array_key_exists( 'overlay_bg', $settings ) && empty( $settings['overlay_bg'] );

		$atts = array(
			'src'                => $video_url,
			'poster'             => $poster_url ?: '',
			'title'              => $this->render_dynamic_data( $settings['title'] ?? '' ),
			'width'              => $width,
			'height'             => $height,
			'tracks'             => $this->resolve_tracks( $settings['tracks'] ?? array() ),
			'overlay_enabled'    => ! empty( $settings['overlay_enabled'] ) ? 'true' : 'false',
			'overlay_text'       => $this->render_dynamic_data( $settings['overlay_text'] ?? '' ),
			'overlay_url'        => $this->render_dynamic_data( $settings['overlay_url'] ?? '' ),
			'overlay_color'      => $this->normalize_color( $settings['overlay_color'] ?? '' ),
			'overlay_align'      => $settings['overlay_align'] ?? '',
			'overlay_start'      => $settings['overlay_start'] ?? '',
			'overlay_end'        => $settings['overlay_end'] ?? '',
			'overlay_bg'         => $overlay_bg_hidden ? 'false' : 'true',
			'overlay_bg_color'   => $this->normalize_color( $settings['overlay_bg_color'] ?? '' ),
			'overlay_bg_opacity' => $settings['overlay_bg_opacity'] ?? '',
		);
		foreach ( array( 'autoplay', 'muted', 'loop', 'playsinline', 'responsive' ) as $flag ) {
			$atts[ $flag ] = ! empty( $settings[ $flag ] ) ? 'true' : 'false';
		}
		$atts['controls'] = ! empty( $settings['show_controls'] ) ? 'true' : 'false';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bricks escapes its root attributes.
		echo "<div {$this->render_attributes( '_root' )}>";
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_tag() escapes its output; braces are neutralised for Bricks second pass.
		echo str_replace( '{', '&#123;', \Swarmify\Smartvideo\Swarmify::render_tag( $atts, \Swarmify\Smartvideo\Settings::create(), array(), true ) );
		echo '</div>';
	}
}
