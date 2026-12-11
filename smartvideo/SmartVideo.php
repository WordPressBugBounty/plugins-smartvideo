<?php
/**
 * Plugin Name: SmartVideo
 * Description: Ad-free video hosting and playback. Replace YouTube and Vimeo embeds with SmartVideo, or upload your own videos.
 * Version: 2.5.1
 * Requires at least: 6.6
 * Requires PHP: 7.3
 * Author: Swarmify
 * Author URI: https://swarmify.com/?utm_source=wp-plugin&utm_medium=plugin-list&utm_campaign=signup
 * Developer: James Christensen
 * Developer URI: https://profiles.wordpress.org/chris10sen/
 * Text Domain: swarmify
 * Domain Path: /languages
 *
 * License: AGPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/agpl-3.0.html
 *
 * @package SmartVideo
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'SMARTVIDEO_PLUGIN_FILE' ) ) {
	define( 'SMARTVIDEO_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'SWARMIFY_PLUGIN_VERSION' ) ) {
	define( 'SWARMIFY_PLUGIN_VERSION', '2.5.1' );
}

require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';

use Swarmify\Smartvideo;


// phpcs:disable WordPress.Files.FileName


if ( ! function_exists( 'smartvideo_for_each_site' ) ) {
	function smartvideo_for_each_site( $callback ) {
		$batch_size = wp_is_large_network() ? 100 : 1000;
		$offset     = 0;
		do {
			$site_ids = get_sites(
				array(
					'fields'     => 'ids',
					'network_id' => get_current_network_id(),
					'number'     => $batch_size,
					'offset'     => $offset,
				)
			);
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				try {
					$callback();
				} finally {
					restore_current_blog();
				}
			}
			$site_count = count( $site_ids );
			$offset    += $site_count;
		} while ( $site_count === $batch_size );
	}
}

if ( ! function_exists( 'activate_smartvideo' ) ) {
	function activate_smartvideo( $network_wide = false ) {
		if ( $network_wide && is_multisite() ) {
			smartvideo_for_each_site(
				static function () {
					Smartvideo\Activator::activate( true, false );
				}
			);
			return;
		}
		Smartvideo\Activator::activate();
	}
}

register_activation_hook( __FILE__, 'activate_smartvideo' );

if ( ! function_exists( 'smartvideo_activate_new_site' ) ) {
	function smartvideo_activate_new_site( $site ) {
		$active_plugins = get_network_option( (int) $site->network_id, 'active_sitewide_plugins', array() );
		if ( ! isset( $active_plugins[ plugin_basename( __FILE__ ) ] ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		try {
			Smartvideo\Activator::activate( false, false );
		} finally {
			restore_current_blog();
		}
	}
}

add_action( 'wp_initialize_site', 'smartvideo_activate_new_site', 11 );

if ( ! function_exists( 'deactivate_smartvideo' ) ) {
	function deactivate_smartvideo( $network_wide = false ) {
		delete_transient( 'smartvideo_activation_redirect_' . get_current_user_id() );
		$clear_cron = static function () {
			wp_clear_scheduled_hook( 'swarmify_cleanup_chunks' );
			wp_clear_scheduled_hook( 'smartvideo_fill_video_inventory' );
		};
		if ( ! $network_wide || ! is_multisite() ) {
			$clear_cron();
			return;
		}
		smartvideo_for_each_site( $clear_cron );
	}
}

register_deactivation_hook( __FILE__, 'deactivate_smartvideo' );


if ( ! class_exists( 'SmartVideo_Bootstrap' ) ) {
	class SmartVideo_Bootstrap {
		/**
		 * @var \SmartVideo_Bootstrap single instance of this class.
		 */
		private static $instance;

		public function __construct() {
			new Smartvideo\Swarmify( 'SmartVideo' );
		}

		public function __clone() {
			_doing_it_wrong( __FUNCTION__, esc_html__( 'Cloning is forbidden.', 'swarmify' ), esc_html( SWARMIFY_PLUGIN_VERSION ) );
		}

		public function __wakeup() {
			_doing_it_wrong( __FUNCTION__, esc_html__( 'Unserializing instances of this class is forbidden.', 'swarmify' ), esc_html( SWARMIFY_PLUGIN_VERSION ) );
		}

		/**
		 * @return \SmartVideo_Bootstrap
		 */
		public static function instance() {

			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}
	}
}


