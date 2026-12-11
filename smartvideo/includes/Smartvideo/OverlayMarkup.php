<?php

namespace Swarmify\Smartvideo;

/**
 * Shared helper to build and sanitize CTA overlay markup and payloads.
 *
 * @since 2.4.0
 */
class OverlayMarkup {

	/**
	 * Build the overlay settings payload.
	 *
	 * @param  array  $args        Raw attributes.
	 * @param  bool   $legacy_mode Whether the legacy player is active.
	 * @param  string $cached_tier The cached account tier.
	 * @return array|null The overlay config payload or null if disabled/suppressed.
	 */
	public static function build( array $args, $legacy_mode, $cached_tier ) {
		if ( $legacy_mode ) {
			return null;
		}

		// Growth/Pro/unknown/absent allowed. Startup suppressed.
		if ( 'startup' === $cached_tier ) {
			return null;
		}

		$enabled = isset( $args['overlayEnabled'] ) && (bool) $args['overlayEnabled'];
		if ( ! $enabled ) {
			return null;
		}

		$text = isset( $args['overlayText'] ) ? (string) $args['overlayText'] : '';
		$text = trim( $text );
		if ( '' === $text ) {
			return null;
		}
		if ( mb_strlen( $text ) > 200 ) {
			$text = mb_substr( $text, 0, 200 );
		}
		$escaped_text = esc_html( $text );

		$url = isset( $args['overlayUrl'] ) ? (string) $args['overlayUrl'] : '';
		$url = trim( $url );
		if ( '' !== $url ) {
			// Whitelist-only: anything that is neither absolute http(s) nor a
			// promotable bare domain is dropped (javascript:, data:, etc.).
			if ( preg_match( '/[\s\p{Z}]/u', $url ) ) {
				$url = '';
			} elseif ( ! preg_match( '/^https?:\/\//i', $url ) ) {
				if ( preg_match( '/^[\w\-]+(?:\.[\w\-]+)+\S*$/', $url ) ) {
					$url = 'https://' . $url;
				} else {
					$url = '';
				}
			}
		}

		if ( '' !== $url ) {
			if ( mb_strlen( $url ) > 500 ) {
				$url = mb_substr( $url, 0, 500 );
			}
			$url = esc_url_raw( $url );
			$url = str_replace( [ "'", '"' ], [ '%27', '%22' ], $url );
		}

		list( $color, $color_alpha ) = self::parse_color( isset( $args['overlayColor'] ) ? (string) $args['overlayColor'] : '' ) ?? [ '#ffffff', 1.0 ];
		if ( $color_alpha < 1 ) {
			list( $r, $g, $b ) = sscanf( $color, '#%02x%02x%02x' );
			$color             = "rgba({$r},{$g},{$b}," . self::css_alpha( $color_alpha ) . ')';
		}

		$bg_enabled                  = ! isset( $args['overlayBg'] ) || (bool) $args['overlayBg'];
		list( $bg_color, $bg_alpha ) = self::parse_color( isset( $args['overlayBgColor'] ) ? (string) $args['overlayBgColor'] : '' ) ?? [ '#000000', 1.0 ];

		$bg_opacity = ( isset( $args['overlayBgOpacity'] ) && '' !== $args['overlayBgOpacity'] ) ? (int) $args['overlayBgOpacity'] : 75;
		if ( $bg_opacity < 0 || $bg_opacity > 100 ) {
			$bg_opacity = 75;
		}

		$style = "color:{$color};font:600 14px/1.4 system-ui,sans-serif;display:inline-block;";
		if ( $bg_enabled ) {
			list( $r, $g, $b ) = sscanf( $bg_color, '#%02x%02x%02x' );
			$alpha             = self::css_alpha( $bg_opacity / 100 * $bg_alpha );
			$style            .= "background:rgba({$r},{$g},{$b},{$alpha});padding:8px 16px;border-radius:4px;";
		} else {
			$style .= 'text-shadow:0 1px 3px rgba(0,0,0,.6);';
		}

		$is_valid_url = ( '' !== $url && preg_match( '/^https?:\/\//i', $url ) );
		if ( $is_valid_url ) {
			$content = '<a href="' . htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' ) . '" target="_blank" rel="noopener noreferrer" class="sv-cta-link" dir="auto" style="text-decoration:none;cursor:pointer;' . $style . '">' . $escaped_text . '</a>';
		} else {
			$content = '<span dir="auto" style="' . $style . '">' . $escaped_text . '</span>';
		}

		$align          = isset( $args['overlayAlign'] ) ? (string) $args['overlayAlign'] : 'bottom';
		$allowed_aligns = [ 'top', 'top-left', 'top-right', 'bottom', 'bottom-left', 'bottom-right' ];
		if ( ! in_array( $align, $allowed_aligns, true ) ) {
			$align = 'bottom';
		}

		$start_input = ( isset( $args['overlayStart'] ) && '' !== $args['overlayStart'] ) ? $args['overlayStart'] : 3;
		$start       = ( 'play' === $start_input ) ? 'play' : (int) $start_input;
		if ( 'play' !== $start && ! in_array( $start, [ 3, 5, 10 ], true ) ) {
			$start = 3;
		}

		$overlay = [
			'content'        => $content,
			'align'          => $align,
			'start'          => $start,
			'showBackground' => false,
		];

		if ( isset( $args['overlayEnd'] ) && '' !== $args['overlayEnd'] ) {
			$end = (int) $args['overlayEnd'];
			if ( in_array( $end, [ 10, 15, 20 ], true ) && ( 'play' === $start || $end > $start ) ) {
				$overlay['end'] = $end;
			}
		}

		return [
			'plugins' => [
				'overlay' => [
					'overlays' => [ $overlay ],
				],
			],
		];
	}

