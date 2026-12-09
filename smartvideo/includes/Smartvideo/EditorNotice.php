<?php

namespace Swarmify\Smartvideo;

class EditorNotice {
	public static function render( Settings $settings, $can_manage_options ) {
		if ( $settings->is_active() ) {
			return '';
		}

		$no_cdn_key = '' === $settings->get( 'swarmify_cdn_key' );
		if ( $can_manage_options ) {
			$notice = sprintf(
				$no_cdn_key
					/* translators: 1: opening <a> tag, 2: closing </a> */
					? esc_html__( 'Connect your Swarmify account to start playing videos with SmartVideo. %1$sConnect account%2$s', 'swarmify' )
					/* translators: 1: opening <a> tag, 2: closing </a> */
					: esc_html__( 'SmartVideo is turned off, so videos added with SmartVideo are hidden from visitors. %1$sTurn it on%2$s', 'swarmify' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=SmartVideo.php' ) ) . '" target="_blank" rel="noopener noreferrer" style="color:#6b5500;text-decoration:underline">',
				'</a>'
			);
		} else {
			$notice = $no_cdn_key
				? esc_html__( 'Connect your Swarmify account to start playing videos with SmartVideo. Ask a site administrator to connect a Swarmify account.', 'swarmify' )
				: esc_html__( 'SmartVideo is turned off, so videos added with SmartVideo are hidden from visitors. Ask a site administrator to turn SmartVideo on.', 'swarmify' );
		}

		return sprintf(
			'<div style="background:#fffbeb;border:1px solid #e2a300;border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:13px;color:#334155">%s</div>',
			$notice
		);
	}
}
