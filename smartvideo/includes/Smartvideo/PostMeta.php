<?php

namespace Swarmify\Smartvideo;

/**
 * Registers the per-page SmartVideo disable toggle.
 *
 * Provides a meta box in the classic editor and exposes the meta field
 * to the REST API so the Gutenberg sidebar panel can read/write it.
 */
class PostMeta {

	const META_KEY = '_smartvideo_disabled';

	const SMARTVIDEO_MARKER_RE = '/\[smartvideo[\s\]]|\[smartvideo_wpbakery[\s\]]|\[smartvideo_vcv[\s\]]|\[smartvideo_divi_module|wp:smartvideo\/|<smartvideo[\s>]|"element_type"\s*:\s*"smartvideo_zion"/';

	public function register_meta() {
		$post_types = get_post_types( array( 'public' => true ) );

		foreach ( $post_types as $post_type ) {
			register_post_meta(
				$post_type,
				self::META_KEY,
				array(
					'show_in_rest'  => true,
					'single'        => true,
					'type'          => 'boolean',
					'default'       => false,
					'auth_callback' => function ( $allowed, $meta_key, $object_id ) {
						return current_user_can( 'edit_post', $object_id );
					},
				)
			);
		}
	}

	/**
	 * @param string $post_type Post type of the screen being built.
	 */
	public function add_meta_box( $post_type = '' ) {
		$public = get_post_types( array( 'public' => true ) );
		// Without `editor` support (attachments, builder templates) there is no content for the toggle to act on.
		$post_types = array_intersect( $public, get_post_types_by_support( 'editor' ) );
		// A post already flagged keeps the box on any public type, so the flag can still be cleared.
		if ( in_array( $post_type, $public, true ) && self::is_disabled() ) {
			$post_types[] = $post_type;
		}

		// The block editor panel (gutenberg-sidebar.js) needs `meta` in the REST response, which core
		// exposes only for post, page and types supporting `custom-fields`. Elsewhere the classic box
		// stays, at the cost of an un-iframed editor canvas.
		$has_panel = ( in_array( $post_type, array( 'post', 'page' ), true ) || post_type_supports( $post_type, 'custom-fields' ) )
			&& registered_meta_key_exists( 'post', self::META_KEY, $post_type );

		add_meta_box(
			'smartvideo_disable',
			__( 'SmartVideo', 'swarmify' ),
			array( $this, 'render_meta_box' ),
			$post_types,
			'side',
			'default',
			$has_panel ? array( '__back_compat_meta_box' => true ) : null
		);
	}

	/**
	 * @param \WP_Post $post Current post object.
	 */
	public function render_meta_box( $post ) {
		$disabled    = (bool) get_post_meta( $post->ID, self::META_KEY, true );
		$is_post     = 'post' === $post->post_type;
		$has_videos  = (bool) preg_match( self::SMARTVIDEO_MARKER_RE, $post->post_content );
		$describedby = 'smartvideo-disable-description' . ( $has_videos ? ' smartvideo-disable-warning' : '' );
		wp_nonce_field( 'smartvideo_disable_nonce', 'smartvideo_disable_nonce' );
		?>
		<p>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::META_KEY ); ?>" value="1" aria-describedby="<?php echo esc_attr( $describedby ); ?>" <?php checked( $disabled ); ?> />
				<?php echo esc_html( $is_post ? __( 'Disable SmartVideo on this post', 'swarmify' ) : __( 'Disable SmartVideo on this page', 'swarmify' ) ); ?>
			</label>
		</p>
		<p id="smartvideo-disable-description" class="description"><?php echo esc_html( $is_post ? __( "Videos added with SmartVideo won't appear on this post. YouTube and Vimeo embeds stay as the original embed.", 'swarmify' ) : __( "Videos added with SmartVideo won't appear on this page. YouTube and Vimeo embeds stay as the original embed.", 'swarmify' ) ); ?></p>
		<?php if ( $has_videos ) : ?>
			<div id="smartvideo-disable-warning" class="notice notice-warning inline">
				<p><?php echo esc_html( $is_post ? __( "This post has SmartVideo videos. They'll be hidden while this is checked.", 'swarmify' ) : __( "This page has SmartVideo videos. They'll be hidden while this is checked.", 'swarmify' ) ); ?></p>
			</div>
			<?php
		endif;
	}

	/**
	 * @param int $post_id Post ID.
	 */
	public function save_meta_box( $post_id ) {
		if ( ! isset( $_POST['smartvideo_disable_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['smartvideo_disable_nonce'] ) ), 'smartvideo_disable_nonce' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// The raw array access must stay inside empty() -- that is what
		// suppresses the undefined-index warning when the box is unchecked.
		// wp_unslash() would defeat that, and is pointless for a bool check.

		// Delete rather than store 0, so every saved post doesn't grow a
		// wp_postmeta row; is_disabled() reads a missing row as false anyway.
		if ( ! empty( $_POST[ self::META_KEY ] ) ) {
			update_post_meta( $post_id, self::META_KEY, 1 );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	/**
	 * @param int|null $post_id Post ID (defaults to current post).
	 * @return bool
	 */
	public static function is_disabled( ?int $post_id = null ) {
		if ( null === $post_id ) {
			$post_id = get_the_ID();
		}
		if ( ! $post_id ) {
			return false;
		}
		return (bool) get_post_meta( $post_id, self::META_KEY, true );
	}

	public static function is_queried_post_disabled(): bool {
		return is_singular() && self::is_disabled( get_queried_object_id() );
	}

	/**
	 * @param string[] $post_states Labels shown after the title in list tables.
	 * @param \WP_Post $post        Listed post.
	 * @return string[]
	 */
	public function add_post_state( $post_states, $post ) {
		if ( self::is_disabled( $post->ID ) ) {
			$post_states['smartvideo_disabled'] = __( 'SmartVideo off', 'swarmify' );
		}
		return $post_states;
	}
}
