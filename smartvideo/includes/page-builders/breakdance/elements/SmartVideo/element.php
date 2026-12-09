<?php
/**
 * SmartVideo element for Breakdance and Oxygen 6.
 *
 * @package Swarmify\Breakdance
 */

namespace Swarmify\Breakdance;

use function Breakdance\Elements\c;

class SmartVideo extends \Breakdance\Elements\Element {

	public static function availableIn() {
		return array( 'breakdance', 'oxygen' );
	}

	/**
	 * Node type Breakdance stores in the saved tree.
	 *
	 * @return string
	 */
	public static function slug() {
		return __CLASS__;
	}

	/**
	 * Label shown in the Breakdance add panel.
	 *
	 * @return string
	 */
	public static function name() {
		return 'SmartVideo';
	}

	/**
	 * Add-panel bucket. Only Breakdance's eight registered slugs are visible.
	 *
	 * @return string
	 */
	public static function category() {
		return 'basic';
	}

	/**
	 * Base CSS class the per-node design-control selector is built from.
	 *
	 * @return string
	 */
	public static function className() {
		return 'bde-smartvideo';
	}

	/**
	 * Add-panel icon. A string that is not a built-in icon component name is
	 * treated as raw SVG (Element Studio labels this field "SVG code for icon").
	 *
	 * @return string
	 */
	public static function uiIcon() {
		return '<svg viewBox="-1 -1 49 49" xmlns="http://www.w3.org/2000/svg"><path d="M23.04 0l21 11.52v23.04l-21 11.52-21-11.52V11.52L23.05 0z" fill="#ffd84d" stroke="#6b5500" stroke-width="2" stroke-linejoin="round"/><path d="M15.52 13.43c0-2.01 1.32-2.88 2.93-1.93l17.05 9.92c1.62.94 1.62 2.46 0 3.4l-17.05 9.93c-1.61.94-2.93.07-2.93-1.93v-19.4z" fill="#333"/></svg>';
	}

	/**
	 * Twig source (not a path) for the element's inner HTML.
	 *
	 * @return string
	 */
	public static function template() {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Breakdance reads element templates off disk this way; WP_Filesystem is not initialized this early.
		return file_get_contents( __DIR__ . '/html.twig' );
	}

	/**
	 * Twig source for the per-node stylesheet the design controls drive.
	 *
	 * @return string
	 */
	public static function cssTemplate() {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Breakdance reads element templates off disk this way; WP_Filesystem is not initialized this early.
		return file_get_contents( __DIR__ . '/css.twig' );
	}

