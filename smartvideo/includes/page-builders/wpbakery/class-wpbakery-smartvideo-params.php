<?php

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\CtaGate;
use Swarmify\Smartvideo\Settings;

class Smartvideo_WPBakery_Params {

	public static function all( $in_editor ) {
		$params = array_merge( self::source_params(), self::dimension_params() );

		$playback_defaults = Settings::create()->playback_defaults();
		foreach ( Settings::playback_labels() as $name => $label ) {
			$params[] = array(
				'type'        => 'checkbox',
				'heading'     => $label,
				'param_name'  => $name,
				'group'       => __( 'Playback', 'swarmify' ),
				'value'       => array( __( 'Enabled', 'swarmify' ) => 'true' ),
				'std'         => $playback_defaults[ $name ] ? 'true' : '',
				'save_always' => true,
			);
		}

		$gate = CtaGate::resolve( $in_editor );
		if ( $gate['disabled'] ) {
			$params[] = array(
				'type'       => 'smartvideo_notice',
				'param_name' => 'cta_gate',
				'group'      => __( 'Call to action', 'swarmify' ),
				'message'    => CtaGate::html( $gate ),
			);
		} else {
			$params = array_merge( $params, self::cta_params() );
		}

		// WPBakery 9.2 warns on std without settings['default'], which versions before 9.1 never read.
		foreach ( $params as $i => $param ) {
			if ( array_key_exists( 'std', $param ) ) {
				$params[ $i ]['settings']['default'] = $param['std'];
			}
		}

		return $params;
	}

	private static function source_params() {
		return array(
			array(
				'type'        => 'smartvideo_text',
				'heading'     => __( 'Video URL', 'swarmify' ),
				'param_name'  => 'video_url',
				'group'       => __( 'Video source', 'swarmify' ),
				'description' => __( 'Paste a YouTube, Vimeo, Swarmify, or direct video URL. Clear this field to use the Media Library.', 'swarmify' ),
			),
			array(
				'type'       => 'smartvideo_video',
				'heading'    => __( 'Choose from Media Library', 'swarmify' ),
				'param_name' => 'media_library',
				'group'      => __( 'Video source', 'swarmify' ),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Poster source', 'swarmify' ),
				'param_name' => 'poster_source',
				'group'      => __( 'Poster', 'swarmify' ),
				'value'      => array(
					__( 'Automatic', 'swarmify' )     => 'none',
					__( 'Media library', 'swarmify' ) => 'media_library',
					__( 'Other', 'swarmify' )         => 'another_source',
				),
				'std'        => 'none',
			),
			array(
				'type'       => 'attach_image',
				'heading'    => __( 'Poster image', 'swarmify' ),
				'param_name' => 'poster_image',
				'group'      => __( 'Poster', 'swarmify' ),
				'dependency' => array(
					'element' => 'poster_source',
					'value'   => 'media_library',
				),
			),
			array(
				'type'       => 'smartvideo_text',
				'heading'    => __( 'Poster URL', 'swarmify' ),
				'param_name' => 'poster_url',
				'group'      => __( 'Poster', 'swarmify' ),
				'dependency' => array(
					'element' => 'poster_source',
					'value'   => 'another_source',
				),
			),
		);
	}