	/**
	 * Parse `#rgb`, `#rrggbb`, `#rrggbbaa`, `rgb()` or comma-form `rgba()`.
	 *
	 * @param  string $value Saved color.
	 * @return array|null `#rrggbb` and an alpha of 0-1, or null when the value is none of those.
	 */
	private static function parse_color( $value ) {
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value, $m ) ) {
			$hex = 3 === strlen( $m[1] ) ? preg_replace( '/./', '$0$0', $m[1] ) : $m[1];
			return [ '#' . substr( $hex, 0, 6 ), isset( $hex[6] ) ? hexdec( substr( $hex, 6 ) ) / 255 : 1.0 ];
		}

		if ( ! preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*(\d*\.?\d+)\s*)?\)$/i', $value, $m ) ) {
			return null;
		}
		$alpha = isset( $m[4] ) ? (float) $m[4] : 1.0;
		if ( max( $m[1], $m[2], $m[3] ) > 255 || $alpha > 1 ) {
			return null;
		}

		return [ sprintf( '#%02x%02x%02x', $m[1], $m[2], $m[3] ), $alpha ];
	}

	/**
	 * Format an alpha of 0-1 for CSS.
	 *
	 * @param  float $alpha Alpha.
	 * @return string
	 */
	private static function css_alpha( $alpha ) {
		// Not a float cast: PHP 7.3 honors LC_NUMERIC there, and a comma-decimal locale breaks rgba().
		return rtrim( rtrim( number_format( $alpha, 3, '.', '' ), '0' ), '.' );
	}

	/**
	 * Build the escaped `data-swarm-setup` value for one video.
	 *
	 * @param  array         $args     Overlay attributes, keyed as in build().
	 * @param  Settings|null $settings Caller's instance; builder elements have none, so one is built here.
	 * @return string Escaped JSON, or '' when no overlay applies.
	 */
	public static function setup_attr( array $args, ?Settings $settings = null ) {
		// build() rejects this too, but returning first keeps the tier
		// transient off the render path for every video without a CTA.
		if ( empty( $args['overlayEnabled'] ) ) {
			return '';
		}

		if ( null === $settings ) {
			$settings = new Settings( 'smartvideo', defined( 'SWARMIFY_PLUGIN_VERSION' ) ? SWARMIFY_PLUGIN_VERSION : '' );
		}

		$setup = self::build(
			$args,
			'on' === $settings->get( 'swarmify_toggle_legacy_player' ),
			( new AccountTier( $settings ) )->get_cached()
		);
		if ( null === $setup ) {
			return '';
		}

		// esc_attr() skips existing entities, so the browser would decode esc_html()'s &lt; back into a live tag.
		$json = wp_json_encode( $setup, JSON_HEX_AMP );

		return false === $json ? '' : esc_attr( $json );
	}
}
