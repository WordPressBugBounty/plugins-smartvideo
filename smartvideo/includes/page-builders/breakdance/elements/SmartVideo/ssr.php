<?php
/**
 * @var array $propertiesData
 */

$smartvideo_props    = $propertiesData['content']['smartvideo'] ?? array();
$smartvideo_playback = $propertiesData['content']['playback'] ?? array();
$smartvideo_cta      = $propertiesData['content']['cta'] ?? array();
$smartvideo_raw_url  = \Swarmify\Smartvideo\VideoUrl::first_source( $smartvideo_props['url'] ?? '', $smartvideo_props['media']['url'] ?? '' );

$smartvideo_src    = \Swarmify\Smartvideo\VideoUrl::normalize( $smartvideo_raw_url, false );
$smartvideo_poster = $smartvideo_props['poster']['url'] ?? '';
if ( '' === $smartvideo_poster ) {
	$smartvideo_poster = $smartvideo_props['poster_url'] ?? '';
}

// Neither signal alone covers the builder: the canvas page load carries the GET
// param with $isBuilder = false, and the control-change re-render is the reverse.
$smartvideo_in_builder = ( $isBuilder ?? false ) || \Swarmify\Smartvideo\Swarmify::in_breakdance_canvas();

// Settings, not raw get_option: an absent option row defaults to 'on', so a
// fresh site doesn't see a false "disabled" banner.
$smartvideo_settings = \Swarmify\Smartvideo\Settings::create();

if ( $smartvideo_in_builder ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- EditorNotice::render() escapes its output.
	echo \Swarmify\Smartvideo\EditorNotice::render( $smartvideo_settings, current_user_can( 'manage_options' ) );
}

