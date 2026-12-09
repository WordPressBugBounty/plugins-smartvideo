<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SmartVideo extends FLBuilderModule {
	/**
	 * Register the SmartVideo Beaver Builder module with FLBuilderModule.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'name'            => __( 'SmartVideo', 'swarmify' ),
				'description'     => __( 'Effortless, unlimited video player', 'swarmify' ),
				// 'group'           => __( 'SmartVideo', 'swarmify' ),
				'category'        => __( 'Basic', 'swarmify' ),
				'icon'            => '<svg width="40" height="40" viewBox="-1 -1 49 49" xmlns="http://www.w3.org/2000/svg"><path d="M23.04 0l21 11.52v23.04l-21 11.52-21-11.52V11.52L23.05 0z" fill="#ffd84d" stroke="#6b5500" stroke-width="2" stroke-linejoin="round"/><path d="M15.52 13.43c0-2.01 1.32-2.88 2.93-1.93l17.05 9.92c1.62.94 1.62 2.46 0 3.4l-17.05 9.93c-1.61.94-2.93.07-2.93-1.93v-19.4z" fill="#333"/></svg>',
				'editor_export'   => true, // Defaults to true and can be omitted.
				'enabled'         => true, // Defaults to true and can be omitted.
				'partial_refresh' => false, // Defaults to false and can be omitted.
			)
		);
	}

	/** Modules saved before aspect_ratio existed keep their stored size; Beaver ignores the return value, so $settings is mutated in place. */
	public function filter_raw_settings_defaults( $settings, $defaults ) {
		if ( ! isset( $settings->aspect_ratio ) && ( isset( $settings->width ) || isset( $settings->height ) ) ) {
			$settings->aspect_ratio = 'custom';
		}

		if ( property_exists( $settings, 'video_url' ) ) {
			return $settings;
		}

		$video_type = isset( $settings->video_type ) ? $settings->video_type : '';

		switch ( $video_type ) {
			case 'media_library':
				if ( ! empty( $settings->video ) && class_exists( 'FLBuilderPhoto' ) ) {
					$photo = FLBuilderPhoto::get_attachment_data( $settings->video );
					if ( $photo && ! empty( $photo->url ) ) {
						$settings->video_url = $photo->url;
					}
				}
				break;
			case 'youtube':
				$settings->video_url = isset( $settings->youtube ) ? $settings->youtube : '';
				break;
			case 'vimeo':
				$settings->video_url = isset( $settings->vimeo ) ? $settings->vimeo : '';
				break;
			case 'swarmify_url':
				$settings->video_url = isset( $settings->swarmify_url ) ? $settings->swarmify_url : '';
				break;
			case 'other_source':
				$settings->video_url = isset( $settings->other_source ) ? $settings->other_source : '';
				break;
		}

		if ( ! empty( $settings->video_url ) ) {
			foreach ( array( 'video_type', 'youtube', 'vimeo', 'swarmify_url', 'other_source', 'video' ) as $legacy_key ) {
				if ( property_exists( $settings, $legacy_key ) ) {
					$settings->$legacy_key = '';
				}
			}
		}

		return $settings;
	}

	/** The module registers on `init`, where FLBuilderModel::is_builder_active() cannot answer yet. */
	public static function cta_gate_field() {
		$gate = \Swarmify\Smartvideo\CtaGate::resolve( isset( $_GET['fl_builder'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only builder-UI detection, no state change.

		if ( ! $gate['disabled'] ) {
			return array();
		}

		return array(
			'cta_gate' => array(
				'type'    => 'raw',
				'content' => '<p class="sv-cta-gate">' . \Swarmify\Smartvideo\CtaGate::html( $gate ) . '</p>',
			),
		);
	}
}

$cta_fields  = SmartVideo::cta_gate_field();
$cta_fields += array(
	'overlay_enabled'    => array(
		'type'    => 'select',
		'label'   => __( 'Enable call to action', 'swarmify' ),
		'help'    => __( 'Show a text or link overlay on this video.', 'swarmify' ),
		'default' => '0',
		'options' => array(
			'0' => __( 'No', 'swarmify' ),
			'1' => __( 'Yes', 'swarmify' ),
		),
		'toggle'  => array(
			'1' => array(
				'fields' => array(
					'overlay_text',
					'overlay_url',
					'overlay_color',
					'overlay_align',
					'overlay_start',
					'overlay_end',
					'overlay_bg',
					'overlay_bg_color',
					'overlay_bg_opacity',
				),
			),
		),
	),
	'overlay_text'       => array(
		'type'      => 'text',
		'label'     => __( 'Text', 'swarmify' ),
		'help'      => __( 'Plain text only, 200 characters max.', 'swarmify' ),
		'maxlength' => 200,
	),
	'overlay_url'        => array(
		'type'        => 'text',
		'label'       => __( 'Link URL (optional)', 'swarmify' ),
		'placeholder' => 'https://example.com/sale',
		'help'        => __( 'Opens in a new tab. Leave blank for text-only. Very long URLs are shortened when the video renders.', 'swarmify' ),
	),
	'overlay_color'      => array(
		'type'       => 'color',
		'label'      => __( 'Text color', 'swarmify' ),
		'default'    => 'ffffff',
		'show_reset' => true,
	),
	'overlay_align'      => array(
		'type'    => 'select',
		'label'   => __( 'Position', 'swarmify' ),
		'default' => 'bottom',
		'options' => array(
			'top'          => __( 'Top', 'swarmify' ),
			'top-left'     => __( 'Top left', 'swarmify' ),
			'top-right'    => __( 'Top right', 'swarmify' ),
			'bottom'       => __( 'Bottom', 'swarmify' ),
			'bottom-left'  => __( 'Bottom left', 'swarmify' ),
			'bottom-right' => __( 'Bottom right', 'swarmify' ),
		),
	),
	'overlay_start'      => array(
		'type'    => 'select',
		'label'   => __( 'Show from', 'swarmify' ),
		'default' => '3',
		'options' => array(
			'play' => __( 'On play', 'swarmify' ),
			'3'    => __( '3 seconds', 'swarmify' ),
			'5'    => __( '5 seconds', 'swarmify' ),
			'10'   => __( '10 seconds', 'swarmify' ),
		),
	),
	'overlay_end'        => array(
		'type'    => 'select',
		'label'   => __( 'Hide after', 'swarmify' ),
		'help'    => __( 'Ignored when it is at or before the show-from time.', 'swarmify' ),
		'default' => '',
		'options' => array(
			''   => __( 'Until end', 'swarmify' ),
			'10' => __( '10 seconds', 'swarmify' ),
			'15' => __( '15 seconds', 'swarmify' ),
			'20' => __( '20 seconds', 'swarmify' ),
		),
	),
	'overlay_bg'         => array(
		'type'    => 'select',
		'label'   => __( 'Background', 'swarmify' ),
		'help'    => __( 'Show a solid background behind the text.', 'swarmify' ),
		'default' => '1',
		'options' => array(
			'0' => __( 'No', 'swarmify' ),
			'1' => __( 'Yes', 'swarmify' ),
		),
	),
	'overlay_bg_color'   => array(
		'type'       => 'color',
		'label'      => __( 'Background color', 'swarmify' ),
		'default'    => '000000',
		'show_reset' => true,
	),
	'overlay_bg_opacity' => array(
		'type'    => 'unit',
		'label'   => __( 'Background opacity', 'swarmify' ),
		'default' => '75',
		'slider'  => array(
			'min'  => 0,
			'max'  => 100,
			'step' => 1,
		),
	),
);

add_filter(
	'fl_builder_custom_fields',
	static function ( $fields ) {
		$fields['smartvideo-caption-file'] = __DIR__ . '/includes/caption-file.php';
		return $fields;
	}
);

FLBuilder::register_settings_form(
	'smartvideo-caption',
	array(
		'title' => __( 'Caption track', 'swarmify' ),
		'tabs'  => array(
			'general' => array(
				'title'    => __( 'General', 'swarmify' ),
				'sections' => array(
					'track' => array(
						'fields' => array(
							'src'     => array(
								'label' => __( 'WebVTT file URL', 'swarmify' ),
								'type'  => 'smartvideo-caption-file',
							),
							'srclang' => array(
								'label' => __( 'Language', 'swarmify' ),
								'type'  => 'text',
							),
							'label'   => array(
								'label' => __( 'Label', 'swarmify' ),
								'type'  => 'text',
							),
							'kind'    => array(
								'label'   => __( 'Kind', 'swarmify' ),
								'type'    => 'select',
								'default' => 'subtitles',
								'options' => array(
									'captions'  => __( 'Captions', 'swarmify' ),
									'subtitles' => __( 'Subtitles', 'swarmify' ),
								),
							),
							'default' => array(
								'label'   => __( 'Default', 'swarmify' ),
								'type'    => 'select',
								'default' => 'false',
								'options' => array(
									'false' => __( 'No', 'swarmify' ),
									'true'  => __( 'Yes', 'swarmify' ),
								),
							),
						),
					),
				),
			),
		),
	)
);

$playback_defaults = \Swarmify\Smartvideo\Settings::create()->playback_defaults();

/**
 * Register the module and its form settings.
 */
FLBuilder::register_module(
	'SmartVideo',
	array(
		'general'       => array(
			'title'    => __( 'General', 'swarmify' ),
			'sections' => array(
				'general' => array(
					'title'  => '',
					'fields' => array(
						'video_url'       => array(
							'type'        => 'text',
							'label'       => __( 'Video URL', 'swarmify' ),
							'placeholder' => __( 'https://www.youtube.com/watch?v=... or any video URL', 'swarmify' ),
							'help'        => __( 'Paste a YouTube, Vimeo, Swarmify, or direct video URL. To use a file from your Media Library, clear this field.', 'swarmify' ),
						),
						'video'           => array(
							'type'        => 'video',
							'label'       => __( 'Choose from Media Library', 'swarmify' ),
							'help'        => __( 'A video in the MP4 format. Most modern browsers support this format.', 'swarmify' ),
							'show_remove' => true,
						),
						'poster'          => array(
							'type'    => 'select',
							'label'   => __( 'Poster source', 'swarmify' ),
							'options' => array(
								'none'          => __( 'Automatic', 'swarmify' ),
								'media_library' => __( 'Media library', 'swarmify' ),
								'other_source'  => __( 'Other', 'swarmify' ),
							),
							'default' => 'none',
							'toggle'  => array(
								'media_library' => array(
									'fields' => array( 'poster_internal' ),
								),
								'other_source'  => array(
									'fields' => array( 'poster_external' ),
								),
							),
						),
						'poster_internal' => array(
							'type'        => 'photo',
							'show_remove' => true,
							'label'       => __( 'Poster image', 'swarmify' ),
						),
						'poster_external' => array(
							'type'        => 'text',
							'label'       => __( 'Poster URL', 'swarmify' ),
							'placeholder' => 'https://example.com/poster.jpg',
						),
					),
				),

			),
		),
		'basic_options' => array(
			'title'    => __( 'Basic options', 'swarmify' ),
			'sections' => array(
				'basic_options' => array(
					'fields' => array(
						'aspect_ratio' => array(
							'type'    => 'select',
							'label'   => __( 'Aspect Ratio', 'swarmify' ),
							'default' => '16:9',
							'options' => \Swarmify\Smartvideo\AspectRatio::get_options(),
							'toggle'  => array(
								'custom' => array(
									'fields' => array( 'width', 'height' ),
								),
							),
						),
						'width'        => array(
							'type'    => 'text',
							'label'   => __( 'Width', 'swarmify' ),
							'default' => '1280',
							'class'   => 'width',
						),
						'height'       => array(
							'type'    => 'text',
							'label'   => __( 'Height', 'swarmify' ),
							'default' => '720',
							'class'   => 'height',
						),
						'autoplay'     => array(
							'type'    => 'select',
							'label'   => __( 'Autoplay', 'swarmify' ),
							'help'    => __( "Automatically start playing when the video is visible. Most browsers require 'Muted' to be enabled.", 'swarmify' ),
							'default' => $playback_defaults['autoplay'] ? '1' : '0',
							'options' => array(
								'0' => __( 'No', 'swarmify' ),
								'1' => __( 'Yes', 'swarmify' ),
							),
							'preview' => array(
								'type' => 'none',
							),
						),
						'muted'        => array(
							'type'    => 'select',
							'label'   => __( 'Muted', 'swarmify' ),
							'help'    => __( 'Start playback with audio muted.', 'swarmify' ),
							'default' => $playback_defaults['muted'] ? '1' : '0',
							'options' => array(
								'0' => __( 'No', 'swarmify' ),
								'1' => __( 'Yes', 'swarmify' ),
							),
							'preview' => array(
								'type' => 'none',
							),
						),
						'loop'         => array(
							'type'    => 'select',
							'label'   => __( 'Loop', 'swarmify' ),
							'help'    => __( 'Restart the video automatically when it reaches the end.', 'swarmify' ),
							'default' => $playback_defaults['loop'] ? '1' : '0',
							'options' => array(
								'0' => __( 'No', 'swarmify' ),
								'1' => __( 'Yes', 'swarmify' ),
							),
							'preview' => array(
								'type' => 'none',
							),
						),
						'controls'     => array(
							'type'    => 'select',
							'label'   => __( 'Controls', 'swarmify' ),
							'help'    => __( 'Show player controls (play, pause, volume, etc.).', 'swarmify' ),
							'default' => $playback_defaults['controls'] ? '1' : '0',
							'options' => array(
								'0' => __( 'No', 'swarmify' ),
								'1' => __( 'Yes', 'swarmify' ),
							),
							'preview' => array(
								'type' => 'none',
							),
						),
						'inline'       => array(
							'type'    => 'select',
							'label'   => __( 'Play inline', 'swarmify' ),
							'help'    => __( 'Keep the video inline on iOS instead of opening in fullscreen.', 'swarmify' ),
							'default' => $playback_defaults['playsinline'] ? '1' : '0',
							'options' => array(
								'0' => __( 'No', 'swarmify' ),
								'1' => __( 'Yes', 'swarmify' ),
							),
							'preview' => array(
								'type' => 'none',
							),
						),
						'responsive'   => array(
							'type'    => 'select',
							'label'   => __( 'Responsive', 'swarmify' ),
							'help'    => __( 'Make the video responsive to fill its container width while maintaining aspect ratio.', 'swarmify' ),
							'default' => $playback_defaults['responsive'] ? '1' : '0',
							'options' => array(
								'0' => __( 'No', 'swarmify' ),
								'1' => __( 'Yes', 'swarmify' ),
							),
							'preview' => array(
								'type' => 'none',
							),
						),
					),
				),
			),
		),
		'captions'      => array(
			'title'    => __( 'Captions', 'swarmify' ),
			'sections' => array(
				'captions' => array(
					'fields' => array(
						'tracks' => array(
							'type'         => 'form',
							'label'        => __( 'Tracks', 'swarmify' ),
							'form'         => 'smartvideo-caption',
							'preview_text' => 'label',
							'multiple'     => true,
							'help'         => __( 'Use .vtt files. Cross-origin hosts must allow anonymous CORS requests.', 'swarmify' ),
						),
					),
				),
			),
		),
		'cta'           => array(
			'title'    => __( 'Call to action', 'swarmify' ),
			'sections' => array(
				'cta' => array(
					'title'  => __( 'Call to action', 'swarmify' ),
					'fields' => $cta_fields,
				),
			),
		),
	)
);
