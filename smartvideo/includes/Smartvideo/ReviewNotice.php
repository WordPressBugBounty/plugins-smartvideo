<?php

namespace Swarmify\Smartvideo;

// Keep eligibility and permanent dismissal in sync with the settings-page review card.
class ReviewNotice {
	public const URL = 'https://wordpress.org/support/plugin/smartvideo/reviews/#new-post';

	private const SNOOZED_META = 'smartvideo_review_notice_snoozed_until';

	private $admin;
	private $settings;

	public function __construct( Admin $admin, Settings $settings ) {
		$this->admin    = $admin;
		$this->settings = $settings;
	}

	public function should_show() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return false;
		}

		$saved_at = $this->admin->review_key_saved_at();
		return $saved_at && $this->settings->is_active() && time() - $saved_at >= 14 * DAY_IN_SECONDS && 'active' === VideoInventory::state( $this->settings ) && CloudClient::NOT_RECOGNIZED !== get_transient( AccountTier::TRANSIENT );
	}

	public function render() {
		if ( ! $this->should_show() ) {
			return;
		}

		printf(
			'<div class="notice notice-info is-dismissible" data-smartvideo-review-notice data-nonce="%1$s" data-error="%8$s"><p>%2$s</p><p><a class="button button-primary" href="%3$s" target="_blank" rel="noopener noreferrer" data-smartvideo-review="done">%4$s<span class="screen-reader-text"> %5$s</span></a> <button type="button" class="button-link" data-smartvideo-review="later">%6$s</button> | <button type="button" class="button-link" data-smartvideo-review="done">%7$s</button></p></div>',
			esc_attr( wp_create_nonce( 'smartvideo_dismiss_notice' ) ),
			esc_html__( "SmartVideo has been running on your site for a couple of weeks. If it's been useful, a review on WordPress.org helps other site owners find it.", 'swarmify' ),
			esc_url( self::URL ),
			esc_html__( 'Leave a review', 'swarmify' ),
			esc_html__( '(opens in a new tab)', 'swarmify' ),
			esc_html__( 'Maybe later', 'swarmify' ),
			esc_html__( 'I already did', 'swarmify' ),
			esc_attr__( "Couldn't save your choice, so this may appear again. Reload the page and try again.", 'swarmify' )
		);
		?>
		<script>
		document.addEventListener( 'click', function ( e ) {
			var notice = e.target.closest && e.target.closest( '[data-smartvideo-review-notice]' );
			var button = notice && e.target.closest( '[data-smartvideo-review], .notice-dismiss' );
			if ( ! button ) {
				return;
			}
			var body = new URLSearchParams();
			body.append( 'action', 'done' === button.getAttribute( 'data-smartvideo-review' ) ? 'smartvideo_dismiss_notice' : 'smartvideo_snooze_review_notice' );
			body.append( 'notice', 'review' );
			body.append( '_ajax_nonce', notice.getAttribute( 'data-nonce' ) );
			function fail() {
				if ( notice.querySelector( '[data-smartvideo-review-error]' ) ) {
					return;
				}
				var message = document.createElement( 'p' );
				message.setAttribute( 'data-smartvideo-review-error', '' );
				message.textContent = notice.getAttribute( 'data-error' );
				notice.appendChild( message );
			}
			fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) {
					return r.ok ? r.json() : null;
				} )
				.then( function ( json ) {
					if ( json && json.success ) {
						notice.style.display = 'none';
					} else {
						fail();
					}
				} )
				.catch( fail );
		} );
		</script>
		<?php
	}

	// Closing the notice snoozes it rather than dismissing it permanently.
	public function snooze() {
		check_ajax_referer( 'smartvideo_dismiss_notice' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$user_id = get_current_user_id();
		$until   = time() + 30 * DAY_IN_SECONDS;
		// update_user_meta() also returns false when the value is already stored.
		if ( false === update_user_meta( $user_id, self::SNOOZED_META, $until ) && (int) get_user_meta( $user_id, self::SNOOZED_META, true ) < $until ) {
			wp_send_json_error( null, 500 );
		}
		wp_send_json_success();
	}
}
