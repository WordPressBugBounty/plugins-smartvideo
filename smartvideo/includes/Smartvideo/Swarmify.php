<?php

namespace Swarmify\Smartvideo;

/**
 * @link       https://swarmify.com/?smartvideo_wordpress_plugin
 * @since      1.0.0
 *
 * @package    Swarmify
 * @subpackage Swarmify/includes
 */

/**
 * The core plugin class: settings, admin hooks, and public-facing hooks.
 *
 * @since      1.0.0
 * @package    Swarmify
 * @subpackage Swarmify/includes
 */


class Swarmify {

	/**
	 * Version the upgrade migration brings an install up to. The Activator
	 * stamps it on fresh installs so they are never mistaken for upgrades
	 * (the migration can't tell the difference on its own — it first runs
	 * one request AFTER activation, when the default options already exist).
	 */
	public const DB_VERSION = '2.4.0';

	/**
	 * Mirrors ASPECT_RATIOS in gutenberg/packages/block-library/src/embed/constants.js,
	 * widest first — core's thresholds decide the padding box, so these must stay in step.
	 *
	 * @var array<int, array{0: float, 1: string}>
	 */
	private const EMBED_ASPECT_RATIOS = [
		[ 2.33, 'wp-embed-aspect-21-9' ],
		[ 2.00, 'wp-embed-aspect-18-9' ],
		[ 1.78, 'wp-embed-aspect-16-9' ],
		[ 1.33, 'wp-embed-aspect-4-3' ],
		[ 1.00, 'wp-embed-aspect-1-1' ],
		[ 0.56, 'wp-embed-aspect-9-16' ],
		[ 0.50, 'wp-embed-aspect-1-2' ],
	];

	/**
	 * @since    1.0.0
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * @since    1.0.0
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * @var Settings
	 */
	protected $settings;

	/**
	 * @var PostMeta
	 */
	protected $post_meta;

	/**
	 * Set during template_redirect, once the queried content can be scanned.
	 *
	 * @var bool|null null = not yet determined
	 */
	protected $should_load_script = null;

	protected $player_required    = false;
	protected $page_disabled      = false;
	protected $poster_preload     = '';
	protected $has_autoplay_video = false;

	protected $swarmdetect_handle = 'smartvideo_swarmdetect';

