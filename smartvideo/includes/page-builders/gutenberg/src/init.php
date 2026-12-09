<?php
/**
 * SmartVideo Gutenberg Block
 *
 * Registers the SmartVideo block for the Gutenberg editor.
 * Built with @wordpress/scripts (output in /build/).
 *
 * @since 1.0.0
 * @package SmartVideo
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the SmartVideo Gutenberg block.
 */
function smartvideo_register_gutenberg_block() {
	$script_asset_path = dirname( SMARTVIDEO_PLUGIN_FILE ) . '/build/gutenberg-block.asset.php';
	$script_asset      = file_exists( $script_asset_path )
		? require $script_asset_path
		: array(
			'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			'version'      => SWARMIFY_PLUGIN_VERSION,
		);

	// Register block editor script.
	wp_register_script(
		'smartvideo-gutenberg-block',
		plugins_url( '/build/gutenberg-block.js', SMARTVIDEO_PLUGIN_FILE ),
		$script_asset['dependencies'],
		$script_asset['version'],
		true
	);

	wp_register_style(
		'smartvideo-gutenberg-block-style',
		plugins_url( '/build/style-gutenberg-block.css', SMARTVIDEO_PLUGIN_FILE ),
		array(),
		SWARMIFY_PLUGIN_VERSION
	);
	wp_style_add_data( 'smartvideo-gutenberg-block-style', 'rtl', 'replace' );
	wp_register_style(
		'smartvideo-gutenberg-block-editor-style',
		plugins_url( '/build/gutenberg-block.css', SMARTVIDEO_PLUGIN_FILE ),
		array(),
		SWARMIFY_PLUGIN_VERSION
	);
	wp_style_add_data( 'smartvideo-gutenberg-block-editor-style', 'rtl', 'replace' );

	// Pass plugin status and global defaults to the block editor.
	$block_status            = \Swarmify\Smartvideo\Settings::create();
	$defaults                = $block_status->playback_defaults();
	$defaults['playsInline'] = $defaults['playsinline'];
	unset( $defaults['playsinline'] );
	wp_localize_script(
		'smartvideo-gutenberg-block',
		'smartvideoBlockData',
		array(
			'hasCdnKey'     => '' !== $block_status->get( 'swarmify_cdn_key' ),
			'isOn'          => 'on' === $block_status->get( 'swarmify_status' ),
			'schemaEnabled' => 'on' === $block_status->get( 'swarmify_toggle_schema' ),
			'defaults'      => $defaults,
		)
	);

	// Localized, not fetched from REST — the settings endpoint requires
	// manage_options, which Author-role block editors don't have.
	add_action(
		'enqueue_block_editor_assets',
		function () {
			$editor_settings = \Swarmify\Smartvideo\Settings::create();
			wp_localize_script(
				'smartvideo-gutenberg-block',
				'smartvideoEditorData',
				array(
					'accountTier'      => ( new \Swarmify\Smartvideo\AccountTier( $editor_settings ) )->get(),
					'version'          => SWARMIFY_PLUGIN_VERSION,
					'legacyPlayer'     => 'on' === $editor_settings->get( 'swarmify_toggle_legacy_player' ),
					'cdnKey'           => $editor_settings->get( 'swarmify_cdn_key' ),
					'settingsPageUrl'  => admin_url( 'admin.php?page=SmartVideo.php' ),
					'canManageOptions' => current_user_can( 'manage_options' ),
				)
			);
		}
	);

	// Enable JS translation loading for the block editor script.
	wp_set_script_translations( 'smartvideo-gutenberg-block', 'swarmify' );

	register_block_type(
		'smartvideo/block-smartvideo-guten',
		array(
			'style'         => 'smartvideo-gutenberg-block-style',
			'editor_style'  => 'smartvideo-gutenberg-block-editor-style',
			'editor_script' => 'smartvideo-gutenberg-block',
		)
	);

	// Register the per-page disable sidebar panel.
	$sidebar_asset_path = dirname( SMARTVIDEO_PLUGIN_FILE ) . '/build/gutenberg-sidebar.asset.php';
	$sidebar_asset      = file_exists( $sidebar_asset_path )
		? require $sidebar_asset_path
		: array(
			'dependencies' => array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n' ),
			'version'      => SWARMIFY_PLUGIN_VERSION,
		);

	wp_register_script(
		'smartvideo-gutenberg-sidebar',
		plugins_url( '/build/gutenberg-sidebar.js', SMARTVIDEO_PLUGIN_FILE ),
		$sidebar_asset['dependencies'],
		$sidebar_asset['version'],
		true
	);

	// Enable JS translation loading for the sidebar script.
	wp_set_script_translations( 'smartvideo-gutenberg-sidebar', 'swarmify' );

	// wp-editor must not load beside the widgets editors (core _doing_it_wrong + duplicate core/interface store).
	add_action( 'enqueue_block_editor_assets', function () {
		if ( wp_script_is( 'wp-edit-widgets' ) || wp_script_is( 'wp-customize-widgets' ) ) {
			return;
		}
		wp_enqueue_script( 'smartvideo-gutenberg-sidebar' );
	} );
}

