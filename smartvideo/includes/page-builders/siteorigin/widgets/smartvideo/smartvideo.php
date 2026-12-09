<?php
/*
Widget Name: SmartVideo
Description: Ad-free video with SmartVideo, including Media Library selection and responsive sizing.
Author: Swarmify
Author URI: https://swarmify.com
*/

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\EditorNotice;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;
use Swarmify\Smartvideo\VideoUrl;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Smartvideo_SiteOrigin_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'sow-smartvideo',
			__( 'SmartVideo', 'swarmify' ),
			array( 'description' => __( 'Effortless, unlimited video player', 'swarmify' ) ),
			array(),
			false,
			plugin_dir_path( __FILE__ )
		);
	}

	public function get_widget_form() {
		$defaults = Settings::create()->playback_defaults();

		$fields = array(
			'title'     => array(
				'type'    => 'text',
				'label'   => __( 'Title', 'swarmify' ),
				'default' => '',
			),
			'video_url' => array(
				'type'        => 'text',
				'label'       => __( 'Video URL', 'swarmify' ),
				'description' => __( 'Paste a YouTube, Vimeo, Swarmify, or direct video URL. To use a file from your Media Library, clear this field.', 'swarmify' ),
				'default'     => '',
			),
			'video'     => array(
				'type'    => 'media',
				'label'   => __( 'Choose from Media Library', 'swarmify' ),
				'library' => 'video',
				'default' => 0,
			),
			'poster'    => array(
				'type'     => 'media',
				'label'    => __( 'Poster image', 'swarmify' ),
				'library'  => 'image',
				'fallback' => true,
				'default'  => 0,
			),
			'width'     => array(
				'type'    => 'number',
				'label'   => __( 'Width', 'swarmify' ),
				'default' => 1280,
			),
			'height'    => array(
				'type'    => 'number',
				'label'   => __( 'Height', 'swarmify' ),
				'default' => 720,
			),
		);
		foreach ( Settings::playback_labels() as $flag => $label ) {
			$fields[ $flag ] = array(
				'type'    => 'checkbox',
				'label'   => $label,
				'default' => $defaults[ $flag ],
			);
		}
		return $fields;
	}

	public function get_html_content( $instance, $args, $template_vars, $css_name ) {
		$settings  = Settings::create();
		$in_editor = $this->is_preview( $instance );
		$notice    = $in_editor ? EditorNotice::render( $settings, current_user_can( 'manage_options' ) ) : '';

		$video_url = VideoUrl::first_source( $instance['video_url'] );
		if ( '' === $video_url && ! empty( $instance['video'] ) ) {
			$video_url = VideoUrl::first_source( wp_get_attachment_url( $instance['video'] ) );
		}
		$poster = ! empty( $instance['poster'] ) ? wp_get_attachment_url( $instance['poster'] ) : '';
		$atts   = array(
			'src'    => $video_url,
			'poster' => $poster ?: ( $instance['poster_fallback'] ?? '' ),
		);

		list( $atts['width'], $atts['height'] ) = AspectRatio::resolve( '', absint( $instance['width'] ), absint( $instance['height'] ) );
		foreach ( Settings::PLAYBACK_FLAGS as $flag ) {
			$atts[ $flag ] = ! empty( $instance[ $flag ] ) ? 'true' : 'false';
		}

		$html = Swarmify::render_tag( $atts, $settings );
		if ( '' === $html ) {
			return $notice . ( $in_editor && '' === VideoUrl::normalize( $atts['src'] ) ? AspectRatio::empty_placeholder() : '' );
		}
		$title = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );
		if ( '' !== $title ) {
			$html = $args['before_title'] . esc_html( $title ) . $args['after_title'] . $html;
		}
		return $notice . $html;
	}
}

siteorigin_widget_register( 'smartvideo', __FILE__, 'Smartvideo_SiteOrigin_Widget' );
