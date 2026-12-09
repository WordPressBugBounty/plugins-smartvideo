<?php

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;
use Swarmify\Smartvideo\VideoUrl;

class Smartvideo_Visualcomposer {

	public static function register( $api ) {
		$api->elements->add( __DIR__ . '/manifest.json', plugin_dir_url( __FILE__ ) );
		add_shortcode( 'smartvideo_vcv', array( self::class, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_editor_settings' ) );
		add_filter( 'smartvideo_force_load_script', array( self::class, 'force_load_script' ) );
	}

	public static function enqueue_editor_settings() {
		if ( ! vchelper( 'Frontend' )->isFrontend() ) {
			return;
		}
		wp_register_script( 'smartvideo-visualcomposer-settings', false, array(), SWARMIFY_PLUGIN_VERSION, false );
		wp_enqueue_script( 'smartvideo-visualcomposer-settings' );
		wp_add_inline_script( 'smartvideo-visualcomposer-settings', 'window.smartvideoVisualComposer = ' . wp_json_encode( self::settings() ) . ';' );
	}

	public static function force_load_script( $force ) {
		return $force || vchelper( 'Frontend' )->isPageEditable();
	}

	public static function settings() {
		$settings = array(
			'tag'       => array(
				'type'   => 'string',
				'access' => 'protected',
				'value'  => 'smartvideo',
			),
			'relatedTo' => array(
				'type'   => 'group',
				'access' => 'protected',
				'value'  => array( 'General' ),
			),
		);
		$fields   = array(
			'src'         => array( 'string', '', __( 'Video URL', 'swarmify' ) ),
			'video'       => array( 'attachvideo', '', __( 'Choose from Media Library', 'swarmify' ) ),
			'poster'      => array( 'string', '', __( 'Poster URL', 'swarmify' ) ),
			'posterImage' => array( 'attachimage', '', __( 'Poster image', 'swarmify' ) ),
			'title'       => array( 'string', '', __( 'Video title', 'swarmify' ) ),
		);
		$defaults = Settings::create()->playback_defaults();
		foreach ( Settings::playback_labels() as $key => $label ) {
			$fields[ $key ] = array( 'toggle', $defaults[ $key ], $label );
		}
		$fields += array(
			'width'        => array( 'string', '1280', __( 'Width', 'swarmify' ) ),
			'height'       => array( 'string', '720', __( 'Height', 'swarmify' ) ),
			'aspect_ratio' => array( 'dropdown', '16:9', __( 'Aspect Ratio', 'swarmify' ) ),
		);
		foreach ( $fields as $key => $field ) {
			$settings[ $key ] = array(
				'type'    => $field[0],
				'access'  => 'public',
				'value'   => $field[1],
				'options' => array( 'label' => $field[2] ),
			);
		}
		$settings['video']['options']['multiple']       = false;
		$settings['posterImage']['options']['multiple'] = false;
		$settings['aspect_ratio']['options']['values']  = array();
		foreach ( AspectRatio::get_options() as $value => $label ) {
			$settings['aspect_ratio']['options']['values'][] = array(
				'label' => $label,
				'value' => $value,
			);
		}
		return array_merge( $settings, self::editor_groups( array_keys( $fields ) ) );
	}

	private static function editor_groups( $fields ) {
		return array(
			'metaEditFormTabs' => array(
				'type'   => 'group',
				'access' => 'protected',
				'value'  => array( 'contentTab' ),
			),
			'contentTab'       => array(
				'type'    => 'group',
				'access'  => 'protected',
				'value'   => array( 'contentSection' ),
				'options' => array(
					'label'      => __( 'Content', 'swarmify' ),
					'isSections' => true,
				),
			),
			'contentSection'   => array(
				'type'    => 'group',
				'access'  => 'protected',
				'value'   => $fields,
				'options' => array( 'label' => __( 'Content', 'swarmify' ) ),
			),
		);
	}

	public static function attributes( $payload ) {
		if ( ! is_string( $payload ) ) {
			return array();
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Saved JSON uses base64 to preserve shortcode-unsafe quotes, brackets and Unicode.
		$decoded = base64_decode( $payload, true );
		$data    = false === $decoded ? null : json_decode( $decoded, true );
		if ( ! is_array( $data ) ) {
			return array();
		}
		$atts = array();
		foreach ( array( 'src', 'poster', 'title', 'width', 'height', 'aspect_ratio' ) as $key ) {
			$atts[ $key ] = isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? (string) $data[ $key ] : '';
		}
		$atts['src'] = VideoUrl::first_source( $atts['src'], self::media_url( $data['video'] ?? null ) );
		if ( '' === $atts['poster'] ) {
			$atts['poster'] = self::media_url( $data['posterImage'] ?? null );
		}
		foreach ( Settings::create()->playback_defaults() as $key => $default ) {
			$atts[ $key ] = ( $data[ $key ] ?? $default ) === true ? 'true' : 'false';
		}
		return $atts;
	}

	private static function media_url( $media ) {
		if ( ! is_array( $media ) ) {
			return '';
		}
		$url = $media['url'] ?? $media['full'] ?? '';
		return is_string( $url ) ? $url : '';
	}

	public static function render( $atts ) {
		$atts = self::attributes( $atts['payload'] ?? '' );

		list( $atts['width'], $atts['height'] ) = AspectRatio::resolve(
			$atts['aspect_ratio'] ?? '',
			$atts['width'] ?? null,
			$atts['height'] ?? null
		);
		return Swarmify::render_tag( $atts, Settings::create() );
	}
}
