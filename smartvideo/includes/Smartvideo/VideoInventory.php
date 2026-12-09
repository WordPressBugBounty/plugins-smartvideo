<?php

namespace Swarmify\Smartvideo;

/**
 * Counts the published pages that carry SmartVideo videos or YouTube/Vimeo
 * embeds, for the Setup tab. Computed locally; nothing leaves the site.
 */
class VideoInventory {

	const TRANSIENT = 'smartvideo_video_inventory';

	const FILL_HOOK = 'smartvideo_fill_video_inventory';

	const CAP = 100;

	const MAX_BATCHES = 5;

	const BUDGET_SECONDS = 2;

	const BUILDER_META_KEYS = [
		'_elementor_data',
		'_fl_builder_data',
		'_bricks_page_content_2',
		'_breakdance_data',
		'_zionbuilder_page_elements',
		'panels_data',
		'_themify_builder_settings_json',
		'dslc_code',
	];

	const BUILDER_ELEMENT_RE = '/'
		. '"widgetType":"(?:smartvideo|swarmify-atomic-smartvideo)"'
		. '|s:4:"type";s:(?:10:"SmartVideo"|30:"class-beaverbuilder-smartvideo");'
		. '|s:4:"name";s:10:"smartvideo";'
		. '|Swarmify\\\\+Breakdance\\\\+SmartVideo'
		. '/';

	const PROVIDER_HOSTS = 'youtube(?:-nocookie)?\.com|youtu\.be|(?:player\.)?vimeo\.com';

	const PROVIDER_RE = '/' . self::PROVIDER_HOSTS . '/';

	public const VIDEO_IFRAME_RE = '/<iframe(?=[\s>])[^<>]*\ssrc=["\'][^"\'<]*(?:' . self::PROVIDER_HOSTS . ')[^"\'<]*["\']/i';

	/**
	 * @param bool $force Skip the cached result.
	 * @return array{smartvideo: array, provider: array, generated_at: int}
	 */
	public static function get( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( self::TRANSIENT );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$deadline  = microtime( true ) + self::BUDGET_SECONDS;
		$inventory = [
			'smartvideo'   => self::scan( [ 'smartvideo' ], [ WooProductVideo::META_KEY ], [ __CLASS__, 'has_smartvideo' ], $deadline ),
			'provider'     => self::scan( [ 'youtube.com', 'youtube-nocookie.com', 'youtu.be', 'vimeo.com' ], [], [ __CLASS__, 'has_provider_only' ], $deadline ),
			'generated_at' => time(),
		];
		set_transient( self::TRANSIENT, $inventory, 12 * HOUR_IN_SECONDS );

		return $inventory;
	}

	/**
	 * Hooked to FILL_HOOK, a one-off cron event, so an admin page load never waits on the scan.
	 */
	public static function fill() {
		try {
			self::get();
		} catch ( \RuntimeException $e ) {
			// Nothing was cached, so the next Dashboard load schedules another scan.
			return;
		}
	}

	/**
	 * The same state src/setup/VideoInventory.js computes; 'unknown' when no inventory is cached.
	 *
	 * @param Settings $settings Plugin settings.
	 * @param bool     $schedule Schedule a background scan when nothing is cached.
	 * @return string One of unknown, unfinished, empty, found, waiting, off, active, unconverted, pageOff.
	 */
	public static function state( Settings $settings, $schedule = false ) {
		$inventory = get_transient( self::TRANSIENT );
		if ( ! is_array( $inventory ) ) {
			if ( $schedule ) {
				wp_schedule_single_event( time(), self::FILL_HOOK );
			}
			return 'unknown';
		}

		$smartvideo = $inventory['smartvideo'] ?? null;
		$provider   = $inventory['provider'] ?? null;
		if ( ! is_array( $smartvideo ) || ! is_array( $provider ) ) {
			return 'unknown';
		}
		$unfinished = ! empty( $smartvideo['incomplete'] ) || ! empty( $provider['incomplete'] );

		if ( empty( $smartvideo['count'] ) && empty( $provider['count'] ) ) {
			return $unfinished ? 'unfinished' : 'empty';
		}
		if ( '' === $settings->get( 'swarmify_cdn_key' ) ) {
			return empty( $provider['count'] ) ? 'waiting' : 'found';
		}
		if ( 'on' !== $settings->get( 'swarmify_status' ) ) {
			return 'off';
		}
		if ( ! empty( $smartvideo['handled'] ) || ( 'on' === $settings->get( 'swarmify_toggle_youtube' ) && ! empty( $provider['handled'] ) ) ) {
			return 'active';
		}
		if ( ! empty( $provider['handled'] ) ) {
			return 'unconverted';
		}
		return $unfinished ? 'unfinished' : 'pageOff';
	}

