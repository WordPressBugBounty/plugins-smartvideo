<?php

/**
 * Fired when the plugin is uninstalled.
 *
 * @link       https://swarmify.com/
 * @since      1.0.0
 *
 * @package    Swarmify
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$sv_option_names = array(
	'swarmify_status',
	'swarmify_cdn_key',
	'swarmify_toggle_youtube',
	'swarmify_toggle_youtube_cc',
	'swarmify_toggle_layout',
	'swarmify_toggle_bgvideo',
	'swarmify_theme_button',
	'swarmify_toggle_uploadacceleration',
	'swarmify_theme_primarycolor',
	'swarmify_watermark',
	'swarmify_ads_vasturl',
	'swarmify_toggle_schema',
	'swarmify_default_autoplay',
	'swarmify_default_muted',
	'swarmify_default_loop',
	'swarmify_default_controls',
	'swarmify_default_playsinline',
	'swarmify_default_responsive',
	'swarmify_default_preload',
	'swarmify_toggle_conditional_loading',
	'swarmify_toggle_deferred_loading',
	'swarmify_toggle_beta_player',
	'swarmify_toggle_legacy_player',
	'swarmify_toggle_facade',
	'swarmify_theme_secondarycolor',
	'swarmify_theme_glasstint',
	'swarmify_theme_cornerradius',
	'swarmify_theme_button_radius',
	'swarmify_toggle_keyboard',
	'swarmify_keyboard_seekstep',
	'swarmify_toggle_kb_mute',
	'swarmify_toggle_kb_fullscreen',
	'swarmify_toggle_kb_numbers',
	'swarmify_toggle_kb_captions',
	'swarmify_watermark_opacity',
	'swarmify_watermark_position',
	'swarmify_toggle_ga',
	'swarmify_ga_interval',
	'swarmify_ga_measurement_id',
	'swarmify_toggle_lazyload',
	'swarmify_ads_vastskip',
	'smartvideo_version',
	'swarmify_plugin_version',
	'smartvideo_show_player_notice',
	'smartvideo_show_stable_notice',
	'swarmify_key_first_saved',
	'widget_smartvideo_widget',
);

$sv_delete_site_data = static function () use ( $sv_option_names ) {
	global $wpdb;

	foreach ( $sv_option_names as $option_name ) {
		delete_option( $option_name );
	}

	delete_transient( 'smartvideo_account_tier' );
	delete_transient( 'smartvideo_video_inventory' );
	delete_transient( 'smartvideo_new_key' );
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_smartvideo_activation_redirect_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_smartvideo_activation_redirect_' ) . '%'
		)
	);
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_sv_vimeo_thumb_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_sv_vimeo_thumb_' ) . '%'
		)
	);
	delete_post_meta_by_key( '_smartvideo_disabled' );
	delete_post_meta_by_key( '_smartvideo_product_video' );
	wp_clear_scheduled_hook( 'swarmify_cleanup_chunks' );
	wp_clear_scheduled_hook( 'smartvideo_fill_video_inventory' );
};

$sv_delete_chunks_dir = static function ( $candidate, $base_dir ) {
	if ( ! is_string( $candidate ) || ! is_string( $base_dir ) || '' === $candidate || '' === $base_dir ) {
		return;
	}
	if ( ! is_dir( $candidate ) || is_link( $candidate ) ) {
		return;
	}

	$real_base      = realpath( $base_dir );
	$real_candidate = realpath( $candidate );
	if ( false === $real_base || false === $real_candidate ) {
		return;
	}

	$base_prefix = rtrim( $real_base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
	if ( 0 !== strpos( $real_candidate, $base_prefix ) ) {
		return;
	}

	$entries = @scandir( $real_candidate ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- A hostile or unreadable path must be left untouched.
	if ( ! is_array( $entries ) ) {
		return;
	}

	foreach ( $entries as $entry ) {
		if ( '.' === $entry || '..' === $entry ) {
			continue;
		}

		$entry_path = $real_candidate . DIRECTORY_SEPARATOR . $entry;
		if ( is_link( $entry_path ) ) {
			continue;
		}
		if ( ! is_file( $entry_path ) ) {
			continue;
		}

		// guard-*.tmp: exactly the staging name UploadAccelerator::prepare_chunks_dir() gives a guard file.
		if ( 1 === preg_match( '/^[0-9a-f]{32}\.part(?:\.(?:lock|size))?(?:\.[0-9a-f]{32}\.migrating)?$/D', $entry )
			|| 1 === preg_match( '/^guard-[0-9a-f]{32}\.tmp$/D', $entry )
			|| 1 === preg_match( '/^lifecycle-[0-9a-f]{2}\.lock$/D', $entry ) ) {
			wp_delete_file( $entry_path );
		}
	}

	$left = @scandir( $real_candidate ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- A hostile or unreadable path must be left untouched.
	if ( ! is_array( $left ) || array() !== array_diff( $left, array( '.', '..', '.htaccess', 'index.php' ) ) ) {
		return;
	}

	foreach ( array( '.htaccess', 'index.php' ) as $guard ) {
		$guard_path = $real_candidate . DIRECTORY_SEPARATOR . $guard;
		if ( ! is_link( $guard_path ) && is_file( $guard_path ) ) {
			wp_delete_file( $guard_path );
		}
	}

	@rmdir( $real_candidate ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Non-empty or concurrently changed directories should remain untouched.
};

$sv_cleanup_uploads = static function () use ( $sv_delete_chunks_dir ) {
	$uploads = wp_get_upload_dir();
	if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ) {
		$sv_delete_chunks_dir( $uploads['basedir'] . '/.swarmify-chunks', $uploads['basedir'] );
	}
};

$sv_delete_site_options = static function () use ( $sv_option_names ) {
	foreach ( $sv_option_names as $option_name ) {
		delete_site_option( $option_name );
	}
	delete_site_transient( 'smartvideo_account_tier' );
};

if ( is_multisite() ) {
	$sv_delete_site_options();
	$sv_site_batch_size = wp_is_large_network() ? 100 : 1000;
	$sv_site_offset     = 0;

	do {
		$sv_site_ids   = get_sites(
			array(
				'fields' => 'ids',
				'number' => $sv_site_batch_size,
				'offset' => $sv_site_offset,
			)
		);
		$sv_site_count = count( $sv_site_ids );

		foreach ( $sv_site_ids as $sv_site_id ) {
			switch_to_blog( (int) $sv_site_id );
			try {
				$sv_delete_site_data();
				$sv_cleanup_uploads();
			} finally {
				restore_current_blog();
			}
		}

		$sv_site_offset += $sv_site_count;
	} while ( $sv_site_count === $sv_site_batch_size );
} else {
	$sv_delete_site_data();
	$sv_cleanup_uploads();
}

$sv_delete_chunks_dir( WP_CONTENT_DIR . '/.swarmify-chunks', WP_CONTENT_DIR );
delete_metadata( 'user', 0, 'smartvideo_player_notice_dismissed', '', true );
delete_metadata( 'user', 0, 'smartvideo_stable_notice_dismissed', '', true );
delete_metadata( 'user', 0, 'smartvideo_autoconvert_notice_dismissed', '', true );
delete_metadata( 'user', 0, 'smartvideo_review_notice_dismissed', '', true );
delete_metadata( 'user', 0, 'smartvideo_review_notice_snoozed_until', '', true );
delete_metadata( 'user', 0, 'smartvideo_setup_notice_dismissed', '', true );
delete_metadata( 'user', 0, 'smartvideo_novideo_notice_dismissed', '', true );
