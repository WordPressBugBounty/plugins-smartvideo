<?php

namespace Swarmify\Smartvideo;

class CloudClient {

	const DEFAULT_ENDPOINT = 'https://us-central1-deft-computing-220.cloudfunctions.net/plugin-tier';
	const DASHBOARD_URL    = 'https://dashboard.swarmify.com/';
	const DASHBOARD_ROUTES = false;
	const TIERS            = [ 'startup', 'growth', 'pro' ];
	const NOT_RECOGNIZED   = 'not_recognized';

	public static function dashboard_url( $page = '' ) {
		$root = apply_filters( 'smartvideo_dashboard_url', self::DASHBOARD_URL );
		if ( '' === $page || ! apply_filters( 'smartvideo_dashboard_routes', self::DASHBOARD_ROUTES ) ) {
			return $root;
		}

		return rtrim( $root, '/' ) . '/' . $page;
	}

	private function endpoint() {
		return defined( 'SMARTVIDEO_TIER_ENDPOINT' ) ? SMARTVIDEO_TIER_ENDPOINT : self::DEFAULT_ENDPOINT;
	}

	/**
	 * @return string|null A tier, NOT_RECOGNIZED when Swarmify doesn't know the key (404), or null when the lookup failed.
	 */
	public function get_tier( $key ) {
		// Keep the key out of URLs because the endpoint platform logs them.
		$response = wp_remote_get(
			$this->endpoint(),
			[
				'timeout' => 3,
				'headers' => [ 'X-Swarm-Key' => $key ],
			]
		);

		return $this->parse( $response );
	}

	private function parse( $response ) {
		if ( is_wp_error( $response ) ) {
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return self::NOT_RECOGNIZED;
		}
		if ( 200 !== $code ) {
			return null;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || ! isset( $data['tier'] ) ) {
			return null;
		}
		return in_array( $data['tier'], self::TIERS, true ) ? $data['tier'] : null;
	}
}
