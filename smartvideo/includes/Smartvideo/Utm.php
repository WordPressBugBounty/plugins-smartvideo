<?php

namespace Swarmify\Smartvideo;

class Utm {

	const SOURCE = 'wp-plugin';

	// $url must not contain a fragment: params are appended by string concatenation.
	public static function url( string $url, string $medium, string $campaign, ?string $tier = null ) {
		$params = [
			'utm_source'   => self::SOURCE,
			'utm_medium'   => $medium,
			'utm_campaign' => $campaign,
		];
		if ( null !== $tier && '' !== $tier ) {
			$params['utm_content'] = $tier;
		}
		return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
	}
}