	/**
	 * Content-tab controls. Saved at properties.content.<section>.<slug>.
	 *
	 * @return array
	 */
	public static function contentControls() {
		$items = array();
		foreach ( \Swarmify\Smartvideo\AspectRatio::get_options() as $value => $label ) {
			$items[] = array(
				'text'  => $label,
				'value' => $value,
			);
		}

		$custom_ratio_only = array(
			'path'    => 'content.smartvideo.aspect_ratio',
			'operand' => 'equals',
			'value'   => 'custom',
		);

		// io-ts rejects a condition missing 'value' or a flat AND-pair — either blanks the builder.
		$overlay_enabled_is_true = array(
			'path'    => 'content.cta.overlay_enabled',
			'operand' => 'is set',
			'value'   => '',
		);

		// Inverted because Breakdance shows an unset toggle as off, and an element saved before this control existed has a background.
		$overlay_bg_is_shown = array(
			'path'    => 'content.cta.overlay_bg_hidden',
			'operand' => 'is not set',
			'value'   => '',
		);

		$overlay_bg_active = array(
			array( $overlay_enabled_is_true, $overlay_bg_is_shown ),
		);

		$cta_gate = \Swarmify\Smartvideo\CtaGate::resolve( self::is_builder_panel_request() );

		return array(
			c(
				'smartvideo',
				__( 'SmartVideo', 'swarmify' ),
				array(
					c(
						'url',
						__( 'Video URL', 'swarmify' ),
						array(),
						array(
							'type'        => 'text',
							'layout'      => 'vertical',
							'placeholder' => __( 'https://www.youtube.com/watch?v=... or any video URL', 'swarmify' ),
						),
						false,
						false,
						array(),
						array(
							'accepts' => 'string',
							'proOnly' => false,
						)
					),
					// Breakdance's control schema has no help or description option; a message control is its native hint.
					c(
						'url_help',
						'',
						array(),
						array(
							'type'           => 'message',
							'layout'         => 'vertical',
							'noLabel'        => true,
							'messageOptions' => array(
								'text' => esc_html__( 'To use a file from your Media Library, clear this field.', 'swarmify' ),
							),
						),
						false,
						false,
						array()
					),
					c(
						'media',
						__( 'Choose from Media Library', 'swarmify' ),
						array(),
						array(
							'type'         => 'wpmedia',
							'layout'       => 'vertical',
							'mediaOptions' => array(
								'acceptedFileTypes' => array( 'video' ),
								'multiple'          => false,
							),
							'condition'    => array(
								'path'    => 'content.smartvideo.url',
								'operand' => 'is not set',
								'value'   => '',
							),
						),
						false,
						false,
						array(),
						array(
							'accepts' => 'video',
							'proOnly' => false,
						)
					),
					c(
						'title',
						__( 'Video title', 'swarmify' ),
						array(),
						array(
							'type'   => 'text',
							'layout' => 'vertical',
						),
						false,
						false,
						array(),
						array(
							'accepts' => 'string',
							'proOnly' => false,
						)
					),
					c(
						'title_help',
						'',
						array(),
						array(
							'type'           => 'message',
							'layout'         => 'vertical',
							'noLabel'        => true,
							'messageOptions' => array(
								'text' => esc_html__( "Used in this video's search-engine markup. Leave blank to use the page title.", 'swarmify' ),
							),
						),
						false,
						false,
						array()
					),
					c(
						'poster',
						__( 'Poster image', 'swarmify' ),
						array(),
						array(
							'type'         => 'wpmedia',
							'layout'       => 'vertical',
							'mediaOptions' => array(
								'acceptedFileTypes' => array( 'image' ),
								'multiple'          => false,
							),
						),
						false,
						false,
						array(),
						array(
							'accepts' => 'image_url',
							'proOnly' => false,
						)
					),
					c(
						'poster_url',
						__( 'Poster URL', 'swarmify' ),
						array(),
						array(
							'type'        => 'text',
							'layout'      => 'vertical',
							'placeholder' => 'https://example.com/poster.jpg',
						),
						false,
						false,
						array(),
						array(
							'accepts' => 'string',
							'proOnly' => false,
						)
					),
					c(
						'aspect_ratio',
						__( 'Aspect ratio', 'swarmify' ),
						array(),
						array(
							'type'   => 'dropdown',
							'layout' => 'inline',
							'items'  => $items,
						),
						false,
						false,
						array()
					),
					c(
						'width',
						__( 'Width', 'swarmify' ),
						array(),
						array(
							'type'      => 'number',
							'layout'    => 'inline',
							'condition' => $custom_ratio_only,
						),
						false,
						false,
						array()
					),
					c(
						'height',
						__( 'Height', 'swarmify' ),
						array(),
						array(
							'type'      => 'number',
							'layout'    => 'inline',
							'condition' => $custom_ratio_only,
						),
						false,
						false,
						array()
					),
				),
				array(
					'type'   => 'section',
					'layout' => 'vertical',
				),
				false,
				false,
				array()
			),
			c(
				'playback',
				__( 'Playback', 'swarmify' ),
				array(
					self::toggle( 'autoplay', __( 'Autoplay', 'swarmify' ) ),
					self::toggle( 'muted', __( 'Muted', 'swarmify' ) ),
					self::toggle( 'loop', __( 'Loop', 'swarmify' ) ),
					self::toggle( 'controls', __( 'Controls', 'swarmify' ) ),
					self::toggle( 'playsinline', __( 'Play inline', 'swarmify' ) ),
					self::toggle( 'responsive', __( 'Responsive', 'swarmify' ) ),
				),
				array(
					'type'   => 'section',
					'layout' => 'vertical',
				),
				false,
				false,
				array()
			),
			c(
				'captions',
				__( 'Captions', 'swarmify' ),
				array(
					c(
						'tracks',
						__( 'Tracks', 'swarmify' ),
						array(
							c(
								'src',
								__( 'WebVTT file', 'swarmify' ),
								array(),
								array(
									'type'         => 'wpmedia',
									'layout'       => 'vertical',
									'mediaOptions' => array(
										'multiple' => false,
									),
								),
								false,
								false,
								array()
							),
							c( 'srclang', __( 'Language', 'swarmify' ), array(), array(
								'type'   => 'text',
								'layout' => 'vertical',
							), false, false, array() ),
							c( 'label', __( 'Label', 'swarmify' ), array(), array(
								'type'   => 'text',
								'layout' => 'vertical',
							), false, false, array() ),
							c(
								'kind',
								__( 'Kind', 'swarmify' ),
								array(),
								array(
									'type'   => 'dropdown',
									'layout' => 'vertical',
									'items'  => array(
										array(
											'text'  => __( 'Captions', 'swarmify' ),
											'value' => 'captions',
										),
										array(
											'text'  => __( 'Subtitles', 'swarmify' ),
											'value' => 'subtitles',
										),
									),
								),
								false,
								false,
								array()
							),
							self::toggle( 'default', __( 'Default', 'swarmify' ) ),
						),
						array(
							'type'            => 'repeater',
							'layout'          => 'vertical',
							'repeaterOptions' => array(
								'titleTemplate' => '{label}',
								'defaultTitle'  => __( 'Caption track', 'swarmify' ),
								'buttonName'    => __( 'Add track', 'swarmify' ),
							),
						),
						false,
						false,
						array()
					),
				),
				array(
					'type'   => 'section',
					'layout' => 'vertical',
				),
				false,
				false,
				array()
			),
			c(
				'cta',
				__( 'Call to action', 'swarmify' ),
				array_merge(
					self::gate_band( $cta_gate ),
					array(
						c(
							'overlay_enabled',
							__( 'Enable call to action', 'swarmify' ),
							array(),
							array(
								'type'   => 'toggle',
								'layout' => 'inline',
								'help'   => __( 'Show a text or link overlay on this video.', 'swarmify' ),
							),
							false,
							false,
							array()
						),
					),
					$cta_gate['disabled'] ? array() : array(
						c(
							'overlay_text',
							__( 'Text', 'swarmify' ),
							array(),
							array(
								'type'      => 'text',
								'layout'    => 'vertical',
								'help'      => __( 'Plain text only, 200 characters max.', 'swarmify' ),
								'condition' => $overlay_enabled_is_true,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_url',
							__( 'Link URL (optional)', 'swarmify' ),
							array(),
							array(
								'type'        => 'text',
								'layout'      => 'vertical',
								'placeholder' => 'https://example.com/sale',
								'help'        => __( 'Opens in a new tab. Leave blank for text-only. Very long URLs are shortened when the video renders.', 'swarmify' ),
								'condition'   => $overlay_enabled_is_true,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_color',
							__( 'Text color', 'swarmify' ),
							array(),
							array(
								'type'      => 'color',
								'layout'    => 'inline',
								'condition' => $overlay_enabled_is_true,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_align',
							__( 'Position', 'swarmify' ),
							array(),
							array(
								'type'      => 'dropdown',
								'layout'    => 'inline',
								'items'     => array(
									array(
										'text'  => __( 'Top', 'swarmify' ),
										'value' => 'top',
									),
									array(
										'text'  => __( 'Top left', 'swarmify' ),
										'value' => 'top-left',
									),
									array(
										'text'  => __( 'Top right', 'swarmify' ),
										'value' => 'top-right',
									),
									array(
										'text'  => __( 'Bottom', 'swarmify' ),
										'value' => 'bottom',
									),
									array(
										'text'  => __( 'Bottom left', 'swarmify' ),
										'value' => 'bottom-left',
									),
									array(
										'text'  => __( 'Bottom right', 'swarmify' ),
										'value' => 'bottom-right',
									),
								),
								'condition' => $overlay_enabled_is_true,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_start',
							__( 'Show from', 'swarmify' ),
							array(),
							array(
								'type'      => 'dropdown',
								'layout'    => 'inline',
								'items'     => array(
									array(
										'text'  => __( 'On play', 'swarmify' ),
										'value' => 'play',
									),
									array(
										'text'  => __( '3 seconds', 'swarmify' ),
										'value' => '3',
									),
									array(
										'text'  => __( '5 seconds', 'swarmify' ),
										'value' => '5',
									),
									array(
										'text'  => __( '10 seconds', 'swarmify' ),
										'value' => '10',
									),
								),
								'condition' => $overlay_enabled_is_true,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_end',
							__( 'Hide after', 'swarmify' ),
							array(),
							array(
								'type'      => 'dropdown',
								'layout'    => 'inline',
								'items'     => array(
									array(
										'text'  => __( 'Until end', 'swarmify' ),
										'value' => '',
									),
									array(
										'text'  => __( '10 seconds', 'swarmify' ),
										'value' => '10',
									),
									array(
										'text'  => __( '15 seconds', 'swarmify' ),
										'value' => '15',
									),
									array(
										'text'  => __( '20 seconds', 'swarmify' ),
										'value' => '20',
									),
								),
								'help'      => __( 'Ignored when it is at or before the show-from time.', 'swarmify' ),
								'condition' => $overlay_enabled_is_true,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_bg_hidden',
							__( 'Hide background', 'swarmify' ),
							array(),
							array(
								'type'      => 'toggle',
								'layout'    => 'inline',
								'help'      => __( 'Show the text without a solid background behind it.', 'swarmify' ),
								'condition' => $overlay_enabled_is_true,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_bg_color',
							__( 'Background color', 'swarmify' ),
							array(),
							array(
								'type'      => 'color',
								'layout'    => 'inline',
								'condition' => $overlay_bg_active,
							),
							false,
							false,
							array()
						),
						c(
							'overlay_bg_opacity',
							__( 'Background opacity', 'swarmify' ),
							array(),
							array(
								'type'         => 'number',
								'layout'       => 'inline',
								'rangeOptions' => array(
									'min'  => 0,
									'max'  => 100,
									'step' => 1,
								),
								'condition'    => $overlay_bg_active,
							),
							false,
							false,
							array()
						),
					)
				),
				array(
					'type'   => 'section',
					'layout' => 'vertical',
				),
				false,
				false,
				array()
			),
		);
	}

	/**
	 * Design-tab controls.
	 *
	 * @return array
	 */
	public static function designControls() {
		return array(
			c(
				'container',
				__( 'Container', 'swarmify' ),
				array(
					self::unit( 'width', __( 'Width', 'swarmify' ) ),
					c(
						'align',
						__( 'Align', 'swarmify' ),
						array(),
						array(
							'type'   => 'dropdown',
							'layout' => 'inline',
							'items'  => array(
								array(
									'text'  => __( 'Left', 'swarmify' ),
									'value' => 'left',
								),
								array(
									'text'  => __( 'Center', 'swarmify' ),
									'value' => 'center',
								),
								array(
									'text'  => __( 'Right', 'swarmify' ),
									'value' => 'right',
								),
							),
						),
						true,
						false,
						array()
					),
				),
				array( 'type' => 'section' ),
				false,
				false,
				array()
			),
			c(
				'spacing',
				__( 'Spacing', 'swarmify' ),
				array(
					self::unit( 'margin_top', __( 'Margin top', 'swarmify' ) ),
					self::unit( 'margin_bottom', __( 'Margin bottom', 'swarmify' ) ),
				),
				array(
					'type'           => 'section',
					'sectionOptions' => array( 'type' => 'popout' ),
				),
				false,
				false,
				array()
			),
		);
	}

	/**
	 * Property values a freshly dropped element starts with.
	 *
	 * Defaults are snapshotted at drop time, so changing the site-wide settings
	 * later leaves placed elements alone.
	 *
	 * @return array
	 */
	public static function defaultProperties() {
		return array(
			'content' => array(
				'smartvideo' => array(
					'aspect_ratio' => '16:9',
					'width'        => 1280,
					'height'       => 720,
				),
				'playback'   => \Swarmify\Smartvideo\Settings::create()->playback_defaults(),
				'cta'        => array(
					'overlay_enabled'    => false,
					'overlay_text'       => '',
					'overlay_url'        => '',
					'overlay_color'      => '#ffffff',
					'overlay_align'      => 'bottom',
					'overlay_start'      => '3',
					'overlay_end'        => '',
					'overlay_bg_color'   => '#000000',
					'overlay_bg_opacity' => 75,
				),
			),
		);
	}

	/**
	 * Property changes that re-run ssr.php in the builder canvas.
	 *
	 * @return array
	 */
	public static function propertyPathsToSsrElementWhenValueChanges() {
		return array( 'content.smartvideo', 'content.playback', 'content.cta' );
	}

	private static function gate_band( array $gate ) {
		if ( ! $gate['disabled'] ) {
			return array();
		}

		// A control cannot carry a stylesheet, so the band brings its own.
		$style = <<<'CSS'
<style>
.breakdance-message-control:has(.sv-cta-gate) {
	margin: 0 -18px 16px;
	padding: 12px 18px 14px;
	border-bottom: 1px solid #e2e8f0;
	background: #f8fafc;
}
.sv-cta-gate {
	margin: 0;
	color: #334155;
	font-size: 12px;
	font-weight: 400;
	line-height: 1.55;
}
.sv-cta-gate a {
	color: #8a6d00;
	text-decoration: underline;
}
.sv-cta-gate a:hover,
.sv-cta-gate a:active {
	color: #6b5500;
}
.sv-cta-gate a:focus-visible {
	border-radius: 4px;
	outline: 2px solid #6b5500;
	outline-offset: 2px;
}
.v-theme--dark .breakdance-message-control:has(.sv-cta-gate) {
	border-bottom-color: #2a3548;
	background: #0d1523;
}
.v-theme--dark .sv-cta-gate {
	color: #c3ccdb;
}
.v-theme--dark .sv-cta-gate a {
	color: #ffd257;
}
.v-theme--dark .sv-cta-gate a:hover,
.v-theme--dark .sv-cta-gate a:active {
	color: #ffe27a;
}
.v-theme--dark .sv-cta-gate a:focus-visible {
	outline-color: #ffd84d;
}
[data-test-id="control-content-cta-overlay_enabled"] {
	opacity: .55;
	pointer-events: none;
}
</style>
CSS;

		return array(
			c(
				'gate',
				'',
				array(),
				array(
					'type'           => 'message',
					'layout'         => 'vertical',
					'noLabel'        => true,
					'messageOptions' => array(
						'text' => $style . '<p class="sv-cta-gate">' . \Swarmify\Smartvideo\CtaGate::html( $gate ) . '</p>',
					),
				),
				false,
				false,
				array()
			),
		);
	}

	private static function is_builder_panel_request() {
		// Element definitions are walked outside the builder too; only these two AJAX actions paint the panel.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Routing check only; Breakdance verifies its own AJAX nonce before the handler runs.
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';

		return 'breakdance_load_builder_elements' === $action || 'breakdance_load_document' === $action;
	}

	/**
	 * Build one inline playback toggle.
	 *
	 * @param  string $slug  Property slug under content.playback.
	 * @param  string $label Control label.
	 * @return array
	 */
	private static function toggle( $slug, $label ) {
		return c(
			$slug,
			$label,
			array(),
			array(
				'type'   => 'toggle',
				'layout' => 'inline',
			),
			false,
			false,
			array()
		);
	}

	/**
	 * Build one breakpoint-aware unit control for the design tab.
	 *
	 * @param  string $slug  Property slug.
	 * @param  string $label Control label.
	 * @return array
	 */
	private static function unit( $slug, $label ) {
		return c(
			$slug,
			$label,
			array(),
			array(
				'type'   => 'unit',
				'layout' => 'inline',
			),
			true,
			false,
			array()
		);
	}
}
