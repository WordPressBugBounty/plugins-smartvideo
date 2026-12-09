<?php

namespace Swarmify\Smartvideo;

class BlockBindings {

	private const ATTRIBUTES = array( 'smartvideoEmbedLink', 'posterUrl', 'seoTitle' );

	private static $resolved;

	public static function register() {
		if ( ! function_exists( 'get_block_bindings_supported_attributes' ) ) {
			return;
		}

		add_filter( 'block_bindings_supported_attributes_smartvideo/block-smartvideo-guten', array( __CLASS__, 'supported_attributes' ) );
		add_filter( 'block_bindings_source_value', array( __CLASS__, 'record_resolution' ), PHP_INT_MAX, 5 );
		add_filter( 'render_block_smartvideo/block-smartvideo-guten', array( __CLASS__, 'render' ), 9, 3 );
	}

	public static function supported_attributes( $attributes ) {
		return array_values( array_unique( array_merge( $attributes, self::ATTRIBUTES ) ) );
	}

	public static function record_resolution( $value, $source, $args, $instance, $attribute ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Core's source-value filter passes source and args before the block instance.
		if ( 'smartvideo/block-smartvideo-guten' !== $instance->name || ! in_array( $attribute, self::ATTRIBUTES, true ) ) {
			return $value;
		}

		// Core merges any non-null value, but these string attributes reach esc_url() and string repair; null keeps the saved value.
		if ( ! is_string( $value ) ) {
			return null;
		}

		if ( null === self::$resolved ) {
			self::$resolved = new \SplObjectStorage();
		}
		$attributes                  = isset( self::$resolved[ $instance ] ) ? self::$resolved[ $instance ] : array();
		$attributes[ $attribute ]    = true;
		self::$resolved[ $instance ] = $attributes;

		return $value;
	}

	public static function resolved_attributes( $instance ) {
		if ( null === $instance || null === self::$resolved || ! isset( self::$resolved[ $instance ] ) ) {
			return array();
		}

		$attributes = array_intersect_key( $instance->attributes, self::$resolved[ $instance ] );
		unset( self::$resolved[ $instance ] );
		return $attributes;
	}

	public static function render( $content, $block, $instance ) {
		$attributes = self::resolved_attributes( $instance );
		if ( ! $attributes ) {
			return $content;
		}

		if ( array_key_exists( 'smartvideoEmbedLink', $attributes ) ) {
			$attributes['smartvideoEmbedLink'] = esc_url( VideoUrl::normalize( $attributes['smartvideoEmbedLink'] ), array_merge( wp_allowed_protocols(), array( 'swarmify' ) ) );
			if ( '' === $attributes['smartvideoEmbedLink'] ) {
				return '';
			}
		}

		if ( false === stripos( $content, '<smartvideo' ) ) {
			$content = BlockMarkup::repair_body( $content, array_merge( $block['attrs'] ?? array(), $attributes ) );
		}

		return preg_replace_callback(
			'/<smartvideo\b(?>[^<>"\']+|"[^"]*"|\'[^\']*\')*>/i',
			static function ( $tag_match ) use ( $attributes ) {
				$tag = $tag_match[0];
				if ( array_key_exists( 'smartvideoEmbedLink', $attributes ) ) {
					$tag = self::replace_url_attribute( $tag, 'src', $attributes['smartvideoEmbedLink'] );
				}
				if ( array_key_exists( 'posterUrl', $attributes ) ) {
					$tag = self::replace_url_attribute( $tag, 'poster', esc_url( $attributes['posterUrl'] ) );
				}
				return $tag;
			},
			$content,
			1
		);
	}

	private static function replace_url_attribute( $tag, $attribute, $value ) {
		$replacement = '' === $value ? '' : ' ' . $attribute . '="' . esc_attr( $value ) . '"';
		$replaced    = false;
		$tag         = preg_replace_callback(
			'/"[^"]*"|\'[^\']*\'|\s' . $attribute . '\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i',
			static function ( $token ) use ( $replacement, &$replaced ) {
				if ( $replaced || '"' === $token[0][0] || '\'' === $token[0][0] ) {
					return $token[0];
				}
				$replaced = true;
				return $replacement;
			},
			$tag
		);

		return $replaced || '' === $replacement ? $tag : substr_replace( $tag, $replacement, -1, 0 );
	}
}
