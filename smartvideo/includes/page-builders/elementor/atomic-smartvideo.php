<?php

namespace Swarmify\Smartvideo\Elementor;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Video_Control;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Widget_Base;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Video_Src_Prop_Type;
use Swarmify\Smartvideo\AspectRatio;
use Swarmify\Smartvideo\EditorNotice;
use Swarmify\Smartvideo\Settings;
use Swarmify\Smartvideo\Swarmify;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Atomic_SmartVideo extends Atomic_Widget_Base {

	public static function get_element_type(): string {
		return 'swarmify-atomic-smartvideo';
	}

	public function get_title() {
		return esc_html__( 'SmartVideo (Atomic, experimental)', 'swarmify' );
	}

	public function get_icon() {
		return 'eicon-video-camera';
	}

	public function get_keywords() {
		return array( 'smartvideo', 'swarmify', 'video', 'atomic' );
	}

	protected static function define_props_schema(): array {
		$defaults = Settings::create()->playback_defaults();
		return array(
			'classes'  => Classes_Prop_Type::make()->default( array() ),
			'source'   => Video_Src_Prop_Type::make(),
			'poster'   => String_Prop_Type::make()->default( '' ),
			'title'    => String_Prop_Type::make()->default( '' ),
			'autoplay' => Boolean_Prop_Type::make()->default( $defaults['autoplay'] ),
			'muted'    => Boolean_Prop_Type::make()->default( $defaults['muted'] ),
			'loop'     => Boolean_Prop_Type::make()->default( $defaults['loop'] ),
			'controls' => Boolean_Prop_Type::make()->default( $defaults['controls'] ),
		);
	}

	protected function define_atomic_controls(): array {
		return array(
			Section::make()->set_label( __( 'Content', 'swarmify' ) )->set_items(
				array(
					Video_Control::bind_to( 'source' )->set_label( __( 'Video', 'swarmify' ) ),
					Text_Control::bind_to( 'poster' )->set_label( __( 'Poster URL', 'swarmify' ) ),
					Text_Control::bind_to( 'title' )->set_label( __( 'Video title', 'swarmify' ) ),
					Switch_Control::bind_to( 'autoplay' )->set_label( __( 'Autoplay', 'swarmify' ) ),
					Switch_Control::bind_to( 'muted' )->set_label( __( 'Muted', 'swarmify' ) ),
					Switch_Control::bind_to( 'loop' )->set_label( __( 'Loop', 'swarmify' ) ),
					Switch_Control::bind_to( 'controls' )->set_label( __( 'Controls', 'swarmify' ) ),
				)
			),
		);
	}

	protected function render() {
		$settings  = Settings::create();
		$in_editor = \Elementor\Plugin::$instance->editor->is_edit_mode();
		if ( $in_editor ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared editor notice escapes its output.
			echo EditorNotice::render( $settings, current_user_can( 'manage_options' ) );
		}

		$props  = $this->get_atomic_settings();
		$source = $props['source']['url'] ?? '';
		if ( empty( $source ) ) {
			if ( $in_editor ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared placeholder escapes its translated label and preserves SVG viewBox.
				echo AspectRatio::empty_placeholder();
			}
			return;
		}

		$atts = array(
			'src'    => $source,
			'poster' => $props['poster'] ?? '',
			'title'  => $props['title'] ?? '',
			'width'  => 1280,
			'height' => 720,
		);
		foreach ( array( 'autoplay', 'muted', 'loop', 'controls' ) as $flag ) {
			$atts[ $flag ] = ! empty( $props[ $flag ] ) ? 'true' : 'false';
		}

		// No Twig template: Elementor's remote canvas renderer must use the same PHP player as publication.
		$classes = array_merge( array( 'e-' . $this->get_id() ), $props['classes'] ?? array() );
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-e-type="swarmify-atomic-smartvideo" data-id="' . esc_attr( $this->get_id() ) . '">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes player attributes.
		echo Swarmify::render_tag( $atts, $settings );
		echo '</div>';
	}
}