add_action( 'init', 'smartvideo_register_gutenberg_block' );

/**
 * Register SmartVideo block patterns.
 */
function smartvideo_register_block_patterns() {
	register_block_pattern_category(
		'smartvideo',
		array( 'label' => __( 'SmartVideo', 'swarmify' ) )
	);

	// Pattern 1: Hero Video — full-width, autoplay, muted, loop, controls enabled.
	register_block_pattern(
		'smartvideo/hero-video',
		array(
			'title'       => __( 'Hero Video', 'swarmify' ),
			'description' => __( 'Full-width background-style video with autoplay, muted, and loop.', 'swarmify' ),
			'categories'  => array( 'smartvideo' ),
			'content'     => '<!-- wp:smartvideo/block-smartvideo-guten {"autoplay":true,"muted":true,"loop":true,"controls":true,"aspectRatio":"custom","responsive":true,"align":"full"} -->
<div class="wp-block-smartvideo-block-smartvideo-guten alignfull"><smartvideo src="https://swarmify.com/wp-content/uploads/SmartVideoIntroMain.mp4" width="1280" height="720" class="swarm-fluid" autoplay muted loop controls></smartvideo></div>
<!-- /wp:smartvideo/block-smartvideo-guten -->',
		)
	);

	// Pattern 2: Video with Description — two columns.
	register_block_pattern(
		'smartvideo/video-with-description',
		array(
			'title'       => __( 'Video with Description', 'swarmify' ),
			'description' => __( 'Two-column layout with video on the left and text on the right.', 'swarmify' ),
			'categories'  => array( 'smartvideo' ),
			'content'     => '<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"width":"60%"} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:smartvideo/block-smartvideo-guten {"controls":true,"aspectRatio":"custom","responsive":true} -->
<div class="wp-block-smartvideo-block-smartvideo-guten"><smartvideo src="https://swarmify.com/wp-content/uploads/SmartVideoIntroMain.mp4" width="1280" height="720" class="swarm-fluid" controls></smartvideo></div>
<!-- /wp:smartvideo/block-smartvideo-guten --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"40%"} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'Video Title', 'swarmify' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Add a description of your video here. Explain what viewers will learn or see.', 'swarmify' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->',
		)
	);

	// Pattern 3: Video Showcase — heading + video + description.
	register_block_pattern(
		'smartvideo/video-showcase',
		array(
			'title'       => __( 'Video Showcase', 'swarmify' ),
			'description' => __( 'Centered video with a heading above and description below.', 'swarmify' ),
			'categories'  => array( 'smartvideo' ),
			'content'     => '<!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">' . esc_html__( 'Watch Our Video', 'swarmify' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:smartvideo/block-smartvideo-guten {"controls":true,"aspectRatio":"custom","responsive":true,"align":"wide"} -->
<div class="wp-block-smartvideo-block-smartvideo-guten alignwide"><smartvideo src="https://swarmify.com/wp-content/uploads/SmartVideoIntroMain.mp4" width="1280" height="720" class="swarm-fluid" controls></smartvideo></div>
<!-- /wp:smartvideo/block-smartvideo-guten -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">' . esc_html__( 'A brief description of the video content goes here.', 'swarmify' ) . '</p>
<!-- /wp:paragraph -->',
		)
	);
}

add_action( 'init', 'smartvideo_register_block_patterns' );
