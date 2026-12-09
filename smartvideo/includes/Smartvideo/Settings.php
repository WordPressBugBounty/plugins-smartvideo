<?php

namespace Swarmify\Smartvideo;

/**
 * Plugin settings storage and the REST endpoints that read and update them.
 */
class Settings {
	public const API_VERSION = 'v1';
	public const PATH        = 'settings';
	public const CDN_KEY_RE  = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
	// Must mean renderable: Facade::inline_style() emits a match verbatim, and a defined-but-invalid var suppresses the stylesheet's var() fallback.
	// \A…\z rejects trailing newlines rather than accepting PCRE's partial end-of-string match with $.
	public const COLOR_PATTERN = '/\A(?:#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})|rgba?\(\s*(?:25[0-5]|2[0-4]\d|1?\d?\d)\s*,\s*(?:25[0-5]|2[0-4]\d|1?\d?\d)\s*,\s*(?:25[0-5]|2[0-4]\d|1?\d?\d)\s*(?:,\s*(?:0|1|0?\.\d+))?\s*\)|hsla?\(\s*\d{1,3}\s*,\s*\d{1,3}%\s*,\s*\d{1,3}%\s*(?:,\s*(?:0|1|0?\.\d+))?\s*\))\z/i';

	public const PLAYBACK_FLAGS = [ 'autoplay', 'muted', 'loop', 'controls', 'playsinline', 'responsive' ];

	private const GA_INTERVAL_MAX = 100;

	private const DEFAULTS = [
		'swarmify_cdn_key'                    => '',
		'swarmify_status'                     => 'on',
		'swarmify_toggle_youtube'             => 'on',
		'swarmify_toggle_youtube_cc'          => 'off',
		'swarmify_toggle_layout'              => 'on',
		'swarmify_toggle_bgvideo'             => 'off',
		'swarmify_theme_button'               => 'default',
		'swarmify_toggle_uploadacceleration'  => 'on',
		'swarmify_theme_primarycolor'         => '#ffde17',
		'swarmify_watermark'                  => '',
		'swarmify_ads_vasturl'                => '',
		'swarmify_toggle_schema'              => 'on',
		'swarmify_default_autoplay'           => 'off',
		'swarmify_default_muted'              => 'off',
		'swarmify_default_loop'               => 'off',
		'swarmify_default_controls'           => 'on',
		'swarmify_default_playsinline'        => 'off',
		'swarmify_default_responsive'         => 'on',
		'swarmify_toggle_conditional_loading' => 'standard',
		'swarmify_toggle_deferred_loading'    => 'off',
		'swarmify_toggle_beta_player'         => 'off',
		// Missing values and explicit resets retain Legacy; activation seeds Stable only on fresh sites.
		'swarmify_toggle_legacy_player'       => 'on',
		// Off until a player bundle honors data-swarm-no-poster; until then the
		// facade double-fetches the poster and stacks two layers.
		'swarmify_toggle_facade'              => 'off',
		'swarmify_theme_secondarycolor'       => '',
		'swarmify_theme_glasstint'            => '',
		'swarmify_theme_cornerradius'         => '',
		'swarmify_theme_button_radius'        => '',
		'swarmify_toggle_keyboard'            => 'on',
		'swarmify_keyboard_seekstep'          => '5',
		'swarmify_toggle_kb_mute'             => 'on',
		'swarmify_toggle_kb_fullscreen'       => 'on',
		'swarmify_toggle_kb_numbers'          => 'on',
		'swarmify_toggle_kb_captions'         => 'on',
		'swarmify_watermark_opacity'          => '',
		'swarmify_watermark_position'         => '',
		'swarmify_toggle_ga'                  => 'off',
		'swarmify_ga_interval'                => '10',
		'swarmify_ga_measurement_id'          => '',
		'swarmify_toggle_lazyload'            => '',
	];

	public $setting_list;

	private $cache = [];

	protected $plugin_name;
	protected $version;


	/**
	 * @since 1.0.0
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name  = $plugin_name;
		$this->version      = $version;
		$this->setting_list = array_keys( self::DEFAULTS );
	}

	/**
	 * WordPress-created builders and widgets cannot receive the plugin's instance.
	 *
	 * @return self
	 */
	public static function create() {
		return new self( 'smartvideo', defined( 'SWARMIFY_PLUGIN_VERSION' ) ? SWARMIFY_PLUGIN_VERSION : '' );
	}

	/**
	 * Get the REST URL for the settings endpoint.
	 *
	 * @return string Fully qualified REST URL.
	 */
	public function url() {
		return rest_url( $this->plugin_name . '/' . self::API_VERSION . '/' . self::PATH );
	}

