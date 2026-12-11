<?php
/**
 * Server-painted poster facade wrapped around each rendered SmartVideo.
 *
 * The poster <img> becomes the LCP element and paints well before the player
 * boots underneath; facade.js hands off to the player once it is interactive.
 *
 * @package Swarmify\Smartvideo
 * @since 2.4.0
 */

namespace Swarmify\Smartvideo;

class Facade {

	/** Per-request count of priority-eligible facades; the first gets fetchpriority=high. */
	private static $count = 0;

	// A page of poster-less Vimeo embeds would otherwise block the render on one
	// 3-second lookup each; the schema path is bounded the same way.
	private const POSTER_LOOKUP_BUDGET = 3;

	/** @var int Remaining remote poster lookups for this request. */
	private static $poster_lookup_budget = self::POSTER_LOOKUP_BUDGET;

	private static $title_indexes = [];

	public static function enabled( Settings $s ): bool {
		return 'on' !== $s->get( 'swarmify_toggle_legacy_player' ) && 'on' === $s->get( 'swarmify_toggle_facade' );
	}

	/**
	 * Wrap a rendered <smartvideo> tag in the poster facade.
	 *
	 * Returns the input unchanged when the facade is disabled (toggle off /
	 * legacy player) or no poster can be resolved.
	 *
	 * @param string        $smartvideo_html The rendered <smartvideo>…</smartvideo> string.
	 * @param array         $ctx             src, poster, width, height, autoplay, optional responsive and priority (default true).
	 * @param Settings|null $settings        Plugin settings; constructed if omitted.
	 * @return string
	 */
	public static function wrap( $smartvideo_html, array $ctx, ?Settings $settings = null ) {
		do_action( 'smartvideo_player_required', 'smartvideo' );
		if ( null === $settings ) {
			$settings = Settings::create();
		}

		// A second pass would nest a whole facade inside the first.
		if ( preg_match( '/<smartvideo\s+data-swarm-no-poster\b/i', $smartvideo_html ) ) {
			return $smartvideo_html;
		}

		if ( ! self::enabled( $settings ) ) {
			return $smartvideo_html;
		}
		if ( PostMeta::is_queried_post_disabled() ) {
			return $smartvideo_html;
		}

		$poster = self::resolve_poster( $ctx['src'] ?? '', $ctx['poster'] ?? '' );
		if ( '' === $poster ) {
			return $smartvideo_html;
		}

		// Marker goes first: the idempotency guard above matches it only in
		// first-attribute position.
		$tag = preg_replace( '/<smartvideo\b/i', '<smartvideo data-swarm-no-poster', $smartvideo_html, 1 );
		if ( null === $tag ) {
			return $smartvideo_html;
		}

		$autoplay = ! empty( $ctx['autoplay'] );
		$dims     = AspectRatio::positive_dimensions( $ctx['width'] ?? null, $ctx['height'] ?? null );
		$has_dims = null !== $dims;
		$width    = $has_dims ? $dims[0] : 1280;
		$height   = $has_dims ? $dims[1] : 720;
		$priority = false !== ( $ctx['priority'] ?? true );
		$is_first = $priority && 0 === self::$count;
		if ( $priority ) {
			++self::$count;
		}

		$wrapper_class = 'sv-facade sv-facade--wp' . ( $autoplay ? ' sv-facade--autoplay' : '' );
		$style         = self::inline_style( $settings );
		if ( $has_dims ) {
			// facade-base.css reserves a 16:9 box; explicit dims must reserve the
			// true box or the player handoff shifts the layout the facade holds.
			$style .= ( '' !== $style ? ';' : '' ) . 'aspect-ratio:' . $width . '/' . $height;
			if ( false === ( $ctx['responsive'] ?? true ) ) {
				$style .= ';' . self::fixed_width_style( $width );
			}
		}

		$priority_attr = $is_first ? 'fetchpriority="high"' : 'loading="lazy"';
		$img           = sprintf(
			'<img class="sv-facade__poster" src="%s" width="%d" height="%d" %s%s alt="">',
			esc_url( $poster ),
			$width,
			$height,
			$priority_attr,
			self::poster_sources( $poster )
		);

		$button = sprintf(
			'<button type="button" class="sv-facade-btn%s" aria-label="%s" data-sv-facade-play><span class="sv-facade-btn__glyph"></span></button>',
			self::shape_modifier( $settings ),
			esc_attr( self::play_label( $ctx['src'] ?? '' ) )
		);

		$status = sprintf(
			'<span class="sv-facade__status" aria-live="polite" data-sv-facade-error="%s" data-sv-facade-loading="%s"></span>',
			esc_attr__( "This video didn't load.", 'swarmify' ), esc_attr__( 'Loading video…', 'swarmify' )
		);

		return sprintf(
			'<div class="%s"%s><span class="sv-facade__layer">%s%s</span>%s%s</div>',
			esc_attr( $wrapper_class ),
			'' !== $style ? ' style="' . esc_attr( $style ) . '"' : '',
			$img,
			$button,
			$status,
			$tag
		);
	}

