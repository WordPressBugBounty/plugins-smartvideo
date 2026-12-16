<?php

namespace Swarmify\Smartvideo;

/**
 * Admin-side functionality: the settings page, classic-editor integration, and admin notices.
 */
class Admin {
	private const ADMIN_HANDLE = 'smartvideo-admin';

	/**
	 * WP script/style handle for the classic-editor bundle. Keep this exact
	 * string stable — it's a public handle other code may enqueue or dequeue by name.
	 */
	private const CLASSIC_EDITOR_HANDLE = 'SmartVideo-swarmify-admin';

	protected $plugin_name;
	protected $version;
	protected $settings;

	/**
	 * @since 1.0.0
	 */
	public function __construct( $plugin_name, $version, $settings ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
		$this->settings    = $settings;
	}

	/**
	 * Redirect to the SmartVideo settings page once, right after activation.
	 *
	 * @since 1.0.0
	 */
	public function activation_redirect() {
		if ( ! get_transient( 'smartvideo_activation_redirect_' . get_current_user_id() ) ) {
			return;
		}

		// Don't redirect on multisite bulk activation, WP-CLI, or AJAX/REST requests.
		if ( is_network_admin() || isset( $_GET['activate-multi'] ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || defined( 'REST_REQUEST' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check to skip a redirect, no state change.
			return;
		}

		delete_transient( 'smartvideo_activation_redirect_' . get_current_user_id() );

		wp_safe_redirect( admin_url( 'admin.php?page=SmartVideo.php' ) );
		exit;
	}

	/**
	 * Register and enqueue admin scripts and styles for the SmartVideo settings page.
	 *
	 * @param  string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function register_scripts( $hook ) {
		if ( 'toplevel_page_SmartVideo' !== $hook ) {
			return;
		}

		// Warm the tier transient here — frontend renders read it via
		// get_cached() and never HTTP, so without this admin-side refresh
		// the tier would stay unknown forever (gating permanently fail-open).
		$account_tier = ( new AccountTier( $this->settings ) )->get();

		$script_path       = '/build/index.js';
		$script_asset_path = dirname( SMARTVIDEO_PLUGIN_FILE ) . '/build/index.asset.php';
		$script_asset      = file_exists( $script_asset_path )
			? require $script_asset_path
			: array(
				'dependencies' => array(),
				'version'      => $this->version,
			);
		$script_url        = plugins_url( $script_path, SMARTVIDEO_PLUGIN_FILE );

		wp_register_script(
			self::ADMIN_HANDLE,
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		wp_register_style(
			self::ADMIN_HANDLE,
			plugins_url( '/build/index.css', SMARTVIDEO_PLUGIN_FILE ),
			array( 'wp-components' ),
			$this->version
		);
		wp_style_add_data( self::ADMIN_HANDLE, 'rtl', 'replace' );

		wp_enqueue_media(); // the settings page's media picker needs wp.media

		wp_enqueue_script( self::ADMIN_HANDLE );
		wp_set_script_translations( self::ADMIN_HANDLE, 'swarmify' );
		wp_enqueue_style( self::ADMIN_HANDLE );

		$current_user = wp_get_current_user();
		wp_localize_script(
			self::ADMIN_HANDLE,
			'smartvideoPlugin',
			array(
				'baseUrl'         => plugins_url( '', SMARTVIDEO_PLUGIN_FILE ),
				'siteUrl'         => home_url(),
				'assetUrl'        => plugins_url( '/assets', SMARTVIDEO_PLUGIN_FILE ),
				'settingsUrl'     => $this->settings->url(),
				'dashboardUrl'    => CloudClient::dashboard_url(),
				'accountUrl'      => CloudClient::dashboard_url( 'account' ),
				'libraryUrl'      => CloudClient::dashboard_url( 'library' ),
				'playerUrl'       => CloudClient::dashboard_url( 'player' ),
				'analyticsUrl'    => CloudClient::dashboard_url( 'analytics' ),
				'newPageUrl'      => admin_url( 'post-new.php?post_type=page' ),
				'initialSettings' => $this->settings->get_all(),
				'playerScriptSrc' => Swarmify::player_script_src(
					'on' === $this->settings->get( 'swarmify_toggle_beta_player' ),
					'on' === $this->settings->get( 'swarmify_toggle_legacy_player' )
				),
				'accountTier'     => $account_tier,
				'keyStatus'       => ( new AccountTier( $this->settings ) )->key_status(),
				'playerNotice'    => self::player_notice_pending(),
				'noticeNonce'     => wp_create_nonce( 'smartvideo_dismiss_notice' ),
				'reviewKeySaved'  => $this->review_key_saved_at(),
				'version'         => $this->version,
				'textDomain'      => 'swarmify',
				// Prefills the support beacon's contact fields on swarmify.com.
				'userName'        => $current_user->display_name,
				'userEmail'       => $current_user->user_email,
			)
		);
	}

	public static function player_notice_pending(): bool {
		return current_user_can( 'manage_options' ) && get_option( 'smartvideo_show_stable_notice' ) && 'on' !== get_option( 'swarmify_toggle_legacy_player' ) && ! get_user_meta( get_current_user_id(), 'smartvideo_stable_notice_dismissed', true );
	}

	/**
	 * When the CDN key was first saved, as a Unix timestamp; 0 if unknown, or if this user dismissed or snoozed the review request.
	 *
	 * @return int
	 */
	public function review_key_saved_at() {
		$saved_at = (int) get_option( 'swarmify_key_first_saved', 0 );
		if ( ! $saved_at || get_user_meta( get_current_user_id(), 'smartvideo_review_notice_dismissed', true ) || (int) get_user_meta( get_current_user_id(), 'smartvideo_review_notice_snoozed_until', true ) > time() ) {
			return 0;
		}
		return $saved_at;
	}

	/**
	 * Register the SmartVideo admin menu page.
	 *
	 * @since 1.0.0
	 */
	public function register_page() {

		// Copy of assets/icon.svg, modified for the admin menu.
		$menu_icon = <<<'EOSVG'
        <svg viewBox="0 0 47 47" fill-rule="evenodd" clip-rule="evenodd" stroke-linejoin="round" stroke-miterlimit="2" version="1.1" width="47" height="47" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
            <path fill="#000" d="M 23.050781,0 23.044922,0.00390625 23.039062,0 Z m 20.988281,11.519531 v 23.041016 l -21,11.519531 L 2.0390625,34.560547 V 11.519531 L 23.044922,0.00390625 Z m -28.519531,1.910157 v 19.390624 c 0,1.999998 1.319689,2.869687 2.929688,1.929688 L 35.5,24.820312 c 1.619998,-0.939999 1.619998,-2.460391 0,-3.40039 L 18.449219,11.5 c -0.4025,-0.2375 -0.786563,-0.362188 -1.136719,-0.382812 -1.050468,-0.06188 -1.792969,0.805001 -1.792969,2.3125 z" />
        </svg>
EOSVG;

		add_menu_page(
			__( 'SmartVideo', 'swarmify' ),
			__( 'SmartVideo', 'swarmify' ),
			'manage_options',
			$this->plugin_name . '.php',
			array( $this, 'admin_display' ),
			'data:image/svg+xml;base64,' . base64_encode( $menu_icon ),
		);
	}

	/**
	 * Render the SmartVideo admin page wrapper for the React app.
	 *
	 * @return void
	 */
	public function admin_display() {
		?>
		<div class="wrap">
			<div id="smartvideo-admin-root"></div>
		</div>
		<?php
	}

	/**
	 * Whether the current admin screen is the block editor.
	 *
	 * @return bool
	 */
	public static function is_block_editor_screen() {
		$screen = get_current_screen();
		return $screen && $screen->is_block_editor();
	}

	private static function is_classic_editor_screen( $page ) {
		return in_array( $page, array( 'post.php', 'post-new.php' ), true ) && ! self::is_block_editor_screen();
	}

	/**
	 * Whether this admin screen renders classic SmartVideo UI (the editor dialog
	 * or the SmartVideo widget form), which share swarmify-admin.css/.js.
	 *
	 * @param  string $hook Current admin page hook suffix.
	 * @return bool
	 */
	private static function needs_classic_admin_assets( $hook ) {
		// The widgets screen reports itself as a block editor since WP 5.8, yet it
		// still renders the legacy widget form, so it must not consult that flag.
		if ( in_array( $hook, array( 'widgets.php', 'customize.php' ), true ) ) {
			return true;
		}

		return self::is_classic_editor_screen( $hook );
	}

	/**
	 *
	 * @param  string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_classic_editor_styles( $hook ) {
		if ( ! self::needs_classic_admin_assets( $hook ) ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style( self::CLASSIC_EDITOR_HANDLE, plugin_dir_url( __FILE__ ) . 'css/swarmify-admin.css', array(), $this->version, 'all' );
	}

	/**
	 * Enqueue classic editor scripts and localize SmartVideo defaults.
	 *
	 * @param  string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_classic_editor_scripts( $hook ) {
		if ( ! self::needs_classic_admin_assets( $hook ) ) {
			return;
		}

		$script_asset_path = dirname( SMARTVIDEO_PLUGIN_FILE ) . '/build/swarmify-admin.asset.php';
		$script_asset      = file_exists( $script_asset_path )
			? require $script_asset_path
			: array(
				'dependencies' => array(),
				'version'      => $this->version,
			);

		wp_enqueue_script( self::CLASSIC_EDITOR_HANDLE, plugins_url( '/build/swarmify-admin.js', SMARTVIDEO_PLUGIN_FILE ), array_merge( array( 'jquery', 'wp-color-picker', 'wp-i18n' ), $script_asset['dependencies'] ), $script_asset['version'], false );
		wp_set_script_translations( self::CLASSIC_EDITOR_HANDLE, 'swarmify' );

		wp_localize_script(
			self::CLASSIC_EDITOR_HANDLE,
			'smartvideoDefaults',
			$this->settings->playback_defaults()
		);
	}

	/**
	 * Show Settings link on the plugin screen.
	 *
	 * @param mixed $links Plugin Action links.
	 *
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$action_links = array(
			'settings' => '<a href="' . esc_url( admin_url( 'admin.php?page=SmartVideo.php' ) ) . '" aria-label="' . esc_attr__( 'View SmartVideo settings', 'swarmify' ) . '">' . esc_html__( 'Settings', 'swarmify' ) . '</a>',
		);

		return array_merge( $action_links, $links );
	}




	public function admin_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// The settings page shows this state itself and updates it live.
		$screen    = get_current_screen();
		$screen_id = $screen ? $screen->id : '';
		if ( 'toplevel_page_SmartVideo' === $screen_id ) {
			return;
		}

		$cdn_key      = $this->settings->get( 'swarmify_cdn_key' );
		$settings_url = admin_url( 'admin.php?page=SmartVideo.php' );

		if ( ! $this->settings->is_active() ) {
			if ( ! in_array( $screen_id, array( 'dashboard', 'plugins' ), true ) ) {
				return;
			}
			if ( '' === $cdn_key ) {
				if ( get_user_meta( get_current_user_id(), 'smartvideo_setup_notice_dismissed', true ) ) {
					return;
				}

				printf(
					'<div class="notice notice-warning is-dismissible" data-smartvideo-notice="setup" data-nonce="%s"><p>%s</p></div>',
					esc_attr( wp_create_nonce( 'smartvideo_dismiss_notice' ) ),
					sprintf(
						/* translators: 1: opening <a> tag, 2: closing </a> */
						esc_html__( 'Connect your Swarmify account to start playing videos with SmartVideo. %1$sConnect account%2$s', 'swarmify' ),
						'<a href="' . esc_url( $settings_url ) . '">',
						'</a>'
					)
				);
				self::print_notice_dismiss_script();
				return;
			}

			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				sprintf(
					/* translators: 1: opening <a> tag, 2: closing </a> */
					esc_html__( 'SmartVideo is turned off, so videos added with SmartVideo are hidden from visitors. %1$sTurn it on%2$s', 'swarmify' ),
					'<a href="' . esc_url( $settings_url ) . '">',
					'</a>'
				)
			);
			return;
		}

		$this->maybe_print_novideo_notice( $screen_id );

		if ( 'on' === $this->settings->get( 'swarmify_toggle_youtube' ) || get_user_meta( get_current_user_id(), 'smartvideo_autoconvert_notice_dismissed', true ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info is-dismissible" data-smartvideo-notice="autoconvert" data-nonce="%s"><p>%s</p></div>',
			esc_attr( wp_create_nonce( 'smartvideo_dismiss_notice' ) ),
			sprintf(
				/* translators: 1: opening <strong>, 2: closing </strong>, 3: opening <a> tag, 4: closing </a> */
				esc_html__( '%1$sSmartVideo%2$s can automatically replace YouTube and Vimeo embeds with a faster, ad-free player. %3$sTurn it on%4$s', 'swarmify' ),
				'<strong>',
				'</strong>',
				'<a href="' . esc_url( $settings_url . '#sv-group-conversions' ) . '">',
				'</a>'
			)
		);
		self::print_notice_dismiss_script();
	}

	private function maybe_print_novideo_notice( $screen_id ) {
		if ( ! in_array( $screen_id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}

		$saved_at = (int) get_option( 'swarmify_key_first_saved', 0 );
		if ( ! $saved_at || time() - $saved_at < 3 * DAY_IN_SECONDS || get_user_meta( get_current_user_id(), 'smartvideo_novideo_notice_dismissed', true ) ) {
			return;
		}

		// Only the Dashboard schedules an inventory scan; the Plugins screen reads the cache.
		if ( 'empty' !== VideoInventory::state( $this->settings, 'dashboard' === $screen_id ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible" data-smartvideo-notice="novideo" data-nonce="%s"><p>%s</p></div>',
			esc_attr( wp_create_nonce( 'smartvideo_dismiss_notice' ) ),
			sprintf(
				/* translators: 1: opening <a> tag, 2: closing </a> */
				esc_html__( 'SmartVideo is connected, but no page on your site has a video yet. %1$sAdd your first video%2$s', 'swarmify' ),
				'<a href="' . esc_url( admin_url( 'post-new.php?post_type=page' ) ) . '">',
				'</a>'
			)
		);
		self::print_notice_dismiss_script();
	}

	/**
	 * Print the script that persists a SmartVideo notice's dismissal, once per page.
	 *
	 * Pairs with Swarmify::dismiss_notice(); the notice carries data-smartvideo-notice and data-nonce.
	 *
	 * @return void
	 */
	public static function print_notice_dismiss_script() {
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;
		?>
		<script>
		document.addEventListener( 'click', function ( e ) {
			var notice = e.target.closest && e.target.closest( '[data-smartvideo-notice]' );
			if ( ! notice || ! e.target.closest( '.notice-dismiss' ) ) {
				return;
			}
			var body = new URLSearchParams();
			body.append( 'action', 'smartvideo_dismiss_notice' );
			body.append( 'notice', notice.getAttribute( 'data-smartvideo-notice' ) );
			body.append( '_ajax_nonce', notice.getAttribute( 'data-nonce' ) );
			fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } ).catch( function () {} );
		} );
		</script>
		<?php
	}

	/**
	 * Output the "Add SmartVideo" button for the classic editor media bar.
	 *
	 * @return void
	 */
	public function add_video_button() {
		global $pagenow;
		if ( ! self::is_classic_editor_screen( $pagenow ) ) {
			return;
		}
		echo '<a href="" class="button swarmify_add_button" onclick="event.preventDefault();document.getElementById(\'swarmify-dialog\').showModal();"><img src="' . esc_url( plugin_dir_url( __FILE__ ) ) . 'images/smartvideo_icon.png" alt="">' . esc_html__( 'Add SmartVideo', 'swarmify' ) . '</a>';
	}

	/**
	 * Output the "Add SmartVideo" lightbox markup in the admin footer on post edit screens.
	 *
	 * @return void
	 */
	public function add_video_lightbox_html() {
		global $pagenow;
		if ( ! self::is_classic_editor_screen( $pagenow ) ) {
			return;
		}
		require __DIR__ . '/partials/add-video-lightbox-display.php';
	}
}
