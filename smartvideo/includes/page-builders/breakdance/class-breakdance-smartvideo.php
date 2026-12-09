<?php

namespace Swarmify\Breakdance;

use Swarmify\Smartvideo\Swarmify;
use Swarmify\Smartvideo\VideoInventory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SmartVideoIntegration {

	private const PROVIDER_IFRAME_RE = '/<iframe(?=[\s>])[^<>]*\s(?:data-src\s*=\s*|src(?:\s+=\s*|=\s+))["\'](?:https?:)?\/\/(?:www\.)?(?:' . VideoInventory::PROVIDER_HOSTS . ')\/[^"\']*["\']/i';

	private const PROVIDER_MARKER_RE = '/<(?:lite-youtube|lite-vimeo)[\s>]|<[^<>]*\sid=["\'](?:youtubeEmbed|vimeoEmbed)|<div(?=[\s>])[^<>]*\sclass=["\']ee-vimeo-poster(?:\s|["\'])/';

	public static function signal_rendered_document( $html ) {
		Swarmify::signal_from_html( $html );
		if ( is_string( $html )
			&& ( ( false !== strpos( $html, '<iframe' ) && preg_match( self::PROVIDER_IFRAME_RE, $html ) )
				|| ( ( false !== strpos( $html, '<lite-' ) || false !== strpos( $html, 'Embed' ) || false !== strpos( $html, 'ee-vimeo-poster' ) )
					&& preg_match( self::PROVIDER_MARKER_RE, $html ) ) ) ) {
			do_action( 'smartvideo_player_required', 'provider' );
		}
		return $html;
	}

	public static function signal_rendered_popup( $html, array $node ) {
		if ( 'EssentialElements\\Popup' === ( $node['data']['type'] ?? null ) ) {
			self::signal_rendered_document( $html );
		}
		return $html;
	}
}

add_filter( 'breakdance_render_rendered_html', array( SmartVideoIntegration::class, 'signal_rendered_document' ), 10, 1 );
// Popups bypass the document filter.
add_filter( 'breakdance_render_element_html', array( SmartVideoIntegration::class, 'signal_rendered_popup' ), 10, 2 );

// Element Studio scans registered save locations at priority 10 on
// breakdance_loaded, so this location must register before that scan.
add_action(
	'breakdance_loaded',
	function () {
		\Breakdance\ElementStudio\registerSaveLocation(
			\Breakdance\Util\getDirectoryPathRelativeToPluginFolder( __DIR__ ) . '/elements',
			'Swarmify\\Breakdance',
			'element',
			'SmartVideo',
			false,
			// Element Studio's Save button writes element.php/html.twig back into
			// whichever save location it was opened from — ours is plugin source.
			true
		);
	},
	5
);

// The toggle control takes no `disabled` option, so the gated CTA switch is locked in the panel.
add_action(
	'breakdance_builder_footer',
	function () {
		?>
		<script>
			new MutationObserver( function () {
				if ( document.querySelector( '.sv-cta-gate' ) ) {
					document.querySelectorAll( '[data-test-id="control-content-cta-overlay_enabled"] input:enabled' ).forEach( function ( input ) {
						input.disabled = true;
					} );
				}
			} ).observe( document.body, { childList: true, subtree: true } );
		</script>
		<?php
	}
);