	public static function fixed_width_style( int $width ): string {
		// min() respects the column width; the intrinsic hint preserves the fixed width when percentages can't resolve during sizing.
		return 'width:min(' . $width . 'px,100%);contain-intrinsic-inline-size:' . $width . 'px';
	}

	private static function poster_sources( $poster ) {
		if ( ! preg_match( '#^https://i\.ytimg\.com/vi/([^/]+)/maxresdefault\.jpg$#', $poster, $match ) ) {
			return '';
		}
		$base = 'https://i.ytimg.com/vi/' . $match[1] . '/';
		return ' srcset="' . esc_attr( $base . 'mqdefault.jpg 320w, ' . $base . 'hqdefault.jpg 480w, ' . $base . 'sddefault.jpg 640w, ' . $base . 'maxresdefault.jpg 1280w' )
			. '" sizes="(max-width: 1280px) 100vw, 1280px"';
	}

	private static function play_label( $src ) {
		$title = self::resolve_title( $src );
		if ( '' === $title ) {
			return __( 'Play video', 'swarmify' );
		}
		/* translators: %s: video title. */
		return sprintf( __( 'Play video: %s', 'swarmify' ), $title );
	}

	private static function resolve_title( $src ) {
		$video_key = self::remote_video_key( $src );
		if ( '' === $video_key ) {
			$attachment_id = attachment_url_to_postid( $src );
			if ( $attachment_id ) {
				return get_the_title( $attachment_id );
			}
			$video_key = 'url:' . $src;
		}

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return '';
		}
		if ( ! isset( self::$title_indexes[ $post_id ] ) ) {
			self::$title_indexes[ $post_id ] = [];
			foreach ( get_post_meta( $post_id ) as $meta_key => $values ) {
				if ( 0 !== strpos( $meta_key, '_oembed_' ) || 0 === strpos( $meta_key, '_oembed_time_' ) ) {
					continue;
				}
				$tags = new \WP_HTML_Tag_Processor( (string) ( $values[0] ?? '' ) );
				while ( $tags->next_tag( [ 'tag_name' => 'IFRAME' ] ) ) {
					$frame_src = $tags->get_attribute( 'src' );
					$title     = $tags->get_attribute( 'title' );
					if ( ! is_string( $frame_src ) || ! is_string( $title ) || '' === $title ) {
						continue;
					}
					if ( ! isset( self::$title_indexes[ $post_id ][ $meta_key ] ) ) {
						self::$title_indexes[ $post_id ][ $meta_key ] = $title;
					}
					$cached_key = self::remote_video_key( $frame_src );
					if ( '' === $cached_key ) {
						$cached_key = 'url:' . $frame_src;
					}
					if ( ! isset( self::$title_indexes[ $post_id ][ $cached_key ] ) ) {
						self::$title_indexes[ $post_id ][ $cached_key ] = $title;
					}
				}
			}
		}
		if ( 0 === strpos( $video_key, 'url:' ) ) {
			$cache_key = '_oembed_' . md5( $src . serialize( wp_embed_defaults( $src ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- WordPress uses this exact cache key; no deserialization.
			return self::$title_indexes[ $post_id ][ $cache_key ] ?? self::$title_indexes[ $post_id ][ $video_key ] ?? '';
		}
		return self::$title_indexes[ $post_id ][ $video_key ] ?? '';
	}

	private static function remote_video_key( $src ) {
		$youtube_id = VideoUrl::youtube_id( $src );
		if ( null !== $youtube_id ) {
			return 'youtube:' . $youtube_id;
		}
		$src = VideoUrl::decode_ampersands( $src );
		if ( preg_match( VideoUrl::VIMEO_REGEX, $src, $match ) ) {
			return 'vimeo:' . $match[1];
		}
		return '';
	}

	/**
	 * Resolve the poster URL: author poster, else YouTube, else Vimeo, else ''.
	 *
	 * @param string $src           Video source URL.
	 * @param string $author_poster Author-set poster (may be '').
	 * @return string
	 */
	private static function resolve_poster( $src, $author_poster ) {
		if ( '' !== $author_poster ) {
			return $author_poster;
		}
		$youtube_id = VideoUrl::youtube_id( $src );
		if ( null !== $youtube_id ) {
			return 'https://i.ytimg.com/vi/' . $youtube_id . '/maxresdefault.jpg';
		}
		return VideoThumbnail::vimeo( $src, self::$poster_lookup_budget );
	}

	/**
	 * Build the CSS-variable inline style from the theme options that are set.
	 *
	 * @param Settings $settings Plugin settings.
	 * @return string Style declarations, or '' when none apply.
	 */
	public static function inline_style( Settings $settings ) {
		$vars = [];

		$primary = $settings->get( 'swarmify_theme_primarycolor' );
		if ( '' !== $primary && preg_match( Settings::COLOR_PATTERN, $primary ) ) {
			$vars[] = '--primary-color:' . $primary;
		}

		$secondary = $settings->get( 'swarmify_theme_secondarycolor' );
		if ( '' !== $secondary && preg_match( Settings::COLOR_PATTERN, $secondary ) ) {
			$vars[] = '--secondary-color:' . $secondary;
		}

		$radius = $settings->get( 'swarmify_theme_cornerradius' );
		if ( '' !== $radius && is_numeric( $radius ) ) {
			$vars[] = '--swarm-radius:' . (int) $radius . 'px';
		}

		$button_radius = $settings->get( 'swarmify_theme_button_radius' );
		if ( '' !== $button_radius && is_numeric( $button_radius ) ) {
			$vars[] = '--big-play-radius:' . (int) $button_radius . 'px';
		}

		return implode( ';', $vars );
	}

	/**
	 * Map the button-shape option to a facade modifier class suffix.
	 * Hexagon (the default) has no modifier.
	 *
	 * @param Settings $settings Plugin settings.
	 * @return string ' sv-facade-btn--rectangle', ' sv-facade-btn--circle', or ''.
	 */
	public static function shape_modifier( Settings $settings ) {
		$shape = $settings->get( 'swarmify_theme_button' );
		if ( 'rectangle' === $shape || 'circle' === $shape ) {
			return ' sv-facade-btn--' . $shape;
		}
		return '';
	}

	/**
	 * Reset per-request render state. Exists for test isolation; each real
	 * page load is a fresh PHP process.
	 */
	public static function reset() {
		self::$count                = 0;
		self::$poster_lookup_budget = self::POSTER_LOOKUP_BUDGET;
		self::$title_indexes        = [];
	}
}
