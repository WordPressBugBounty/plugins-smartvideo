<?php

namespace Swarmify\Smartvideo;

class WooProductVideo {
	public const META_KEY = '_smartvideo_product_video';

	private $emitted  = [];
	private $rendered = [];
	private $gallery  = null;

	public function __construct() {
		add_action( 'add_meta_boxes_product', [ $this, 'add_meta_box' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'admin_assets' ] );
		add_action( 'woocommerce_admin_process_product_object', [ $this, 'save' ] );
		add_action( 'woocommerce_before_template_part', [ $this, 'begin_gallery' ] );
		add_action( 'woocommerce_after_template_part', [ $this, 'end_gallery' ] );
		add_filter( 'woocommerce_single_product_image_thumbnail_html', [ $this, 'first_slide' ] );
		add_filter( 'woocommerce_single_product_video_thumbnail_html', [ $this, 'first_slide' ] );
		add_action( 'woocommerce_product_thumbnails', [ $this, 'last_slide' ], 30 );
		add_filter( 'render_block_woocommerce/product-image-gallery', [ $this, 'block_gallery' ] );
		add_filter( 'render_block_woocommerce/product-gallery', [ $this, 'block_gallery' ] );
		add_filter( 'smartvideo_force_load_script', [ $this, 'force_load' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'frontend_styles' ] );
		add_filter( 'smartvideo_schema_data', [ $this, 'video_schema' ] );
		add_filter( 'woocommerce_structured_data_product', [ $this, 'product_schema' ], 10, 2 );
	}

	public function add_meta_box() {
		add_meta_box( 'smartvideo_product_video', __( 'Product video', 'swarmify' ), [ $this, 'render_meta_box' ], 'product', 'side', 'low' );
	}

