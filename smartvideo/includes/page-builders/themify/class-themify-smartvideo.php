<?php

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\EditorNotice;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;
use Swarmify\Smartvideo\VideoUrl;

class Smartvideo_Themify {
	public static function register() {
		Themify_Builder_Model::add_module( __DIR__ . '/modules/module-smartvideo.php' );
		add_action( 'themify_builder_active_enqueue', array( self::class, 'editor_assets' ) );
	}

	public static function defaults() {
		$defaults = array(
			'src'          => '',
			'video'        => '',
			'poster'       => '',
			'title'        => '',
			'aspect_ratio' => '16:9',
			'width'        => '1280',
			'height'       => '720',
		);
		// Themify strips literal 'false' settings during preview and save.
		foreach ( Settings::create()->playback_defaults() as $key => $value ) {
			$defaults[ $key ] = $value ? 'on' : 'off';
		}
		return $defaults;
	}

	public static function editor_assets() {
		wp_enqueue_script( 'smartvideo-themify', plugins_url( 'module-smartvideo.js', __FILE__ ), array( 'themify-builder-modules-js' ), SWARMIFY_PLUGIN_VERSION, true );
		$fields = array();
		foreach ( array(
			'src'    => __( 'Video URL', 'swarmify' ),
			'title'  => __( 'Video title', 'swarmify' ),
			'width'  => __( 'Width', 'swarmify' ),
			'height' => __( 'Height', 'swarmify' ),
			'video'  => __( 'Choose from Media Library', 'swarmify' ),
			'poster' => __( 'Poster image', 'swarmify' ),
		) as $id => $label ) {
			$fields[] = array(
				'id'    => $id,
				'label' => $label,
				'type'  => 'video' === $id ? 'video' : ( 'poster' === $id ? 'image' : 'text' ),
			);
		}
		$fields[] = array(
			'id'      => 'aspect_ratio',
			'label'   => __( 'Aspect Ratio', 'swarmify' ),
			'type'    => 'select',
			'options' => AspectRatio::get_options(),
			'binding' => array(
				'select' => array( 'hide' => array( 'width', 'height' ) ),
				'custom' => array( 'show' => array( 'width', 'height' ) ),
			),
		);
		foreach ( Settings::playback_labels() as $id => $label ) {
			$fields[] = array(
				'id'      => $id,
				'label'   => $label,
				'type'    => 'select',
				'options' => array(
					'on'  => __( 'Yes', 'swarmify' ),
					'off' => __( 'No', 'swarmify' ),
				),
			);
		}
		wp_localize_script( 'smartvideo-themify', 'smartvideoThemify', array(
			'defaults' => self::defaults(),
			'options'  => $fields,
		) );
	}

	public static function attributes( array $data ) {
		$atts        = array_replace( self::defaults(), $data );
		$atts['src'] = VideoUrl::first_source( $atts['src'], $atts['video'] );
		foreach ( Settings::PLAYBACK_FLAGS as $flag ) {
			$atts[ $flag ] = 'on' === $atts[ $flag ] ? 'true' : 'false';
		}
		list( $atts['width'], $atts['height'] ) = AspectRatio::resolve( $atts['aspect_ratio'], $atts['width'], $atts['height'] );
		return $atts;
	}

	public static function render( array $data ) {
		$settings  = Settings::create();
		$in_editor = Themify_Builder::$frontedit_active;
		$atts      = self::attributes( $data );
		$html      = $in_editor ? EditorNotice::render( $settings, current_user_can( 'manage_options' ) ) : '';
		$html     .= Swarmify::render_tag( $atts, $settings );
		if ( $in_editor && '' === VideoUrl::normalize( $atts['src'] ) ) {
			$html .= AspectRatio::empty_placeholder();
		}
		return $html;
	}

	public static function scan_text( $data ) {
		if ( is_string( $data ) ) {
			$data = json_decode( $data, true );
		}
		if ( ! is_array( $data ) ) {
			return '';
		}
		if ( 'smartvideo' === ( $data['mod_name'] ?? '' ) ) {
			$atts = self::attributes( $data['mod_settings'] ?? array() );
			return '' === trim( $atts['src'] ) ? '' : '<smartvideo src="' . esc_attr( $atts['src'] ) . '"' . ( 'true' === $atts['autoplay'] ? ' autoplay' : '' ) . '></smartvideo>';
		}
		$text = '';
		foreach ( $data as $node ) {
			if ( is_array( $node ) ) {
				$text .= self::scan_text( $node );
			}
		}
		return $text;
	}
}