// Breakdance truthiness-checks the include's return value, so a guard clause
// here would read as "this element has no ssr.php" and print an error instead.
if ( '' === $smartvideo_src ) {
	if ( $smartvideo_in_builder ) {
		// The Section renders children as flex items, so an unsized div shrinks to its glyph.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static self-built markup; the only dynamic value is escaped via esc_html__() in empty_placeholder(), and wp_kses would lowercase the SVG viewBox.
		echo '<div style="width:100%">' . \Swarmify\Smartvideo\AspectRatio::empty_placeholder() . '</div>';
	}
} elseif ( $smartvideo_in_builder ) {
	$smartvideo_ratio = $smartvideo_props['aspect_ratio'] ?? '16:9';
	if ( ! array_key_exists( $smartvideo_ratio, \Swarmify\Smartvideo\AspectRatio::get_options() ) ) {
		$smartvideo_ratio = '16:9';
	}

	list( $smartvideo_width, $smartvideo_height ) = \Swarmify\Smartvideo\AspectRatio::resolve(
		$smartvideo_ratio,
		$smartvideo_props['width'] ?? 0,
		$smartvideo_props['height'] ?? 0
	);

	$smartvideo_aspect_ratio = $smartvideo_height > 0 ? $smartvideo_width . '/' . $smartvideo_height : '16/9';
	$smartvideo_preview_url  = $smartvideo_poster;

	if ( '' === $smartvideo_preview_url ) {
		$smartvideo_youtube_id = \Swarmify\Smartvideo\VideoUrl::youtube_id( $smartvideo_src );
		if ( null !== $smartvideo_youtube_id ) {
			$smartvideo_preview_url = 'https://i.ytimg.com/vi/' . $smartvideo_youtube_id . '/hqdefault.jpg';
		}
	}

	$smartvideo_theme_vars = \Swarmify\Smartvideo\Facade::inline_style( $smartvideo_settings );

	$smartvideo_fixed         = empty( $smartvideo_playback['responsive'] )
		&& ( 'custom' !== $smartvideo_ratio || null !== \Swarmify\Smartvideo\AspectRatio::positive_dimensions( $smartvideo_props['width'] ?? null, $smartvideo_props['height'] ?? null ) );
	$smartvideo_preview_width = $smartvideo_fixed ? $smartvideo_width . 'px' : '100%';
	$smartvideo_preview_style = 'background:#2d2d2d;aspect-ratio:' . $smartvideo_aspect_ratio . ';width:' . $smartvideo_preview_width . ';max-width:' . ( $smartvideo_fixed ? 'none' : '100%' ) . ';border-radius:4px;background-size:cover;background-position:center;';
	if ( '' !== $smartvideo_preview_url ) {
		$smartvideo_preview_style .= 'background-image:url("' . esc_url_raw( $smartvideo_preview_url ) . '");';
	}
	if ( '' !== $smartvideo_theme_vars ) {
		$smartvideo_preview_style .= $smartvideo_theme_vars . ';';
	}

	// sv-facade + the facade stylesheet (enqueued for the canvas) draw the same
	// big-play button the player renders, in the site's configured shape/colors.
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Double-encoding escape: esc_attr() keeps a poster's &quot;, which the browser decodes before CSS parsing, ending the url() string.
	echo '<div class="smartvideo-builder-preview sv-facade" style="' . htmlspecialchars( $smartvideo_preview_style, ENT_QUOTES, 'UTF-8' ) . '">'
		. '<button type="button" class="sv-facade-btn' . esc_attr( \Swarmify\Smartvideo\Facade::shape_modifier( $smartvideo_settings ) ) . '" tabindex="-1" aria-hidden="true"><span class="sv-facade-btn__glyph"></span></button>'
		. '</div>';
} else {
	$smartvideo_atts = array(
		'src'    => $smartvideo_src,
		'title'  => $smartvideo_props['title'] ?? '',
		'tracks' => \Swarmify\Smartvideo\CaptionTracks::from_builder( $propertiesData['content']['captions']['tracks'] ?? array() ),
	);

	if ( '' !== $smartvideo_poster ) {
		$smartvideo_atts['poster'] = $smartvideo_poster;
	}

	$smartvideo_ratio = $smartvideo_props['aspect_ratio'] ?? '';
	if ( array_key_exists( $smartvideo_ratio, \Swarmify\Smartvideo\AspectRatio::get_options() ) ) {
		$smartvideo_atts['aspect_ratio'] = $smartvideo_ratio;
	}

	if ( 'custom' === $smartvideo_ratio ) {
		foreach ( array( 'width', 'height' ) as $smartvideo_dimension ) {
			$smartvideo_size = (int) ( $smartvideo_props[ $smartvideo_dimension ] ?? 0 );
			if ( $smartvideo_size > 0 ) {
				$smartvideo_atts[ $smartvideo_dimension ] = $smartvideo_size;
			}
		}
	}

	// An unchecked toggle is indistinguishable from an absent one, and an omitted
	// attribute falls back to the site default.
	foreach ( \Swarmify\Smartvideo\Settings::PLAYBACK_FLAGS as $smartvideo_flag ) {
		$smartvideo_atts[ $smartvideo_flag ] = empty( $smartvideo_playback[ $smartvideo_flag ] ) ? 'false' : 'true';
	}

	$smartvideo_atts['overlay_enabled'] = filter_var( $smartvideo_cta['overlay_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN ) ? 'true' : 'false';
	$smartvideo_atts['overlay_bg']      = filter_var( $smartvideo_cta['overlay_bg_hidden'] ?? false, FILTER_VALIDATE_BOOLEAN ) ? 'false' : 'true';

	// A non-scalar stored value would fatal on the string cast inside render_tag().
	$smartvideo_cta_keys = array( 'overlay_text', 'overlay_url', 'overlay_color', 'overlay_align', 'overlay_start', 'overlay_end', 'overlay_bg_color', 'overlay_bg_opacity' );
	foreach ( $smartvideo_cta_keys as $smartvideo_key ) {
		$smartvideo_value = $smartvideo_cta[ $smartvideo_key ] ?? '';
		if ( is_scalar( $smartvideo_value ) ) {
			$smartvideo_atts[ $smartvideo_key ] = $smartvideo_value;
		}
	}

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_tag() escapes every value it emits.
	echo \Swarmify\Smartvideo\Swarmify::render_tag( $smartvideo_atts, $smartvideo_settings, array(), true );
}