	/**
	 * Validate an on/off toggle; empty string is accepted for backwards compatibility.
	 */
	public function validate_onoff( $val, $request, $name ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
		return 'on' === $val || 'off' === $val || '' === $val;
	}

	/**
	 * Sanitize an on/off toggle value, treating empty string as 'off'.
	 *
	 * @param  string           $val     Submitted value.
	 * @param  \WP_REST_Request $request Current REST request.
	 * @param  string           $name    Parameter name.
	 * @return string 'on' or 'off'.
	 */
	public function sanitize_onoff( $val, $request, $name ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST sanitize_callback signature: WP always calls with (value, request, param).
		if ( '' === $val) {
			return 'off';
		}
		return $val;
	}

	private function update_rest_args() {
		$bool_param_callbacks = [
			'validate_callback' => [ $this, 'validate_onoff' ],
			'sanitize_callback' => [ $this, 'sanitize_onoff' ],
		];

		$int_range = static function ( $min, $max ) {
			return [
				'validate_callback' => static function ( $param ) use ( $min, $max ) {
					return '' === $param || ( is_numeric( $param ) && (int) $param >= $min && (int) $param <= $max );
				},
				'sanitize_callback' => static function ( $param ) {
					return '' === $param ? '' : (int) $param;
				},
			];
		};
		$enum      = static function ( $values, $default_value ) {
			return [
				'validate_callback' => static function ( $param ) use ( $values ) {
					return is_string( $param ) && ( '' === $param || in_array( $param, $values, true ) );
				},
				'sanitize_callback' => static function ( $param ) use ( $default_value ) {
					return '' === $param ? $default_value : sanitize_text_field( $param );
				},
			];
		};

		$url_param_callbacks = [
			'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
				return '' === $param || ( is_string( $param ) && esc_url_raw( $param ) === $param );
			},
			'sanitize_callback' => 'esc_url_raw',
		];

		$trimmed_text_callback = function ( $param ) {
			return sanitize_text_field( trim( $param ) );
		};