	/**
	 * Hooked to save_post and deleted_post.
	 *
	 * @param int      $post_id Saved or deleted post ID.
	 * @param \WP_Post $post    The post.
	 */
	public static function flush_on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, get_post_types( [ 'public' => true ] ), true ) ) {
			return;
		}
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Hooked to added_post_meta, updated_post_meta and deleted_post_meta.
	 *
	 * @param int|int[] $meta_id  Meta ID(s).
	 * @param int       $post_id  Post ID.
	 * @param string    $meta_key Meta key.
	 */
	public static function flush_on_meta( $meta_id, $post_id, $meta_key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- meta action signature.
		if ( PostMeta::META_KEY === $meta_key || WooProductVideo::META_KEY === $meta_key || in_array( $meta_key, self::BUILDER_META_KEYS, true ) ) {
			delete_transient( self::TRANSIENT );
		}
	}

	/**
	 * @param array{content: string, meta: array<string, string>, disabled: bool} $post Candidate post.
	 * @return bool
	 */
	public static function has_smartvideo( array $post ) {
		if ( isset( $post['meta'][ WooProductVideo::META_KEY ] ) ) {
			$product_video = maybe_unserialize( $post['meta'][ WooProductVideo::META_KEY ] );
			if ( is_array( $product_video ) && '' !== WooProductVideo::resolve( $product_video )['src'] ) {
				return true;
			}
		}
		$haystack = $post['content'] . "\n" . implode( "\n", $post['meta'] );
		if ( isset( $post['meta']['panels_data'] ) ) {
			$haystack .= ContentDiscovery::siteorigin_scan_text( maybe_unserialize( $post['meta']['panels_data'] ) );
		}
		if ( isset( $post['meta']['_themify_builder_settings_json'] ) && class_exists( 'Smartvideo_Themify' ) ) {
			$haystack .= \Smartvideo_Themify::scan_text( $post['meta']['_themify_builder_settings_json'] );
		}
		if ( isset( $post['meta']['dslc_code'] ) && function_exists( 'dslc_json_decode' ) && class_exists( 'Smartvideo_LiveComposer_Module' )
			&& ContentDiscovery::livecomposer_videos( dslc_json_decode( $post['meta']['dslc_code'] ) ) ) {
			return true;
		}
		if ( ContentDiscovery::pagelayer_videos( $post['content'] ) ) {
			return true;
		}
		$haystack .= ContentDiscovery::siteorigin_scan_content( $post['content'] );
		return 1 === preg_match( PostMeta::SMARTVIDEO_MARKER_RE, $haystack )
			|| 1 === preg_match( self::BUILDER_ELEMENT_RE, $haystack );
	}

	/**
	 * @param array{content: string, meta: array<string, string>, disabled: bool} $post Candidate post.
	 * @return bool
	 */
	public static function has_provider_only( array $post ) {
		if ( self::has_smartvideo( $post ) ) {
			return false;
		}
		$meta = $post['meta'];
		if ( isset( $meta['_elementor_data'] ) ) {
			$tree = json_decode( $meta['_elementor_data'], true );
			if ( is_array( $tree ) && self::elementor_has_provider( $tree ) ) {
				return true;
			}
			unset( $meta['_elementor_data'] );
		}
		return 1 === preg_match( self::PROVIDER_RE, $post['content'] . "\n" . implode( "\n", $meta ) );
	}

	private static function elementor_has_provider( array $elements, $depth = 0 ) {
		if ( $depth > 32 ) {
			return false;
		}
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( ContentDiscovery::elementor_element_has_provider_video( $element )
				|| ( is_array( $element['elements'] ?? null ) && self::elementor_has_provider( $element['elements'], $depth + 1 ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param string[] $needles    LIKE terms for post content and builder metadata.
	 * @param string[] $video_keys Meta keys that hold a video whatever their value.
	 */
	private static function scan( array $needles, array $video_keys, callable $matches, $deadline ) {
		$handled    = [];
		$disabled   = [];
		$batch      = self::CAP + 1;
		$batches    = 0;
		$incomplete = false;
		do {
			if ( self::MAX_BATCHES === $batches || ( 0 < $batches && microtime( true ) >= $deadline ) ) {
				$incomplete = true;
				break;
			}
			$posts     = self::candidates( $needles, $video_keys, $batch, $batches * $batch );
			$full_page = count( $posts ) === $batch;
			++$batches;
			foreach ( $posts as $id => $post ) {
				if ( ! $matches( $post ) ) {
					continue;
				}
				if ( $post['disabled'] ) {
					$disabled[] = $id;
					continue;
				}
				// Disabled pages don't end the scan, so an older handled page behind them is still found.
				$handled[] = $id;
				if ( count( $handled ) > self::CAP ) {
					break 2;
				}
			}
		} while ( $full_page );

		$examples = [];
		// Pages SmartVideo still handles come first, so the active summary has examples to show.
		foreach ( array_slice( array_merge( $handled, $disabled ), 0, 3 ) as $id ) {
			$title      = html_entity_decode( get_the_title( $id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$examples[] = [
				'title'    => '' === trim( $title ) ? __( '(no title)', 'swarmify' ) : $title,
				'url'      => get_permalink( $id ),
				'disabled' => in_array( $id, $disabled, true ),
			];
		}

		$total = count( $handled ) + count( $disabled );
		return [
			'count'          => min( $total, self::CAP ),
			'capped'         => $total > self::CAP,
			'handled'        => min( count( $handled ), self::CAP ),
			'handled_capped' => count( $handled ) > self::CAP,
			'incomplete'     => $incomplete,
			'examples'       => $examples,
		];
	}

	/**
	 * @return array<int, array{content: string, meta: array<string, string>, disabled: bool}> Keyed by post ID, newest first.
	 */
	private static function candidates( array $needles, array $video_keys, $batch, $offset ) {
		global $wpdb;

		$types = array_values( array_diff( get_post_types( [ 'public' => true ] ), [ 'attachment' ] ) );
		$likes = [];
		foreach ( $needles as $needle ) {
			$likes[] = '%' . $wpdb->esc_like( $needle ) . '%';
		}
		$meta_keys = array_merge( self::BUILDER_META_KEYS, [ PostMeta::META_KEY, WooProductVideo::META_KEY ] );
		$keyed     = $video_keys ? " OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} k WHERE k.post_id = p.ID AND k.meta_key IN (" . implode( ',', array_fill( 0, count( $video_keys ), '%s' ) ) . ') )' : '';

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- placeholder lists are built from counts only; get() caches the result in a transient.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_content FROM {$wpdb->posts} p
				WHERE p.post_status = 'publish'
				AND p.post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ')
				AND ( ' . implode( ' OR ', array_fill( 0, count( $likes ), 'p.post_content LIKE %s' ) ) . "
					OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID
						AND m.meta_key IN (" . implode( ',', array_fill( 0, count( self::BUILDER_META_KEYS ), '%s' ) ) . ')
						AND ( ' . implode( ' OR ', array_fill( 0, count( $likes ), 'm.meta_value LIKE %s' ) ) . ' ) )' . $keyed . ' )
				ORDER BY p.post_modified DESC, p.ID DESC
				LIMIT %d OFFSET %d',
				array_merge( $types, $likes, self::BUILDER_META_KEYS, $likes, $video_keys, [ $batch, $offset ] )
			)
		);
		if ( self::query_failed() ) {
			throw new \RuntimeException( 'Video inventory candidate query failed.' );
		}
		if ( ! $rows ) {
			return [];
		}

		$posts = [];
		foreach ( $rows as $row ) {
			$posts[ (int) $row->ID ] = [
				'content'  => (string) $row->post_content,
				'meta'     => [],
				'disabled' => false,
			];
		}

		$meta = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta}
				WHERE meta_key IN (" . implode( ',', array_fill( 0, count( $meta_keys ), '%s' ) ) . ')
				AND post_id IN (' . implode( ',', array_fill( 0, count( $posts ), '%d' ) ) . ')
				ORDER BY meta_id',
				array_merge( $meta_keys, array_keys( $posts ) )
			)
		);
		if ( self::query_failed() ) {
			throw new \RuntimeException( 'Video inventory meta query failed.' );
		}
		// phpcs:enable
		$disabled_seen = [];
		foreach ( $meta as $meta_row ) {
			$id = (int) $meta_row->post_id;
			if ( PostMeta::META_KEY === $meta_row->meta_key ) {
				// First row wins, cast to bool, as PostMeta::is_disabled() reads it with get_post_meta( ..., true ).
				if ( ! isset( $disabled_seen[ $id ] ) ) {
					$posts[ $id ]['disabled'] = (bool) $meta_row->meta_value;
					$disabled_seen[ $id ]     = true;
				}
				continue;
			}
			$posts[ $id ]['meta'][ $meta_row->meta_key ] = (string) $meta_row->meta_value;
		}

		return $posts;
	}

	/**
	 * @phpstan-impure
	 */
	private static function query_failed() {
		global $wpdb;

		return '' !== $wpdb->last_error;
	}
}
