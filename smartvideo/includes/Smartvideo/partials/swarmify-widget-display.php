<?php 
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>


<?php
	$swarmify_url = '';
if (isset( $instance['swarmify_url'])) {
	$swarmify_url = $instance['swarmify_url'];
}
	$swarmify_poster = '';
if (isset( $instance['swarmify_poster'])) {
	$swarmify_poster = $instance['swarmify_poster'];
}
	$swarmify_autoplay = 0;
if (isset( $instance['swarmify_autoplay'])) {
	$swarmify_autoplay = $instance['swarmify_autoplay'];
}
	$swarmify_muted = 0;
if (isset( $instance['swarmify_muted'])) {
	$swarmify_muted = $instance['swarmify_muted'];
}
	$swarmify_loop = 0;
if (isset( $instance['swarmify_loop'])) {
	$swarmify_loop = $instance['swarmify_loop'];
}
	$swarmify_controls = 1;
if (isset( $instance['swarmify_controls'])) {
	$swarmify_controls = $instance['swarmify_controls'];
}
	$swarmify_video_inline = 0;
if (isset( $instance['swarmify_video_inline'])) {
	$swarmify_video_inline = $instance['swarmify_video_inline'];
}
	$swarmify_unresponsive = $this->site_default_responsive();
if (isset( $instance['swarmify_unresponsive'])) {
	$swarmify_unresponsive = $instance['swarmify_unresponsive'];
}
	$swarmify_height = 720;
if (isset( $instance['swarmify_height'])) {
	$swarmify_height = $instance['swarmify_height'];
}
	$swarmify_width = 1280;
