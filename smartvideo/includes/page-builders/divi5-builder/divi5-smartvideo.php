<?php
/**
 * Divi 5 SmartVideo Module Extension.
 *
 * Registers the SmartVideo module for Divi 5's Visual Builder.
 *
 * @package Swarmify\Divi5
 * @since 2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

if ( ! defined( 'SMARTVIDEO_DIVI5_PATH' ) ) {
	define( 'SMARTVIDEO_DIVI5_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'SMARTVIDEO_DIVI5_JSON_PATH' ) ) {
	define( 'SMARTVIDEO_DIVI5_JSON_PATH', SMARTVIDEO_DIVI5_PATH . 'modules-json/' );
}

/**
 * Requires Autoloader.
 */
require SMARTVIDEO_DIVI5_PATH . 'vendor/autoload.php';
require SMARTVIDEO_DIVI5_PATH . 'modules/Modules.php';

/**
 * Enqueue Visual Builder scripts and styles.
 *
 * @since 2.3.0
 */
function smartvideo_divi5_enqueue_vb_scripts() {
	if ( et_builder_d5_enabled() && et_core_is_fb_enabled() ) {
		$plugin_dir_url = plugin_dir_url( __FILE__ );

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			[
				'name'    => 'smartvideo-divi5-builder-bundle-script',
				'version' => SWARMIFY_PLUGIN_VERSION,
				'script'  => [
					'src'                => "{$plugin_dir_url}scripts/bundle.js",
					'deps'               => [
						'divi-module-library',
						'divi-dynamic-data',
						'divi-vendor-wp-hooks',
						'divi-vendor-wp-i18n',
					],
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				],
			]
		);

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			[
				'name'    => 'smartvideo-divi5-builder-vb-bundle-style',
				'version' => SWARMIFY_PLUGIN_VERSION,
				'style'   => [
					'src'                => "{$plugin_dir_url}styles/vb-bundle.css",
					'deps'               => [],
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				],
			]
		);
	}
}
add_action( 'divi_visual_builder_assets_before_enqueue_scripts', 'smartvideo_divi5_enqueue_vb_scripts' );

/**
 * Runs after PackageBuildManager's enqueue loop — the handle does not exist in
 * WP_Scripts until then.
 *
 * @since 2.5.0
 */
function smartvideo_divi5_set_vb_script_translations() {
	wp_set_script_translations( 'smartvideo-divi5-builder-bundle-script', 'swarmify' );
}
add_action( 'divi_visual_builder_assets_after_enqueue_scripts', 'smartvideo_divi5_set_vb_script_translations' );

/**
 * Register frontend assets.
 *
 * @since 2.3.0
 */
