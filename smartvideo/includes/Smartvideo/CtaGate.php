<?php

namespace Swarmify\Smartvideo;

/**
 * Editor-side gate for the call-to-action controls, the PHP twin of
 * resolveGate() in src/gating-core.js. Legacy wins over tier; an unknown
 * tier fails open.
 */
class CtaGate {

	const SUPPORT_URL = 'https://swarmify.com/help/';

	/**
	 * @param  bool $in_editor True only while a builder is painting its
	 *   settings panel: the one caller that may spend the blocking tier
	 *   lookup. Any other request gets the open gate without touching it.
	 * @return array{disabled: bool, badge: ?string, message: string, link_text: string, url: string}
	 *   `badge` is 'legacy', 'growth', or null. `message` is the sentence with
	 *   `%s` where the link belongs; `link_text` is the link's text. A gate
	 *   without a link has an empty `url` and no `%s`.
	 */
	public static function resolve( bool $in_editor, ?Settings $settings = null ) {
		if ( null === $settings ) {
			$settings = Settings::create();
		}
		if ( ! $in_editor ) {
			return self::open();
		}

		if ( 'on' === $settings->get( 'swarmify_toggle_legacy_player' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return [
					'disabled'  => true,
					'badge'     => 'legacy',
					'message'   => __( 'This site uses the legacy player, which has no call to action. Ask a site administrator to set the player version to Stable.', 'swarmify' ),
					'link_text' => '',
					'url'       => '',
				];
			}

			return [
				'disabled'  => true,
				'badge'     => 'legacy',
				/* translators: %s: link reading "SmartVideo settings" */
				'message'   => __( 'This site uses the legacy player, which has no call to action. To turn it on, set the version to Stable in %s.', 'swarmify' ),
				'link_text' => __( 'SmartVideo settings', 'swarmify' ),
				'url'       => admin_url( 'admin.php?page=SmartVideo.php' ) . '#sv-group-player',
			];
		}

		if ( 'startup' === ( new AccountTier( $settings ) )->get() ) {
			return [
				'disabled'  => true,
				'badge'     => 'growth',
				/* translators: %s: link reading "Upgrade at swarmify.com" */
				'message'   => __( 'A call to action needs the Growth plan. %s.', 'swarmify' ),
				'link_text' => __( 'Upgrade at swarmify.com', 'swarmify' ),
				'url'       => self::support_url( __( 'Growth', 'swarmify' ), 'startup', 'page-builder', $settings ),
			];
		}

		return self::open();
	}

	/**
	 * The prefilled support request for an upgrade, the PHP twin of
	 * buildSupportUrl() in src/gating-core.js.
	 */
	public static function support_url( string $plan, string $account_tier, string $medium, Settings $settings ) {
		$params = [
			'sv-ask'  => '1',
			'subject' => "Upgrade to {$plan}",
			'message' => implode(
				"\n",
				[
					'Site: ' . home_url(),
					'Plugin version: ' . SWARMIFY_PLUGIN_VERSION,
					'Swarmify API key: ' . ( $settings->get( 'swarmify_cdn_key' ) ?: 'not set' ),
				]
			),
		];
		return Utm::url( self::SUPPORT_URL . '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 ), $medium, 'upgrade', $account_tier );
	}

	public static function open() {
		return [
			'disabled'  => false,
			'badge'     => null,
			'message'   => '',
			'link_text' => '',
			'url'       => '',
		];
	}

	/**
	 * The gate sentence as escaped HTML with the link opening in a new tab.
	 */
	public static function html( array $gate ) {
		if ( ! $gate['disabled'] ) {
			return '';
		}
		if ( '' === $gate['url'] ) {
			return esc_html( $gate['message'] );
		}
		// esc_url() strips %0A, which would run the prefilled support message's lines together; resolve() builds every gate URL from a constant or admin_url().
		return sprintf(
			esc_html( $gate['message'] ),
			'<a href="' . esc_attr( $gate['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $gate['link_text'] ) . '</a>'
		);
	}
}
