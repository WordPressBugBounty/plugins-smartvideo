<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( FLBuilderModel::is_builder_active() ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- EditorNotice::render() escapes its output.
	echo \Swarmify\Smartvideo\EditorNotice::render( \Swarmify\Smartvideo\Settings::create(), current_user_can( 'manage_options' ) );
}

// New single URL field (v2.4+).
$swarmify_url = ! empty( $settings->video_url )
	? \Swarmify\Smartvideo\VideoUrl::normalize( $settings->video_url, false )
	: '';

// Backward compat: legacy 'media_library' has no case here, because the library lookup below reads the same $settings->video.
if ( empty( $swarmify_url ) ) {
	$video_type = isset( $settings->video_type ) ? $settings->video_type : '';
	if ( 'youtube' === $video_type ) {
		$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings->youtube ?? '', false );
	} elseif ( 'vimeo' === $video_type && ! empty( $settings->vimeo ) ) {
		$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings->vimeo, false );
	} elseif ( 'swarmify_url' === $video_type && ! empty( $settings->swarmify_url ) ) {
		$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings->swarmify_url, false );
	} elseif ( 'other_source' === $video_type && ! empty( $settings->other_source ) ) {
		$swarmify_url = \Swarmify\Smartvideo\VideoUrl::normalize( $settings->other_source, false );
	}
}

if ( empty( $swarmify_url ) ) {
	$video = ! empty( $settings->video ) ? FLBuilderPhoto::get_attachment_data( $settings->video ) : null;
	if ( isset( $video->url ) ) {
		$swarmify_url = $video->url;
	}
}

if ( empty( $swarmify_url ) ) {
	// Show the "No video selected" placeholder only inside the BB editor.
	// Frontend visitors must not see authoring chrome on empty modules.
	if ( FLBuilderModel::is_builder_active() ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static self-built markup; the only dynamic value is escaped via esc_html__() in empty_placeholder(), and wp_kses would lowercase the SVG viewBox.
		echo \Swarmify\Smartvideo\AspectRatio::empty_placeholder();
	}
	return;
}

	// Beaver Builder omits unset module settings on legacy saves, so every
	// read here needs a default to avoid PHP 8.2 dynamic-property deprecations.
	$aspect_ratio                 = $settings->aspect_ratio ?? '';
	list( $sv_width, $sv_height ) = \Swarmify\Smartvideo\AspectRatio::resolve(
		$aspect_ratio,
		$settings->width ?? 1280,
		$settings->height ?? 720
	);

	$poster_url = '';
	if ( 'none' !== ( $settings->poster ?? 'none' ) ) {
		// poster_internal_src is the URL Beaver Builder derives from the
		// poster_internal photo field; it and poster_external may be unset
		// when the chooser is shown but no image was picked.
		$poster_url = 'media_library' === $settings->poster ? ( $settings->poster_internal_src ?? '' ) : ( $settings->poster_external ?? '' );
	}

	$overlay_color = $settings->overlay_color ?? '';
	if ( '' !== $overlay_color && '#' !== $overlay_color[0] ) {
		$overlay_color = '#' . $overlay_color;
	}

	$overlay_bg_color = $settings->overlay_bg_color ?? '';
	if ( '' !== $overlay_bg_color && '#' !== $overlay_bg_color[0] ) {
		$overlay_bg_color = '#' . $overlay_bg_color;
	}

	$atts = array(
		'src'                => $swarmify_url,
		'poster'             => $poster_url,
		'width'              => $sv_width,
		'height'             => $sv_height,
		'tracks'             => \Swarmify\Smartvideo\CaptionTracks::from_builder( $settings->tracks ?? array() ),
		'overlay_enabled'    => '1' === ( $settings->overlay_enabled ?? '' ) ? 'true' : 'false',
		'overlay_text'       => $settings->overlay_text ?? '',
		'overlay_url'        => $settings->overlay_url ?? '',
		'overlay_color'      => $overlay_color,
		'overlay_align'      => $settings->overlay_align ?? '',
		'overlay_start'      => $settings->overlay_start ?? '',
		'overlay_end'        => $settings->overlay_end ?? '',
		'overlay_bg'         => '1' === ( $settings->overlay_bg ?? '1' ) ? 'true' : 'false',
		'overlay_bg_color'   => $overlay_bg_color,
		'overlay_bg_opacity' => $settings->overlay_bg_opacity ?? '',
	);
	foreach ( array( 'autoplay', 'muted', 'loop', 'controls', 'responsive' ) as $flag ) {
		$atts[ $flag ] = '1' === ( $settings->$flag ?? '' ) ? 'true' : 'false';
	}
	$atts['playsinline'] = '1' === ( $settings->inline ?? '' ) ? 'true' : 'false';

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_tag() escapes its output.
	echo \Swarmify\Smartvideo\Swarmify::render_tag( $atts, \Swarmify\Smartvideo\Settings::create(), array(), true );