function smartvideo_divi5_register_frontend_assets() {
	$plugin_dir_url = plugin_dir_url( __FILE__ );
	wp_register_style(
		'smartvideo-divi5-builder-bundle-style',
		"{$plugin_dir_url}styles/bundle.css",
		array(),
		SWARMIFY_PLUGIN_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'smartvideo_divi5_register_frontend_assets' );

/**
 * Translated copy for English strings shown from module.json.
 *
 * @since 2.5.0
 *
 * @return array<string, string> English string => translation.
 */
function smartvideo_divi5_metadata_strings() {
	return array(
		'SmartVideo Modules'                         => __( 'SmartVideo Modules', 'swarmify' ),
		'Video source'                               => __( 'Video source', 'swarmify' ),
		'Poster image'                               => __( 'Poster image', 'swarmify' ),
		'Dimensions'                                 => __( 'Dimensions', 'swarmify' ),
		'Playback options'                           => __( 'Playback options', 'swarmify' ),
		'Call to action'                             => __( 'Call to action', 'swarmify' ),
		'Video URL'                                  => __( 'Video URL', 'swarmify' ),
		'Paste a YouTube, Vimeo, Swarmify, or direct video URL. To use a file from your Media Library, clear this field.' => __( 'Paste a YouTube, Vimeo, Swarmify, or direct video URL. To use a file from your Media Library, clear this field.', 'swarmify' ),
		'Video title'                                => __( 'Video title', 'swarmify' ),
		"Used in this video's search-engine markup. Leave blank to use the page title." => __( "Used in this video's search-engine markup. Leave blank to use the page title.", 'swarmify' ),
		'https://www.youtube.com/watch?v=... or any video URL' => __( 'https://www.youtube.com/watch?v=... or any video URL', 'swarmify' ),
		'Choose from Media Library'                  => __( 'Choose from Media Library', 'swarmify' ),
		'Upload a video from your media library.'    => __( 'Upload a video from your media library.', 'swarmify' ),
		'Choose a video'                             => __( 'Choose a video', 'swarmify' ),
		'Upload a video'                             => __( 'Upload a video', 'swarmify' ),
		'Poster source'                              => __( 'Poster source', 'swarmify' ),
		'Choose where the poster image comes from, or use the automatic default.' => __( 'Choose where the poster image comes from, or use the automatic default.', 'swarmify' ),
		'Automatic'                                  => __( 'Automatic', 'swarmify' ),
		'Media library'                              => __( 'Media library', 'swarmify' ),
		'Other'                                      => __( 'Other', 'swarmify' ),
		"Upload a poster image from your media library. Used when poster source is 'Media library'." => __( "Upload a poster image from your media library. Used when poster source is 'Media library'.", 'swarmify' ),
		'Poster URL'                                 => __( 'Poster URL', 'swarmify' ),
		"Direct URL to a poster image. Used when poster source is 'Other'." => __( "Direct URL to a poster image. Used when poster source is 'Other'.", 'swarmify' ),
		'Aspect Ratio'                               => __( 'Aspect Ratio', 'swarmify' ),
		'Select a standard aspect ratio or choose Custom to set exact dimensions.' => __( 'Select a standard aspect ratio or choose Custom to set exact dimensions.', 'swarmify' ),
		'16:9 (Standard)'                            => __( '16:9 (Standard)', 'swarmify' ),
		'4:3 (Classic)'                              => __( '4:3 (Classic)', 'swarmify' ),
		'21:9 (Ultrawide)'                           => __( '21:9 (Ultrawide)', 'swarmify' ),
		'9:16 (Vertical)'                            => __( '9:16 (Vertical)', 'swarmify' ),
		'1:1 (Square)'                               => __( '1:1 (Square)', 'swarmify' ),
		'Custom'                                     => __( 'Custom', 'swarmify' ),
		'Width'                                      => __( 'Width', 'swarmify' ),
		'Video width in pixels.'                     => __( 'Video width in pixels.', 'swarmify' ),
		'Height'                                     => __( 'Height', 'swarmify' ),
		'Video height in pixels.'                    => __( 'Video height in pixels.', 'swarmify' ),
		'Autoplay'                                   => __( 'Autoplay', 'swarmify' ),
		"Automatically start playing when the video is visible. Most browsers require 'Muted' to be enabled." => __( "Automatically start playing when the video is visible. Most browsers require 'Muted' to be enabled.", 'swarmify' ),
		'Muted'                                      => __( 'Muted', 'swarmify' ),
		'Start playback with audio muted.'           => __( 'Start playback with audio muted.', 'swarmify' ),
		'Loop'                                       => __( 'Loop', 'swarmify' ),
		'Restart the video automatically when it reaches the end.' => __( 'Restart the video automatically when it reaches the end.', 'swarmify' ),
		'Controls'                                   => __( 'Controls', 'swarmify' ),
		'Show player controls (play, pause, volume, etc.).' => __( 'Show player controls (play, pause, volume, etc.).', 'swarmify' ),
		'Play inline'                                => __( 'Play inline', 'swarmify' ),
		'Keep the video inline on iOS instead of opening in fullscreen.' => __( 'Keep the video inline on iOS instead of opening in fullscreen.', 'swarmify' ),
		'Responsive'                                 => __( 'Responsive', 'swarmify' ),
		'Make the video responsive to fill its container width while maintaining aspect ratio.' => __( 'Make the video responsive to fill its container width while maintaining aspect ratio.', 'swarmify' ),
		'Enable call to action'                      => __( 'Enable call to action', 'swarmify' ),
		'Show a text or link overlay on this video.' => __( 'Show a text or link overlay on this video.', 'swarmify' ),
		'Text'                                       => __( 'Text', 'swarmify' ),
		'Plain text only, 200 characters max.'       => __( 'Plain text only, 200 characters max.', 'swarmify' ),
		'Link URL (optional)'                        => __( 'Link URL (optional)', 'swarmify' ),
		'Opens in a new tab. Leave blank for text-only. Very long URLs are shortened when the video renders.' => __( 'Opens in a new tab. Leave blank for text-only. Very long URLs are shortened when the video renders.', 'swarmify' ),
		'Text color'                                 => __( 'Text color', 'swarmify' ),
		'Position'                                   => __( 'Position', 'swarmify' ),
		'Top'                                        => __( 'Top', 'swarmify' ),
		'Top left'                                   => __( 'Top left', 'swarmify' ),
		'Top right'                                  => __( 'Top right', 'swarmify' ),
		'Bottom'                                     => __( 'Bottom', 'swarmify' ),
		'Bottom left'                                => __( 'Bottom left', 'swarmify' ),
		'Bottom right'                               => __( 'Bottom right', 'swarmify' ),
		'Show from'                                  => __( 'Show from', 'swarmify' ),
		'On play'                                    => __( 'On play', 'swarmify' ),
		'3 seconds'                                  => __( '3 seconds', 'swarmify' ),
		'5 seconds'                                  => __( '5 seconds', 'swarmify' ),
		'10 seconds'                                 => __( '10 seconds', 'swarmify' ),
		'Hide after'                                 => __( 'Hide after', 'swarmify' ),
		'Ignored when it is at or before the show-from time.' => __( 'Ignored when it is at or before the show-from time.', 'swarmify' ),
		'Until end'                                  => __( 'Until end', 'swarmify' ),
		'15 seconds'                                 => __( '15 seconds', 'swarmify' ),
		'20 seconds'                                 => __( '20 seconds', 'swarmify' ),
		'Background'                                 => __( 'Background', 'swarmify' ),
		'Show a solid background behind the text.'   => __( 'Show a solid background behind the text.', 'swarmify' ),
		'Background color'                           => __( 'Background color', 'swarmify' ),
		'Background opacity'                         => __( 'Background opacity', 'swarmify' ),
	);
}

/**
 * Swap each English string in the decoded module.json tree for its translation, in place.
 *
 * @since 2.5.0
 *
 * @param object                $node    Decoded JSON object.
 * @param array<string, string> $strings English string => translation.
 * @return void
 */
function smartvideo_divi5_translate_metadata( $node, $strings ) {
	foreach ( $node as $key => $value ) {
		if ( is_object( $value ) ) {
			smartvideo_divi5_translate_metadata( $value, $strings );
		} elseif ( is_string( $value ) && in_array( $key, array( 'titles', 'label', 'description', 'groupLabel', 'placeholder', 'chooseText', 'uploadButtonText' ), true ) && isset( $strings[ $value ] ) ) {
			$node->$key = $strings[ $value ];
		}
	}
}

/**
 * @since 2.3.0
 *
 * @return void
 */
function smartvideo_divi5_pass_status_to_builder() {
	if ( ! et_core_is_fb_enabled() ) {
		return;
	}
	$gate = \Swarmify\Smartvideo\CtaGate::resolve( true );
	printf(
		'<script>window.smartvideoBlockData = Object.assign(window.smartvideoBlockData || {}, %s);</script>',
		wp_json_encode(
			array(
				'disabledNoticeHtml' => \Swarmify\Smartvideo\EditorNotice::render( \Swarmify\Smartvideo\Settings::create(), current_user_can( 'manage_options' ) ),
				'ctaGate'            => $gate,
				'ctaGateHtml'        => \Swarmify\Smartvideo\CtaGate::html( $gate ),
			),
			JSON_HEX_TAG
		)
	);
	$json_dir   = SMARTVIDEO_DIVI5_JSON_PATH . 'smartvideo/';
	$json_files = array(
		'smartvideoDivi5Metadata'          => 'module.json',
		'smartvideoDivi5Placeholder'       => 'placeholder-content.json',
		'smartvideoDivi5ConversionOutline' => 'conversion-outline.json',
	);
	foreach ( $json_files as $global => $file ) {
		$path = $json_dir . $file;
		if ( file_exists( $path ) ) {
			$raw     = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$decoded = json_decode( $raw );
			if ( null !== $decoded ) {
				if ( 'smartvideoDivi5Metadata' === $global ) {
					smartvideo_divi5_translate_metadata( $decoded, smartvideo_divi5_metadata_strings() );
				} elseif ( 'smartvideoDivi5Placeholder' === $global ) {
					// Seeds only modules added from now on; saved modules keep module.json's fixed defaults.
					foreach ( \Swarmify\Smartvideo\Settings::create()->playback_defaults() as $attr => $enabled ) {
						$value          = $enabled ? 'on' : 'off';
						$decoded->$attr = array( 'innerContent' => array( 'desktop' => array( 'value' => $value ) ) );
					}
				}
				printf(
					'<script>window.%s=%s;</script>',
					esc_js( $global ),
					wp_json_encode( $decoded, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
				);
			}
		}
	}
}
add_action( 'wp_head', 'smartvideo_divi5_pass_status_to_builder', 1 );
