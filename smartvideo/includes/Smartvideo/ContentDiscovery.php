<?php

namespace Swarmify\Smartvideo;

class ContentDiscovery {

	private const PROVIDER_HOST_RE        = '/(?:^|\.)(?:' . VideoInventory::PROVIDER_HOSTS . ')$/D';
	private const ELEMENTOR_EMBED_WIDGETS = [ 'html', 'shortcode', 'text-editor', 'accordion', 'toggle', 'tabs' ];

	/** @var Settings */
	private $settings;

	private $elementor_json;
	private $elementor_elements;

	public function __construct( $settings ) {
		$this->settings = $settings;
	}

	public function scan_request( $is_singular ) {
		$mode = $this->settings->get( 'swarmify_toggle_conditional_loading' );

		$auto_yt  = 'on' === $this->settings->get( 'swarmify_toggle_youtube' );
		$bg_video = 'on' === $this->settings->get( 'swarmify_toggle_bgvideo' );

		$contents        = array();
		$primary_content = array();
		$post_id         = 0;
		if ( $is_singular ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$post_content = get_post_field( 'post_content', $post->ID );
				if ( is_string( $post_content ) ) {
					$contents[]        = $post_content;
					$primary_content[] = $post_content;
				}
				$post_excerpt = get_post_field( 'post_excerpt', $post->ID );
				if ( is_string( $post_excerpt ) && '' !== $post_excerpt ) {
					$contents[] = $post_excerpt;
				}
			}
			$post_id = get_queried_object_id();
		} else {
			global $wp_query;
			if ( ! empty( $wp_query->posts ) ) {
				foreach ( $wp_query->posts as $p ) {
					if ( $p instanceof \WP_Post ) {
						$contents[] = $p->post_content;
					}
				}
			}
		}

		// Synced patterns store references, so their content needs a separate scan.
		$contents = self::expand_block_refs( $contents );

		if ( defined( 'SITEORIGIN_PANELS_VERSION' ) ) {
			foreach ( $contents as &$content ) {
				$content .= self::siteorigin_scan_content( $content );
			}
			unset( $content );
		}
		$has_autoplay_video = false;
		$videos             = array();

		$elementor_data = '';
		$bb_data        = null;
		$bricks_data    = null;
		if ( $is_singular && $post_id ) {
			if ( defined( 'SITEORIGIN_PANELS_VERSION' ) ) {
				$contents[] = self::siteorigin_scan_text( get_post_meta( $post_id, 'panels_data', true ) );
			}
			if ( class_exists( 'Smartvideo_Themify' ) && class_exists( 'ThemifyBuilder_Data_Manager' ) ) {
				$contents[] = \Smartvideo_Themify::scan_text( \ThemifyBuilder_Data_Manager::get_data( $post_id ) );
			}

			if ( function_exists( 'dslc_get_code' ) && function_exists( 'dslc_json_decode' ) && class_exists( '\Smartvideo_LiveComposer_Module' ) ) {
				$videos = self::livecomposer_videos( dslc_json_decode( dslc_get_code( $post_id, false ) ) );
				foreach ( $videos as $atts ) {
					$has_autoplay_video = $has_autoplay_video || 'true' === $atts['autoplay'];
				}
			}

			if ( class_exists( '\ZionBuilder\Plugin' )
				&& 'enabled' === get_post_meta( $post_id, '_zionbuilder_page_status', true ) ) {
				$zion_data = get_post_meta( $post_id, '_zionbuilder_page_elements', true );
				if ( is_string( $zion_data ) ) {
					$contents[] = $zion_data;
				}
			}

			if ( class_exists( '\Elementor\Plugin' ) ) {
				$elementor_data = (string) get_post_meta( $post_id, '_elementor_data', true );
			}
			if ( class_exists( 'FLBuilder' ) ) {
				$bb_raw  = get_post_meta( $post_id, '_fl_builder_data', true );
				$bb_data = is_array( $bb_raw ) ? $bb_raw : null;
			}
			if ( defined( 'BRICKS_VERSION' ) ) {
				$bricks_raw  = get_post_meta( $post_id, '_bricks_page_content_2', true );
				$bricks_data = is_array( $bricks_raw ) ? $bricks_raw : null;
			}
		}

