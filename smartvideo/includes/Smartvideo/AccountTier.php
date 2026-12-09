<?php

namespace Swarmify\Smartvideo;

/**
 * Resolves the customer's account tier from their CDN key via a Swarmify
 * cloud function, cached in a transient.
 *
 * @since 2.4.0
 */
class AccountTier {

	const TRANSIENT = 'smartvideo_account_tier';
	const NEW_KEY   = 'smartvideo_new_key';
	const UNKNOWN   = 'unknown';

	/** @var Settings */
	private $settings;

	private $client;

	public function __construct( Settings $settings, ?CloudClient $client = null ) {
		$this->settings = $settings;
		$this->client   = $client ?? new CloudClient();
	}

	/**
	 * @return string|null 'startup', 'growth', or 'pro', or null when unknown.
	 */
	public function get() {
		$key = $this->settings->get( 'swarmify_cdn_key' );
		if ( ! is_string( $key ) || '' === $key ) {
			return null;
		}

		$cached = get_transient( self::TRANSIENT );
		if ( self::UNKNOWN === $cached || CloudClient::NOT_RECOGNIZED === $cached ) {
			return null;
		}
		if ( in_array( $cached, CloudClient::TIERS, true ) ) {
			return $cached;
		}

		$tier = $this->client->get_tier( $key );
		if ( ! in_array( $tier, CloudClient::TIERS, true ) ) {
			// Fail open: a lookup failure must never lock a customer out of features.
			set_transient( self::TRANSIENT, $tier ?? self::UNKNOWN, MINUTE_IN_SECONDS );
			return null;
		}

		// Short TTL — a plan upgrade must reach the plugin within minutes.
		set_transient( self::TRANSIENT, $tier, 4 * MINUTE_IN_SECONDS );
		return $tier;
	}

	/**
	 * Cached-only tier read for frontend render paths — never performs HTTP.
	 * An expired or sentinel cache reads as null (fail-open) until an admin
	 * page view refreshes it via get().
	 *
	 * @return string|null Tier when a valid cached value exists, null otherwise.
	 */
	public function get_cached() {
		$cached = get_transient( self::TRANSIENT );
		return in_array( $cached, CloudClient::TIERS, true ) ? $cached : null;
	}

	/**
	 * Shares get()'s lookup and cache. A lapsed account still reads as recognized.
	 *
	 * @return string 'recognized', 'checking' when a key saved in the last 10 minutes got a 404, 'not_recognized', 'unknown' when the lookup failed, or 'missing'.
	 */
	public function key_status() {
		if ( null !== $this->get() ) {
			return 'recognized';
		}
		$key = $this->settings->get( 'swarmify_cdn_key' );
		if ( ! is_string( $key ) || '' === $key ) {
			return 'missing';
		}
		if ( CloudClient::NOT_RECOGNIZED !== get_transient( self::TRANSIENT ) ) {
			return self::UNKNOWN;
		}
		// The tier lookup reloads its key list every few minutes, so it 404s a brand-new key until then.
		return false === get_transient( self::NEW_KEY ) ? CloudClient::NOT_RECOGNIZED : 'checking';
	}

	/**
	 * Runs when the CDN key changes: drops the cached tier and gives the new key 10 minutes before a 404 reads as rejected.
	 */
	public static function flush_cache() {
		delete_transient( self::TRANSIENT );
		set_transient( self::NEW_KEY, 1, 10 * MINUTE_IN_SECONDS );
	}
}
