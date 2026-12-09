<?php

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\EditorNotice;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;
use Swarmify\Smartvideo\VideoUrl;

class Smartvideo_LiveComposer_Module extends DSLC_Module {
	public $module_id = 'Smartvideo_LiveComposer_Module';
	public $module_title;
	public $module_icon     = 'play-circle';
	public $module_category = 'Extensions';

	public function __construct() {
		$this->module_title = __( 'SmartVideo', 'swarmify' );
	}

	public function options() {
		$options = array();
		foreach ( array(
			'src'          => array( __( 'Video URL', 'swarmify' ), 'text', '' ),
			'poster'       => array( __( 'Poster image', 'swarmify' ), 'image', '' ),
			'title'        => array( __( 'Video title', 'swarmify' ), 'text', '' ),
			'aspect_ratio' => array( __( 'Aspect Ratio', 'swarmify' ), 'select', '16:9' ),
			'width'        => array( __( 'Width', 'swarmify' ), 'text', '1280' ),
			'height'       => array( __( 'Height', 'swarmify' ), 'text', '720' ),
		) as $id => $field ) {
			$options[ $id ] = array(
				'id'                => $id,
				'label'             => $field[0],
				'type'              => $field[1],
				'std'               => $field[2],
				'section'           => 'functionality',
				'refresh_on_change' => true,
			);
		}
		foreach ( AspectRatio::get_options() as $value => $label ) {
			$options['aspect_ratio']['choices'][] = array(
				'value' => $value,
				'label' => $label,
			);
		}
		$defaults = Settings::create()->playback_defaults();
		foreach ( Settings::playback_labels() as $id => $label ) {
			$options[ $id ] = array(
				'id'                => $id,
				'label'             => $label,
				'type'              => 'select',
				'std'               => $defaults[ $id ] ? 'true' : 'false',
				'section'           => 'functionality',
				'refresh_on_change' => true,
				'choices'           => array(
					array(
						'value' => 'false',
						'label' => __( 'No', 'swarmify' ),
					),
					array(
						'value' => 'true',
						'label' => __( 'Yes', 'swarmify' ),
					),
				),
			);
		}
		return array_values( $options );
	}

	public static function attributes( array $options ) {
		$atts = array();
		foreach ( ( new self() )->options() as $option ) {
			$value = $options[ $option['id'] ] ?? false;
			// Live Composer fills newly introduced, unsaved options with boolean false.
			$atts[ $option['id'] ] = ! is_scalar( $value ) || false === $value || '' === $value ? $option['std'] : $value;
			$atts[ $option['id'] ] = dslc_decode_shortcodes( stripslashes( $atts[ $option['id'] ] ) );
		}
		$atts['src']                            = trim( $atts['src'] );
		list( $atts['width'], $atts['height'] ) = AspectRatio::resolve( $atts['aspect_ratio'], $atts['width'], $atts['height'] );
		return $atts;
	}

	public function output( $options ) {
		// The host's render cache skips output() on cache hits.
		echo '[smartvideo_livecomposer payload="' . base64_encode( wp_json_encode( $options ) ) . '"]'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Base64 contains no shortcode delimiters or HTML.
	}

	public static function render( $atts ) {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Cached JSON uses base64 to preserve shortcode-unsafe quotes, brackets and Unicode.
		$decoded = base64_decode( $atts['payload'] ?? '', true );
		$options = false === $decoded ? null : json_decode( $decoded, true );
		if ( ! is_array( $options ) ) {
			return '';
		}
		$settings  = Settings::create();
		$in_editor = dslc_is_editor_active( 'access' );
		$video     = self::attributes( $options );
		$html      = $in_editor ? EditorNotice::render( $settings, current_user_can( 'manage_options' ) ) : '';
		$html     .= Swarmify::render_tag( $video, $settings );
		if ( $in_editor && '' === VideoUrl::normalize( $video['src'] ) ) {
			$html .= AspectRatio::empty_placeholder();
		}
		return $html;
	}
}