	public function admin_assets() {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'smartvideo-woo-admin', plugins_url( 'build/woo-product-admin.js', SMARTVIDEO_PLUGIN_FILE ), [ 'wp-i18n' ], SWARMIFY_PLUGIN_VERSION, true );
		wp_set_script_translations( 'smartvideo-woo-admin', 'swarmify', plugin_dir_path( SMARTVIDEO_PLUGIN_FILE ) . 'languages' );
		wp_enqueue_style( 'smartvideo-woo-admin', plugins_url( 'build/woo-product-admin.css', SMARTVIDEO_PLUGIN_FILE ), [], SWARMIFY_PLUGIN_VERSION );
		wp_style_add_data( 'smartvideo-woo-admin', 'rtl', 'replace' );
	}

	public function render_meta_box( $post ) {
		$meta = self::resolve( (array) get_post_meta( $post->ID, self::META_KEY, true ) );
		$src  = $meta['src'];

		$placements = [
			'last'  => __( 'Gallery, last slide', 'swarmify' ),
			'first' => __( 'Gallery, first slide', 'swarmify' ),
			'below' => __( 'Below gallery', 'swarmify' ),
		];
		wp_nonce_field( 'smartvideo_product_video', 'smartvideo_product_video_nonce' );
		?>
		<div class="sv-product-video-fields">
			<p><label for="sv-product-video-src"><?php esc_html_e( 'Video URL', 'swarmify' ); ?></label>
			<input id="sv-product-video-src" class="widefat" type="url" name="smartvideo_product_video[src]" value="<?php echo esc_attr( $src ); ?>" aria-describedby="sv-product-video-help" /></p>
			<p id="sv-product-video-error" class="notice notice-error inline" role="alert" hidden><?php esc_html_e( 'This video URL could not be used. Enter a video file URL, YouTube URL, or Vimeo URL.', 'swarmify' ); ?></p>
			<input id="sv-product-video-attachment" type="hidden" name="smartvideo_product_video[attachment_id]" value="<?php echo esc_attr( $meta['attachment_id'] ); ?>" />
			<p><button type="button" class="button" data-sv-product-pick="video"><?php esc_html_e( 'Choose from Media Library', 'swarmify' ); ?></button></p>
			<p id="sv-product-video-help" class="description"><?php esc_html_e( "Choose a video file or paste a video, YouTube, or Vimeo URL. One per product; it won't autoplay.", 'swarmify' ); ?></p>
			<p><label><?php esc_html_e( 'Poster image (optional)', 'swarmify' ); ?></label></p>
			<p class="description"><?php esc_html_e( 'Shown before the video plays.', 'swarmify' ); ?></p>
			<input id="sv-product-video-poster" type="hidden" name="smartvideo_product_video[poster_id]" value="<?php echo esc_attr( $meta['poster_id'] ); ?>" />
			<img id="sv-product-video-preview" src="<?php echo esc_url( $meta['poster_id'] ? wp_get_attachment_image_url( $meta['poster_id'], 'medium' ) : '' ); ?>" alt="" <?php echo $meta['poster_id'] ? '' : 'hidden'; ?> />
			<p><button type="button" class="button" data-sv-product-pick="image"><?php esc_html_e( 'Choose poster', 'swarmify' ); ?></button>
				<?php if ( $meta['poster_id'] ) : ?>
					<button type="button" class="button-link" data-sv-product-remove-poster><?php esc_html_e( 'Remove poster', 'swarmify' ); ?></button>
				<?php endif; ?>
			</p>
			<p><label for="sv-product-video-placement"><?php esc_html_e( 'Placement', 'swarmify' ); ?></label>
			<select id="sv-product-video-placement" class="widefat" name="smartvideo_product_video[placement]">
				<?php foreach ( $placements as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $meta['placement'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></p>
		</div>
		<?php
	}

	public static function sanitize( array $input ) {
		$attachment = isset( $input['attachment_id'] ) && is_scalar( $input['attachment_id'] ) ? absint( $input['attachment_id'] ) : 0;
		$poster     = isset( $input['poster_id'] ) && is_scalar( $input['poster_id'] ) ? absint( $input['poster_id'] ) : 0;
		$src        = isset( $input['src'] ) && is_string( $input['src'] ) ? esc_url_raw( trim( $input['src'] ), [ 'http', 'https' ] ) : '';
		return [
			'src'           => VideoUrl::normalize( $src ),
			'attachment_id' => $attachment && wp_attachment_is( 'video', $attachment ) ? $attachment : 0,
			'poster_id'     => $poster && wp_attachment_is_image( $poster ) ? $poster : 0,
			'placement'     => isset( $input['placement'] ) && in_array( $input['placement'], [ 'last', 'first', 'below' ], true ) ? $input['placement'] : 'last',
		];
	}

	public static function resolve( array $raw ) {
		$meta = self::sanitize( $raw );
		if ( $meta['attachment_id'] ) {
			$meta['src'] = (string) wp_get_attachment_url( $meta['attachment_id'] );
		} elseif ( ! empty( $raw['attachment_id'] ) ) {
			// The Media Library video was deleted; src still holds its dead URL.
			$meta['src'] = '';
		}
		return $meta;
	}

	public function save( $product ) {
		if ( ! isset( $_POST['smartvideo_product_video_nonce'], $_POST['smartvideo_product_video'] ) || ! is_array( $_POST['smartvideo_product_video'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['smartvideo_product_video_nonce'] ) ), 'smartvideo_product_video' ) ||
			! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		$meta = self::sanitize( wp_unslash( $_POST['smartvideo_product_video'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize validates each field and media type.
		if ( '' === $meta['src'] && ! $meta['attachment_id'] ) {
			$product->delete_meta_data( self::META_KEY );
		} else {
			$product->update_meta_data( self::META_KEY, $meta );
		}
	}

	private function data( $product_id ) {
		if ( ! $product_id || PostMeta::is_disabled( (int) $product_id ) ) {
			return [];
		}
		$raw = get_post_meta( $product_id, self::META_KEY, true );
		if ( ! is_array( $raw ) ) {
			return [];
		}
		$meta = self::resolve( $raw );
		return '' !== $meta['src'] ? $meta : [];
	}

	private function current_product() {
		global $product;
		return $product instanceof \WC_Product ? $product : null;
	}

	private function poster( array $meta, $main, $main_id ) {
		$id = $meta['poster_id'] ?: ( $meta['attachment_id'] ? get_post_thumbnail_id( $meta['attachment_id'] ) : 0 );
		if ( $id ) {
			$image = wp_get_attachment_image_src( $id, 'full' );
			if ( $image ) {
				return [ $image[0], (int) $image[1], (int) $image[2], wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' ) ];
			}
		}
		$youtube_id = VideoUrl::youtube_id( $meta['src'] );
		if ( null !== $youtube_id ) {
			$url = 'https://i.ytimg.com/vi/' . $youtube_id . '/hqdefault.jpg';
		} else {
			$url = VideoThumbnail::vimeo( $meta['src'] );
		}
		if ( '' !== $url ) {
			return [ $url, 640, 360, $url ];
		}
		return $main ? [ $main[0], (int) $main[1], (int) $main[2], wp_get_attachment_image_url( $main_id, 'woocommerce_gallery_thumbnail' ) ] : [ '', 640, 360, wc_placeholder_img_src() ];
	}

	public function slide_html( $product, $below = false, $only_slide = false ) {
		$meta = $this->data( $product->get_id() );
		if ( ! $meta || ! $this->can_play() ) {
			return '';
		}
		$main_id = $product->get_image_id();
		$main    = wp_get_attachment_image_src( $main_id, 'full' );

		list( $poster, $width, $height, $thumb ) = $this->poster( $meta, $main, $main_id );

		$ratio = $main && $main[1] && $main[2] ? (int) $main[1] . '/' . (int) $main[2] : '16/9';
		$html  = Swarmify::render_tag( [
			'src'         => $meta['src'],
			'poster'      => $poster,
			'autoplay'    => 'false',
			'controls'    => 'true',
			'playsinline' => 'true',
			'responsive'  => 'true',
		], $this->settings(), [ 'priority' => $only_slide || ( 'first' === $meta['placement'] && ! $below ) ] );
		if ( '' === $html ) {
			return '';
		}
		$this->emitted[ $product->get_id() ]  = true;
		$this->rendered[ $product->get_id() ] = $meta['src'];
		wp_enqueue_script( 'smartvideo-woo-gallery', plugins_url( 'build/woo-product-gallery.js', SMARTVIDEO_PLUGIN_FILE ), [ 'jquery' ], SWARMIFY_PLUGIN_VERSION, true );
		wp_enqueue_style( 'smartvideo-woo-gallery', plugins_url( 'build/woo-product-gallery.css', SMARTVIDEO_PLUGIN_FILE ), [], SWARMIFY_PLUGIN_VERSION );
		wp_style_add_data( 'smartvideo-woo-gallery', 'rtl', 'replace' );
		$class     = $below ? 'smartvideo-product-below' : 'woocommerce-product-gallery__image smartvideo-product-slide';
		$thumb_alt = sprintf(
			/* translators: %s: product name. */
			__( '%s video', 'swarmify' ),
			$product->get_name()
		);
		return '<div class="' . $class . '"' . ( $below ? '' : ' style="--sv-product-ratio:' . esc_attr( $ratio ) . '"' ) . ' data-thumb="' . esc_url( $thumb ) . '" data-thumb-alt="' . esc_attr( $thumb_alt ) . '">'
			. $html . '<img class="smartvideo-pswp-proxy" hidden alt="" data-large_image="' . esc_url( $poster ?: $thumb ) . '" data-large_image_width="' . esc_attr( $width ) . '" data-large_image_height="' . esc_attr( $height ) . '" /></div>';
	}

	public function begin_gallery( $template_name ) {
		if ( 'single-product/product-image.php' !== $template_name ) {
			return;
		}
		if ( null !== $this->gallery && ob_get_level() <= $this->gallery['level'] ) {
			unset( $this->emitted[ $this->gallery['product']->get_id() ] );
			$this->gallery = null;
		}
		$product = $this->current_product();
		if ( ! $product || ! $this->data( $product->get_id() ) ) {
			return;
		}
		$product_id       = $product->get_id();
		$previous         = $this->gallery;
		$previous_emitted = ! empty( $this->emitted[ $product_id ] );
		$this->gallery    = [
			'level'   => ob_get_level(),
			'product' => $product,
		];
		unset( $this->emitted[ $product_id ] );
		ob_start( function ( $html, $phase ) use ( $product, $product_id, $previous, $previous_emitted ) {
			try {
				return ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) || ! empty( $this->emitted[ $product_id ] ) ? $html : $this->insert_below( $html, $product );
			} finally {
				if ( $phase & PHP_OUTPUT_HANDLER_FINAL ) {
					$this->gallery = $previous;
					if ( null !== $previous || ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) ) {
						$this->emitted[ $product_id ] = $previous_emitted;
					}
				}
			}
		} );
	}

	public function end_gallery( $template_name ) {
		if ( 'single-product/product-image.php' === $template_name && null !== $this->gallery &&
			$this->current_product() === $this->gallery['product'] && ob_get_level() === $this->gallery['level'] + 1 ) {
			ob_end_flush();
		}
	}

	private function insert_below( $html, $product ) {
		$video = $this->slide_html( $product, true );
		if ( '' === $video ) {
			return $html;
		}
		$trimmed = rtrim( $html );
		$tags    = new \WP_HTML_Tag_Processor( ltrim( $trimmed ) );
		if ( ! $tags->next_token() || '#tag' !== $tags->get_token_type() || $tags->is_tag_closer() || ! $tags->has_class( 'woocommerce-product-gallery' ) ) {
			return $html . $video;
		}
		$tag   = $tags->get_tag();
		$depth = 1;
		while ( $tags->next_tag( [
			'tag_name'    => $tag,
			'tag_closers' => 'visit',
		] ) ) {
			$depth += $tags->is_tag_closer() ? -1 : 1;
			if ( 0 === $depth ) {
				if ( ! $tags->next_token() && preg_match( '~</' . $tag . '\s*>$~i', $trimmed, $closing ) ) {
					return substr_replace( $html, $video, strlen( $trimmed ) - strlen( $closing[0] ), 0 );
				}
				break;
			}
		}
		return $html . $video;
	}

	public function first_slide( $html ) {
		$product = $this->current_product();
		$meta    = $product ? $this->data( $product->get_id() ) : [];
		if ( ! $meta || ! empty( $this->emitted[ $product->get_id() ] ) || 'below' === $meta['placement'] ) {
			return $html;
		}
		$tags = new \WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag() && $tags->has_class( 'woocommerce-product-gallery__image--placeholder' ) && ! $tags->has_class( 'woocommerce-product-gallery__image' ) ) {
			return $this->slide_html( $product, false, true ) ?: $html;
		}
		return 'first' === $meta['placement'] ? $this->slide_html( $product ) . $html : $html;
	}

	public function last_slide() {
		$product = $this->current_product();
		$meta    = $product ? $this->data( $product->get_id() ) : [];
		if ( $meta && empty( $this->emitted[ $product->get_id() ] ) && 'below' !== $meta['placement'] ) {
			echo $this->slide_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_tag and the wrapper escape their own attributes.
		}
	}

	public function block_gallery( $html ) {
		$product = $this->current_product();
		if ( ! $product && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
		}
		return $product && empty( $this->emitted[ $product->get_id() ] ) ? $this->insert_below( $html, $product ) : $html;
	}

	public function force_load( $force ) {
		return $force || ( is_product() && $this->can_play() && (bool) $this->data( get_queried_object_id() ) );
	}

	private function settings() {
		return new Settings( 'SmartVideo', SWARMIFY_PLUGIN_VERSION );
	}

	private function can_play() {
		return $this->settings()->is_active();
	}

	public function frontend_styles() {
		if ( $this->force_load( false ) ) {
			wp_enqueue_style( 'smartvideo-woo-gallery', plugins_url( 'build/woo-product-gallery.css', SMARTVIDEO_PLUGIN_FILE ), [], SWARMIFY_PLUGIN_VERSION );
			wp_style_add_data( 'smartvideo-woo-gallery', 'rtl', 'replace' );
		}
	}

	private function owners() {
		$owners = [];
		foreach ( $this->rendered as $id => $src ) {
			$owners += [ SchemaCollector::source_key( $src ) => $id ];
		}
		return $owners;
	}

	public function video_schema( $schema ) {
		$items  = isset( $schema['@graph'] ) ? $schema['@graph'] : [ $schema ];
		$owners = $this->owners();
		foreach ( $items as &$item ) {
			if ( isset( $item['contentUrl'] ) && ! isset( $item['@id'] ) ) {
				$id = $owners[ SchemaCollector::source_key( $item['contentUrl'] ) ] ?? null;
				if ( null !== $id ) {
					$item['@id']  = get_permalink( $id ) . '#smartvideo-product-video';
					$item['name'] = html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				}
			}
		}
		unset( $item );
		if ( isset( $schema['@graph'] ) ) {
			$schema['@graph'] = $items;
			return $schema;
		}
		return $items[0];
	}

	public function product_schema( $schema, $product ) {
		$id = $product->get_id();
		if ( isset( $this->rendered[ $id ] ) && ( $this->owners()[ SchemaCollector::source_key( $this->rendered[ $id ] ) ] ?? null ) === $id &&
			'on' === $this->settings()->get( 'swarmify_toggle_schema' ) && SchemaCollector::is_published( $this->rendered[ $id ] ) ) {
			$link = [ '@id' => get_permalink( $id ) . '#smartvideo-product-video' ];
			if ( isset( $schema['subjectOf'] ) ) {
				$existing            = $schema['subjectOf'];
				$schema['subjectOf'] = is_array( $existing ) && isset( $existing[0] ) ? array_merge( $existing, [ $link ] ) : [ $existing, $link ];
			} else {
				$schema['subjectOf'] = $link;
			}
		}
		return $schema;
	}
}
