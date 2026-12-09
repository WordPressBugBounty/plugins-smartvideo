<?php

require_once __DIR__ . '/class-wpbakery-smartvideo-params.php';

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\SchemaCollector;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;
use Swarmify\Smartvideo\VideoUrl;

class Smartvideo_WPBakery {

	const BASE = 'smartvideo_wpbakery';

	public static function register() {
		if ( ! defined( 'WPB_VC_VERSION' ) ) {
			return;
		}

		$script = plugins_url( '/includes/page-builders/wpbakery/js/settings.js', SMARTVIDEO_PLUGIN_FILE );
		vc_add_shortcode_param( 'smartvideo_text', array( self::class, 'text_field' ), $script );
		vc_add_shortcode_param( 'smartvideo_video', array( self::class, 'video_field' ), $script );
		vc_add_shortcode_param( 'smartvideo_notice', array( self::class, 'notice_field' ) );

		vc_map(
			array(
				'name'        => __( 'SmartVideo', 'swarmify' ),
				'base'        => self::BASE,
				'category'    => __( 'Content', 'swarmify' ),
				'icon'        => plugins_url( '/assets/icon.svg', SMARTVIDEO_PLUGIN_FILE ),
				'description' => __( 'Embed a video with SmartVideo.', 'swarmify' ),
				'params'      => Smartvideo_WPBakery_Params::all( self::is_editor() ),
			)
		);
		add_shortcode( self::BASE, array( self::class, 'render' ) );
		add_filter( 'smartvideo_force_load_script', array( self::class, 'force_load_script' ) );
		add_action( 'vc_load_shortcode', array( self::class, 'skip_schema_footer' ) );
	}

	public static function render( $atts ) {
		$settings = Settings::create();
		$atts     = shortcode_atts( self::render_defaults( $settings ), (array) $atts, self::BASE );

		// WPBakery stores element values in shortcode attributes, which cannot carry quotes or brackets.
		foreach ( array( 'video_url', 'poster_url', 'overlay_text', 'overlay_url' ) as $name ) {
			$atts[ $name ] = rawurldecode( $atts[ $name ] );
		}
		$src = VideoUrl::first_source( $atts['video_url'] );
		if ( '' === $src && ! empty( $atts['media_library'] ) ) {
			$src = VideoUrl::first_source( wp_get_attachment_url( absint( $atts['media_library'] ) ) );
		}
		$poster = '';
		if ( 'media_library' === $atts['poster_source'] && ! empty( $atts['poster_image'] ) ) {
			$poster = wp_get_attachment_image_url( absint( $atts['poster_image'] ), 'full' ) ?: '';
		} elseif ( 'another_source' === $atts['poster_source'] ) {
			$poster = $atts['poster_url'];
		}

		list( $width, $height ) = AspectRatio::resolve( $atts['aspect_ratio'], $atts['video_width'], $atts['video_height'] );
		$tag_atts               = array(
			'src'                => $src,
			'poster'             => $poster,
			'width'              => $width,
			'height'             => $height,
			'overlay_enabled'    => 'true' === $atts['overlay_enabled'] ? 'true' : 'false',
			'overlay_text'       => $atts['overlay_text'],
			'overlay_url'        => $atts['overlay_url'],
			'overlay_color'      => $atts['overlay_color'],
			'overlay_align'      => $atts['overlay_align'],
			'overlay_start'      => $atts['overlay_start'],
			'overlay_end'        => $atts['overlay_end'],
			'overlay_bg'         => 'true' === $atts['overlay_bg'] ? 'true' : 'false',
			'overlay_bg_color'   => $atts['overlay_bg_color'],
			'overlay_bg_opacity' => $atts['overlay_bg_opacity'],
		);
		foreach ( Settings::PLAYBACK_FLAGS as $name ) {
			$tag_atts[ $name ] = 'true' === $atts[ $name ] ? 'true' : 'false';
		}

		return Swarmify::render_tag( $tag_atts, $settings );
	}

	private static function render_defaults( Settings $settings ) {
		$defaults          = array(
			'video_url'          => '',
			'media_library'      => '',
			'poster_source'      => 'none',
			'poster_image'       => '',
			'poster_url'         => '',
			'aspect_ratio'       => '16:9',
			'video_width'        => '1280',
			'video_height'       => '720',
			'overlay_enabled'    => '',
			'overlay_text'       => '',
			'overlay_url'        => '',
			'overlay_color'      => '#ffffff',
			'overlay_align'      => 'bottom',
			'overlay_start'      => '3',
			'overlay_end'        => '',
			'overlay_bg'         => 'true',
			'overlay_bg_color'   => '#000000',
			'overlay_bg_opacity' => '75',
		);
		$playback_defaults = $settings->playback_defaults();
		foreach ( Settings::PLAYBACK_FLAGS as $name ) {
			$defaults[ $name ] = $playback_defaults[ $name ] ? 'true' : '';
		}
		return $defaults;
	}

	public static function text_field( $settings, $value ) {
		$name    = esc_attr( $settings['param_name'] );
		$type    = esc_attr( $settings['type'] );
		$decoded = rawurldecode( (string) $value );
		return '<div class="smartvideo-wpb-text">'
			. '<input type="hidden" name="' . $name . '" class="wpb_vc_param_value ' . $name . ' ' . $type . '_field" value="' . esc_attr( rawurlencode( $decoded ) ) . '">'
			. '<input type="text" class="wpb-textinput smartvideo-wpb-text-input" value="' . esc_attr( $decoded ) . '">'
			. '</div>';
	}

	public static function video_field( $settings, $value ) {
		wp_enqueue_media();
		$name = esc_attr( $settings['param_name'] );
		$type = esc_attr( $settings['type'] );
		$id   = absint( $value );
		$url  = $id ? wp_get_attachment_url( $id ) : '';
		return '<div class="smartvideo-wpb-media">'
			. '<input type="hidden" name="' . $name . '" class="wpb_vc_param_value ' . $name . ' ' . $type . '_field" value="' . esc_attr( $id ?: '' ) . '">'
			. '<span class="smartvideo-wpb-media-name">' . esc_html( $url ? wp_basename( $url ) : '' ) . '</span> '
			. '<button type="button" class="button smartvideo-wpb-select-video" data-title="' . esc_attr__( 'Choose a video', 'swarmify' ) . '" data-button="' . esc_attr__( 'Use video', 'swarmify' ) . '">' . esc_html__( 'Choose video', 'swarmify' ) . '</button> '
			. '<button type="button" class="button smartvideo-wpb-remove-video">' . esc_html__( 'Remove', 'swarmify' ) . '</button>'
			. '</div>';
	}

	public static function notice_field( $settings ) {
		return $settings['message'];
	}

	public static function force_load_script( $force ) {
		return $force || self::is_editor();
	}

	// vc_load_shortcode fires only in the frontend editor, whose reload calls wp_footer() before the loop, so excerpt filters calling get_the_content() fatal in output_schema().
	public static function skip_schema_footer() {
		$callback = array( SchemaCollector::class, 'output_schema' );
		$priority = has_action( 'wp_footer', $callback );
		if ( false !== $priority ) {
			remove_action( 'wp_footer', $callback, $priority );
		}
	}

	private static function is_editor() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return false;
		}
		if ( function_exists( 'vc_is_inline' ) && vc_is_inline() ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only, edit_posts-gated editor detection.
		if ( wp_doing_ajax() && isset( $_POST['action'] ) && 'vc_edit_form' === sanitize_key( wp_unslash( $_POST['action'] ) ) ) {
			return true;
		}
		global $pagenow;
		return is_admin() && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true );
	}
}