if ( ! function_exists( 'smartvideo_load_elementor' ) ) {
	function smartvideo_load_elementor() {
		if ( did_action( 'elementor/loaded' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/elementor/class-elementor-swarmify.php';
		}
	}
	add_action( 'init', 'smartvideo_load_elementor' );
}

if ( ! function_exists( 'smartvideo_load_gutenberg' ) ) {
	function smartvideo_load_gutenberg() {
		if ( function_exists( 'register_block_type' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/gutenberg/src/init.php';
		}
	}
	add_action( 'init', 'smartvideo_load_gutenberg', 5 );
}

if ( ! function_exists( 'smartvideo_load_beaver_builder' ) ) {
	function smartvideo_load_beaver_builder() {
		if ( class_exists( 'FLBuilder' ) ) {
			require plugin_dir_path( __FILE__ ) . 'includes/page-builders/beaverbuilder/class-beaverbuilder-smartvideo.php';
		}
	}
	add_action( 'init', 'smartvideo_load_beaver_builder' );
}

if ( ! function_exists( 'smartvideo_load_siteorigin' ) ) {
	function smartvideo_load_siteorigin() {
		if ( class_exists( 'SiteOrigin_Widget' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/siteorigin/class-siteorigin-smartvideo.php';
		}
	}
	add_action( 'after_setup_theme', 'smartvideo_load_siteorigin', 10 );
}

if ( ! function_exists( 'smartvideo_load_woocommerce' ) ) {
	function smartvideo_load_woocommerce() {
		if ( class_exists( 'WooCommerce' ) ) {
			new Smartvideo\WooProductVideo();
		}
	}
	add_action( 'init', 'smartvideo_load_woocommerce' );
}

// Divi 5 modules must be registered from the dependency-tree action —
// divi_extensions_init fires too late for D5's module registry.
if ( ! function_exists( 'smartvideo_load_divi5_builder' ) ) {
	/**
	 * @param object $dependency_tree The dependency tree.
	 */
	function smartvideo_load_divi5_builder( $dependency_tree ) {
		if ( ! function_exists( 'et_builder_d5_enabled' ) || ! et_builder_d5_enabled() ) {
			return;
		}
		require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/divi5-builder/divi5-smartvideo.php';
		$dependency_tree->add_dependency(
			new \Swarmify\Divi5\Modules\SmartVideo\SmartVideo()
		);
	}
	add_action( 'divi_module_library_modules_dependency_tree', 'smartvideo_load_divi5_builder', 10 );

	// Load again on divi_extensions_init so the Visual Builder's script/style enqueues get registered.
	add_action(
		'divi_extensions_init',
		function () {
			if ( function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled() ) {
				if ( ! defined( 'SMARTVIDEO_DIVI5_PATH' ) ) {
					require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/divi5-builder/divi5-smartvideo.php';
				}
			}
		},
		5
	);
}

if ( ! function_exists( 'smartvideo_load_divi_builder' ) ) {
	function smartvideo_load_divi_builder() {
		if ( function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled() ) {
			return;
		}
		require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/divi-builder/includes/DiviBuilder.php';
	}
	add_action( 'divi_extensions_init', 'smartvideo_load_divi_builder' );
}

if ( ! function_exists( 'smartvideo_load_wpbakery' ) ) {
	function smartvideo_load_wpbakery() {
		if ( defined( 'WPB_VC_VERSION' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/wpbakery/class-wpbakery-smartvideo.php';
			Smartvideo_WPBakery::register();
		}
	}
	add_action( 'vc_before_init', 'smartvideo_load_wpbakery' );
}

if ( ! function_exists( 'smartvideo_load_visualcomposer' ) ) {
	function smartvideo_load_visualcomposer( $api ) {
		if ( class_exists( '\VisualComposer\Modules\Elements\ApiController' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/visualcomposer/class-visualcomposer-smartvideo.php';
			Smartvideo_Visualcomposer::register( $api );
		}
	}
	add_action( 'vcv:api', 'smartvideo_load_visualcomposer' );
}

if ( ! function_exists( 'smartvideo_load_zionbuilder' ) ) {
	function smartvideo_load_zionbuilder( $manager ) {
		if ( class_exists( '\ZionBuilder\Elements\Element' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/zionbuilder/element-smartvideo.php';
			$manager->register_element( new Smartvideo_ZionBuilder() );
		}
	}
	add_action( 'zionbuilder/elements_manager/register_elements', 'smartvideo_load_zionbuilder' );
}

if ( ! function_exists( 'smartvideo_load_themify' ) ) {
	function smartvideo_load_themify() {
		if ( class_exists( 'Themify_Builder_Model' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/themify/class-themify-smartvideo.php';
			Smartvideo_Themify::register();
		}
	}
	add_action( 'themify_builder_setup_modules', 'smartvideo_load_themify' );
}

if ( ! function_exists( 'smartvideo_load_livecomposer' ) ) {
	function smartvideo_load_livecomposer() {
		if ( class_exists( 'DSLC_Module' ) && function_exists( 'dslc_register_module' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/livecomposer/class-livecomposer-smartvideo.php';
			dslc_register_module( 'Smartvideo_LiveComposer_Module' );
			add_shortcode( 'smartvideo_livecomposer', array( 'Smartvideo_LiveComposer_Module', 'render' ) );
		}
	}
	add_action( 'dslc_hook_register_modules', 'smartvideo_load_livecomposer' );
}

if ( ! function_exists( 'smartvideo_load_pagelayer' ) ) {
	function smartvideo_load_pagelayer() {
		if ( function_exists( 'pagelayer_add_shortcode' ) ) {
			smartvideo_pagelayer_require();
			smartvideo_pagelayer_register();
		}
	}
	function smartvideo_pagelayer_require() {
		require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/pagelayer/pagelayer-smartvideo.php';
	}
	function smartvideo_pagelayer_editor() {
		smartvideo_pagelayer_require();
		smartvideo_pagelayer_editor_enqueue();
	}
	function smartvideo_pagelayer_preview() {
		if ( function_exists( 'pagelayer_add_shortcode' ) ) {
			smartvideo_pagelayer_require();
			smartvideo_pagelayer_preview_response();
		}
	}
	add_action( 'pagelayer_load_custom_widgets', 'smartvideo_load_pagelayer' );
	add_action( 'pagelayer_custom_editor_enqueue', 'smartvideo_pagelayer_editor' );
	add_action( 'wp_ajax_smartvideo_pagelayer_preview', 'smartvideo_pagelayer_preview' );
}

if ( ! function_exists( 'smartvideo_load_bricks' ) ) {
	function smartvideo_load_bricks() {
		if ( defined( 'BRICKS_VERSION' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/bricks/class-bricks-smartvideo.php';
		}
	}
	add_action( 'init', 'smartvideo_load_bricks', 9 );
}

// before_breakdance_loaded, not init: Element Studio scans its registered save
// locations during breakdance_loaded, which fires on plugins_loaded.
if ( ! function_exists( 'smartvideo_load_breakdance' ) ) {
	function smartvideo_load_breakdance() {
		if (
			defined( 'BREAKDANCE_MODE' )
			&& ( defined( '__BREAKDANCE_VERSION' ) || 'oxygen' === BREAKDANCE_MODE )
			&& class_exists( '\Breakdance\Elements\Element' )
		) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/page-builders/breakdance/class-breakdance-smartvideo.php';
		}
	}
	add_action( 'before_breakdance_loaded', 'smartvideo_load_breakdance' );
}



/**
 * @since 2.1.0
 */
function smart_video_init() {
	load_plugin_textdomain( 'swarmify', false, plugin_basename( __DIR__ ) . '/languages' );

	SmartVideo_Bootstrap::instance();
}

add_action( 'plugins_loaded', 'smart_video_init', 10 );
