<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register SmartVideo element for Bricks Builder.
 */

// Register the element.
add_action( 'init', function () {
	if ( ! class_exists( '\Bricks\Elements' ) ) {
		return;
	}

	\Bricks\Elements::register_element(
		plugin_dir_path( __FILE__ ) . 'element-smartvideo.php',
		'smartvideo',
		'Smartvideo_Element_Bricks'
	);
}, 11 );

// Inject custom icon CSS for the Bricks panel.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'bricks_is_builder' ) || ! bricks_is_builder() ) {
		return;
	}

	$svg = "data:image/svg+xml,%3Csvg width='40' height='40' viewBox='-1 -1 49 49' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M23.04 0l21 11.52v23.04l-21 11.52-21-11.52V11.52L23.05 0z' fill='%23ffd84d' stroke='%236b5500' stroke-width='2' stroke-linejoin='round'/%3E%3Cpath d='M15.52 13.43c0-2.01 1.32-2.88 2.93-1.93l17.05 9.92c1.62.94 1.62 2.46 0 3.4l-17.05 9.93c-1.61.94-2.93.07-2.93-1.93v-19.4z' fill='%23333'/%3E%3C/svg%3E";

	wp_add_inline_style( 'bricks-frontend', "
		.smartvideo-bricks-icon {
			display: inline-block;
			width: 1.4em;
			height: 1.4em;
			vertical-align: middle;
			background: url(\"$svg\") no-repeat center / contain;
		}
	" );

	// Dark first: the Bricks panel ships dark unless the user flips builderMode to light.
	wp_add_inline_style( 'bricks-builder', '
		#bricks-panel-element [data-controlkey]:has(.sv-cta-gate) > .control {
			margin: 0;
		}

		#bricks-panel-element [data-control="info"].sv-cta-gate {
			margin: 0 0 var(--builder-spacing);
			padding: 12px var(--builder-spacing) 14px;
			border-radius: 0;
			border-bottom: 1px solid #2a3548;
			background-color: #0d1523;
			color: #c3ccdb;
			font-size: 12px;
			font-weight: 400;
			line-height: 1.55;
		}

		#bricks-panel-element .sv-cta-gate a {
			/* Bricks pins info links to currentcolor with !important. */
			color: #ffd257 !important;
		}

		#bricks-panel-element .sv-cta-gate a:hover,
		#bricks-panel-element .sv-cta-gate a:active {
			color: #ffe27a !important;
		}

		#bricks-panel-element .sv-cta-gate a:focus-visible {
			border-radius: 4px;
			outline: 2px solid #ffd84d;
			outline-offset: 2px;
		}

		[data-builder-mode="light"] #bricks-panel-element [data-control="info"].sv-cta-gate {
			border-bottom-color: #e2e8f0;
			background-color: #f8fafc;
			color: #334155;
		}

		[data-builder-mode="light"] #bricks-panel-element .sv-cta-gate a {
			color: #8a6d00 !important;
		}

		[data-builder-mode="light"] #bricks-panel-element .sv-cta-gate a:hover,
		[data-builder-mode="light"] #bricks-panel-element .sv-cta-gate a:active {
			color: #6b5500 !important;
		}

		[data-builder-mode="light"] #bricks-panel-element .sv-cta-gate a:focus-visible {
			outline-color: #6b5500;
		}

		#bricks-panel-element [data-controlkey]:has(.sv-cta-locked) {
			opacity: 0.55;
			pointer-events: none;
		}
	' );
}, 20 );
