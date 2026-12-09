<?php

namespace Swarmify\Smartvideo;

class PlayerConfig {

	/** @var Settings */
	private $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function inline_script() {
		$cdn_key            = $this->settings->get( 'swarmify_cdn_key' );
		$youtube            = $this->settings->get( 'swarmify_toggle_youtube' );
		$youtube_cc         = $this->settings->get( 'swarmify_toggle_youtube_cc' );
		$layout             = $this->settings->get( 'swarmify_toggle_layout' );
		$bgoptimize         = $this->settings->get( 'swarmify_toggle_bgvideo' );
		$theme_primarycolor = $this->settings->get( 'swarmify_theme_primarycolor' );
		$theme_button       = $this->settings->get( 'swarmify_theme_button' );
		$watermark          = $this->settings->get( 'swarmify_watermark' );
		$ads_vasturl        = $this->settings->get( 'swarmify_ads_vasturl' );

		$legacy_player = 'on' === $this->settings->get( 'swarmify_toggle_legacy_player' );

		if ( $legacy_player ) {
			$autoreplaceObject                  = new \stdClass();
			$autoreplaceObject->youtube         = ( 'on' === $youtube );
			$autoreplaceObject->youtubecaptions = ( 'on' === $youtube_cc );
			$autoreplaceObject->videotag        = ( 'on' === $bgoptimize );

			$layout_status = ( 'on' === $layout ) ? 'iframe' : 'video';

			$themeObject = new \stdClass();
			if ( $theme_primarycolor ) {
				$themeObject->primaryColor = $theme_primarycolor;
			}
			// Leaving other shapes unset preserves the player's default hexagon.
			if ( 'rectangle' === $theme_button || 'circle' === $theme_button ) {
				$themeObject->button = $theme_button;
			}

			$pluginsObject = new \stdClass();
			if ( $ads_vasturl ) {
				$swarmadsObject           = new \stdClass();
				$swarmadsObject->adTagUrl = $ads_vasturl;
				$pluginsObject->swarmads  = $swarmadsObject;
			}
			if ( $watermark ) {
				$watermarkObject          = new \stdClass();
				$watermarkObject->file    = $watermark;
				$watermarkObject->opacity = 0.75;
				$watermarkObject->xpos    = 100;
				$watermarkObject->ypos    = 100;
				$pluginsObject->watermark = $watermarkObject;
			}

			$swarmoptions = array(
				'swarmcdnkey'       => $cdn_key,
				'autoreplace'       => $autoreplaceObject,
				'theme'             => $themeObject,
				'plugins'           => $pluginsObject,
				'iframeReplacement' => $layout_status,
			);
		} else {
			// Frontend renders must not fetch tiers; an expired cache must fail open.
			$tier   = ( new AccountTier( $this->settings ) )->get_cached();
			$is_pro = ( 'pro' === $tier || null === $tier );

			$layout_status = ( 'on' === $layout ) ? 'iframe' : 'video';

			$autoreplaceObject                  = new \stdClass();
			$autoreplaceObject->youtube         = ( 'on' === $youtube );
			$autoreplaceObject->vimeo           = ( 'on' === $youtube );
			$autoreplaceObject->youtubecaptions = ( 'on' === $youtube_cc );
			$autoreplaceObject->videotag        = ( 'on' === $bgoptimize );
			// Vimeo reads its replacement mode here, not from the YouTube-only top-level key.
			$autoreplaceObject->vimeoIframeReplacement = $layout_status;

			$themeObject = new \stdClass();
			if ( $theme_primarycolor ) {
				$themeObject->primaryColor = $theme_primarycolor;
			}

			$secondarycolor = $this->settings->get( 'swarmify_theme_secondarycolor' );
			if ( '' !== $secondarycolor ) {
				$themeObject->secondaryColor = $secondarycolor;
			}

			$glasstint = $this->settings->get( 'swarmify_theme_glasstint' );
			if ( '' !== $glasstint ) {
				$themeObject->glassTint = (int) $glasstint;
			}

			$cornerradius = $this->settings->get( 'swarmify_theme_cornerradius' );
			if ( '' !== $cornerradius ) {
				$themeObject->cornerRadius = $cornerradius . 'px';
			}

			$button_radius = $this->settings->get( 'swarmify_theme_button_radius' );
			if ( '' !== $button_radius ) {
				$shape = $this->settings->get( 'swarmify_theme_button' );
				if ( '' === $shape || 'default' === $shape ) {
					$shape = 'hexagon';
				}
				$buttonObject               = new \stdClass();
				$buttonObject->shape        = $shape;
				$buttonObject->borderRadius = $button_radius . 'px';
				$themeObject->button        = $buttonObject;
			} elseif ( 'rectangle' === $theme_button || 'circle' === $theme_button ) {
				$themeObject->button = $theme_button;
			}

			$pluginsObject = new \stdClass();

			if ( $ads_vasturl ) {
				$swarmadsObject           = new \stdClass();
				$swarmadsObject->adTagUrl = $ads_vasturl;
				$pluginsObject->swarmads  = $swarmadsObject;
			}

			if ( $watermark ) {
				$watermarkObject       = new \stdClass();
				$watermarkObject->file = $watermark;

				$opt_opacity  = $this->settings->get( 'swarmify_watermark_opacity' );
				$opt_position = $this->settings->get( 'swarmify_watermark_position' );

				$is_touched = ( '' !== $opt_opacity || '' !== $opt_position );

				if ( $is_touched && $is_pro ) {
					$watermarkObject->opacity = ( '' !== $opt_opacity ) ? (int) $opt_opacity : 75;
					$pos_key                  = ( '' !== $opt_position ) ? $opt_position : 'bottom-right';
					$wm_pos_map               = [
						'top-left'     => [
							'xpos' => 0,
							'ypos' => 0,
						],
						'top-right'    => [
							'xpos' => 100,
							'ypos' => 0,
						],
						'bottom-left'  => [
							'xpos' => 0,
							'ypos' => 100,
						],
						'bottom-right' => [
							'xpos' => 100,
							'ypos' => 100,
						],
					];
					$pos                      = $wm_pos_map[ $pos_key ] ?? $wm_pos_map['bottom-right'];
					$watermarkObject->xpos    = $pos['xpos'];
					$watermarkObject->ypos    = $pos['ypos'];
				} else {
					$watermarkObject->opacity = 0.75;
					$watermarkObject->xpos    = 100;
					$watermarkObject->ypos    = 100;
				}

				$pluginsObject->watermark = $watermarkObject;
			}

			$toggle_keyboard = $this->settings->get( 'swarmify_toggle_keyboard' );
			if ( 'off' === $toggle_keyboard ) {
				$keyboardObject          = new \stdClass();
				$keyboardObject->enabled = false;
				$pluginsObject->keyboard = $keyboardObject;
			} else {
				$keyboard_deviations = [];

				$seekstep = $this->settings->get( 'swarmify_keyboard_seekstep' );
				if ( '' !== $seekstep && '5' !== (string) $seekstep ) {
					$keyboard_deviations['seekStep'] = (int) $seekstep;
				}

				$kb_mute = $this->settings->get( 'swarmify_toggle_kb_mute' );
				if ( 'off' === $kb_mute ) {
					$keyboard_deviations['enableMute'] = false;
				}

				$kb_fullscreen = $this->settings->get( 'swarmify_toggle_kb_fullscreen' );
				if ( 'off' === $kb_fullscreen ) {
					$keyboard_deviations['enableFullscreen'] = false;
				}

				$kb_numbers = $this->settings->get( 'swarmify_toggle_kb_numbers' );
				if ( 'off' === $kb_numbers ) {
					$keyboard_deviations['enableNumbers'] = false;
				}

				$kb_captions = $this->settings->get( 'swarmify_toggle_kb_captions' );
				if ( 'off' === $kb_captions ) {
					$keyboard_deviations['enableCaptions'] = false;
				}

				if ( ! empty( $keyboard_deviations ) ) {
					$pluginsObject->keyboard = (object) $keyboard_deviations;
				}
			}

			$swarmoptions = array(
				'swarmcdnkey'       => $cdn_key,
				'autoreplace'       => $autoreplaceObject,
				'theme'             => $themeObject,
				'plugins'           => $pluginsObject,
				'iframeReplacement' => $layout_status,
			);

			$toggle_ga = $this->settings->get( 'swarmify_toggle_ga' );
			if ( 'on' === $toggle_ga ) {
				$gaObject                         = new \stdClass();
				$ga_interval                      = $this->settings->get( 'swarmify_ga_interval' );
				$gaObject->percentsPlayedInterval = ( '' !== $ga_interval ) ? (int) $ga_interval : 10;
				$measurement_id                   = $this->settings->get( 'swarmify_ga_measurement_id' );
				if ( '' !== $measurement_id ) {
					$gaObject->measurementId = $measurement_id;
				}
				$swarmoptions['ga'] = $gaObject;
			}

			$toggle_lazyload = $this->settings->get( 'swarmify_toggle_lazyload' );
			if ( '' !== $toggle_lazyload ) {
				$performanceObject           = new \stdClass();
				$performanceObject->lazyLoad = ( 'on' === $toggle_lazyload );
				$swarmoptions['performance'] = $performanceObject;
			}
		}

		return 'var swarmoptions = ' . wp_json_encode( $swarmoptions ) . ';';
	}
}