	/**
	 * @since    1.0.0
	 */
	public function __construct( $plugin_name ) {
		if ( defined( 'SWARMIFY_PLUGIN_VERSION' ) ) {
			$this->version = SWARMIFY_PLUGIN_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = $plugin_name;

		// Must run before any Settings::get(), which caches every option value.
		Activator::maybe_backfill_conditional_loading();

		$this->settings  = new Settings( $this->plugin_name, $this->version );
		$this->post_meta = new PostMeta();

		// Load the upload accelerator on cron runs too — it sweeps abandoned upload chunks.
		if ( is_admin() || defined( 'DOING_CRON' ) ) {
			UploadAccelerator::get_instance();
		}

		$this->run_upgrade_migration();

		add_action( 'add_option_swarmify_cdn_key', [ 'Swarmify\Smartvideo\AccountTier', 'flush_cache' ] );
		add_action( 'update_option_swarmify_cdn_key', [ 'Swarmify\Smartvideo\AccountTier', 'flush_cache' ] );
		add_action( 'delete_option_swarmify_cdn_key', [ 'Swarmify\Smartvideo\AccountTier', 'flush_cache' ] );

		$this->load_config_from_constants();

		if ( is_admin() ) {
			$this->define_admin_hooks();
		}

		$this->define_public_hooks();

		add_shortcode( 'smartvideo', array( $this, 'smartvideo_shortcode' ) );
	}


	private const TAG_DEFAULTS = array(
		'src'                => '',
		'poster'             => '',
		'title'              => '',
		'description'        => '',
		'height'             => '',
		'width'              => '',
		'aspect_ratio'       => '',
		'responsive'         => '',
		'autoplay'           => '',
		'muted'              => '',
		'loop'               => '',
		'controls'           => '',
		'playsinline'        => '',
		'preload'            => '',
		'overlay_enabled'    => '',
		'overlay_text'       => '',
		'overlay_url'        => '',
		'overlay_color'      => '',
		'overlay_align'      => '',
		'overlay_start'      => '',
		'overlay_end'        => '',
		'overlay_bg'         => 'true',
		'overlay_bg_color'   => '',
		'overlay_bg_opacity' => '',
		'tracks'             => array(),
	);

	/**
	 * Render the [smartvideo] shortcode into a <smartvideo> HTML tag.
	 *
	 * @param  array $atts Shortcode attributes (src, poster, dimensions, autoplay, etc.).
	 * @return string Rendered <smartvideo> markup, or '' when src is missing.
	 */
	public function smartvideo_shortcode( $atts ) {
		$atts           = (array) $atts;
		$atts['tracks'] = CaptionTracks::from_shortcode( $atts );
		return self::render_tag( $atts, $this->settings, [], true );
	}

	/**
	 * Render a <smartvideo> tag from raw attribute values.
	 *
	 * Builder integrations call this rather than assembling a [smartvideo] string:
	 * values arrive as PHP data, so author text carrying a quote or a bracket
	 * survives instead of having to be stripped to keep the shortcode parseable.
	 *
	 * @param  array    $atts           Raw attributes keyed as in TAG_DEFAULTS; absent keys take the default.
	 * @param  Settings $settings       Supplies the site-wide playback and overlay defaults.
	 * @param  array    $facade_context Optional facade context overrides, including priority.
	 * @param  bool     $src_as_given   Emit src as given instead of normalized. The player names the CDN file
	 *                                  after src, so callers that pass the URL 2.4.9 emitted must keep it.
	 * @return string Rendered <smartvideo> markup, or '' when src is missing.
	 */
	public static function render_tag( array $atts, Settings $settings, array $facade_context = [], bool $src_as_given = false ) {
		$atts         = shortcode_atts( self::TAG_DEFAULTS, $atts, 'smartvideo' );
		$swarmify_url = VideoUrl::normalize( $atts['src'] );
		if ( empty( $swarmify_url ) ) {
			// Render nothing, not a placeholder — unlike the builder
			// modules, the shortcode can't tell it is being edited.
			return '';
		}
		if ( '' !== $atts['aspect_ratio'] && 'custom' !== $atts['aspect_ratio'] ) {
			list( $width, $height ) = AspectRatio::resolve( $atts['aspect_ratio'], $atts['width'], $atts['height'] );
		} else {
			$width  = $atts['width'];
			$height = $atts['height'];
		}

		$defaults    = $settings->playback_defaults();
		$flag        = function ( $k ) use ( $atts, $defaults ) {
			return '' !== $atts[ $k ] ? 'true' === $atts[ $k ] : $defaults[ $k ];
		};
		$responsive  = $flag( 'responsive' );
		$preload_raw = '' !== $atts['preload'] ? $atts['preload'] : 'auto';
		$preload     = in_array( $preload_raw, array( 'auto', 'metadata', 'none' ), true ) ? $preload_raw : 'auto';

		$tag_attrs = [ 'src' => esc_url( $src_as_given ? $atts['src'] : $swarmify_url, array_merge( wp_allowed_protocols(), array( 'swarmify' ) ) ) ];
		if ( '' !== $width ) {
			$tag_attrs['width'] = esc_attr( $width );
		}
		if ( '' !== $height ) {
			$tag_attrs['height'] = esc_attr( $height );
		}
		if ( $responsive ) {
			$tag_attrs['class'] = 'swarm-fluid';
			$style              = AspectRatio::style( $width, $height );
			if ( '' !== $style ) {
				$tag_attrs['style'] = $style;
			}
		}
		$poster = esc_url( $atts['poster'] );
		if ( '' !== $poster ) {
			$tag_attrs['poster'] = $poster;
		}

		$booleans = array_filter( [ 'autoplay', 'muted', 'loop', 'controls', 'playsinline' ], $flag );
		if ( 'auto' !== $preload ) {
			$tag_attrs['preload'] = esc_attr( $preload );
		}

		$overlay_args = [
			'overlayEnabled'   => '' !== $atts['overlay_enabled'] ? filter_var( $atts['overlay_enabled'], FILTER_VALIDATE_BOOLEAN ) : false,
			'overlayText'      => $atts['overlay_text'],
			'overlayUrl'       => $atts['overlay_url'],
			'overlayColor'     => $atts['overlay_color'],
			'overlayAlign'     => $atts['overlay_align'],
			'overlayStart'     => $atts['overlay_start'],
			'overlayEnd'       => $atts['overlay_end'],
			'overlayBg'        => '' !== $atts['overlay_bg'] ? filter_var( $atts['overlay_bg'], FILTER_VALIDATE_BOOLEAN ) : true,
			'overlayBgColor'   => $atts['overlay_bg_color'],
			'overlayBgOpacity' => $atts['overlay_bg_opacity'],
		];

		$setup_attr = OverlayMarkup::setup_attr( $overlay_args, $settings );
		if ( '' !== $setup_attr ) {
			$tag_attrs['data-swarm-setup'] = $setup_attr;
		}

		$parts = [];
		foreach ( $tag_attrs as $key => $val ) {
			$parts[] = $key . '="' . $val . '"';
		}
		$parts = array_merge( $parts, $booleans );

		SchemaCollector::add( $swarmify_url, '' !== $atts['poster'] ? $atts['poster'] : '', $atts['title'], $atts['description'] );

		$smartvideo = '<smartvideo ' . implode( ' ', $parts ) . '>' . CaptionTracks::render( $atts['tracks'] ) . '</smartvideo>';

		$html = Facade::wrap(
			$smartvideo,
			array_merge( [
				'src'        => $swarmify_url,
				'poster'     => $poster,
				'width'      => $width,
				'height'     => $height,
				'autoplay'   => $flag( 'autoplay' ),
				'responsive' => $responsive,
			], $facade_context ),
			$settings
		);

		if ( $responsive || $html !== $smartvideo ) {
			return $html;
		}
		return self::fixed_size_box( $smartvideo, $width, $height );
	}

	private static function fixed_size_box( $smartvideo, $width, $height ) {
		if ( PostMeta::is_queried_post_disabled() ) {
			return $smartvideo;
		}

		$dims = AspectRatio::positive_dimensions( $width, $height );
		if ( null === $dims ) {
			return $smartvideo;
		}
		return '<span class="sv-fixed" style="display:inline-block;vertical-align:top;contain:inline-size;' . Facade::fixed_width_style( $dims[0] ) . ';aspect-ratio:' . $dims[0] . '/' . $dims[1] . '">' . $smartvideo . '</span>';
	}

	/**
	 * Load any configuration defined by constants in the wp_config file
	 *
	 * @since    2.0.12
	 */
	private function load_config_from_constants() {

		if ( defined( 'SWARMIFY_CDN_KEY' ) ) {
			$key = constant( 'SWARMIFY_CDN_KEY' );
			if ( is_string( $key ) && preg_match( Settings::CDN_KEY_RE, $key ) ) {
				if ( get_option( 'swarmify_cdn_key', '' ) !== $key ) {
					$this->settings->update( [ 'swarmify_cdn_key' => $key ] );
				}
			}
		}
	}


	/**
	 * @since    1.0.0
	 */
	private function define_admin_hooks() {
		$admin = new Admin( $this->plugin_name, $this->version, $this->settings );

		add_action( 'admin_enqueue_scripts', [ $admin, 'enqueue_classic_editor_styles' ] );
		add_action( 'admin_enqueue_scripts', [ $admin, 'enqueue_classic_editor_scripts' ] );

		add_action( 'admin_enqueue_scripts', [ $admin, 'register_scripts' ] );
		add_action( 'admin_menu', [ $admin, 'register_page' ] );
		add_action( 'admin_init', [ $admin, 'activation_redirect' ] );
		add_action( 'admin_init', [ $this->settings, 'record_key_first_saved' ] );
		add_action( 'admin_notices', [ $admin, 'admin_notices' ] );
		add_action( 'admin_notices', [ $this, 'maybe_show_player_notice' ] );
		add_action( 'wp_ajax_smartvideo_dismiss_notice', [ $this, 'dismiss_notice' ] );

		$review_notice = new ReviewNotice( $admin, $this->settings );
		add_action( 'admin_notices', [ $review_notice, 'render' ] );
		add_action( 'wp_ajax_smartvideo_snooze_review_notice', [ $review_notice, 'snooze' ] );

		add_action( 'media_buttons', [ $admin, 'add_video_button' ], 15 );
		add_action( 'admin_footer', [ $admin, 'add_video_lightbox_html' ] );

		add_filter( 'plugin_action_links_' . plugin_basename( SMARTVIDEO_PLUGIN_FILE ), [ $admin, 'plugin_action_links' ] );

		// Only the classic-editor half of the per-page disable toggle belongs
		// here; register_meta lives in the public hooks.
		add_action( 'add_meta_boxes', [ $this->post_meta, 'add_meta_box' ] );
		add_action( 'save_post', [ $this->post_meta, 'save_meta_box' ] );
		add_filter( 'display_post_states', [ $this->post_meta, 'add_post_state' ], 10, 2 );

		$dashboard_widget = new DashboardWidget();
		add_action( 'wp_dashboard_setup', [ $dashboard_widget, 'register' ] );
		add_action( 'admin_enqueue_scripts', [ $dashboard_widget, 'enqueue_styles' ] );
	}


	/**
	 * @since    1.0.0
	 */
	private function define_public_hooks() {
		add_action( 'wp_head', [ $this, 'add_preconnect_link' ], 2 );
		add_action( 'wp_footer', [ 'Swarmify\Smartvideo\SchemaCollector', 'output_schema' ], 20 );
		add_action( 'template_redirect', [ $this, 'check_should_load_script' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_swarmify_script' ] );
		add_action( 'siteorigin_widgets_render_preview_sow-smartvideo', [ $this, 'enqueue_swarmify_script' ] );
		add_action( 'smartvideo_player_required', [ $this, 'on_player_required' ] );
		add_action( 'enqueue_block_assets', [ $this, 'enqueue_swarmify_script_admin' ] );
		add_filter( 'wp_inline_script_attributes', [ $this, 'add_inline_swarmdetect_script_attributes' ] );
		add_filter( 'embed_oembed_html', [ __CLASS__, 'embed_aspect_ratio_html' ], 10, 2 );
		add_filter( 'embed_oembed_html', [ __CLASS__, 'signal_provider_embed' ], 10, 2 );
		add_filter( 'oembed_result', [ __CLASS__, 'signal_provider_embed' ], 10, 2 );
		add_filter( 'render_block_core/video', [ __CLASS__, 'signal_video' ] );
		add_filter( 'wp_video_shortcode', [ __CLASS__, 'signal_video' ] );
		foreach ( [ 'render_block_core/html', 'widget_text_content', 'widget_custom_html_content', 'the_content' ] as $hook ) {
			add_filter( $hook, [ __CLASS__, 'signal_from_html' ], PHP_INT_MAX - 1 );
		}
		add_filter( 'render_block_core/embed', [ __CLASS__, 'embed_aspect_class_block' ], 10, 2 );
		add_filter( 'elementor/frontend/builder_content_data', [ $this, 'signal_elementor_document' ] );
		add_filter( 'elementor/element/is_dynamic_content', [ $this, 'elementor_video_is_dynamic' ], 10, 3 );
		add_filter( 'render_block_core/embed', [ $this, 'collect_embed_schema' ], 11 );
		add_filter( 'the_content', [ $this, 'collect_embed_schema' ], 99 );

		// Admin-only, but registered here: REST requests are not is_admin().
		add_action( 'rest_api_init', [ $this->settings, 'register_plugin_settings_routes' ] );

		// Block-editor saves arrive over REST, so this can't wait for is_admin().
		add_action( 'save_post', [ 'Swarmify\Smartvideo\VideoInventory', 'flush_on_save' ], 10, 2 );
		add_action( 'deleted_post', [ 'Swarmify\Smartvideo\VideoInventory', 'flush_on_save' ], 10, 2 );
		foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $meta_action ) {
			add_action( $meta_action, [ 'Swarmify\Smartvideo\VideoInventory', 'flush_on_meta' ], 10, 3 );
		}
		add_action( 'smartvideo_fill_video_inventory', [ 'Swarmify\Smartvideo\VideoInventory', 'fill' ] );

		// Must fire on REST requests too, and late enough to cover post types
		// a theme registers on init at the default priority.
		add_action( 'init', [ $this->post_meta, 'register_meta' ], 99 );

		add_action( 'widgets_init', [ $this, 'load_widget' ] );

		// Runs on REST and cron saves too, not just wp-admin.
		add_filter( 'wp_kses_allowed_html', [ 'Swarmify\Smartvideo\Kses', 'allow_smartvideo' ], 10, 2 );
		add_filter( 'content_save_pre', [ 'Swarmify\Smartvideo\Kses', 'protect' ], 9 );
		add_filter( 'content_save_pre', [ 'Swarmify\Smartvideo\Kses', 'restore' ], 11 );

		// Ahead of every other render_block filter: they all read the element, and
		// on a kses-stripped post there is none until this puts it back.
		add_filter( 'render_block_smartvideo/block-smartvideo-guten', [ $this, 'render_block_repair_body' ], 9, 2 );
		BlockBindings::register();
		add_filter( 'render_block_smartvideo/block-smartvideo-guten', [ $this, 'render_block_drop_empty' ], 9 );

		add_filter( 'render_block_smartvideo/block-smartvideo-guten', [ $this, 'render_block_add_tracks' ], 10, 2 );
		// Gutenberg blocks render statically, so their schema has to be read off the block output.
		add_filter( 'render_block_smartvideo/block-smartvideo-guten', [ $this, 'collect_gutenberg_schema' ], 10, 3 );
		add_filter( 'render_block_smartvideo/block-smartvideo-guten', [ $this, 'render_block_add_cta' ], 11, 2 );
		add_filter( 'render_block_smartvideo/block-smartvideo-guten', [ $this, 'render_block_add_facade' ], 12, 2 );
		add_filter( 'render_block_smartvideo/block-smartvideo-guten', [ $this, 'render_block_require_player' ], 13 );
	}



	/** Predicts head loading; enqueue_swarmify_script() and on_player_required() share the asset queue. */
	public function check_should_load_script() {
		// Both consumers (enqueue_swarmify_script, add_preconnect_link) re-check
		// these before using the result, so scanning while the plugin is off is
		// pure waste.
		if ( 'on' !== $this->settings->get( 'swarmify_status' )
			|| '' === $this->settings->get( 'swarmify_cdn_key' ) ) {
			return;
		}

		$is_singular         = is_singular();
		$is_disabled         = $is_singular && PostMeta::is_disabled();
		$this->page_disabled = $is_disabled;
		if ( $is_disabled ) {
			$this->player_required    = false;
			$this->should_load_script = false;
			$this->has_autoplay_video = false;
			$this->poster_preload     = '';
			return;
		}

		$result                   = ( new ContentDiscovery( $this->settings ) )->scan_request( $is_singular );
		$this->should_load_script = $result['should_load_script'];
		$this->has_autoplay_video = $result['has_autoplay_video'];
		if ( $this->should_load_script && $is_singular ) {
			$this->poster_preload = $result['poster_preload'];
		}
	}


	public function enqueue_swarmify_script_admin() {
		if ( ! is_admin() || ! Admin::is_block_editor_screen() ) {
			return;
		}

		// enqueue_block_assets is replayed into the iframed block-editor canvas.
		$this->enqueue_swarmify_script();
	}

	/**
	 * Resolve the player script URL for the legacy, beta, or stable channel.
	 *
	 * Legacy wins over beta, so the escape hatch reproduces pre-2.4 behavior
	 * whatever else is toggled. Every caller that needs the enqueued URL —
	 * including the admin status probe — must read it from here, or the two
	 * copies drift (2.3.x shipped a probe pointed at a file it never enqueued).
	 *
	 * @param bool $use_beta_player Whether the beta channel is enabled.
	 * @param bool $legacy_player   Whether the legacy escape hatch is enabled.
	 * @return string Absolute URL of the player script to enqueue.
	 */
	public static function player_script_src( $use_beta_player, $legacy_player = false ) {
		if ( $legacy_player ) {
			return 'https://assets.swarmcdn.com/cross/swarmcdn.js';
		}
		return $use_beta_player
			? 'https://assets.swarmcdn.com/beta/swarmcdn.js'
			: 'https://assets.swarmcdn.com/swarmcdn.js';
	}

	/**
	 * Build the inline loader that injects the player bundle into the head.
	 *
	 * @param  string $script_src Absolute URL of the player bundle to inject.
	 * @param  bool   $deferred  Wait for a nearby video, interaction, or timeout before injection.
	 * @return string JavaScript suitable for wp_add_inline_script().
	 */
	public static function player_loader_js( $script_src, $deferred = false ) {
		$src_literal = wp_json_encode( $script_src, JSON_UNESCAPED_SLASHES );
		$inject      = 'window.SWARMIFY_LOADED=true;var s=document.createElement("script");'
			. 's.src=' . $src_literal . ';'
			. 's.async=true;'
			. 's.setAttribute("data-cfasync","false");'
			. 's.setAttribute("data-no-defer","");'
			. 's.setAttribute("data-no-optimize","");'
			. 'document.head.appendChild(s);';

		if ( ! $deferred ) {
			return '(function(){if(window.SWARMIFY_LOADED){return;}' . $inject . '})();';
		}

		$selector_literal = wp_json_encode( 'smartvideo,video,iframe[src*="youtube"],iframe[src*="youtu.be"],iframe[src*="vimeo"]' );

		return '(function(){if(window.SWARMIFY_LOADED){return;}window.SWARMIFY_DEFERRED=true;'
			. 'var done=false,observer=null,mutations=null,timer,selector=' . $selector_literal . ';'
			. 'function stop(){if(observer){observer.disconnect();}if(mutations){mutations.disconnect();}'
			. 'if(timer){clearTimeout(timer);}document.removeEventListener("pointerdown",load);'
			. 'document.removeEventListener("keydown",load);document.removeEventListener("touchstart",load);'
			. 'document.removeEventListener("DOMContentLoaded",start);}'
			. 'function load(){if(done){return;}done=true;stop();if(!window.SWARMIFY_LOADED){'
			. $inject . '}window.dispatchEvent(new window.Event("swarmify:player-requested"));}'
			. 'function target(node){var autoplay=node.hasAttribute("autoplay");'
			. 'if("IFRAME"===node.tagName&&!autoplay){try{autoplay='
			. 'new URL(node.getAttribute("src"),document.baseURI).searchParams.get("autoplay")==="1";'
			. '}catch(error){return;}}'
			. 'if(autoplay){load();}else if(observer){observer.observe(node);}}'
			. 'function watch(node){if(done||!node||node.nodeType!==1){return;}'
			. 'if(node.matches&&node.matches(selector)){target(node);}'
			. 'if(node.querySelectorAll){var found=node.querySelectorAll(selector);'
			. 'for(var i=0;i<found.length&&!done;i++){target(found[i]);}}}'
			. 'function start(){if(done){return;}if("IntersectionObserver" in window){'
			. 'observer=new IntersectionObserver(function(entries){for(var i=0;i<entries.length;i++){'
			. 'if(entries[i].isIntersecting){load();return;}}},{rootMargin:"600px"});}'
			. 'watch(document.documentElement);if(done){return;}'
			. 'mutations=new MutationObserver(function(records){for(var i=0;i<records.length;i++){'
			. 'var record=records[i];if("attributes"===record.type){watch(record.target);}else{'
			. 'var nodes=record.addedNodes;for(var j=0;j<nodes.length;j++){watch(nodes[j]);}}}});'
			. 'mutations.observe(document.documentElement,{attributes:true,attributeFilter:["src","autoplay"],'
			. 'childList:true,subtree:true});}'
			. 'document.addEventListener("pointerdown",load,{once:true});'
			. 'document.addEventListener("keydown",load,{once:true});'
			. 'document.addEventListener("touchstart",load,{once:true,passive:true});'
			. 'timer=setTimeout(load,10000);'
			. 'if("loading"===document.readyState){document.addEventListener("DOMContentLoaded",start,{once:true});}'
			. 'else{start();}})();';
	}

	/**
	 * Stamp a YouTube/Vimeo oEmbed iframe with its own aspect ratio.
	 *
	 * The frontend stylesheet forces iframe.swarm-iframe to a 16:9 fallback,
	 * which pillarboxes vertical (Shorts) and 4:3 embeds whose oEmbed
	 * width/height are correct. An inline aspect-ratio from those attributes
	 * outranks the fallback, and the player copies attributes — style
	 * included — onto its replacement iframe.
	 *
	 * @since 2.4.1
	 *
	 * @param  mixed $html Cached oEmbed markup.
	 * @param  mixed $url  The embedded URL.
	 * @return mixed
	 */
	public static function embed_aspect_ratio_html( $html, $url ) {
		if ( ! is_string( $html ) || ! is_string( $url ) ) {
			return $html;
		}
		if ( ! self::is_provider_url( $url ) ) {
			return $html;
		}
		$iframe = self::iframe_dimensions( $html );
		if ( null === $iframe ) {
			return $html;
		}
		[ $tag, $width, $height ] = $iframe;
		if ( false !== stripos( $tag, 'style=' ) ) {
			return $html;
		}
		return preg_replace(
			'/<iframe\b/i',
			'<iframe style="aspect-ratio:' . $width . '/' . $height . '"',
			$html,
			1
		);
	}

	/**
	 * Correct a stale wp-embed-aspect-* class on a core/embed block at render time.
	 *
	 * Gutenberg never regenerates a class already in the saved markup, and the padding box
	 * core builds from it beats the inline aspect-ratio embed_aspect_ratio_html() stamps.
	 *
	 * @since 2.4.2
	 *
	 * @param  mixed $block_content Rendered block markup.
	 * @param  array $block         Parsed block. Unused.
	 * @return mixed
	 */
	public static function embed_aspect_class_block( $block_content, $block ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- render_block_{block-name} filter signature registered with accepted_args=2; WP always passes (content, block).
		if ( ! is_string( $block_content ) || false === strpos( $block_content, 'wp-embed-aspect-' ) ) {
			return $block_content;
		}
		// This video plugin must not rewrite unrelated providers' embed markup.
		if ( ! preg_match( VideoInventory::VIDEO_IFRAME_RE, $block_content ) ) {
			return $block_content;
		}
		if ( ! preg_match( '/\bwp-embed-aspect-[0-9]+-[0-9]+\b/', $block_content, $current ) ) {
			return $block_content;
		}
		$iframe = self::iframe_dimensions( $block_content );
		if ( null === $iframe ) {
			return $block_content;
		}
		[ , $width, $height ] = $iframe;

		// Rounds the true binary value the way JS toFixed(2) does. round()'s pre-rounding
		// turns 426x240 into 16:9, where core's getClassNames drops the classes instead.
		$ratio  = (float) sprintf( '%.2f', $width / $height );
		$wanted = null;
		$found  = false;
		foreach ( self::EMBED_ASPECT_RATIOS as $candidate ) {
			if ( $ratio >= $candidate[0] ) {
				$found = true;
				// Core drops the classes rather than scale to a ratio this far off.
				if ( $ratio - $candidate[0] <= 0.1 ) {
					$wanted = $candidate[1];
				}
				break;
			}
		}
		if ( ! $found || $current[0] === $wanted ) {
			return $block_content;
		}

		if ( null === $wanted ) {
			$corrected = preg_replace( '/\s*\bwp-has-aspect-ratio\b/', '', $block_content, 1 );
			return preg_replace( '/\s*' . preg_quote( $current[0], '/' ) . '\b/', '', $corrected, 1 );
		}
		return preg_replace( '/\b' . preg_quote( $current[0], '/' ) . '\b/', $wanted, $block_content, 1 );
	}

	/**
	 * Extract the first iframe's opening tag and its positive dimensions.
	 *
	 * @param  string $html Markup containing an iframe.
	 * @return array{0: string, 1: int, 2: int}|null
	 */
	private static function iframe_dimensions( $html ) {
		if ( ! preg_match( '/<iframe\b[^>]*>/i', $html, $tag )
			|| ! preg_match( '/\bwidth="(\d+)"/i', $tag[0], $w )
			|| ! preg_match( '/\bheight="(\d+)"/i', $tag[0], $h ) ) {
			return null;
		}
		$width  = (int) $w[1];
		$height = (int) $h[1];
		if ( $width < 1 || $height < 1 ) {
			return null;
		}
		return array( $tag[0], $width, $height );
	}

	/**
	 * Enqueue the swarmoptions payload and the player-bundle loader.
	 */
	public function enqueue_swarmify_script() {
		if ( ! $this->settings->is_active() ) {
			return;
		}
		// Breakdance canvas static previews reuse the facade stylesheet for the big-play button.
		if ( self::in_breakdance_canvas() ) {
			$this->enqueue_facade_styles();
			return;
		}

		if ( ! is_admin() && false === $this->should_load_script && ! $this->player_required ) {
			$in_builder = ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) ||
				( class_exists( '\FLBuilderModel' ) && \FLBuilderModel::is_builder_active() ) ||
				( function_exists( 'bricks_is_builder' ) && bricks_is_builder() ) ||
				( function_exists( 'dslc_is_editor_active' ) && dslc_is_editor_active( 'access' ) ) ||
				( function_exists( 'pagelayer_is_live' ) && pagelayer_is_live() ) ||
				( class_exists( '\ZionBuilder\Plugin' ) && \ZionBuilder\Plugin::instance()->editor->preview->is_preview_mode() ) ||
				( class_exists( '\Themify_Builder_Model' ) && current_user_can( 'edit_posts' ) && \Themify_Builder_Model::is_front_builder_activate() ) ||
				( class_exists( '\Elementor\Plugin' ) && isset( $_GET['elementor-preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only builder-preview detection.
			if ( ! $in_builder ) {
				return;
			}
		}
		$this->enqueue_player_assets();
	}

	// The iframe param is forgeable, so it only counts alongside edit permission.
	public static function in_breakdance_canvas() {
		return function_exists( 'Breakdance\isRequestFromBuilderIframe' ) && \Breakdance\isRequestFromBuilderIframe()
			&& function_exists( 'Breakdance\Permissions\hasMinimumPermission' ) && \Breakdance\Permissions\hasMinimumPermission( 'edit' );
	}

	private function register_player_assets() {
		if ( ! wp_script_is( $this->swarmdetect_handle, 'registered' ) ) {

			$swarmoptions_js = ( new PlayerConfig( $this->settings ) )->inline_script();
			$legacy_player   = 'on' === $this->settings->get( 'swarmify_toggle_legacy_player' );
			$bgoptimize      = $this->settings->get( 'swarmify_toggle_bgvideo' );

			$use_beta_player  = 'on' === $this->settings->get( 'swarmify_toggle_beta_player' );
			$script_src       = self::player_script_src( $use_beta_player, $legacy_player );
			$deferred_loading = 'on' === $this->settings->get( 'swarmify_toggle_deferred_loading' )
				&& 'on' !== $bgoptimize && ! $this->has_autoplay_video && ! is_admin();

			// Registered without a src: the handle carries the two inline
			// scripts (swarmoptions, then the loader) and prints no tag of its
			// own — the loader injects the bundle tag itself.
			wp_register_script( $this->swarmdetect_handle, false, array(), $this->version, false );

			wp_add_inline_script( $this->swarmdetect_handle, $swarmoptions_js, 'before' );
			wp_add_inline_script( $this->swarmdetect_handle, self::player_loader_js( $script_src, $deferred_loading ) );

			// oEmbed gives YouTube/Vimeo iframes small fixed dimensions, which
			// they keep when swarmdetect leaves the iframe in place, so force
			// them responsive.
			wp_register_style( 'smartvideo-frontend', false, array(), $this->version );
			wp_add_inline_style( 'smartvideo-frontend',
				'smartvideo{display:block}'
				. 'smartvideo.swarm-fluid{width:100%;aspect-ratio:16/9}'
				// The player sets --player-aspect from the tag's width and height.
				. 'video-js.swarm-fluid{display:block;position:relative;overflow:hidden;width:100%;height:auto;aspect-ratio:var(--player-aspect,16/9)}'
				. 'video-js.swarm-fluid>.vjs-tech,video-js.swarm-fluid>.vjs-poster{position:absolute;inset:0;width:100%;height:100%}'
				. 'video-js.swarm-fluid>.vjs-poster img{width:100%;height:100%;object-fit:contain}'
				. 'video-js.swarm-fluid .vjs-hidden{display:none}'
				. 'smartvideo:not(.swarm-fluid){max-width:100%}'
				// The legacy player replaces the tag with div.smartvideo-player, not video-js.
				. '.sv-fixed>.video-js:not(.vjs-fullscreen),.sv-fixed>.smartvideo-player:not(.vjs-fullscreen){width:100%;height:100%}'
				// Bricks 2.x containers and Zion sections are flex rows; their widthless
				// element wrappers shrink to the fluid player's 0 intrinsic width.
				. '.brxe-smartvideo,.zb-el-smartvideoZion{width:100%}'
				. 'iframe.swarm-iframe'
				. '{ width: 100% !important; height: auto !important; aspect-ratio: auto 16/9; }'
				. '.sv-cta-link:focus-visible{box-shadow:0 0 0 2px #fff,0 0 0 4px #0f172a}'
			);

			if ( Facade::enabled( $this->settings ) ) {
				$this->register_facade_assets();
			}
		}
	}

	private function enqueue_player_assets() {
		$this->register_player_assets();
		wp_enqueue_script( $this->swarmdetect_handle );
		wp_enqueue_style( 'smartvideo-frontend' );
		if ( Facade::enabled( $this->settings ) ) {
			wp_enqueue_style( 'smartvideo-facade' );
			wp_enqueue_script( 'smartvideo-facade' );
		}
	}

	private function accepts_player_kind( $kind ) {
		if ( ! $this->settings->is_active() || $this->page_disabled ) {
			return false;
		}
		if ( 'strict' === $this->settings->get( 'swarmify_toggle_conditional_loading' )
			&& ( ( 'provider' === $kind && 'on' !== $this->settings->get( 'swarmify_toggle_youtube' ) )
				|| ( 'video' === $kind && 'on' !== $this->settings->get( 'swarmify_toggle_bgvideo' ) ) ) ) {
			return false;
		}
		return true;
	}

	public function on_player_required( $kind = 'smartvideo' ) {
		if ( ! $this->accepts_player_kind( $kind ) || self::in_breakdance_canvas() ) {
			return;
		}

		$this->player_required = true;
		if ( did_action( 'wp_enqueue_scripts' ) ) {
			$this->enqueue_player_assets();
		}
		if ( did_action( 'wp_print_footer_scripts' ) ) {
			$styles  = array( 'smartvideo-frontend' );
			$scripts = array( $this->swarmdetect_handle );
			if ( Facade::enabled( $this->settings ) ) {
				$styles[]  = 'smartvideo-facade';
				$scripts[] = 'smartvideo-facade';
			}
			wp_print_styles( $styles );
			wp_print_scripts( $scripts );
		}
	}

	private static function is_provider_url( $url ) {
		return is_string( $url ) && ( preg_match( VideoUrl::YT_REGEX, VideoUrl::decode_ampersands( $url ) )
			|| preg_match( '%^https?://(?:[a-z0-9-]+\.)*vimeo\.com/%i', $url ) );
	}

	public static function signal_provider_embed( $html, $url ) {
		if ( is_string( $html ) && self::is_provider_url( $url ) ) {
			do_action( 'smartvideo_player_required', 'provider' );
		}
		return $html;
	}

	public static function signal_video( $content ) {
		if ( is_string( $content ) ) {
			do_action( 'smartvideo_player_required', 'video' );
		}
		return $content;
	}

	public static function signal_elementor_element( $element ) {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_data' ) ) {
			return $element;
		}
		$raw = $element->get_data();
		if ( ! is_array( $raw ) ) {
			return $element;
		}
		self::signal_elementor_data( $raw );
		return $element;
	}

	private static function signal_elementor_data( array $raw ) {
		$provider = ContentDiscovery::elementor_element_has_provider_video( $raw );
		$video    = 'video' === ( $raw['widgetType'] ?? '' ) && 'hosted' === ( $raw['settings']['video_type'] ?? '' );
		$bg       = $raw['settings']['background_video_link'] ?? '';
		if ( is_string( $bg ) && '' !== $bg ) {
			if ( self::is_provider_url( $bg ) ) {
				$provider = true;
			} else {
				$video = true;
			}
		}
		if ( $provider ) {
			do_action( 'smartvideo_player_required', 'provider' );
		}
		if ( $video ) {
			do_action( 'smartvideo_player_required', 'video' );
		}
	}

	public function signal_elementor_document( $data ) {
		if ( ! is_array( $data ) || ( ! $this->accepts_player_kind( 'provider' ) && ! $this->accepts_player_kind( 'video' ) ) ) {
			return $data;
		}
		self::signal_elementor_tree( $data );
		return $data;
	}

	private static function signal_elementor_tree( array $elements ) {
		foreach ( $elements as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			self::signal_elementor_data( $raw );
			if ( is_array( $raw['elements'] ?? null ) ) {
				self::signal_elementor_tree( $raw['elements'] );
			}
		}
	}

	public function elementor_video_is_dynamic( $is_dynamic, $raw_data, $element ) {
		if ( is_array( $raw_data ) && is_object( $element ) && 'video' === ( $raw_data['widgetType'] ?? '' ) ) {
			if ( ContentDiscovery::elementor_element_has_provider_video( $raw_data ) && $this->accepts_player_kind( 'provider' ) ) {
				return true;
			}
			if ( 'hosted' === ( $raw_data['settings']['video_type'] ?? '' ) && $this->accepts_player_kind( 'video' ) ) {
				return true;
			}
		}
		return $is_dynamic;
	}

	public static function signal_from_html( $html ) {
		if ( ! is_string( $html ) ) {
			return $html;
		}
		if ( false !== stripos( $html, '<smartvideo' ) && preg_match( '/<smartvideo[\s>]/i', $html ) ) {
			do_action( 'smartvideo_player_required', 'smartvideo' );
		}
		if ( false !== stripos( $html, '<iframe' ) && preg_match( VideoInventory::VIDEO_IFRAME_RE, $html ) ) {
			do_action( 'smartvideo_player_required', 'provider' );
		}
		if ( false !== stripos( $html, '<video' ) && preg_match( '/<video[\s>]/i', $html ) ) {
			do_action( 'smartvideo_player_required', 'video' );
		}
		return $html;
	}

	public function render_block_require_player( $block_content ) {
		if ( false !== stripos( $block_content, '<smartvideo' ) ) {
			do_action( 'smartvideo_player_required', 'smartvideo' );
		}
		return $block_content;
	}

	/**
	 * Keep JS-delay optimizers away from the swarmoptions payload and loader.
	 *
	 * Cache plugins that defer or combine inline scripts would run the loader
	 * after the page settles (or hoist it above its swarmoptions payload), so
	 * both inline blocks carry the same opt-out attributes the external player
	 * tag used to get.
	 *
	 * @since 2.4.0
	 *
	 * @param  array $attributes Attributes for the inline script tag.
	 * @return array
	 */
	public function add_inline_swarmdetect_script_attributes( $attributes ) {
		$id = isset( $attributes['id'] ) ? $attributes['id'] : '';
		if ( $this->swarmdetect_handle . '-js-before' !== $id && $this->swarmdetect_handle . '-js-after' !== $id ) {
			return $attributes;
		}

		// A boolean true prints as a valueless attribute (WP's
		// wp_sanitize_script_attributes), matching what the old tag filter wrote.
		$attributes['data-cfasync']     = 'false';
		$attributes['data-no-defer']    = true;
		$attributes['data-no-optimize'] = true;
		// WP-Optimize's Delay JS excludes by src only, so an inline block can only opt out via this attribute.
		$attributes['data-no-delay-js'] = true;

		return $attributes;
	}

	private function enqueue_facade_styles() {
		$this->register_facade_styles();
		wp_enqueue_style( 'smartvideo-facade' );
	}

	private function register_facade_styles() {
		$asset_path = dirname( SMARTVIDEO_PLUGIN_FILE ) . '/build/facade.asset.php';
		$asset      = file_exists( $asset_path )
			? require $asset_path
			: array(
				'dependencies' => array(),
				'version'      => $this->version,
			);

		wp_register_style(
			'smartvideo-facade',
			plugins_url( '/build/facade.css', SMARTVIDEO_PLUGIN_FILE ),
			array(),
			$asset['version']
		);
		wp_style_add_data( 'smartvideo-facade', 'rtl', 'replace' );

		return $asset;
	}

	private function register_facade_assets() {
		$asset = $this->register_facade_styles();

		wp_register_script(
			'smartvideo-facade',
			plugins_url( '/build/facade.js', SMARTVIDEO_PLUGIN_FILE ),
			$asset['dependencies'],
			$asset['version'],
			true
		);
	}

	/**
	 * Print video-page connection hints and the first explicit poster preload.
	 *
	 * @return void
	 */
	public function add_preconnect_link() {
		if ( false === $this->should_load_script && ! $this->player_required ) {
			return;
		}
		if ( ! $this->settings->is_active() ) {
			return;
		}
		echo '<link rel="preconnect" href="https://assets.swarmcdn.com" crossorigin>' . "\n";
		echo '<link rel="dns-prefetch" href="https://assets.swarmcdn.com">' . "\n";
		if ( post_password_required() ) {
			return;
		}
		$poster = apply_filters( 'smartvideo_preload_poster', $this->poster_preload );
		$href   = empty( $poster ) ? '' : esc_url( $poster );
		if ( '' !== $href ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by esc_url() when $href is assigned
			echo '<link rel="preload" as="image" href="' . $href . '" fetchpriority="high">' . "\n";
		}
	}

	/** Render-time only: post_content is never rewritten, so the editor keeps flagging the block until a re-save. */
	public function render_block_repair_body( $block_content, $block ) {
		return BlockMarkup::repair_body( $block_content, isset( $block['attrs'] ) ? $block['attrs'] : array() );
	}

	public function render_block_add_tracks( $block_content, $block ) {
		return BlockMarkup::add_tracks( $block_content, isset( $block['attrs'] ) ? $block['attrs'] : array() );
	}

	/** A block with no video renders nothing, like the shortcode and the builders (render_tag). */
	public function render_block_drop_empty( $block_content ) {
		return preg_match( '/<smartvideo\b[^<>]*\ssrc="\s*"/i', $block_content ) ? '' : $block_content;
	}

	/**
	 * Scan Gutenberg static block output for <smartvideo> tags and register
	 * them with SchemaCollector. These blocks render statically, so their
	 * output is the only place the server sees the video.
	 */
	public function collect_gutenberg_schema( $block_content, $block, $instance = null ) {
		$attributes = null !== $instance ? $instance->attributes : ( $block['attrs'] ?? array() );
		$tags       = new \WP_HTML_Tag_Processor( $block_content );
		if ( $tags->next_tag( array( 'tag_name' => 'SMARTVIDEO' ) ) ) {
			$src = $tags->get_attribute( 'src' );
			if ( ! is_string( $src ) ) {
				return $block_content;
			}

			// No contentUrl for swarmify:// — the resolved CDN file is the only candidate, and publishing it hands scrapers a directly playable URL.
			if ( 0 === strpos( $src, 'swarmify://' ) ) {
				return $block_content;
			}

			$poster      = $tags->get_attribute( 'poster' );
			$title       = $attributes['seoTitle'] ?? '';
			$description = $attributes['seoDescription'] ?? '';

			SchemaCollector::add(
				esc_url_raw( $src ),
				is_string( $poster ) ? esc_url_raw( $poster ) : '',
				is_string( $title ) ? $title : '',
				is_string( $description ) ? $description : ''
			);
		}
		return $block_content;
	}

	public function collect_embed_schema( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<iframe' )
			|| is_admin() || ! is_singular() || is_feed() || wp_is_serving_rest_request()
			|| ! $this->settings->is_active()
			|| 'on' !== $this->settings->get( 'swarmify_toggle_youtube' )
			|| 'on' !== $this->settings->get( 'swarmify_toggle_schema' )
			|| PostMeta::is_disabled( get_queried_object_id() ) ) {
			return $html;
		}

		$tags = new \WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag( array( 'tag_name' => 'IFRAME' ) ) ) {
			$src = $tags->get_attribute( 'src' );
			if ( ! is_string( $src ) ) {
				continue;
			}
			$src        = esc_url_raw( $src );
			$youtube_id = VideoUrl::youtube_id( $src );
			if ( ! ( null !== $youtube_id && preg_match( '%^(?:https?:)?//[^/]+/(?:embed|v|e)/' . $youtube_id . '(?:[?#]|$)%i', $src ) )
				&& ! preg_match( '%^(?:https?:)?//player\.vimeo\.com/video/[0-9]+(?:[?#].*)?$%i', $src ) ) {
				continue;
			}
			$title = $tags->get_attribute( 'title' );
			SchemaCollector::add( $src, '', is_string( $title ) ? $title : '' );
		}
		return $html;
	}

	/**
	 * Inject CTA overlay settings into Gutenberg block output at render.
	 *
	 * @since 2.4.0
	 */
	public function render_block_add_cta( $block_content, $block ) {
		if ( false !== stripos( $block_content, 'data-swarm-setup' ) ) {
			return $block_content;
		}

		$setup_attr = OverlayMarkup::setup_attr( $block['attrs'] ?? [], $this->settings );
		if ( '' === $setup_attr ) {
			return $block_content;
		}

		// preg_replace_callback: the JSON is author-controlled text — as a
		// preg_replace() replacement string, `$`+digit in it would be eaten
		// as a backreference ("Get $5 off" → "Get  off").
		$replaced = preg_replace_callback(
			'/<smartvideo\b/i',
			static function () use ( $setup_attr ) {
				return '<smartvideo data-swarm-setup="' . $setup_attr . '"';
			},
			$block_content,
			1
		);

		return null !== $replaced ? $replaced : $block_content;
	}

	/**
	 * Wrap the Gutenberg block's <smartvideo> tag in the poster facade.
	 *
	 * @since 2.4.0
	 */
	public function render_block_add_facade( $block_content, $block ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- render_block_{block-name} filter signature registered with accepted_args=2; WP always passes (content, block).
		$close  = strripos( $block_content, '</smartvideo>' );
		$offset = 0;
		do {
			if ( false === $close || ! preg_match( '/<smartvideo\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i', $block_content, $open, PREG_OFFSET_CAPTURE, $offset ) ) {
				return $block_content;
			}
			$offset   = $open[0][1] + 1;
			$open_end = $open[0][1] + strlen( $open[0][0] );
		} while ( $open_end > $close );
		$opening_tag = $open[0][0];
		$tag_end     = stripos( $block_content, '</smartvideo>', $open_end ) + strlen( '</smartvideo>' );
		$tag         = substr( $block_content, $open[0][1], $tag_end - $open[0][1] );
		// On a second pass, neither the facade nor the fixed-size box should be nested.
		if ( preg_match( '/^<smartvideo\s+data-swarm-no-poster\b/i', $opening_tag )
			|| preg_match( '/<span class="sv-fixed"[^>]*>$/', substr( $block_content, 0, $open[0][1] ) ) ) {
			return $block_content;
		}

		$src = preg_match( '/\ssrc="([^"]*)"/i', $opening_tag, $m ) ? $m[1] : '';
		if ( '' === trim( $src ) ) {
			return $block_content;
		}
		$poster = preg_match( '/\sposter="([^"]*)"/i', $opening_tag, $m ) ? $m[1] : '';
		$width  = preg_match( '/\swidth="([^"]*)"/i', $opening_tag, $m ) ? $m[1] : '';
		$height = preg_match( '/\sheight="([^"]*)"/i', $opening_tag, $m ) ? $m[1] : '';
		// The block's save() serializes the boolean attr as autoplay="" — match
		// both the bare and empty-value forms.
		$autoplay   = (bool) preg_match( '/\sautoplay(?:="[^"]*")?(?=[\s>])/i', $opening_tag );
		$responsive = (bool) preg_match( '/\sclass="(?:[^"]*\s)?swarm-fluid[\s"]/i', $opening_tag );

		$wrapped = Facade::wrap(
			$tag,
			[
				'src'        => $src,
				'poster'     => $poster,
				'width'      => $width,
				'height'     => $height,
				'autoplay'   => $autoplay,
				'responsive' => $responsive,
			],
			$this->settings
		);
		if ( $wrapped === $tag && ! $responsive ) {
			$wrapped = self::fixed_size_box( $tag, $width, $height );
		}
		if ( $wrapped === $tag ) {
			return $block_content;
		}

		return str_replace( $tag, $wrapped, $block_content );
	}

	/**
	 * Run version-gated upgrade migration.
	 *
	 * @since 2.4.0
	 */
	private function run_upgrade_migration() {
		$stored_version = get_option( 'smartvideo_version' );
		if ( ! $stored_version || version_compare( $stored_version, self::DB_VERSION, '<' ) ) {
			$beta_val = get_option( 'swarmify_toggle_beta_player' );
			if ( false !== $beta_val ) {
				update_option( 'swarmify_toggle_beta_player', 'off' );
			}

			// Staged rollout: the upgrade parks everyone on the legacy player
			// and lets them opt into the new one. Beta users already chose the
			// new player, so they are not sent back.
			update_option( 'swarmify_toggle_legacy_player', 'on' === $beta_val ? 'off' : 'on' );
			// swarmify_status exists on every install after its first
			// activation; fresh installs never reach here because the
			// Activator stamps smartvideo_version (see DB_VERSION).
			if ( false !== get_option( 'swarmify_status' ) ) {
				update_option( 'smartvideo_show_player_notice', 1 );
			}
			update_option( 'smartvideo_version', self::DB_VERSION );
		}
	}

	/**
	 * Show the one-time player-update notice to admins who haven't dismissed it.
	 *
	 * @since 2.4.0
	 */
	public function maybe_show_player_notice() {
		$screen = get_current_screen();
		if ( $screen && 'toplevel_page_SmartVideo' === $screen->id ) {
			return;
		}
		if ( ! Admin::player_notice_pending() ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible" data-smartvideo-notice="player" data-nonce="<?php echo esc_attr( wp_create_nonce( 'smartvideo_dismiss_notice' ) ); ?>">
			<p>
			<?php
			// The same migration that sets this flag moves ex-beta sites to the new
			// player, so the two cohorts need opposite copy.
			if ( 'on' === $this->settings->get( 'swarmify_toggle_legacy_player' ) ) {
				/* translators: 1: opening <a> tag, 2: closing </a> */
				$message = __( 'SmartVideo still plays your videos on the classic player, so nothing has changed on your site. A faster new player is ready: set Player → Version to Stable. %1$sOpen player settings%2$s', 'swarmify' );
			} else {
				/* translators: 1: opening <a> tag, 2: closing </a> */
				$message = __( 'SmartVideo now plays your videos on the new player you tested as the beta. To go back to the classic player, set Player → Version to Legacy. %1$sOpen player settings%2$s', 'swarmify' );
			}
			printf(
				esc_html( $message ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=SmartVideo.php#sv-group-player' ) ) . '">',
				'</a>'
			);
			?>
			</p>
		</div>
		<?php
		Admin::print_notice_dismiss_script();
	}

	/**
	 * Persist per-user dismissal of a SmartVideo notice (the player update, auto-conversion suggestion, review request, setup reminder, or no-video reminder).
	 *
	 * Responds with JSON success only once the dismissal is stored, so callers can tell a saved choice from a failed one.
	 *
	 * @since 2.4.0
	 */
	public function dismiss_notice() {
		check_ajax_referer( 'smartvideo_dismiss_notice' );
		$notice = isset( $_POST['notice'] ) ? sanitize_key( wp_unslash( $_POST['notice'] ) ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! in_array( $notice, array( 'player', 'autoconvert', 'review', 'setup', 'novideo' ), true ) ) {
			wp_send_json_error( null, 403 );
		}
		$user_id  = get_current_user_id();
		$meta_key = 'smartvideo_' . $notice . '_notice_dismissed';
		// update_user_meta() also returns false when the value is already stored.
		if ( false === update_user_meta( $user_id, $meta_key, 1 ) && ! get_user_meta( $user_id, $meta_key, true ) ) {
			wp_send_json_error( null, 500 );
		}
		wp_send_json_success();
	}

	/**
	 * Register the SmartVideo widget with WordPress.
	 *
	 * @return void
	 */
	public function load_widget() {
		register_widget( 'Swarmify\Smartvideo\AdminWidget' );
	}
}
