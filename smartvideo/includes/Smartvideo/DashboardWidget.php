<?php

namespace Swarmify\Smartvideo;

class DashboardWidget {

	public function enqueue_styles() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( $screen && 'dashboard' === $screen->id ) {
			wp_enqueue_style(
				'smartvideo-dashboard',
				plugin_dir_url( __FILE__ ) . 'css/smartvideo-dashboard.css',
				[],
				SWARMIFY_PLUGIN_VERSION
			);
		}
	}

	public function register() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'smartvideo_status',
			__( 'SmartVideo', 'swarmify' ),
			array( $this, 'render' )
		);
	}

	public function render() {
		$settings = Settings::create();
		$cdn_key  = $settings->get( 'swarmify_cdn_key' );
		$youtube  = $settings->get( 'swarmify_toggle_youtube' );
		$bgvideo  = $settings->get( 'swarmify_toggle_bgvideo' );
		$is_on    = $settings->is_active();
		$has_key  = '' !== $cdn_key;

		$settings_url = admin_url( 'admin.php?page=SmartVideo.php' );
		?>
		<div class="sv-dash">
			<span class="sv-dash-badge <?php echo esc_attr( $is_on ? 'sv-dash-badge--on' : 'sv-dash-badge--off' ); ?>">
				<span class="sv-dash-badge__dot"></span>
				<?php echo $is_on ? esc_html__( 'Active', 'swarmify' ) : esc_html__( 'Inactive', 'swarmify' ); ?>
			</span>

			<ul class="sv-dash-items">
				<li>
					<span class="sv-dash-label"><?php esc_html_e( 'API key', 'swarmify' ); ?></span>
					<?php if ( $has_key ) : ?>
						<span class="sv-dash-val sv-dash-val--on"><?php esc_html_e( 'Connected', 'swarmify' ); ?></span>
					<?php else : ?>
						<span class="sv-dash-val sv-dash-val--warn"><?php esc_html_e( 'Missing', 'swarmify' ); ?></span>
					<?php endif; ?>
				</li>
				<li>
					<span class="sv-dash-label"><?php esc_html_e( 'YouTube/Vimeo auto-replace', 'swarmify' ); ?></span>
					<span class="sv-dash-val <?php echo esc_attr( 'on' === $youtube ? 'sv-dash-val--on' : 'sv-dash-val--off' ); ?>">
						<?php echo 'on' === $youtube ? esc_html__( 'On', 'swarmify' ) : esc_html__( 'Off', 'swarmify' ); ?>
					</span>
				</li>
				<li>
					<span class="sv-dash-label"><?php esc_html_e( 'Background video optimization', 'swarmify' ); ?></span>
					<span class="sv-dash-val <?php echo esc_attr( 'on' === $bgvideo ? 'sv-dash-val--on' : 'sv-dash-val--off' ); ?>">
						<?php echo 'on' === $bgvideo ? esc_html__( 'On', 'swarmify' ) : esc_html__( 'Off', 'swarmify' ); ?>
					</span>
				</li>
			</ul>

			<div class="sv-dash-actions">
				<a class="sv-dash-btn sv-dash-btn--primary" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Settings', 'swarmify' ); ?> &rarr;</a>
				<a class="sv-dash-btn sv-dash-btn--secondary" href="<?php echo esc_url( Utm::url( 'https://swarmify.com/help/', 'admin-widget', 'docs' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Help & FAQs', 'swarmify' ); ?></a>
			</div>
		</div>
		<?php
	}
}
