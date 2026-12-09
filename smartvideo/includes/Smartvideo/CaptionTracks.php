<?php

namespace Swarmify\Smartvideo;

class CaptionTracks {

	public static function from_shortcode( array $atts ): array {
		$numbers = array();
		foreach ( array_keys( $atts ) as $key ) {
			if ( is_string( $key ) && preg_match( '/^track([1-9][0-9]*)_src$/', $key, $matches ) ) {
				$numbers[] = $matches[1];
			}
		}

		usort(
			$numbers,
			static function ( $left, $right ) {
				$length = strlen( $left ) <=> strlen( $right );
				return 0 !== $length ? $length : strcmp( $left, $right );
			}
		);

		$tracks = array();
		foreach ( $numbers as $number ) {
			$prefix = 'track' . $number . '_';
			$track  = array(
				'src'     => '',
				'srclang' => '',
				'label'   => '',
				'kind'    => 'subtitles',
				'default' => false,
			);
			foreach ( array_keys( $track ) as $field ) {
				$key = $prefix . $field;
				if ( array_key_exists( $key, $atts ) ) {
					$track[ $field ] = $atts[ $key ];
				}
			}
			$tracks[] = $track;
		}

		return $tracks;
	}

	public static function from_builder( $tracks ): array {
		if ( ! is_array( $tracks ) ) {
			return array();
		}

		$result = array();
		foreach ( $tracks as $track ) {
			if ( is_object( $track ) ) {
				$track = get_object_vars( $track );
			}
			if ( ! is_array( $track ) ) {
				continue;
			}
			$src = $track['src'] ?? '';
			if ( is_object( $src ) ) {
				$src = get_object_vars( $src );
			}
			$track['src'] = is_array( $src ) ? ( $src['url'] ?? '' ) : $src;
			$result[]     = $track;
		}

		return $result;
	}

	public static function render( $tracks ): string {
		if ( ! is_array( $tracks ) ) {
			return '';
		}

		$markup        = '';
		$default_added = false;
		foreach ( $tracks as $track ) {
			if ( ! is_object( $track ) && ! is_array( $track ) ) {
				continue;
			}

			$values = is_object( $track ) ? get_object_vars( $track ) : $track;
			if ( ! array_key_exists( 'src', $values ) || ! is_string( $values['src'] ) || '' === $values['src'] ) {
				continue;
			}
			$src = esc_url( $values['src'], array( 'http', 'https' ) );
			if ( '' === $src ) {
				continue;
			}

			$srclang = array_key_exists( 'srclang', $values ) ? $values['srclang'] : '';
			$label   = array_key_exists( 'label', $values ) ? $values['label'] : '';
			$kind    = array_key_exists( 'kind', $values ) ? $values['kind'] : 'subtitles';
			if ( ! is_string( $srclang ) || ! is_string( $label ) || ! is_string( $kind ) ) {
				continue;
			}
			if ( ! in_array( $kind, array( 'captions', 'subtitles' ), true ) ) {
				continue;
			}

			$markup    .= '<track src="' . $src . '" srclang="' . esc_attr( $srclang ) . '" label="' . esc_attr( $label ) . '" kind="' . $kind . '"';
			$is_default = array_key_exists( 'default', $values ) && ( true === $values['default'] || 'true' === $values['default'] );
			if ( ! $default_added && $is_default ) {
				$markup       .= ' default=""';
				$default_added = true;
			}
			$markup .= '>';
		}

		return $markup;
	}
}
