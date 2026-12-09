<?php

class SMARTVIDEO_DiviBuilder extends DiviExtension {

	/**
	 * The gettext domain for the extension's translations.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	public $gettext_domain = 'swarmify';

	/**
	 * The extension's WP Plugin name.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	public $name = 'divi-builder';

	/**
	 * The extension's version
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	public $version = '1.0.0';

	/**
	 * SMARTVIDEO_DiviBuilder constructor.
	 *
	 * @param string $name
	 * @param array  $args
	 */
	public function __construct( $name = 'divi-builder', $args = array() ) {
		$this->plugin_dir     = plugin_dir_path( __FILE__ );
		$this->plugin_dir_url = plugin_dir_url( $this->plugin_dir );

		parent::__construct( $name, $args );

		$this->_bundle_dependencies['builder'][] = 'wp-i18n';
		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_set_script_translations( 'divi-builder-builder-bundle', 'swarmify' );
			},
			102
		);

		add_action( 'wp_head', array( $this, 'pass_status_to_builder' ), 1 );
	}

	/**
	 * Print SmartVideo status data into <head> so the Divi builder JS can read it.
	 *
	 * @return void
	 */
	public function pass_status_to_builder() {
		if ( ! et_core_is_fb_enabled() ) {
			return;
		}
		printf(
			'<script>window.smartvideoBlockData = Object.assign(window.smartvideoBlockData || {}, %s);</script>',
			wp_json_encode(
				array(
					'isActive'    => \Swarmify\Smartvideo\Settings::create()->is_active(),
					'settingsUrl' => admin_url( 'admin.php?page=SmartVideo.php' ),
				),
				JSON_HEX_TAG
			)
		);
	}
}

new SMARTVIDEO_DiviBuilder();