	private static function dimension_params() {
		return array(
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Aspect Ratio', 'swarmify' ),
				'param_name' => 'aspect_ratio',
				'group'      => __( 'Dimensions', 'swarmify' ),
				'value'      => array_flip( AspectRatio::get_options() ),
				'std'        => '16:9',
			),
			array(
				'type'       => 'textfield',
				'heading'    => __( 'Width', 'swarmify' ),
				'param_name' => 'video_width',
				'group'      => __( 'Dimensions', 'swarmify' ),
				'value'      => '1280',
				'dependency' => array(
					'element' => 'aspect_ratio',
					'value'   => 'custom',
				),
			),
			array(
				'type'       => 'textfield',
				'heading'    => __( 'Height', 'swarmify' ),
				'param_name' => 'video_height',
				'group'      => __( 'Dimensions', 'swarmify' ),
				'value'      => '720',
				'dependency' => array(
					'element' => 'aspect_ratio',
					'value'   => 'custom',
				),
			),
		);
	}

	private static function cta_params() {
		$group      = __( 'Call to action', 'swarmify' );
		$dependency = array(
			'element' => 'overlay_enabled',
			'value'   => 'true',
		);

		$params = array(
			array(
				'type'        => 'checkbox',
				'heading'     => __( 'Enable call to action', 'swarmify' ),
				'param_name'  => 'overlay_enabled',
				'group'       => $group,
				'value'       => array( __( 'Enabled', 'swarmify' ) => 'true' ),
				'std'         => '',
				'save_always' => true,
			),
			array(
				'type'        => 'smartvideo_text',
				'heading'     => __( 'Text', 'swarmify' ),
				'param_name'  => 'overlay_text',
				'group'       => $group,
				'description' => __( 'Plain text only, 200 characters max.', 'swarmify' ),
				'dependency'  => $dependency,
			),
			array(
				'type'       => 'smartvideo_text',
				'heading'    => __( 'Link URL (optional)', 'swarmify' ),
				'param_name' => 'overlay_url',
				'group'      => $group,
				'dependency' => $dependency,
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Position', 'swarmify' ),
				'param_name' => 'overlay_align',
				'group'      => $group,
				'value'      => array(
					__( 'Top', 'swarmify' )          => 'top',
					__( 'Top left', 'swarmify' )     => 'top-left',
					__( 'Top right', 'swarmify' )    => 'top-right',
					__( 'Bottom', 'swarmify' )       => 'bottom',
					__( 'Bottom left', 'swarmify' )  => 'bottom-left',
					__( 'Bottom right', 'swarmify' ) => 'bottom-right',
				),
				'std'        => 'bottom',
				'dependency' => $dependency,
			),
		);
		return array_merge( $params, self::cta_timing_params( $group, $dependency ), self::cta_style_params( $group, $dependency ) );
	}

	private static function cta_timing_params( $group, $dependency ) {
		return array(
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Show from', 'swarmify' ),
				'param_name' => 'overlay_start',
				'group'      => $group,
				'value'      => array(
					__( 'On play', 'swarmify' )    => 'play',
					__( '3 seconds', 'swarmify' )  => '3',
					__( '5 seconds', 'swarmify' )  => '5',
					__( '10 seconds', 'swarmify' ) => '10',
				),
				'std'        => '3',
				'dependency' => $dependency,
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Hide after', 'swarmify' ),
				'param_name' => 'overlay_end',
				'group'      => $group,
				'value'      => array(
					__( 'Until end', 'swarmify' )  => '',
					__( '10 seconds', 'swarmify' ) => '10',
					__( '15 seconds', 'swarmify' ) => '15',
					__( '20 seconds', 'swarmify' ) => '20',
				),
				'dependency' => $dependency,
			),
		);
	}

	private static function cta_style_params( $group, $dependency ) {
		return array(
			array(
				'type'       => 'colorpicker',
				'heading'    => __( 'Text color', 'swarmify' ),
				'param_name' => 'overlay_color',
				'group'      => $group,
				'value'      => '#ffffff',
				'dependency' => $dependency,
			),
			array(
				'type'        => 'checkbox',
				'heading'     => __( 'Background', 'swarmify' ),
				'param_name'  => 'overlay_bg',
				'group'       => $group,
				'value'       => array( __( 'Enabled', 'swarmify' ) => 'true' ),
				'std'         => 'true',
				'save_always' => true,
				'dependency'  => $dependency,
			),
			array(
				'type'       => 'colorpicker',
				'heading'    => __( 'Background color', 'swarmify' ),
				'param_name' => 'overlay_bg_color',
				'group'      => $group,
				'value'      => '#000000',
				'dependency' => $dependency,
			),
			array(
				'type'       => 'textfield',
				'heading'    => __( 'Background opacity', 'swarmify' ),
				'param_name' => 'overlay_bg_opacity',
				'group'      => $group,
				'value'      => '75',
				'dependency' => $dependency,
			),
		);
	}
}