		if ( 'on' === $this->settings->get( 'swarmify_toggle_deferred_loading' ) ) {
			$has_autoplay_video = $has_autoplay_video || $this->contents_have_autoplay( $contents )
				|| $this->evaluate_should_load(
					$contents,
					'autoplay',
					$auto_yt,
					$bg_video,
					$elementor_data,
					$bb_data,
					$bricks_data
				);
		}

		$should_load_script = ! empty( $videos ) || $this->evaluate_should_load(
			$contents,
			$mode,
			$auto_yt,
			$bg_video,
			$elementor_data,
			$bb_data,
			$bricks_data
		);

		$poster_preload = '';
		if ( $should_load_script && $is_singular ) {
			$poster_preload = self::first_poster( $primary_content );
		}

		return array(
			'should_load_script' => $should_load_script,
			'has_autoplay_video' => $has_autoplay_video,
			'poster_preload'     => $poster_preload,
		);
	}

	public static function livecomposer_videos( $elements ) {
		$videos = array();
		if ( ! is_array( $elements ) ) {
			return $videos;
		}
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( 'module' === ( $element['element_type'] ?? '' )
				&& 'Smartvideo_LiveComposer_Module' === ( $element['module_id'] ?? '' ) ) {
				$atts = \Smartvideo_LiveComposer_Module::attributes( $element );
				if ( '' !== VideoUrl::normalize( $atts['src'] ) ) {
					$videos[] = $atts;
				}
			} elseif ( in_array( $element['element_type'] ?? '', array( 'row', 'module_area' ), true ) ) {
				$videos = array_merge( $videos, self::livecomposer_videos( $element['content'] ?? array() ) );
			}
		}
		return $videos;
	}

	public static function pagelayer_videos( string $content ) {
		if ( ! function_exists( 'smartvideo_pagelayer_attributes' ) || ! function_exists( 'pagelayer_unescapeHTML' ) ) {
			return array();
		}
		$videos = false !== strpos( $content, 'wp:pagelayer/' )
			? self::pagelayer_block_videos( parse_blocks( $content ) )
			: array();
		// Opening tags only: the enclosing-shortcode regex rescans the rest of the content for every unmatched opener. Pagelayer saves '[' in values as &#91;.
		if ( false !== strpos( $content, '[pl_smartvideo' )
			&& preg_match_all( '/(\[?)\[pl_smartvideo(?![\w-])([^\[\]\/]*(?:\/(?!\])[^\[\]\/]*)*)\/?\](\]?)/', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				if ( '[' === $match[1] && ']' === $match[3] ) {
					continue;
				}
				$options = array_map(
					static function ( $value ) {
						return pagelayer_unescapeHTML( $value );
					},
					shortcode_parse_atts( $match[2] )
				);
				$atts    = smartvideo_pagelayer_attributes( $options );
				if ( '' !== $atts['src'] ) {
					$videos[] = $atts;
				}
			}
		}
		return $videos;
	}

	private static function pagelayer_block_videos( array $blocks ) {
		$videos = array();
		foreach ( $blocks as $block ) {
			if ( 'pagelayer/pl_smartvideo' === ( $block['blockName'] ?? '' ) ) {
				$atts = smartvideo_pagelayer_attributes( $block['attrs'] ?? array() );
				if ( '' !== $atts['src'] ) {
					$videos[] = $atts;
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$videos = array_merge( $videos, self::pagelayer_block_videos( $block['innerBlocks'] ) );
			}
		}
		return $videos;
	}

	private function contents_have_autoplay( array $contents ) {
		foreach ( $contents as $content ) {
			// Builder meta arrives JSON-escaped, so scan the unescaped text too.
			if ( $this->text_has_autoplay( $content )
				|| ( false !== strpos( $content, '\\"' ) && $this->text_has_autoplay( stripcslashes( $content ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	private function text_has_autoplay( $text ) {
		$tags = new \WP_HTML_Tag_Processor( $text );
		while ( $tags->next_tag() ) {
			$tag_name = $tags->get_tag();
			if ( ! in_array( $tag_name, array( 'SMARTVIDEO', 'VIDEO', 'IFRAME' ), true ) ) {
				continue;
			}
			if ( 'SMARTVIDEO' === $tag_name ) {
				// A missing or empty src may be kses damage that repair_body restores; a whitespace src never renders.
				$src = $tags->get_attribute( 'src' );
				if ( is_string( $src ) && '' !== $src && '' === trim( $src ) ) {
					continue;
				}
			}
			$autoplay = null !== $tags->get_attribute( 'autoplay' );
			if ( 'IFRAME' === $tag_name ) {
				$src   = $tags->get_attribute( 'src' );
				$parts = is_string( $src ) ? wp_parse_url( trim( $src ) ) : false;
				if ( ! is_array( $parts ) || ! preg_match( self::PROVIDER_HOST_RE, strtolower( (string) ( $parts['host'] ?? '' ) ) ) ) {
					continue;
				}
				parse_str( (string) ( $parts['query'] ?? '' ), $query );
				$autoplay = $autoplay || '1' === ( $query['autoplay'] ?? null );
			}
			if ( $autoplay ) {
				return true;
			}
		}
		if ( ! preg_match_all( '/(\[?)\[(smartvideo|smartvideo_vcv)(?![\w-])([^\[\]\/]*(?:\/(?!\])[^\[\]\/]*)*)\/?\](\]?)/', $text, $shortcodes, PREG_SET_ORDER ) ) {
			return false;
		}
		foreach ( $shortcodes as $shortcode ) {
			if ( '[' === $shortcode[1] && ']' === $shortcode[4] ) {
				continue;
			}
			$atts = shortcode_parse_atts( $shortcode[3] );
			if ( 'smartvideo_vcv' === $shortcode[2] ) {
				if ( ! class_exists( '\Smartvideo_Visualcomposer' ) ) {
					continue;
				}
				$atts = \Smartvideo_Visualcomposer::attributes( $atts['payload'] ?? '' );
			}
			$autoplay = $atts['autoplay'] ?? '';
			if ( '' !== trim( $atts['src'] ?? '' )
				&& ( 'true' === $autoplay || ( '' === $autoplay && $this->settings->playback_defaults()['autoplay'] ) ) ) {
				return true;
			}
		}
		return false;
	}

	private static function first_poster( array $contents ) {
		if ( 1 !== count( $contents )
			|| ! preg_match( '/(?<!\[)\[smartvideo\b([^\[\]]*)\](?!\])|<smartvideo\b([^>]*)>/i', $contents[0], $match, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}
		$prefix = substr( $contents[0], 0, $match[0][1] );
		if ( preg_match( '/<!--\s+wp:block(?:\s|\/|-->)/i', $prefix )
			|| strlen( trim( wp_strip_all_tags( $prefix ) ) ) > 1500 ) {
			return '';
		}
		if ( function_exists( 'get_block_bindings_supported_attributes' )
			&& preg_match( '/<!--\s+wp:smartvideo\/block-smartvideo-guten\s+({(?:(?!-->|<!--).)*})\s+-->/s', $prefix, $block_match ) ) {
			$bindings = json_decode( $block_match[1], true )['metadata']['bindings'] ?? array();
			if ( isset( $bindings['posterUrl'] ) || isset( $bindings['smartvideoEmbedLink'] ) ) {
				return '';
			}
		}
		$atts = shortcode_parse_atts( $match[1][0] ?: ( $match[2][0] ?? '' ) );
		if ( empty( $atts['src'] ) || empty( $atts['poster'] )
			|| '' === VideoUrl::normalize( $atts['src'] ) ) {
			return '';
		}
		return esc_url_raw( html_entity_decode( $atts['poster'], ENT_QUOTES, 'UTF-8' ) );
	}

	private static function expand_block_refs( array $contents ) {
		$seen = array();
		for ( $i = 0, $length = count( $contents ); $i < $length; ++$i ) {
			if ( ! preg_match_all( '/wp:block\s+{[^{}]*"ref"\s*:\s*(\d+)/', $contents[ $i ], $matches ) ) {
				continue;
			}
			foreach ( $matches[1] as $ref_id ) {
				if ( isset( $seen[ $ref_id ] ) || count( $seen ) >= 20 ) {
					continue;
				}
				$seen[ $ref_id ] = true;
				$ref_content     = get_post_field( 'post_content', (int) $ref_id );
				// Display-context filters can return non-string content.
				if ( is_string( $ref_content ) && '' !== $ref_content ) {
					$contents[] = $ref_content;
					++$length;
				}
			}
		}
		return $contents;
	}

	public static function siteorigin_scan_content( string $content ) {
		return false !== strpos( $content, 'wp:siteorigin-panels/layout-block' )
			? self::siteorigin_scan_blocks( parse_blocks( $content ) )
			: '';
	}

	private static function siteorigin_scan_blocks( array $blocks ) {
		$text = '';
		foreach ( $blocks as $block ) {
			if ( 'siteorigin-panels/layout-block' === ( $block['blockName'] ?? null )
				&& isset( $block['attrs']['panelsData'] )
				&& is_array( $block['attrs']['panelsData'] ) ) {
				$text .= self::siteorigin_scan_text( $block['attrs']['panelsData'] );
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$text .= self::siteorigin_scan_blocks( $block['innerBlocks'] );
			}
		}
		return $text;
	}

	public static function siteorigin_scan_text( $panels_data ) {
		if ( ! is_array( $panels_data ) ) {
			return '';
		}
		$widgets = $panels_data['widgets'] ?? array();
		if ( ! is_array( $widgets ) ) {
			return '';
		}
		$text = '';
		foreach ( $widgets as $widget ) {
			if ( ! is_array( $widget ) ) {
				continue;
			}
			$info  = $widget['panels_info'] ?? null;
			$class = is_array( $info ) ? ( $info['class'] ?? '' ) : '';
			$class = is_string( $class ) ? ltrim( str_replace( '\\\\', '\\', $class ), '\\' ) : '';
			if ( 'Swarmify\Smartvideo\AdminWidget' === $class
				&& self::has_text( $widget['swarmify_url'] ?? '' ) ) {
				$text .= empty( $widget['swarmify_autoplay'] ) ? '[smartvideo]' : '<smartvideo autoplay></smartvideo>';
			} elseif ( 'Smartvideo_SiteOrigin_Widget' === $class
				&& ( self::has_text( $widget['video_url'] ?? '' ) || ! empty( $widget['video'] ) ) ) {
				$autoplay = $widget['autoplay'] ?? ( Settings::create()->playback_defaults()['autoplay'] );
				$text    .= $autoplay ? '<smartvideo autoplay></smartvideo>' : '[smartvideo]';
			} else {
				$text .= wp_json_encode( $widget, JSON_UNESCAPED_SLASHES );
			}
		}
		return $text;
	}

	private static function has_text( $value ) {
		return is_string( $value ) && ! empty( trim( $value ) );
	}

	public function evaluate_should_load( array $contents, $mode, $auto_yt, $bg_video, $elementor_data = '', ?array $bb_data = null, ?array $bricks_data = null ) {
		if ( 'off' === $mode ) {
			return true;
		}

		if ( 'autoplay' !== $mode && apply_filters( 'smartvideo_force_load_script', false ) ) {
			return true;
		}

		static $video_element_re = '/<video[\s>]/i';
		static $divi_video_re    = '/\[et_pb_video|wp:divi\/video/';

		static $standard_union_re = '/' . VideoInventory::PROVIDER_HOSTS . '|wp:core\/embed|\[et_pb_video|wp:divi\/video|<video[\s>]/i';

		foreach ( $contents as $content ) {
			foreach ( self::pagelayer_videos( $content ) as $atts ) {
				if ( 'autoplay' !== $mode || 'true' === $atts['autoplay'] ) {
					return true;
				}
			}
			if ( 'autoplay' === $mode ) {
				// Divi presets and responsive values can override the stored autoplay field.
				if ( preg_match( '/\[smartvideo_divi_module\b|wp:smartvideo\/smartvideo\b/', $content ) ) {
					return true;
				}
				continue;
			}
			if ( preg_match( PostMeta::SMARTVIDEO_MARKER_RE, $content ) ) {
				return true;
			}

			if ( 'strict' === $mode ) {
				if ( $auto_yt && preg_match( VideoInventory::PROVIDER_RE, $content ) ) {
					return true;
				}
				if ( $bg_video &&
					( preg_match( $video_element_re, $content ) ||
						preg_match( $divi_video_re, $content ) ) ) {
					return true;
				}
			}

			if ( 'standard' === $mode ) {
				if ( preg_match( $standard_union_re, $content ) ) {
					return true;
				}
				// Post-content blocks render another post, which this scan cannot inspect.
				if ( preg_match( '/wp:post-content/', $content ) ) {
					return true;
				}
			}
		}

		$fallback_data = array();

		if ( $elementor_data ) {
			// Elementor's stored defaults cause false positives in the fallback string scan.
			if ( $elementor_data !== $this->elementor_json ) {
				$this->elementor_json     = $elementor_data;
				$this->elementor_elements = json_decode( $elementor_data, true );
			}
			if ( is_array( $this->elementor_elements ) &&
				$this->scan_elementor_widgets( $this->elementor_elements, $mode, $auto_yt, $bg_video ) ) {
				return true;
			}
		}

		if ( is_array( $bb_data ) ) {
			if ( 'autoplay' !== $mode ) {
				$fallback_data[] = $bb_data;
			}
			foreach ( $bb_data as $node ) {
				if ( ! isset( $node->type ) || 'module' !== $node->type || ! isset( $node->settings->type ) ) {
					continue;
				}
				// Older Beaver pages may store the class name instead of the module slug.
				if ( in_array( $node->settings->type, [ 'class-beaverbuilder-smartvideo', 'SmartVideo' ], true ) ) {
					if ( 'autoplay' === $mode && '1' !== ( $node->settings->autoplay ?? ( $this->settings->playback_defaults()['autoplay'] ? '1' : '0' ) ) ) {
						continue;
					}
					return true;
				}
				if ( 'autoplay' === $mode ) {
					$fallback_data[] = $node;
				}
				if ( 'video' === $node->settings->type ) {
					if ( 'autoplay' === $mode ) {
						if ( ! empty( $node->settings->autoplay ) ) {
							return true;
						}
						continue;
					}
					$vtype = $node->settings->video_type ?? '';
					if ( $bg_video && in_array( $vtype, [ 'media_library', '' ], true ) ) {
						return true;
					}
					if ( $auto_yt && 'embed' === $vtype ) {
						return true;
					}
					if ( 'standard' === $mode ) {
						return true;
					}
				}
			}
		}

		if ( is_array( $bricks_data ) ) {
			if ( 'autoplay' !== $mode ) {
				$fallback_data[] = $bricks_data;
			}
			foreach ( $bricks_data as $element ) {
				if ( ! isset( $element['name'] ) ) {
					continue;
				}
				if ( 'smartvideo' === $element['name'] ) {
					if ( 'autoplay' === $mode && empty( $element['settings']['autoplay'] ?? ( $this->settings->playback_defaults()['autoplay'] ) ) ) {
						continue;
					}
					return true;
				}
				if ( 'autoplay' === $mode ) {
					$fallback_data[] = $element;
				}
				// Bricks' bare YouTube IDs cannot be detected by the fallback URL scan.
				if ( 'video' === $element['name'] ) {
					if ( 'autoplay' === $mode ) {
						$vtype        = $element['settings']['videoType'] ?? '';
						$autoplay_key = in_array( $vtype, [ 'youtube', 'vimeo' ], true ) ? $vtype . 'Autoplay' : 'fileAutoplay';
						if ( isset( $element['settings'][ $autoplay_key ] ) ) {
							return true;
						}
						continue;
					}
					$vtype = $element['settings']['videoType'] ?? '';
					if ( $bg_video && 'file' === $vtype ) {
						return true;
					}
					if ( $auto_yt && in_array( $vtype, [ 'youtube', 'vimeo' ], true ) ) {
						return true;
					}
					if ( 'standard' === $mode ) {
						return true;
					}
				}
			}
		}

		if ( $fallback_data ) {
			$meta_content = '';
			foreach ( $fallback_data as $data ) {
				$meta_content .= maybe_serialize( $data );
			}
			if ( preg_match( PostMeta::SMARTVIDEO_MARKER_RE, $meta_content ) ) {
				return true;
			}

			if ( 'strict' === $mode ) {
				if ( $auto_yt && preg_match( VideoInventory::PROVIDER_RE, $meta_content ) ) {
					return true;
				}
				if ( $bg_video &&
					preg_match( $video_element_re, $meta_content ) ) {
					return true;
				}
			}

			if ( 'standard' === $mode ) {
				if ( preg_match( $standard_union_re, $meta_content ) ) {
					return true;
				}
			}
		}

		return false;
	}

	public static function elementor_element_has_provider_video( $element ) {
		$widget_type = $element['widgetType'] ?? '';
		if ( 'e-youtube' === $widget_type ) {
			return true;
		}
		if ( 'video' === $widget_type ) {
			return in_array( $element['settings']['video_type'] ?? 'youtube', [ 'youtube', 'vimeo' ], true );
		}
		return in_array( $widget_type, self::ELEMENTOR_EMBED_WIDGETS, true ) &&
			1 === preg_match( VideoInventory::PROVIDER_RE, (string) wp_json_encode( $element['settings'] ?? [] ) );
	}

	private function scan_elementor_widgets( $elements, $mode, $auto_yt, $bg_video, $depth = 0 ) {
		// Limit recursion because stored Elementor trees can be hand-crafted.
		if ( $depth > 32 ) {
			return false;
		}
		foreach ( $elements as $element ) {
			$widget_type = $element['widgetType'] ?? '';

			if ( 'swarmify-atomic-smartvideo' === $widget_type ) {
				if ( 'autoplay' !== $mode || true === ( $element['settings']['autoplay']['value'] ?? false ) ) {
					return true;
				}
				continue;
			}

			if ( 'smartvideo' === $widget_type ) {
				if ( 'autoplay' === $mode && 'yes' !== ( $element['settings']['autoplay'] ?? ( $this->settings->playback_defaults()['autoplay'] ? 'yes' : 'no' ) ) ) {
					continue;
				}
				return true;
			}

			if ( 'autoplay' === $mode ) {
				if ( ( 'video' === $widget_type && 'yes' === ( $element['settings']['autoplay'] ?? '' ) )
					|| ( 'e-youtube' === $widget_type && true === ( $element['settings']['autoplay']['value'] ?? false ) )
					|| ( in_array( $widget_type, self::ELEMENTOR_EMBED_WIDGETS, true )
						&& $this->text_has_autoplay( stripcslashes( (string) wp_json_encode( $element['settings'] ?? [] ) ) ) ) ) {
					return true;
				}
			} else {
				if ( ( $auto_yt || 'standard' === $mode ) && self::elementor_element_has_provider_video( $element ) ) {
					return true;
				}

				if ( 'video' === $widget_type && 'hosted' === ( $element['settings']['video_type'] ?? 'youtube' )
					&& ( $bg_video || 'standard' === $mode ) ) {
					return true;
				}

				if ( in_array( $widget_type, self::ELEMENTOR_EMBED_WIDGETS, true ) ) {
					$settings_text = wp_json_encode( $element['settings'] ?? [] );
					if ( strpos( $settings_text, '<smartvideo' ) !== false ||
						strpos( $settings_text, '[smartvideo' ) !== false ) {
						return true;
					}
					if ( ( 'standard' === $mode || $bg_video )
						&& ( stripos( $settings_text, '<video' ) !== false ||
							preg_match( VideoInventory::VIDEO_IFRAME_RE, $settings_text ) ) ) {
						return true;
					}
				}

				if ( ! empty( $element['settings']['background_video_link'] )
					&& ( $bg_video || 'standard' === $mode ) ) {
					return true;
				}
			}

			if ( ! empty( $element['elements'] )
				&& $this->scan_elementor_widgets( $element['elements'], $mode, $auto_yt, $bg_video, $depth + 1 ) ) {
				return true;
			}
		}
		return false;
	}
}
