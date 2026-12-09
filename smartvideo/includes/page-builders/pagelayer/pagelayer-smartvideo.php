<?php

use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\EditorNotice;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;

function smartvideo_pagelayer_params() {
	$params = array();
	foreach ( array(
		'src'          => array( __( 'Video URL', 'swarmify' ), 'text', '' ),
		'poster'       => array( __( 'Poster image', 'swarmify' ), 'image', '' ),
		'title'        => array( __( 'Video title', 'swarmify' ), 'text', '' ),
		'aspect_ratio' => array( __( 'Aspect Ratio', 'swarmify' ), 'select', '16:9' ),
		'width'        => array( __( 'Width', 'swarmify' ), 'text', '1280' ),
		'height'       => array( __( 'Height', 'swarmify' ), 'text', '720' ),
	) as $id => $field ) {
		$params[ $id ] = array(
			'label'   => $field[0],
			'type'    => $field[1],
			'default' => $field[2],
		);
	}
	$params['aspect_ratio']['list'] = AspectRatio::get_options();
	$params['width']['show']        = array( 'aspect_ratio' => 'custom' );
	$params['height']['show']       = array( 'aspect_ratio' => 'custom' );
	$defaults                       = Settings::create()->playback_defaults();
	foreach ( Settings::playback_labels() as $id => $label ) {
		$params[ $id ] = array(
			'label'   => $label,
			'type'    => 'select',
			'default' => $defaults[ $id ] ? 'true' : 'false',
			'list'    => array(
				'false' => __( 'No', 'swarmify' ),
				'true'  => __( 'Yes', 'swarmify' ),
			),
		);
	}
	return $params;
}

function smartvideo_pagelayer_register() {
	pagelayer_add_shortcode( 'pl_smartvideo', array(
		'name'   => __( 'SmartVideo', 'swarmify' ),
		'group'  => 'media',
		'icon'   => 'fas fa-play-circle',
		'func'   => 'smartvideo_pagelayer_callback',
		'html'   => '<div class="smartvideo-pagelayer">{{{smartvideo_html}}}</div>',
		// Pagelayer's block-editor copy never fills smartvideo_html; the native SmartVideo block covers Gutenberg.
		'no_gt'  => 1,
		'params' => smartvideo_pagelayer_params(),
	) );
}

function smartvideo_pagelayer_attributes( array $options ) {
	$atts = array();
	foreach ( smartvideo_pagelayer_params() as $id => $param ) {
		$value       = $options[ $id ] ?? '';
		$atts[ $id ] = is_scalar( $value ) && false !== $value && '' !== $value ? (string) $value : $param['default'];
	}
	$atts['src'] = trim( $atts['src'] );
	if ( ctype_digit( $atts['poster'] ) ) {
		$atts['poster'] = wp_get_attachment_image_url( (int) $atts['poster'], 'full' ) ?: '';
	}
	list( $atts['width'], $atts['height'] ) = AspectRatio::resolve( $atts['aspect_ratio'], $atts['width'], $atts['height'] );
	return $atts;
}

function smartvideo_pagelayer_render( array $options, $in_editor = null ) {
	$in_editor = null === $in_editor ? pagelayer_is_live() : $in_editor;
	$settings  = Settings::create();
	$atts      = smartvideo_pagelayer_attributes( $options );
	$html      = $in_editor ? EditorNotice::render( $settings, current_user_can( 'manage_options' ) ) : '';
	$html     .= Swarmify::render_tag( $atts, $settings );
	if ( $in_editor && '' === $atts['src'] ) {
		$html .= AspectRatio::empty_placeholder();
	}
	return $html;
}

function smartvideo_pagelayer_callback( &$el ) {
	// Pagelayer substitutes {{attr}} tokens into the template after inserting this HTML.
	$el['tmp']['smartvideo_html'] = str_replace( '{{', '{&#123;', smartvideo_pagelayer_render( $el['atts'] ) );
}

function smartvideo_pagelayer_editor_enqueue() {
	wp_enqueue_script( 'smartvideo-pagelayer-editor', plugins_url( 'editor.js', __FILE__ ), array( 'pagelayer-editor' ), SWARMIFY_PLUGIN_VERSION, true );
}

function smartvideo_pagelayer_preview_response() {
	check_ajax_referer( 'pagelayer_ajax', 'pagelayer_nonce' );
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( null, 403 );
		return;
	}
	$options = isset( $_POST['atts'] ) && is_array( $_POST['atts'] ) ? wp_unslash( $_POST['atts'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Whitelisted scalar settings are escaped by the shared renderer.
	if ( isset( $options['poster'] ) && is_scalar( $options['poster'] ) && ctype_digit( (string) $options['poster'] ) && ! current_user_can( 'read_post', (int) $options['poster'] ) ) {
		unset( $options['poster'] );
	}
	wp_send_json_success( smartvideo_pagelayer_render( $options, true ) );
}