		$args = [
			'swarmify_cdn_key'                    => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					// Empty string clears the key.
					return is_string( $param ) && ( '' === trim( $param ) || 1 === preg_match( self::CDN_KEY_RE, trim( $param ) ) );
				},
				'sanitize_callback' => $trimmed_text_callback,
			],
			'swarmify_status'                     => $bool_param_callbacks,
			'swarmify_toggle_youtube'             => $bool_param_callbacks,
			'swarmify_toggle_youtube_cc'          => $bool_param_callbacks,
			'swarmify_toggle_layout'              => $bool_param_callbacks,
			'swarmify_toggle_bgvideo'             => $bool_param_callbacks,
			'swarmify_theme_button'               => $enum( [ 'default', 'rectangle', 'circle' ], self::DEFAULTS['swarmify_theme_button'] ),
			'swarmify_toggle_uploadacceleration'  => $bool_param_callbacks,
			'swarmify_toggle_schema'              => $bool_param_callbacks,
			'swarmify_default_autoplay'           => $bool_param_callbacks,
			'swarmify_default_muted'              => $bool_param_callbacks,
			'swarmify_default_loop'               => $bool_param_callbacks,
			'swarmify_default_controls'           => $bool_param_callbacks,
			'swarmify_default_playsinline'        => $bool_param_callbacks,
			'swarmify_default_responsive'         => $bool_param_callbacks,
			'swarmify_theme_primarycolor'         => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					// Empty string means "use the default color"; rgba/hsla strings come from the WP ColorPicker.
					return is_string( $param ) && ( '' === $param || preg_match( self::COLOR_PATTERN, $param ) );
				},
				'sanitize_callback' => function ( $param ) {
					return '' === $param ? self::DEFAULTS['swarmify_theme_primarycolor'] : sanitize_text_field( $param );
				},
			],
			'swarmify_watermark'                  => $url_param_callbacks,
			'swarmify_ads_vasturl'                => $url_param_callbacks,
			'swarmify_toggle_conditional_loading' => $enum( [ 'off', 'standard', 'strict' ], self::DEFAULTS['swarmify_toggle_conditional_loading'] ),
			'swarmify_toggle_deferred_loading'    => $bool_param_callbacks,
			'swarmify_toggle_beta_player'         => $bool_param_callbacks,
			'swarmify_toggle_legacy_player'       => $bool_param_callbacks,
			'swarmify_toggle_facade'              => $bool_param_callbacks,
			'swarmify_theme_secondarycolor'       => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					return is_string( $param ) && ( '' === $param || preg_match( self::COLOR_PATTERN, $param ) );
				},
				'sanitize_callback' => 'sanitize_text_field',
			],
			'swarmify_theme_glasstint'            => $int_range( 0, 15 ),
			'swarmify_theme_cornerradius'         => $int_range( 0, 24 ),
			'swarmify_theme_button_radius'        => $int_range( 0, 24 ),
			'swarmify_toggle_keyboard'            => $bool_param_callbacks,
			'swarmify_keyboard_seekstep'          => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					return in_array( (string) $param, [ '5', '10', '15' ], true );
				},
				'sanitize_callback' => 'sanitize_text_field',
			],
			'swarmify_toggle_kb_mute'             => $bool_param_callbacks,
			'swarmify_toggle_kb_fullscreen'       => $bool_param_callbacks,
			'swarmify_toggle_kb_numbers'          => $bool_param_callbacks,
			'swarmify_toggle_kb_captions'         => $bool_param_callbacks,
			'swarmify_watermark_opacity'          => $int_range( 10, 100 ),
			'swarmify_watermark_position'         => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					return '' === $param || in_array( $param, [ 'top-left', 'top-right', 'bottom-left', 'bottom-right' ], true );
				},
				'sanitize_callback' => 'sanitize_text_field',
			],
			'swarmify_toggle_ga'                  => $bool_param_callbacks,
			'swarmify_ga_interval'                => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					return is_numeric( $param ) && (int) $param >= 1 && (int) $param <= self::GA_INTERVAL_MAX;
				},
				'sanitize_callback' => function ( $param ) {
					return (int) $param;
				},
			],
			'swarmify_ga_measurement_id'          => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					return is_string( $param ) && 1 === preg_match( '/^(G-[A-Z0-9]{6,12})?$/', trim( $param ) );
				},
				'sanitize_callback' => $trimmed_text_callback,
			],
			'swarmify_toggle_lazyload'            => [
				'validate_callback' => [ $this, 'validate_onoff' ],
				'sanitize_callback' => 'sanitize_text_field',
			],
			'_reset_keys'                         => [
				'validate_callback' => function ( $param, $request, $key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- REST validate_callback signature: WP always calls with (value, request, param).
					return is_array( $param );
				},
				'sanitize_callback' => function ( $param ) {
					return array_map( 'sanitize_text_field', $param );
				},
			],
		];

		// WP skips validate_callback for a JSON null but still sanitizes it; keeping it null makes set_plugin_settings skip it.
		foreach ( $args as $key => $arg ) {
			$sanitize                          = $arg['sanitize_callback'];
			$args[ $key ]['sanitize_callback'] = function ( $param, $request, $name ) use ( $sanitize ) {
				return null === $param ? null : call_user_func( $sanitize, $param, $request, $name );
			};
		}
		return $args;
	}

	public function can_manage_settings() {
		return current_user_can( 'manage_options' );
	}

	public function register_plugin_settings_routes() {
		$rest_namespace = $this->plugin_name . '/' . self::API_VERSION;

		register_rest_route( 
			$rest_namespace, 
			'settings', 
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_plugin_settings' ],
				'permission_callback' => [ $this, 'can_manage_settings' ],
			]
		);

		register_rest_route(
			$rest_namespace,
			'settings',
			[
				'methods'             => \WP_REST_Server::EDITABLE,
				'callback'            => [ $this, 'set_plugin_settings' ],
				'permission_callback' => [ $this, 'can_manage_settings' ],
				'args'                => $this->update_rest_args(),
			]
		);

		register_rest_route(
			$rest_namespace,
			'diagnostics',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_diagnostics' ],
				'permission_callback' => [ $this, 'can_manage_settings' ],
			]
		);

		register_rest_route(
			$rest_namespace,
			'videos',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_video_inventory' ],
				'permission_callback' => [ $this, 'can_manage_settings' ],
			]
		);
	}
	

	/**
	 * @param \WP_REST_Request $request The current REST request.
	 * @return \WP_REST_Response
	 */
	public function get_plugin_settings( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- REST callback signature: WP always calls with (request).
		$data                 = $this->get_all();
		$data['account_tier'] = ( new AccountTier( $this ) )->get();
		$data['key_status']   = ( new AccountTier( $this ) )->key_status();
		return new \WP_REST_Response( $data, 200 );
	}

	/**
	 * @param \WP_REST_Request $request The current REST request; `refresh` bypasses the cache.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_video_inventory( $request ) {
		$refresh = filter_var( $request->get_param( 'refresh' ), FILTER_VALIDATE_BOOLEAN );
		try {
			$inventory = VideoInventory::get( $refresh );
		} catch ( \RuntimeException $e ) {
			return new \WP_Error( 'smartvideo_inventory_failed', __( "Couldn't check your site for videos.", 'swarmify' ), [ 'status' => 500 ] );
		}

		return new \WP_REST_Response( $inventory, 200 );
	}

	/**
	 * @param \WP_REST_Request $request The current REST request.
	 * @return \WP_REST_Response
	 */
	public function set_plugin_settings( $request ) {
		$reset_failed = false;
		$reset_keys   = $request->get_param( '_reset_keys' );
		if ( is_array( $reset_keys ) ) {
			foreach ( $reset_keys as $key ) {
				if ( in_array( $key, $this->setting_list, true ) ) {
					unset( $this->cache[ $key ] );
					$missing = new \stdClass();
					if ( ! delete_option( $key ) && get_option( $key, $missing ) !== $missing ) {
						$reset_failed = true;
					}
				}
			}
		}

		// Read each setting via get_param() so its registered validate/sanitize
		// callbacks run — get_json_params() bypasses them.
		$params = [];
		foreach ( self::DEFAULTS as $key => $default ) {
			if ( is_array( $reset_keys ) && in_array( $key, $reset_keys, true ) ) {
				continue;
			}
			$value = $request->get_param( $key );
			if ( null !== $value ) {
				$params[ $key ] = $value;
			}
		}
		$updated = $this->update( $params );
		if ( $updated && ! $reset_failed ) {
			return new \WP_REST_Response( array( 'success' => true ), 200 );
		} else {
			return new \WP_REST_Response( array( 'success' => false ), 500 );
		}
	}

	/**
	 * Get a single plugin setting value, falling back to the registered default.
	 *
	 * @param  string $key Option name.
	 * @return mixed  Option value, or default/empty string when unknown.
	 */
	public function get( $key ) {
		if ( ! array_key_exists( $key, $this->cache ) ) {
			if ( ! array_key_exists( $key, self::DEFAULTS ) ) {
				return '';
			}
			$value = get_option( $key, self::DEFAULTS[ $key ] );
			// Intervals stored before the 1..GA_INTERVAL_MAX bound would otherwise fail the editor's validation and any resubmit.
			if ( 'swarmify_ga_interval' === $key && is_numeric( $value ) && (int) $value > self::GA_INTERVAL_MAX ) {
				$value = (string) self::GA_INTERVAL_MAX;
			}
			$this->cache[ $key ] = $value;
		}
		return $this->cache[ $key ];
	}

	public function playback_defaults(): array {
		$defaults = [];
		foreach ( self::PLAYBACK_FLAGS as $flag ) {
			$defaults[ $flag ] = 'on' === $this->get( 'swarmify_default_' . $flag );
		}
		return $defaults;
	}

	public static function playback_labels(): array {
		return [
			'autoplay'    => __( 'Autoplay', 'swarmify' ),
			'muted'       => __( 'Muted', 'swarmify' ),
			'loop'        => __( 'Loop', 'swarmify' ),
			'controls'    => __( 'Controls', 'swarmify' ),
			'playsinline' => __( 'Play inline', 'swarmify' ),
			'responsive'  => __( 'Responsive', 'swarmify' ),
		];
	}

	/**
	 * Whether the plugin is switched on with a non-empty CDN key.
	 *
	 * @return bool
	 */
	public function is_active() {
		return 'on' === $this->get( 'swarmify_status' ) && '' !== $this->get( 'swarmify_cdn_key' );
	}

	/**
	 * Get all plugin settings.
	 *
	 * @return array<string, mixed> All known setting key/value pairs.
	 */
	public function get_all() {
		$values = [];
		foreach ( $this->setting_list as $key ) {
			$values[ $key ] = $this->get( $key );
		}
		return $values;
	}

	/**
	 * Persist a batch of settings to the options table.
	 *
	 * Keys outside the registered setting list are silently ignored.
	 *
	 * @param  array<string, mixed> $options Key/value pairs to persist.
	 * @return bool True on full success, false if any option failed to save.
	 */
	public function update( $options ) {
		$has_failure = false;
		foreach ( $options as $key => $value ) {
			if ( in_array( $key, $this->setting_list, true ) ) {
				$result = update_option( $key, $value );
				// update_option() also returns false when the value is unchanged.
				// Compare as strings: options round-trip through the DB as strings,
				// so an int-sanitized value never identity-matches what's stored.
				// A missing row is a real failure — casting its false to '' would
				// mask a failed write of an empty value.
				if ( false === $result ) {
					$stored = get_option( $key, null );
					if ( null === $stored || (string) $stored !== (string) $value ) {
						$has_failure = true;
					}
				}
			}
		}
		$this->cache = [];
		if ( ! empty( $options['swarmify_cdn_key'] ) ) {
			$this->record_key_first_saved();
		}
		return ! $has_failure;
	}

	/**
	 * Start the review-request clock the first time a CDN key is stored; installs that predate it start on their next admin load.
	 *
	 * @return void
	 */
	public function record_key_first_saved() {
		if ( '' !== $this->get( 'swarmify_cdn_key' ) ) {
			add_option( 'swarmify_key_first_saved', time(), '', false );
		}
	}

	/**
	 * Return diagnostic information for the health check panel.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_diagnostics() {
		$active_plugins = get_option( 'active_plugins', [] );

		$known_conflicts = [
			'async-javascript/async-javascript.php'      => esc_html__( 'Async JavaScript -- may re-order script loading', 'swarmify' ),
			'autoptimize/autoptimize.php'                => esc_html__( 'Autoptimize -- may combine or defer SmartVideo scripts', 'swarmify' ),
			'breeze/breeze.php'                          => esc_html__( 'Cloudways Breeze -- may defer or combine scripts', 'swarmify' ),
			'flying-press/flying-press.php'              => esc_html__( 'FlyingPress -- may delay script execution until user interaction', 'swarmify' ),
			'hummingbird-performance/wp-hummingbird.php' => esc_html__( 'Hummingbird -- may defer or combine scripts', 'swarmify' ),
			'jetpack-boost/jetpack-boost.php'            => esc_html__( 'Jetpack Boost -- may defer non-critical scripts', 'swarmify' ),
			'litespeed-cache/litespeed-cache.php'        => esc_html__( 'LiteSpeed Cache -- may defer or combine scripts', 'swarmify' ),
			'nitropack/main.php'                         => esc_html__( 'NitroPack -- may defer scripts and rewrite resource URLs', 'swarmify' ),
			'perfmatters/perfmatters.php'                => esc_html__( 'Perfmatters -- may defer or delay scripts', 'swarmify' ),
			'phastpress/phastpress.php'                  => esc_html__( 'Phast -- may bundle scripts and defer execution', 'swarmify' ),
			'powered-cache/powered-cache.php'            => esc_html__( 'Powered Cache -- may defer or combine scripts', 'swarmify' ),
			'sg-cachepress/sg-cachepress.php'            => esc_html__( 'SiteGround Optimizer -- may combine JS files', 'swarmify' ),
			'speed-optimizer/speed_optimizer.php'        => esc_html__( 'SiteGround Speed Optimizer -- may defer or combine scripts', 'swarmify' ),
			'swift-performance-lite/performance.php'     => esc_html__( 'Swift Performance -- may merge or defer scripts', 'swarmify' ),
			'w3-total-cache/w3-total-cache.php'          => esc_html__( 'W3 Total Cache -- may minify or combine SmartVideo scripts', 'swarmify' ),
			'wp-fastest-cache/wpFastestCache.php'        => esc_html__( 'WP Fastest Cache -- may combine JS files or defer loading', 'swarmify' ),
			'wp-rocket/wp-rocket.php'                    => esc_html__( 'WP Rocket -- may defer or delay SmartVideo scripts', 'swarmify' ),
			'wp-super-cache/wp-cache.php'                => esc_html__( 'WP Super Cache -- may serve cached pages with stale script references', 'swarmify' ),
		];

		$conflicts = [];
		foreach ( $known_conflicts as $plugin_path => $description ) {
			if ( in_array( $plugin_path, $active_plugins, true ) ) {
				$conflicts[] = $description;
			}
		}

		return new \WP_REST_Response(
			[
				'php_version'         => PHP_VERSION,
				'wp_version'          => get_bloginfo( 'version' ),
				'plugin_version'      => SWARMIFY_PLUGIN_VERSION,
				'cdn_key_set'         => '' !== $this->get( 'swarmify_cdn_key' ),
				'status'              => $this->get( 'swarmify_status' ),
				'youtube_enabled'     => $this->get( 'swarmify_toggle_youtube' ),
				'conditional_loading' => $this->get( 'swarmify_toggle_conditional_loading' ),
				'theme_name'          => wp_get_theme()->get( 'Name' ),
				'is_multisite'        => is_multisite(),
				'php_memory_limit'    => ini_get( 'memory_limit' ),
				'wp_memory_limit'     => defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : 'not set',
				'is_ssl'              => is_ssl(),
				'object_cache_active' => wp_using_ext_object_cache(),
				'max_execution_time'  => (int) ini_get( 'max_execution_time' ),
				'conflicts'           => $conflicts,
			],
			200
		);
	}
}
