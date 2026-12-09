<?php

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\EditorNotice;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;
use Swarmify\Smartvideo\VideoUrl;

class Smartvideo_ZionBuilder extends \ZionBuilder\Elements\Element {
	public function get_type() {
		return 'smartvideo_zion';
	}

	public function get_name() {
		return __( 'SmartVideo', 'swarmify' );
	}

	public function get_category() {
		return 'media';
	}

	public function get_element_icon() {
		return 'element-media';
	}

	public function get_config_for_editor() {
		return array(
			'auto_open'                => true,
			'requires_data_for_render' => true,
		);
	}

	public function options( $options ) {
		$defaults = array(
			'width'  => '1280',
			'height' => '720',
		);
		foreach ( array(
			'src'    => __( 'Video URL', 'swarmify' ),
			'title'  => __( 'Video title', 'swarmify' ),
			'width'  => __( 'Width', 'swarmify' ),
			'height' => __( 'Height', 'swarmify' ),
		) as $key => $title ) {
			$options->add_option( $key, array(
				'type'    => 'text',
				'title'   => $title,
				'default' => $defaults[ $key ] ?? '',
			) );
		}
		foreach ( array(
			'video'  => array( 'video', __( 'Choose from Media Library', 'swarmify' ) ),
			'poster' => array( 'image', __( 'Poster image', 'swarmify' ) ),
		) as $key => $field ) {
			$options->add_option( $key, array(
				'type'       => 'media',
				'media_type' => $field[0],
				'title'      => $field[1],
			) );
		}
		$playback_defaults = Settings::create()->playback_defaults();
		foreach ( Settings::playback_labels() as $key => $title ) {
			$options->add_option( $key, array(
				'type'    => 'checkbox_switch',
				'title'   => $title,
				'default' => $playback_defaults[ $key ],
			) );
		}
		$ratios = array();
		foreach ( AspectRatio::get_options() as $id => $name ) {
			$ratios[] = array(
				'id'   => $id,
				'name' => $name,
			);
		}
		$options->add_option( 'aspect_ratio', array(
			'type'    => 'select',
			'title'   => __( 'Aspect Ratio', 'swarmify' ),
			'default' => '16:9',
			'options' => $ratios,
		) );
	}

	public function render( $options ) {
		$settings = Settings::create();
		if ( $this->is_server_render ) {
			echo EditorNotice::render( $settings, current_user_can( 'manage_options' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared notice escapes its content.
		}

		$atts = array(
			'src'    => VideoUrl::first_source( $options->get_value( 'src', '' ), $options->get_value( 'video', '' ) ),
			'poster' => $options->get_value( 'poster', '' ),
			'title'  => $options->get_value( 'title', '' ),
		);

		list( $atts['width'], $atts['height'] ) = AspectRatio::resolve(
			$options->get_value( 'aspect_ratio', '16:9' ),
			$options->get_value( 'width' ),
			$options->get_value( 'height' )
		);
		foreach ( $settings->playback_defaults() as $key => $default ) {
			$atts[ $key ] = $options->get_value( $key, $default ) ? 'true' : 'false';
		}
		echo Swarmify::render_tag( $atts, $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes attributes.
		if ( $this->is_server_render && '' === VideoUrl::normalize( $atts['src'] ) ) {
			echo AspectRatio::empty_placeholder(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared placeholder escapes its content.
		}
	}
}