if (isset( $instance['swarmify_width'])) {
	$swarmify_width = $instance['swarmify_width'];
}
?>
<div class="swarmify-widget-div">
	<div class="swarmify-tabs" role="tablist">
		<button type="button" role="tab" id="<?php echo esc_attr( $this->get_field_id( 'main_tab' ) ); ?>" aria-controls="<?php echo esc_attr( $this->get_field_id( 'main_panel' ) ); ?>" aria-selected="true" tabindex="0" class="swarmify-main-tab active"><?php esc_html_e( 'Content', 'swarmify' ); ?></button>
		<button type="button" role="tab" id="<?php echo esc_attr( $this->get_field_id( 'basic_tab' ) ); ?>" aria-controls="<?php echo esc_attr( $this->get_field_id( 'basic_panel' ) ); ?>" aria-selected="false" tabindex="-1" class="swarmify-basic-tab"><?php esc_html_e( 'Basic options', 'swarmify' ); ?></button>
		<button type="button" role="tab" id="<?php echo esc_attr( $this->get_field_id( 'advanced_tab' ) ); ?>" aria-controls="<?php echo esc_attr( $this->get_field_id( 'advanced_panel' ) ); ?>" aria-selected="false" tabindex="-1" class="swarmify-advanced-tab"><?php esc_html_e( 'Advanced options', 'swarmify' ); ?></button>
	</div>
	<div class="swarmify-main" role="tabpanel" id="<?php echo esc_attr( $this->get_field_id( 'main_panel' ) ); ?>" aria-labelledby="<?php echo esc_attr( $this->get_field_id( 'main_tab' ) ); ?>">
		<p>

			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_url')); ?>" style="display: block;">
				<?php esc_html_e( 'Add a video:', 'swarmify'); ?>
			</label>
			<button type="button" class="swarmify_add_video button"><?php esc_html_e( 'Add video from WordPress Media Library', 'swarmify' ); ?></button>
			<button type="button" class="swarmify_add_youtube button"><?php esc_html_e( 'Add video from YouTube', 'swarmify' ); ?></button>
			<button type="button" class="swarmify_add_source button"><?php esc_html_e( 'Add video from another source', 'swarmify' ); ?></button>
			<!-- Fancybox URL -->
			<div class="video_url_fancybox" id="<?php echo esc_attr($this->get_field_id( 'lightbox')); ?>">
				<p class="yt" style="display: none;"><?php esc_html_e( 'Head to YouTube, view your video, click "Share", click "Copy", and paste the URL here:', 'swarmify' ); ?></p>
				<p class="other" style="display: none;"><?php esc_html_e( 'To add a video from another source (like Amazon S3, Google Drive, Dropbox, etc.), paste the URL ending in ".mp4" here:', 'swarmify' ); ?></p>
				<input class="swarmify_url widefat" id="<?php echo esc_attr($this->get_field_id( 'swarmify_url')); ?>" name="<?php echo esc_attr($this->get_field_name( 'swarmify_url')); ?>" placeholder="<?php esc_attr_e( 'Video URL', 'swarmify' ); ?>" type="text" inputmode="url" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?php echo esc_url( $swarmify_url, array_merge( wp_allowed_protocols(), array( 'swarmify' ) ) ); ?>"/>
				<button type="button" class="swarmify-lightbox-button button"><?php esc_html_e( 'Save', 'swarmify' ); ?></button>
			</div>
		</p>
		<p>
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Poster image help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'poster_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'poster_help' ) ); ?>"><?php esc_html_e( 'Designates an image to be shown until playback begins. We recommend using a PNG or JPEG to be compatible with all browsers. Click the "Add Image" button to choose an image from your WordPress media library. To add an image from another source, paste the URL into the field below.', 'swarmify' ); ?></small>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_poster')); ?>">
				<?php esc_html_e( 'Add an optional poster image:', 'swarmify'); ?>
			</label>
			<button type="button" class="swarmify_add_image button "><?php esc_html_e( 'Add image from WordPress Media Library', 'swarmify' ); ?></button>
			<button type="button" class="swarmify_add_image_source button "><?php esc_html_e( 'Add image from another source', 'swarmify' ); ?></button>
			<!-- Fancybox URL -->
			<div class="image_url_fancybox" id="<?php echo esc_attr($this->get_field_id( 'lightbox_image')); ?>">
				<p><?php esc_html_e( 'Add an image from another source (like Amazon S3, Google Drive, Dropbox, etc.), paste the URL here.', 'swarmify' ); ?></p>
				<input class="swarmify_poster widefat" id="<?php echo esc_attr($this->get_field_id( 'swarmify_poster')); ?>"
				aria-describedby="<?php echo esc_attr( $this->get_field_id( 'poster_help' ) ); ?>"
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_poster')); ?>" placeholder="<?php esc_attr_e( 'Image URL', 'swarmify' ); ?>" type="text" inputmode="url" autocapitalize="off" autocorrect="off" spellcheck="false"
				value="<?php echo esc_url( $swarmify_poster ); ?>"/>
				<button type="button" class="swarmify-lightbox-button-img button"><?php esc_html_e( 'Save', 'swarmify' ); ?></button>
			</div>
		</p>
		<p id="<?php echo esc_attr($this->get_field_id( 'lightbox_title')); ?>">
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Video title help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'title_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'title_help' ) ); ?>"><?php esc_html_e( 'Places a title above the video. If you do not want one, leave this field blank.', 'swarmify' ); ?></small>
			<label
			for="<?php echo esc_attr($this->get_field_id( 'title')); ?>"><?php esc_html_e( 'Add a title above video:', 'swarmify'); ?></label>
			<input class="widefat swarmify_title" id="<?php echo esc_attr($this->get_field_id( 'title')); ?>"
			aria-describedby="<?php echo esc_attr( $this->get_field_id( 'title_help' ) ); ?>"
			name="<?php echo esc_attr($this->get_field_name( 'title')); ?>" type="text"
			value="<?php echo esc_attr( $title); ?>"/>
		</p>
		<p>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_height')); ?>">
				<?php esc_html_e( 'Height:', 'swarmify'); ?>
			</label>
			<input class="swarmify_height widefat" id="<?php echo esc_attr($this->get_field_id( 'swarmify_height')); ?>"
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_height')); ?>" type="number"
				value="<?php echo '' === $swarmify_height ? '720' : esc_attr( $swarmify_height ); ?>"/>
		</p>
		<p>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_width')); ?>">
				<?php esc_html_e( 'Width:', 'swarmify'); ?>
			</label>
			<input class="swarmify_width widefat" id="<?php echo esc_attr($this->get_field_id( 'swarmify_width')); ?>"
			name="<?php echo esc_attr($this->get_field_name( 'swarmify_width')); ?>" type="number"
			value="<?php echo '' === $swarmify_width ? '1280' : esc_attr($swarmify_width); ?>"/>
		</p>
		
	</div>
	<div class="swarmify-basic" role="tabpanel" id="<?php echo esc_attr( $this->get_field_id( 'basic_panel' ) ); ?>" aria-labelledby="<?php echo esc_attr( $this->get_field_id( 'basic_tab' ) ); ?>">
		<p>
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Autoplay help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'autoplay_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'autoplay_help' ) ); ?>"><?php esc_html_e( 'Player will begin playback automatically as soon as possible. Pro tip: unless combined with Muted toggled on, many browsers will restrict Autoplay. We recommend only using Autoplay in combination with Muted.', 'swarmify' ); ?></small>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_autoplay')); ?>">
				<?php esc_html_e( 'Autoplay:', 'swarmify'); ?>
			</label>
			<label class="wp_switch">
				<input type="checkbox" 
				<?php 
				if ( 1 === (int) $swarmify_autoplay ) {
					echo 'checked="checked"';
				} 
				?>
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_autoplay')); ?>" 
				id="<?php echo esc_attr($this->get_field_id( 'swarmify_autoplay')); ?>"
				aria-describedby="<?php echo esc_attr( $this->get_field_id( 'autoplay_help' ) ); ?>"
				value="1">
				<span class="wp_slider round"></span>
			</label>
			
		</p>
		<p>
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Muted help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'muted_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'muted_help' ) ); ?>"><?php esc_html_e( 'Player will begin playback with audio muted.', 'swarmify' ); ?></small>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_muted')); ?>">
				<?php esc_html_e( 'Muted:', 'swarmify'); ?>
			</label>
			<label class="wp_switch">
				<input type="checkbox" 
				<?php 
				if ( 1 === (int) $swarmify_muted ) {
					echo 'checked="checked"';
				} 
				?>
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_muted')); ?>" 
				id="<?php echo esc_attr($this->get_field_id( 'swarmify_muted')); ?>"
				aria-describedby="<?php echo esc_attr( $this->get_field_id( 'muted_help' ) ); ?>"
				value="1">
				<span class="wp_slider round"></span>
			</label>
		</p>
		<p>
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Loop help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'loop_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'loop_help' ) ); ?>"><?php esc_html_e( 'Player will restart the video once it ends.', 'swarmify' ); ?></small>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_loop')); ?>">
				<?php esc_html_e( 'Loop:', 'swarmify'); ?>
			</label>
			<label class="wp_switch">
				<input type="checkbox" 
				<?php 
				if ( 1 === (int) $swarmify_loop ) {
					echo 'checked="checked"';
				} 
				?>
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_loop')); ?>" 
				id="<?php echo esc_attr($this->get_field_id( 'swarmify_loop')); ?>"
				aria-describedby="<?php echo esc_attr( $this->get_field_id( 'loop_help' ) ); ?>"
				value="1">
				<span class="wp_slider round"></span>
			</label>
		</p>
	</div>
	<div class="swarmify-advanced" role="tabpanel" id="<?php echo esc_attr( $this->get_field_id( 'advanced_panel' ) ); ?>" aria-labelledby="<?php echo esc_attr( $this->get_field_id( 'advanced_tab' ) ); ?>">
		<p>
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Controls help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'controls_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'controls_help' ) ); ?>"><?php esc_html_e( 'Controls are on by default. Pro tip: if you toggle Controls off, make sure to toggle Autoplay on (and Muted to make sure Autoplay works). If you do not, the user will have no way of beginning video playback.', 'swarmify' ); ?></small>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_controls')); ?>">
				<?php esc_html_e( 'Controls:', 'swarmify'); ?>
			</label>
			<label class="wp_switch">
				<input type="checkbox" 
				<?php 
				if ( 1 === (int) $swarmify_controls ) {
					echo 'checked="checked"';
				} 
				?>
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_controls')); ?>" 
				id="<?php echo esc_attr($this->get_field_id( 'swarmify_controls')); ?>"
				aria-describedby="<?php echo esc_attr( $this->get_field_id( 'controls_help' ) ); ?>"
				value="1">
				<span class="wp_slider round"></span>
			</label>
		</p>
		<p>
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Play inline help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'inline_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'inline_help' ) ); ?>"><?php esc_html_e( 'Safari on iOS forces videos to fullscreen. Toggle this option on to keep the video from automatically being forced to fullscreen.', 'swarmify' ); ?></small>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_video_inline')); ?>">
				<?php esc_html_e( 'Play inline:', 'swarmify'); ?>
			</label>
			<label class="wp_switch">
				<input type="checkbox" 
				<?php 
				if ( 1 === (int) $swarmify_video_inline ) {
					echo 'checked="checked"';
				} 
				?>
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_video_inline')); ?>" 
				id="<?php echo esc_attr($this->get_field_id( 'swarmify_video_inline')); ?>"
				aria-describedby="<?php echo esc_attr( $this->get_field_id( 'inline_help' ) ); ?>"
				value="1">
				<span class="wp_slider round"></span>
			</label>
		</p>
		<p>
			<button type="button" class="swarmify_info" aria-label="<?php esc_attr_e( 'Responsive help', 'swarmify' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $this->get_field_id( 'responsive_help' ) ); ?>">i</button>
			<small class="swarmify_info_tooltip" id="<?php echo esc_attr( $this->get_field_id( 'responsive_help' ) ); ?>"><?php esc_html_e( 'The player is responsive by default. If you toggle this option off, the player will maintain height and width no matter what changes are made to the size of the browser window.', 'swarmify' ); ?></small>
			<label
				for="<?php echo esc_attr($this->get_field_id( 'swarmify_unresponsive')); ?>">
				<?php esc_html_e( 'Responsive:', 'swarmify'); ?>
			</label>
			<label class="wp_switch">
				<input type="checkbox" 
				<?php 
				if ( 1 === (int) $swarmify_unresponsive ) {
					echo 'checked="checked"';
				} 
				?>
				name="<?php echo esc_attr($this->get_field_name( 'swarmify_unresponsive')); ?>" 
				id="<?php echo esc_attr($this->get_field_id( 'swarmify_unresponsive')); ?>"
				aria-describedby="<?php echo esc_attr( $this->get_field_id( 'responsive_help' ) ); ?>"
				value="1">
				<span class="wp_slider round"></span>
			</label>
		</p>
	</div>
</div>
