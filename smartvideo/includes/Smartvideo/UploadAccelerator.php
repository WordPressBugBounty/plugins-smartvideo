<?php

namespace Swarmify\Smartvideo;

/**
 * Registers upload acceleration
 *
 * @link       https://swarmify.com/?smartvideo_wordpress_plugin
 * @since      2.1.0
 *
 * @package    Swarmify
 * @subpackage Swarmify/includes
 */

/**
 * Register upload acceleration for the plugin.
 *
 * @package    Swarmify
 */
class UploadAccelerator {

	/**
	 * Upper bound on the number of chunks a single upload can declare.
	 * Even a 100GB upload runs to only a few thousand chunks, so anything
	 * past 10k is a bogus request.
	 *
	 * @since 2.3.0
	 * @var int
	 */
	const MAX_CHUNKS = 10000;

	/**
	 * UploadAccelerator instance.
	 *
	 * @since 2.1.0
	 * @static
	 * @var UploadAccelerator|false
	 */
	private static $instance = false;

	private $upload_id_script_added = false;

	/**
	 * Get the singleton instance, creating it on first call.
	 *
	 * @since 1.0.0
	 * @static
	 *
	 * @return UploadAccelerator
	 */
	public static function get_instance() {

		if ( ! self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {

		add_action( 'swarmify_cleanup_chunks', array( $this, 'cleanup_stale_chunks' ) );
		if ( ! wp_next_scheduled( 'swarmify_cleanup_chunks' ) ) {
			if ( false === wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'swarmify_cleanup_chunks' ) ) {
				$this->log_debug( 'SmartVideo Upload: Failed to schedule swarmify_cleanup_chunks. Stale .part files will accumulate.' );
			}
		}

		if ( get_option( 'swarmify_toggle_uploadacceleration', 'on' ) === 'on' ) {
			add_filter( 'plupload_init', array( $this, 'filter_plupload_settings' ) );
			add_filter( 'upload_post_params', array( $this, 'filter_plupload_params' ) );
			add_filter( 'plupload_default_settings', array( $this, 'filter_plupload_settings' ) );
			add_filter( 'plupload_default_params', array( $this, 'filter_plupload_params' ) );
			add_action( 'wp_ajax_swarmify_upload_accelerator', array( $this, 'ajax_chunk_receiver' ) ); // admin-ajax.php prefixes the posted action name with wp_ajax_
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_upload_id_script' ) );
			// Elementor's editor and the Customizer never fire admin_enqueue_scripts,
			// yet their media modals still upload through swarmify_upload_accelerator.
			add_action( 'wp_enqueue_media', array( $this, 'enqueue_upload_id_script' ) );

			// This is used by other forms and confuses them. But it gets ignored
			// for media uploads as we set a custom limit in 'filter_plupload_settings'
			// add_filter( 'upload_size_limit', array( $this, 'filter_upload_size_limit' ) );
		}
	}

	/**
	 * Filter plupload params.
	 *
	 * @since 1.2.0
	 */
	public function filter_plupload_params( $plupload_params ) {

		$plupload_params['action'] = 'swarmify_upload_accelerator';
		return $plupload_params;
	}

	/**
	 * Enqueue inline JS that posts plupload's per-file id as `swarmify_upload_id`,
	 * so the server can tell apart concurrent uploads of the same filename by the
	 * same user. Plupload does not send that id on its own.
	 *
	 * @since 2.3.0
	 */
	public function enqueue_upload_id_script() {
		if ( $this->upload_id_script_added ) {
			return;
		}
		$this->upload_id_script_added = true;

		// Patch the constructor rather than one uploader, so every uploader gets
		// the binding whichever admin screen created it. Attaching to both script
		// handles is safe — inline data prints only if its handle is enqueued.
		$js = <<<'JS'
(function(){
if(typeof plupload==="undefined"||!plupload.Uploader||plupload.Uploader.__svPatched)return;
plupload.Uploader.__svPatched=true;
var Orig=plupload.Uploader;
plupload.Uploader=function(opts){
	var inst=new Orig(opts);
	inst.bind("BeforeUpload",function(up,file){
		up.settings.multipart_params=up.settings.multipart_params||{};
		up.settings.multipart_params.swarmify_upload_id=file.id;
	});
	return inst;
};
plupload.Uploader.prototype=Orig.prototype;
}());
JS;

		wp_add_inline_script( 'wp-plupload', $js );
		wp_add_inline_script( 'plupload-handlers', $js );
	}

	/**
	 * Filter plupload settings.
	 *
	 * @since 1.0.0
	 */
	public function filter_plupload_settings( $plupload_settings ) {
		$chunk_size = $this->get_chunk_size();
		$retries    = 7;

		$plupload_settings['url']                      = admin_url( 'admin-ajax.php' );
		$plupload_settings['filters']['max_file_size'] = $this->filter_upload_size_limit() . 'b';
		$plupload_settings['chunk_size']               = $chunk_size . 'b';
		$plupload_settings['max_retries']              = $retries;
		return $plupload_settings;
	}

	/**
	 * Return the maximum upload size.
	 *
	 * @since 1.0.0
	 *
	 * @return float|int Free disk space in bytes, or 5 GiB when unavailable.
	 */
	public function filter_upload_size_limit() {

		$disabled          = ini_get( 'disable_functions' );
		$freeSpaceDisabled = $disabled && strpos( $disabled, 'disk_free_space' ) !== false;

		if ( $freeSpaceDisabled ) {
			$bytes = null;
		} else {
			$bytes = disk_free_space( sys_get_temp_dir() );
		}

		if ( false === $bytes || is_null( $bytes ) ) {
			$bytes = 5 * 1024 * 1024 * 1024;
		}
		return $bytes;
	}

	private function get_upload_max_size( $unfiltered ) {
		$max = apply_filters( 'swarmify_upload_max_size', $unfiltered );
		// 2.4.9 never enforced a non-positive result as a limit; refusing every upload would break those sites.
		return is_numeric( $max ) && $max > 0 ? (float) $max : (float) $unfiltered;
	}

	private function get_accumulator_capacity( $dir, $accumulated = false, &$measured = null ) {
		$disabled = ini_get( 'disable_functions' );
		$bytes    = false;
		if ( ! $disabled || false === strpos( $disabled, 'disk_free_space' ) ) {
			$bytes = disk_free_space( $dir );
		}
		$measured = false !== $bytes;
		if ( false === $bytes ) {
			return 5.0 * 1024 * 1024 * 1024;
		}
		$stored_size = 0.0;
		if ( false !== $accumulated && $accumulated['blocks'] >= 0 ) {
			$stored_size = min( (float) $accumulated['size'], (float) $accumulated['blocks'] * 512.0 );
		}
		return (float) $bytes + $stored_size;
	}

	/**
	 * Return the chunk size to use
	 *
	 * Half of `post_max_size`, with a 4 MiB minimum and fallback.
	 *
	 * @since 1.0.0
	 *
	 * @return int $bytes Chunk size for uploads
	 */
	public function get_chunk_size() {

		$post_max = ini_get( 'post_max_size' );
		if ( false === $post_max || '' === $post_max ) {
			return 4 * 1024 * 1024;
		}

		$val = trim( $post_max );
		if ( '' === $val ) {
			return 4 * 1024 * 1024;
		}
		$last = strtolower( $val[ strlen( $val ) - 1 ] );
		$val  = intval( $val );
		switch ( $last ) {
			case 'g':
				$val *= 1024; // Fall-through
			case 'm':
				$val *= 1024; // Fall-through
			case 'k':
				$val *= 1024;
		}

		return max( intval( $val / 2 ), 4 * 1024 * 1024 );
	}

	/**
	 * Return the directory where upload chunks accumulate.
	 *
	 * Kept inside the site rather than the shared OS temp dir, where anyone else
	 * on the host could pre-plant a symlink at the predictable accumulator path,
	 * and locked down against being read over the web.
	 *
	 * @since 2.3.0
	 *
	 * @return string Absolute path to the chunks directory.
	 */
	private function get_chunks_dir() {
		foreach ( $this->get_chunks_dir_candidates() as $candidate ) {
			$dir = $this->prepare_chunks_dir( $candidate );
			if ( '' !== $dir ) {
				return $dir;
			}
		}
		return '';
	}

	/**
	 * Locations to try for the chunk accumulator, in order of preference.
	 *
	 * Some hosts ship wp-content read-only, so the uploads dir — writable on any
	 * working install — is the fallback. The OS temp dir is deliberately not a
	 * candidate: it is shared with everyone else on the host.
	 *
	 * @since 2.3.3
	 *
	 * @return string[] Absolute directory paths to try.
	 */
	private function get_chunks_dir_candidates() {
		$candidates = [ WP_CONTENT_DIR . '/.swarmify-chunks' ];

		$uploads = wp_get_upload_dir();
		if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ) {
			$candidates[] = $uploads['basedir'] . '/.swarmify-chunks';
		}

		return $candidates;
	}

	/**
	 * Create and harden one candidate chunks directory.
	 *
	 * @since 2.3.3
	 *
	 * @param string $dir Absolute path to prepare.
	 * @return string The path, or '' if it cannot be used.
	 */
	private function prepare_chunks_dir( $dir ) {
		// is_dir() follows symlinks, so check for one first: a planted link would
		// redirect the whole accumulator into a directory someone else controls.
		if ( is_link( $dir ) ) {
			$this->log_debug( 'SmartVideo Upload: Refusing symlinked chunks directory: ' . $dir );
			return '';
		}
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			$this->log_debug( 'SmartVideo Upload: Failed to create chunks directory: ' . $dir );
			return '';
		}
		// Re-apply the perms and guard files on every call — a directory that
		// already exists skips the mkdir branch above and would otherwise keep
		// whatever permissions it was created with.
		if ( ! @chmod( $dir, 0700 ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
			$this->log_debug( 'SmartVideo Upload: Failed to set 0700 on chunks directory: ' . $dir );
		}
		// Everything downstream assumes nobody else can write here, so refuse a
		// directory the chmod above could not lock down.
		clearstatcache( true, $dir );
		$perms = @fileperms( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( false === $perms || ( $perms & 0022 ) ) {
			$this->log_debug( 'SmartVideo Upload: Refusing group/world-writable chunks directory: ' . $dir );
			return '';
		}
		// chmod() silently does nothing on a directory another OS user owns; refuse it before writing guards.
		if ( ! is_writable( $dir ) ) {
			$this->log_debug( 'SmartVideo Upload: Chunks directory not writable by web user (ownership mismatch?): ' . $dir );
			return '';
		}
		// A link at a guard path was planted by someone else, so the directory is not ours alone.
		foreach ( array(
			'.htaccess' => "Require all denied\n",
			'index.php' => "<?php\n// Silence is golden.\n",
		) as $name => $contents ) {
			$path = $dir . '/' . $name;
			clearstatcache( true, $path );
			if ( is_link( $path ) ) {
				$this->log_debug( 'SmartVideo Upload: Refusing chunks directory with a symlinked ' . $name . ' guard: ' . $path );
				return '';
			}
			$guard = $this->open_existing_file( $path );
			$bytes = false;
			if ( $guard ) {
				$bytes = stream_get_contents( $guard, strlen( $contents ) + 1 );
				fclose( $guard );
			}
			if ( $bytes !== $contents ) {
				// glob('*.tmp') misses dotted staging names, so guards use visible siblings.
				$staging = $dir . '/guard-' . bin2hex( random_bytes( 16 ) ) . '.tmp';
				if ( ! $this->write_whole_file( $path, $contents, $staging ) ) {
					$this->log_debug( 'SmartVideo Upload: Failed to write ' . $name . ' guard to chunks directory: ' . $dir );
					return '';
				}
			}
		}
		return $dir;
	}

	private function write_whole_file( $path, $contents, $staging = '' ) {
		if ( '' === $staging ) {
			$staging = $path . '.' . bin2hex( random_bytes( 16 ) ) . '.migrating';
		}
		$out = $this->create_bound_file( $staging );
		if ( ! $out ) {
			return false;
		}
		$written = fwrite( $out, $contents );
		$flushed = fflush( $out );
		$closed  = fclose( $out );
		if ( strlen( $contents ) === $written && $flushed && $closed && @rename( $staging, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
			return true;
		}

		if ( is_file( $staging ) && ! is_link( $staging ) ) {
			wp_delete_file( $staging );
		}
		return false;
	}

	private function lock_upload_lifecycle( $path, $operation = LOCK_EX ) {
		// Keep at most 256 stable inodes; never unlink stripes while requests can wait.
		$path = dirname( $path ) . '/lifecycle-' . substr( md5( basename( $path ) ), 0, 2 ) . '.lock';
		$lock = $this->open_existing_file( $path );
		if ( ! $lock ) {
			$lock = $this->create_bound_file( $path );
			if ( ! $lock ) {
				$lock = $this->open_existing_file( $path );
			}
		}
		if ( ! $lock ) {
			return false;
		}
		if ( ! flock( $lock, $operation ) ) {
			fclose( $lock );
			return false;
		}
		return $lock;
	}

	private function initialize_accumulator( $path ) {
		$staging = $path . '.' . bin2hex( random_bytes( 16 ) ) . '.migrating';
		$out     = $this->create_bound_file( $staging );
		if ( ! $out ) {
			return false;
		}
		if ( ! fclose( $out ) ) {
			wp_delete_file( $staging );
			return false;
		}

		$published = false;
		clearstatcache( true, $path );
		if ( false !== @lstat( $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
			$published = true;
		} else {
			$receipts = $path . '.lock';
			if ( false !== @lstat( $receipts ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
				wp_delete_file( $receipts );
				clearstatcache( true, $receipts );
			}
			if ( false === @lstat( $receipts ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
				if ( function_exists( 'link' ) && @link( $staging, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
					wp_delete_file( $staging );
					$published = true;
				} else {
					clearstatcache( true, $path );
					$published = false !== @lstat( $path ) || @rename( $staging, $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return values are checked.
				}
			}
		}
		if ( is_file( $staging ) && ! is_link( $staging ) ) {
			wp_delete_file( $staging );
		}
		return $published;
	}

	private function create_bound_file( $path ) {
		$handle = @fopen( $path, 'xb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( ! $handle ) {
			return false;
		}
		// 'x' follows a dangling symlink and creates its target, so nothing is written until $path is proven to be the inode opened.
		$created = fstat( $handle );
		clearstatcache( true, $path );
		$placed = @lstat( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( false === $created || false === $placed
			|| 0100000 !== ( $created['mode'] & 0170000 ) || 1 !== $created['nlink']
			|| 0100000 !== ( $placed['mode'] & 0170000 ) || 1 !== $placed['nlink']
			|| $placed['dev'] !== $created['dev']
			|| $placed['ino'] !== $created['ino'] ) {
			fclose( $handle );
			return false;
		}
		return $handle;
	}

	private function open_existing_file( $path, $read_only = false ) {
		clearstatcache( true, $path );
		$lst = @lstat( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( false === $lst || 0100000 !== ( $lst['mode'] & 0170000 ) ) {
			return false;
		}
		// 'n' keeps read-only inspection from blocking on a swapped FIFO.
		$handle = @fopen( $path, $read_only ? 'rnb' : 'r+b' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( ! $handle ) {
			return false;
		}
		$opened = fstat( $handle );
		if ( false === $opened
			|| $opened['dev'] !== $lst['dev']
			|| $opened['ino'] !== $lst['ino']
			|| 0100000 !== ( $opened['mode'] & 0170000 )
			|| 1 !== $opened['nlink'] ) {
			fclose( $handle );
			return false;
		}
		return $handle;
	}

	private function copy_to_new_file( $from, $to ) {
		$staging = $to . '.' . bin2hex( random_bytes( 16 ) ) . '.migrating';
		$out     = $this->create_bound_file( $staging );
		if ( ! $out ) {
			return false;
		}
		$source  = fstat( $from );
		$copied  = false !== $source && rewind( $from )
			&& stream_copy_to_stream( $from, $out ) === $source['size']
			&& fflush( $out );
		$created = fstat( $out );
		if ( $copied && @rename( $staging, $to ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
			clearstatcache( true, $to );
			$published = @lstat( $to ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
			$bound     = false !== $created && false !== $published
				&& 0100000 === ( $published['mode'] & 0170000 )
				&& $published['dev'] === $created['dev'] && $published['ino'] === $created['ino'];
			fclose( $out );
			if ( $bound ) {
				return true;
			}
			wp_delete_file( $to );
		} else {
			fclose( $out );
			wp_delete_file( $staging );
		}
		return false;
	}

	/**
	 * Return the directory this upload's accumulator lives in.
	 *
	 * @since 2.5.0
	 *
	 * @param string $accum_name Accumulator basename, .part suffix included.
	 * @param float  $max_size   Largest accumulator accepted, in bytes.
	 * @return string Absolute path to the directory to use, or '' if there is none.
	 */
	private function get_chunks_dir_for( $accum_name, $max_size ) {
		$home  = '';
		$mtime = -1;
		foreach ( $this->get_chunks_dir_candidates() as $candidate ) {
			if ( is_link( $candidate ) ) {
				continue;
			}
			$path = $candidate . '/' . $accum_name;
			clearstatcache( true, $path );
			if ( is_link( $path ) || ! is_file( $path ) ) {
				continue;
			}
			$found = @filemtime( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
			// A future-dated mtime would beat every honest candidate forever; the
			// grace covers a storage clock a step ahead of PHP's.
			if ( false === $found || $found > time() + 2 ) {
				continue;
			}
			// A writable candidate wins ties caused by second-resolution mtimes.
			if ( $found > $mtime
				|| ( $found === $mtime
					&& '' !== $this->prepare_chunks_dir( $candidate )
					&& '' === $this->prepare_chunks_dir( $home ) ) ) {
				$home  = $candidate;
				$mtime = $found;
			}
		}

		if ( '' === $home ) {
			return $this->get_chunks_dir();
		}

		$dir = $this->prepare_chunks_dir( $home );
		if ( '' !== $dir ) {
			return $dir;
		}

		$target = $this->get_chunks_dir();
		// Migrate only out of a directory that is merely unwritable by the web
		// user: bytes in an attacker-writable one are a co-tenant's to choose, and
		// finalising them would file them as this user's attachment.
		$perms = @fileperms( $home ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( '' !== $target && false !== $perms && ! ( $perms & 0022 ) ) {
			if ( ! $this->migrate_accumulator( $home, $target, $accum_name, $max_size ) ) {
				// Chunk 0 would otherwise restart in the empty target and finalise
				// without the chunks that are still in $home.
				return '';
			}
		}
		return $target;
	}

	/**
	 * @since 2.5.0
	 *
	 * @param string $from_dir   Directory holding the accumulator.
	 * @param string $to_dir     Prepared directory to copy into.
	 * @param string $accum_name Accumulator basename.
	 * @param float  $max_size   Largest accumulator accepted, in bytes.
	 * @return bool False only when bytes worth keeping could not be moved.
	 */
	private function migrate_accumulator( $from_dir, $to_dir, $accum_name, $max_size ) {
		$from = $from_dir . '/' . $accum_name;
		if ( false === $this->is_migratable_source( $from, $max_size ) ) {
			// Nothing here we are willing to keep, so the upload starts clean.
			return true;
		}

		$copied_sidecars = array();
		$migrated        = true;
		foreach ( array(
			'.size' => $max_size,
			'.lock' => self::MAX_CHUNKS + 6,
		) as $suffix => $sidecar_cap ) {
			$from_sidecar = $from . $suffix;
			$to_sidecar   = $to_dir . '/' . $accum_name . $suffix;
			clearstatcache( true, $from_sidecar );
			if ( false !== @lstat( $from_sidecar ) // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
				&& false !== $this->is_migratable_source( $from_sidecar, $sidecar_cap ) ) {
				if ( ! $this->copy_chunk_file( $from_sidecar, $to_sidecar, $sidecar_cap ) ) {
					$migrated = false;
					break;
				}
				$copied_sidecars[] = $to_sidecar;
			} elseif ( is_file( $to_sidecar ) && ! is_link( $to_sidecar ) ) {
				wp_delete_file( $to_sidecar );
			}
		}

		if ( ! $migrated || ! $this->copy_chunk_file( $from, $to_dir . '/' . $accum_name, $max_size ) ) {
			foreach ( $copied_sidecars as $sidecar ) {
				if ( is_file( $sidecar ) && ! is_link( $sidecar ) ) {
					wp_delete_file( $sidecar );
				}
			}
			return false;
		}

		return true;
	}

	/**
	 * The lstat() of a chunk file in an unusable directory, when it may be migrated at all.
	 *
	 * @since 2.5.0
	 *
	 * @param string $from     Source path.
	 * @param float  $max_size Largest source accepted, in bytes.
	 * @return array|false The source's lstat() when it is a plain file within the cap, false otherwise.
	 */
	private function is_migratable_source( $from, $max_size ) {
		clearstatcache( true, $from );
		// Never read through a link, and never through a hardlink either: both
		// point at bytes someone else chose.
		$st = @lstat( $from ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( false === $st
			|| 0100000 !== ( $st['mode'] & 0170000 )
			|| 1 !== $st['nlink'] ) {
			$this->log_debug( 'SmartVideo Upload: Refusing to migrate non-regular chunk file: ' . $from );
			return false;
		}
		if ( $st['size'] > $max_size ) {
			$this->log_debug( 'SmartVideo Upload: Refusing to migrate chunk file larger than the free-space cap: ' . $from );
			return false;
		}
		return $st;
	}

	/**
	 * Copy one chunk file between candidate directories.
	 *
	 * @since 2.5.0
	 *
	 * @param string $from     Source path.
	 * @param string $to       Destination path.
	 * @param float  $max_size Largest source accepted, in bytes.
	 * @return bool True when the destination matches the source's byte length.
	 */
	private function copy_chunk_file( $from, $to, $max_size ) {
		$st = $this->is_migratable_source( $from, $max_size );
		if ( false === $st ) {
			return false;
		}
		clearstatcache( true, $to );
		if ( is_link( $to ) || ( file_exists( $to ) && ! is_file( $to ) ) ) {
			$this->log_debug( 'SmartVideo Upload: Refusing to migrate onto a non-regular destination: ' . $to );
			return false;
		}
		// Refuse a migration whose destination is the source inode.
		$existing = @stat( $to ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( false !== $existing && $existing['dev'] === $st['dev'] && $existing['ino'] === $st['ino'] ) {
			$this->log_debug( 'SmartVideo Upload: Refusing to migrate chunk file onto itself: ' . $from );
			return false;
		}

		$in = @fopen( $from, 'rbn' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		if ( ! $in ) {
			$this->log_debug( 'SmartVideo Upload: Failed to migrate chunk file: ' . $from . ' -> ' . $to );
			return false;
		}
		$opened = fstat( $in );
		if ( false === $opened || $opened['dev'] !== $st['dev'] || $opened['ino'] !== $st['ino']
			|| 0100000 !== ( $opened['mode'] & 0170000 ) || 1 !== $opened['nlink'] ) {
			fclose( $in );
			$this->log_debug( 'SmartVideo Upload: Refusing to migrate chunk file swapped under us: ' . $from );
			return false;
		}

		$tmp = $to . '.' . bin2hex( random_bytes( 16 ) ) . '.migrating';
		$out = $this->create_bound_file( $tmp );
		if ( ! $out ) {
			fclose( $in );
			$this->log_debug( 'SmartVideo Upload: Failed to migrate chunk file: ' . $from . ' -> ' . $to );
			return false;
		}

		$streamed = stream_copy_to_stream( $in, $out, $st['size'] ) === $st['size'] && fflush( $out );
		$written  = fstat( $out );
		// A source that grew means a concurrent chunk request is still appending to the old accumulator, so this copy is already stale.
		$after = fstat( $in );
		fclose( $in );
		clearstatcache( true, $tmp );
		$placed = @lstat( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
		if ( $streamed && false !== $after && $after['size'] === $st['size']
			&& false !== $written && $written['size'] === $st['size'] && 1 === $written['nlink']
			&& false !== $placed && 0100000 === ( $placed['mode'] & 0170000 ) && 1 === $placed['nlink']
			&& $placed['dev'] === $written['dev'] && $placed['ino'] === $written['ino']
			&& @rename( $tmp, $to ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
			clearstatcache( true, $to );
			$published = @lstat( $to ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
			$bound     = false !== $published && 0100000 === ( $published['mode'] & 0170000 )
				&& 1 === $published['nlink'] && $published['dev'] === $written['dev'] && $published['ino'] === $written['ino'];
			fclose( $out );
			if ( $bound ) {
				return true;
			}
		} else {
			fclose( $out );
		}

		$this->log_debug( 'SmartVideo Upload: Failed to migrate chunk file: ' . $from . ' -> ' . $to );
		if ( is_file( $tmp ) && ! is_link( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return false;
	}

	/**
	 * Sweep accumulator files older than 24 hours.
	 *
	 * A finished upload renames its .part file out of the chunks dir, so anything
	 * left behind is from a client that never completed.
	 *
	 * @since 2.3.0
	 */
	public function cleanup_stale_chunks() {
		// Sweep every candidate, not just the one in use — a site that regained a
		// writable wp-content would otherwise strand what the fallback left behind.
		foreach ( $this->get_chunks_dir_candidates() as $dir ) {
			$this->cleanup_stale_chunks_in( $dir );
		}
	}

	/**
	 * Sweep one accumulator directory.
	 *
	 * @since 2.3.3
	 *
	 * @param string $dir Absolute directory path.
	 * @return void
	 */
	private function cleanup_stale_chunks_in( $dir ) {
		// is_dir() follows symlinks, and this is the only path here that deletes.
		if ( ! is_dir( $dir ) || is_link( $dir ) ) {
			return;
		}
		$threshold = time() - DAY_IN_SECONDS;
		foreach ( (array) glob( $dir . '/*.part' ) as $file ) {
			if ( 1 !== preg_match( '/^[0-9a-f]{32}\.part$/D', basename( $file ) ) ) {
				continue;
			}
			$lifecycle = $this->lock_upload_lifecycle( $file, LOCK_EX | LOCK_NB );
			if ( ! $lifecycle ) {
				continue;
			}
			try {
				$part = $this->open_existing_file( $file, true );
				if ( ! $part ) {
					continue;
				}
				$opened = fstat( $part );
				fclose( $part );
				// Sibling .lock mtime reflects the last successfully appended chunk.
				$lock = $file . '.lock';
				clearstatcache( true, $lock );
				if ( file_exists( $lock ) && ! is_link( $lock ) ) {
					$lock_mtime = @filemtime( $lock ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
					if ( false !== $lock_mtime && $lock_mtime >= $threshold ) {
						continue;
					}
				}
				clearstatcache( true, $file );
				$placed = @lstat( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
				if ( false !== $opened && false !== $placed && $placed['mtime'] < $threshold
					&& 0100000 === ( $placed['mode'] & 0170000 ) && 1 === $placed['nlink']
					&& $placed['dev'] === $opened['dev'] && $placed['ino'] === $opened['ino'] ) {
					wp_delete_file( $file );
					if ( file_exists( $lock ) || is_link( $lock ) ) {
						wp_delete_file( $lock );
					}
					if ( file_exists( $file . '.size' ) ) {
						wp_delete_file( $file . '.size' );
					}
				}
			} finally {
				fclose( $lifecycle );
			}
		}
		foreach ( array_merge( (array) glob( $dir . '/*.migrating' ), (array) glob( $dir . '/*.tmp' ) ) as $file ) {
			if ( ! is_file( $file ) || is_link( $file ) || 1 !== preg_match( '/^(?:guard-[0-9a-f]{32}\.tmp|[0-9a-f]{32}\.part(?:\.(?:lock|size))?\.[0-9a-f]{32}\.migrating)$/D', basename( $file ) ) ) {
				continue;
			}
			$mtime = @filemtime( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
			if ( false !== $mtime && $mtime < $threshold ) {
				wp_delete_file( $file );
			}
		}

		// Sweep sidecars left by an upload that bailed before writing its .part file.
		foreach ( (array) glob( $dir . '/*.part.size' ) as $sidecar ) {
			if ( 1 !== preg_match( '/^[0-9a-f]{32}\.part\.size$/D', basename( $sidecar ) ) ) {
				continue;
			}
			$lifecycle = $this->lock_upload_lifecycle( substr( $sidecar, 0, -5 ), LOCK_EX | LOCK_NB );
			if ( ! $lifecycle ) {
				continue;
			}
			try {
				clearstatcache( true, $sidecar );
				if ( ! is_file( $sidecar ) || is_link( $sidecar ) ) {
					continue;
				}
				$part = substr( $sidecar, 0, -5 );
				clearstatcache( true, $part );
				if ( file_exists( $part ) || is_link( $part ) ) {
					continue;
				}
				$mtime = @filemtime( $sidecar ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
				if ( false !== $mtime && $mtime < $threshold ) {
					wp_delete_file( $sidecar );
				}
			} finally {
				fclose( $lifecycle );
			}
		}

		foreach ( (array) glob( $dir . '/*.part.lock' ) as $lock ) {
			if ( 1 !== preg_match( '/^[0-9a-f]{32}\.part\.lock$/D', basename( $lock ) ) ) {
				continue;
			}
			$part      = substr( $lock, 0, -5 );
			$lifecycle = $this->lock_upload_lifecycle( $part, LOCK_EX | LOCK_NB );
			if ( ! $lifecycle ) {
				continue;
			}
			try {
				clearstatcache( true, $lock );
				if ( is_link( $lock ) ) {
					wp_delete_file( $lock );
					continue;
				}
				if ( ! is_file( $lock ) ) {
					continue;
				}
				clearstatcache( true, $part );
				if ( file_exists( $part ) || is_link( $part ) ) {
					continue;
				}
				$mtime = @filemtime( $lock ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
				if ( false !== $mtime && $mtime < $threshold ) {
					wp_delete_file( $lock );
				}
			} finally {
				fclose( $lifecycle );
			}
		}
	}

	/**
	 * Return a file's mime type.
	 *
	 * @since 1.2.0
	 *
	 * @param string $filename File name.
	 * @return string Mime type.
	 */
	public function get_mime_content_type( $filename ) {

		if ( function_exists( 'mime_content_type' ) ) {
			$mimetype = mime_content_type( $filename );
			if ( false !== $mimetype ) {
				return $mimetype;
			}
		}

		if ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME );
			if ( false !== $finfo ) {
				$mimetype = finfo_file( $finfo, $filename );
				if ( is_resource( $finfo ) ) {
					// On PHP 7.x finfo_open returns a resource that has to be freed by
					// hand; on 8.0+ it returns an object that cleans itself up, and
					// finfo_close is deprecated there.
					finfo_close( $finfo ); // phpcs:ignore Generic.PHP.DeprecatedFunctions.Deprecated -- only reached on PHP 7.3/7.4 where $finfo is a resource; guarded by is_resource() so it never runs (or warns) on 8.0+.
				}
				if ( false !== $mimetype ) {
					return $mimetype;
				}
			}
		}

		return 'application/octet-stream';
	}

	/**
	 * Write a debug message to the PHP error log, but only when WP_DEBUG is on.
	 *
	 * @since 2.3.0
	 *
	 * @param string $message Message to log.
	 */
	private function log_debug( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional diagnostic logging, gated behind WP_DEBUG.
			error_log( $message );
		}
	}

	/**
	 * Determine the chunk stride to seek by.
	 *
	 * Another plugin can override the chunk size we advertise, so the browser may
	 * slice at a size this class never chose; seeking by our own figure would put
	 * chunks at the wrong offsets and quietly corrupt the file.
	 *
	 * Every chunk but the last is exactly one stride long, so the first received
	 * length is authoritative — it is recorded beside the accumulator and reused
	 * for the short final chunk. A later chunk that disagrees cannot be
	 * reconciled, so fail loudly instead.
	 *
	 * @since 2.3.3
	 *
	 * @param string $accumPath Accumulator path; the record lives beside it.
	 * @param string $tempName  Uploaded chunk's temp path.
	 * @param int    $chunk     Zero-based chunk index.
	 * @param int    $chunks    Total chunks; 0 or 1 means unchunked.
	 * @return int Stride in bytes.
	 */
	private function resolve_chunk_size( $accumPath, $tempName, $chunk, $chunks ) {
		if ( $chunks <= 1 ) {
			return $this->get_chunk_size();
		}

		$sizePath = $accumPath . '.size';
		$stored   = false;
		$handle   = $this->open_existing_file( $sizePath );
		if ( $handle ) {
			$raw = stream_get_contents( $handle, 32 );
			fclose( $handle );
			if ( false !== $raw && false === strpos( $raw, "\0" ) && ctype_digit( trim( $raw ) ) ) {
				$stored = (int) trim( $raw );
			}
		}

		$observed = @filesize( $tempName ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
		$is_final = ( $chunk === $chunks - 1 );
		if ( ! $is_final && ( false === $observed || $observed <= 0 ) ) {
			wp_send_json_error( [ 'message' => esc_html__( 'Failed to read uploaded chunk.', 'swarmify' ) ] );
		}

		if ( ! $is_final ) {
			if ( false === $stored ) {
				if ( ! $this->write_whole_file( $sizePath, (string) $observed ) ) {
					wp_send_json_error( [ 'message' => esc_html__( 'Failed to record upload chunk size. Please retry the upload.', 'swarmify' ) ] );
				}
				return $observed;
			}
			if ( $stored !== $observed ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Upload chunk size changed mid-transfer. Please retry the upload.', 'swarmify' ) ] );
			}
			return $stored;
		}

		if ( false !== $stored ) {
			return $stored;
		}

		// Never fall back to the advertised size — guessing the stride corrupts the file silently.
		wp_send_json_error( [ 'message' => esc_html__( 'Upload chunk size could not be determined. Please retry the upload.', 'swarmify' ) ] );
	}

	private function receive_accumulator_chunk( $chunksDir, $accumPath, $tempName, $chunk, $chunks ) {
		$lifecycle = $this->lock_upload_lifecycle( $accumPath );
		if ( ! $lifecycle ) {
			$this->log_debug( 'SmartVideo Upload: Failed to open or lock the upload lifecycle lock for: ' . $accumPath );
			wp_send_json_error( [ 'message' => esc_html__( 'Failed to lock the upload. Please retry the upload.', 'swarmify' ) ] );
		}
		$lockPath = $accumPath . '.lock';
		$is_final = ! $chunks || $chunk === $chunks - 1;
		try {
			clearstatcache( true, $accumPath );
			if ( file_exists( $accumPath ) || is_link( $accumPath ) ) {
				if ( is_link( $accumPath ) || ! is_file( $accumPath ) ) {
					wp_send_json_error( [ 'message' => esc_html__( 'Refusing to write to non-regular accumulator file.', 'swarmify' ) ] );
				}
			} elseif ( 0 !== $chunk ) {
				// Chunk N>0 with no accumulator means out-of-order delivery or replay.
				wp_send_json_error( [ 'message' => esc_html__( 'Missing accumulator for non-zero chunk.', 'swarmify' ) ] );
			}

			// Retries rewrite their offset using the browser's recorded stride.
			$chunk_size = $this->resolve_chunk_size( $accumPath, $tempName, $chunk, $chunks );
			$offset     = $chunk * $chunk_size;

			clearstatcache( true, $accumPath );
			if ( false === @lstat( $accumPath ) && ! $this->initialize_accumulator( $accumPath ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
				$this->log_debug( 'SmartVideo Upload: Failed to create accumulator: ' . $accumPath );
				wp_send_json_error( [ 'message' => esc_html__( 'Failed to write uploaded chunk.', 'swarmify' ) ] );
			}
			$out = $this->open_existing_file( $accumPath );
			if ( ! $out ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Refusing to write to non-regular accumulator file.', 'swarmify' ) ] );
			}
			// Acquire accumulator locks only after the stable lifecycle lock.
			if ( ! flock( $out, LOCK_EX ) ) {
				fclose( $out );
				wp_send_json_error( [ 'message' => esc_html__( 'Failed to write uploaded chunk.', 'swarmify' ) ] );
			}
			$received = str_repeat( '0', max( 1, $chunks ) );
			$metadata = $this->open_existing_file( $lockPath );
			if ( $metadata ) {
				$raw = stream_get_contents( $metadata, self::MAX_CHUNKS + 7 );
				fclose( $metadata );
				if ( false === $raw || 1 !== preg_match( '/^([0-9]+):([01]+)$/D', $raw, $receipt ) ) {
					fclose( $out );
					$this->log_debug( 'SmartVideo Upload: Chunk receipts are empty or unreadable (SmartVideo 2.4.9 and earlier left them empty), so the upload cannot resume: ' . $lockPath );
					wp_send_json_error( [ 'message' => esc_html__( 'This upload cannot be resumed. Please restart the upload.', 'swarmify' ) ] );
				}
				if ( (string) $chunks !== $receipt[1] || strlen( $received ) !== strlen( $receipt[2] ) ) {
					fclose( $out );
					wp_send_json_error( [ 'message' => esc_html__( 'Invalid chunk index.', 'swarmify' ) ] );
				}
				$received = $receipt[2];
			}
			$accumulated = fstat( $out );
			clearstatcache( true, $accumPath );
			$placed = @lstat( $accumPath ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: return value is checked.
			if ( false === $accumulated || false === $placed
				|| 0100000 !== ( $placed['mode'] & 0170000 ) || 1 !== $placed['nlink']
				|| $placed['dev'] !== $accumulated['dev'] || $placed['ino'] !== $accumulated['ino'] ) {
				fclose( $out );
				wp_send_json_error( [ 'message' => esc_html__( 'Refusing to write to non-regular accumulator file.', 'swarmify' ) ] );
			}
			if ( '1' === $received[ $chunk ] ) {
				$received[ $chunk ] = '0';
				if ( ! $this->write_whole_file( $lockPath, $chunks . ':' . $received ) ) {
					fclose( $out );
					$this->log_debug( 'SmartVideo Upload: Failed to write chunk receipts: ' . $lockPath );
					wp_send_json_error( [ 'message' => esc_html__( 'Failed to record upload progress. Please retry the upload.', 'swarmify' ) ] );
				}
			}
			$capacity = $this->get_accumulator_capacity( $chunksDir, $accumulated );
			$tmp_dir  = @stat( dirname( $tempName ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
			if ( false !== $tmp_dir && $tmp_dir['dev'] !== $accumulated['dev'] ) {
				$temp_capacity = $this->get_accumulator_capacity( dirname( $tempName ), false, $temp_measured );
				if ( $is_final && $temp_measured ) {
					$temp_stat = @stat( $tempName ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- A failed stat must not warn or count toward reclaimed space.
					if ( false !== $temp_stat && $temp_stat['blocks'] >= 0 ) {
						$temp_capacity += (float) $temp_stat['blocks'] * 512.0;
					}
					if ( $accumulated['size'] > $temp_capacity ) {
						fclose( $out );
						wp_send_json_error( [ 'message' => esc_html__( 'Upload exceeds maximum allowed size.', 'swarmify' ) ] );
					}
				}
				$capacity = min( $capacity, $temp_capacity );
			}
			$maxSize = $this->get_upload_max_size( $capacity );

			// Check before seeking so a huge chunk index cannot open a sparse hole.
			if ( $offset > min( (float) PHP_INT_MAX, $maxSize ) ) {
				fclose( $out );
				wp_send_json_error( [ 'message' => esc_html__( 'Upload exceeds maximum allowed size.', 'swarmify' ) ] );
			}
			if ( 0 !== fseek( $out, $offset ) ) {
				fclose( $out );
				$this->log_debug( 'SmartVideo Upload: Failed to seek accumulator to chunk offset: ' . $accumPath );
				wp_send_json_error( [ 'message' => esc_html__( 'Failed to write uploaded chunk.', 'swarmify' ) ] );
			}

			$in = fopen( $tempName, 'rb' );
			if ( ! $in ) {
				$this->log_debug( 'SmartVideo Upload: Failed to open input stream: ' . $tempName );
				fclose( $out );
				wp_send_json_error( [ 'message' => esc_html__( 'Failed to read uploaded chunk.', 'swarmify' ) ] );
			}

			$abort_msg = '';
			// A 1 MB buffer keeps the syscall count sane on multi-gigabyte videos.
			$read_buffer_size = 1024 * 1024;
			while ( ! feof( $in ) ) {
				$buff = fread( $in, $read_buffer_size );
				if ( false === $buff ) {
					$abort_msg = esc_html__( 'Read error on uploaded chunk.', 'swarmify' );
					break;
				}
				if ( '' === $buff ) {
					continue;
				}
				if ( strlen( $buff ) > $this->get_accumulator_capacity( $chunksDir )
					|| (float) ftell( $out ) + strlen( $buff ) > min( (float) PHP_INT_MAX, $maxSize ) ) {
					$abort_msg = esc_html__( 'Upload exceeds maximum allowed size.', 'swarmify' );
					break;
				}
				$written = fwrite( $out, $buff );
				if ( false === $written || $written < strlen( $buff ) ) {
					$abort_msg = esc_html__( 'Write error on accumulator.', 'swarmify' );
					break;
				}
			}
			fclose( $in );

			// Flush before closing so a full disk is reported here — fclose()
			// swallows the error.
			if ( '' === $abort_msg && false === fflush( $out ) ) {
				$abort_msg = esc_html__( 'Flush error on accumulator (disk may be full).', 'swarmify' );
			}
			if ( '' === $abort_msg ) {
				$received[ $chunk ] = '1';
				if ( ! $this->write_whole_file( $lockPath, $chunks . ':' . $received ) ) {
					$this->log_debug( 'SmartVideo Upload: Failed to write chunk receipts: ' . $lockPath );
					$abort_msg = esc_html__( 'Failed to record upload progress. Please retry the upload.', 'swarmify' );
				}
			}
			if ( '' === $abort_msg && $is_final && false !== strpos( $received, '0' ) ) {
				$this->log_debug( 'SmartVideo Upload: Refusing to finalize an upload with missing chunks: ' . $accumPath );
				$abort_msg = esc_html__( 'Failed to finalize upload.', 'swarmify' );
			}

			// Offset writes leave old trailing bytes unless finalization trims them.
			if ( '' === $abort_msg && $is_final ) {
				$end_pos = ftell( $out );
				if ( false === $end_pos || ! ftruncate( $out, $end_pos ) ) {
					$abort_msg = esc_html__( 'Failed to finalize accumulator size.', 'swarmify' );
				}
			}
			$assembled = fstat( $out );

			if ( '' !== $abort_msg ) {
				fclose( $out );
				// Accumulator survives so the client's chunk-level retry doesn't restart the whole upload.
				wp_send_json_error( [ 'message' => $abort_msg ] );
			}

			if ( file_exists( $tempName ) ) {
				wp_delete_file( $tempName );
			}

			if ( $is_final ) {
				$tmp_dir = @stat( dirname( $tempName ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
				if ( false !== $assembled && false !== $tmp_dir && $tmp_dir['dev'] === $assembled['dev'] ) {
					clearstatcache( true, $accumPath );
					$final = @lstat( $accumPath ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on hostile shared-hosting paths; return value is checked.
					if ( false === $final
						|| 0100000 !== ( $final['mode'] & 0170000 )
						|| $final['dev'] !== $assembled['dev'] || $final['ino'] !== $assembled['ino']
						|| 1 !== $final['nlink'] ) {
						fclose( $out );
						wp_send_json_error( [ 'message' => esc_html__( 'Refusing to write to non-regular accumulator file.', 'swarmify' ) ] );
					}

					// Keep the assembly handle open because rename() can copy across bind mounts.
					if ( ! rename( $accumPath, $tempName ) ) {
						fclose( $out );
						$this->log_debug( 'SmartVideo Upload: rename failed: ' . $accumPath . ' -> ' . $tempName );
						wp_delete_file( $tempName );
						wp_send_json_error( [ 'message' => esc_html__( 'Failed to finalize upload.', 'swarmify' ) ] );
					}

					clearstatcache( true, $tempName );
					$published = @lstat( $tempName ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Intentional: suppresses warnings on the published path; return value is checked.
					if ( false === $published
						|| 0100000 !== ( $published['mode'] & 0170000 )
						|| $published['dev'] !== $assembled['dev'] || $published['ino'] !== $assembled['ino'] ) {
						wp_delete_file( $tempName );
						if ( ! $this->copy_to_new_file( $out, $tempName ) ) {
							fclose( $out );
							wp_send_json_error( [ 'message' => esc_html__( 'Refusing to write to non-regular accumulator file.', 'swarmify' ) ] );
						}
					}
				} else {
					$temp_capacity = $this->get_accumulator_capacity( dirname( $tempName ), false, $temp_measured );
					if ( false === $assembled || ( $temp_measured && $assembled['size'] > $temp_capacity ) ) {
						fclose( $out );
						wp_send_json_error( [ 'message' => esc_html__( 'Upload exceeds maximum allowed size.', 'swarmify' ) ] );
					}
					// Cross-device rename() follows swapped symlinks; copy only from the assembly handle.
					$copied = $this->copy_to_new_file( $out, $tempName );
					if ( ! $copied ) {
						fclose( $out );
						$this->log_debug( 'SmartVideo Upload: cross-device copy failed: ' . $accumPath . ' -> ' . $tempName );
						wp_send_json_error( [ 'message' => esc_html__( 'Failed to finalize upload.', 'swarmify' ) ] );
					}
					wp_delete_file( $accumPath );
				}
				// Waiting writers must not wake until retirement and metadata cleanup are complete.
				wp_delete_file( $lockPath );
				wp_delete_file( $accumPath . '.size' );
				fclose( $out );
			} else {
				fclose( $out );
			}
		} finally {
			fclose( $lifecycle );
		}
	}

	/**
	 * Ajax callback for plupload that reassembles a chunked upload.
	 *
	 * Based on code by Davit Barbakadze
	 * https://gist.github.com/jayarjo/5846636
	 *
	 * @since 1.2.0
	 */
	public function ajax_chunk_receiver() {

		if ( ! is_user_logged_in() || ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'Sorry, you do not have permission to upload files.', 'swarmify' ) );
		}
		check_admin_referer( 'media-form' );

		if ( empty( $_FILES ) || ( ! empty( $_FILES['async-upload'] ) && isset( $_FILES['async-upload']['error'] ) && UPLOAD_ERR_OK !== $_FILES['async-upload']['error'] )) {
			$this->log_debug( 'SmartVideo Upload: Failed to move uploaded file.' );
			wp_send_json_error( [ 'message' => esc_html__( 'Failed to move uploaded file.', 'swarmify' ) ] );

		} else {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- $_FILES tmp_name is validated by is_uploaded_file()/move_uploaded_file below; sanitizing the path would break the upload.
			$tempName = isset( $_FILES['async-upload']['tmp_name'] ) ? $_FILES['async-upload']['tmp_name'] : '';
			if ( '' === $tempName || ! is_uploaded_file( $tempName ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Missing or invalid upload tmp name.', 'swarmify' ) ] );
			}

			$chunk  = isset( $_POST['chunk'] ) ? intval( $_POST['chunk'] ) : 0;
			$chunks = isset( $_POST['chunks'] ) ? intval( $_POST['chunks'] ) : 0;

			if ( $chunk < 0 || $chunks < 0 || $chunks > self::MAX_CHUNKS
				|| ( 0 === $chunks && 0 !== $chunk )
				|| ( $chunks > 0 && $chunk >= $chunks ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Invalid chunk index.', 'swarmify' ) ] );
			}

			if ( isset( $_POST['name'] ) ) {
				$fileName = sanitize_file_name( $_POST['name'] );
			} elseif ( isset( $_FILES['async-upload']['name'] ) ) {
				$fileName = sanitize_file_name( $_FILES['async-upload']['name'] );
			} else {
				$fileName = '';
			}
			if ( '' === $fileName ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Missing file name.', 'swarmify' ) ] );
			}

			$uploadId = isset( $_POST['swarmify_upload_id'] ) ? sanitize_text_field( wp_unslash( $_POST['swarmify_upload_id'] ) ) : '';
			if ( '' === $uploadId || ! preg_match( '/^[a-zA-Z0-9_-]{1,64}$/', $uploadId ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Missing or invalid upload ID.', 'swarmify' ) ] );
			}

			$accumName = md5( get_current_user_id() . '_' . $uploadId . '_' . $fileName ) . '.part';

			// Migration copies the entire accumulator, so its cap cannot reclaim existing bytes.
			$maxSize = $this->get_upload_max_size( $this->filter_upload_size_limit() );

			$chunksDir = $this->get_chunks_dir_for( $accumName, $maxSize );
			if ( '' === $chunksDir ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Upload service unavailable. Please contact an administrator.', 'swarmify' ) ] );
			}
			$accumPath = $chunksDir . '/' . $accumName;

			$this->receive_accumulator_chunk( $chunksDir, $accumPath, $tempName, $chunk, $chunks );

			if ( ! $chunks || $chunk === $chunks - 1 ) {
				$_FILES['async-upload']['name'] = $fileName;
				$_FILES['async-upload']['size'] = filesize( $tempName );
				$_FILES['async-upload']['type'] = $this->get_mime_content_type( $tempName );
				// blog_charset is admin-editable, so strip CR/LF before it goes into
				// a header (CWE-113).
				$blog_charset = (string) get_option( 'blog_charset' );
				$blog_charset = preg_replace( '/[\r\n]/', '', $blog_charset );
				header( 'Content-Type: text/html; charset=' . $blog_charset );

				// Request came from the modal media uploader.
				if ( ! isset( $_POST['short'] ) || ! isset( $_POST['type'] ) ) {

					send_nosniff_header();
					nocache_headers();
					wp_ajax_upload_attachment();
					wp_send_json_error( [ 'message' => esc_html__( 'Unexpected fallthrough after upload handler.', 'swarmify' ) ], 500 );

				} else { // add new media page

					// post_id is optional here — leaving it out means an unattached
					// upload, as with any WordPress async upload.
					$post_id = 0;
					if ( isset( $_POST['post_id'] ) ) {
						if ( ! is_numeric( $_POST['post_id'] ) ) {
							wp_send_json_error( [ 'message' => esc_html__( 'Invalid post_id.', 'swarmify' ) ] );
							return;
						}
						$post_id = (int) $_POST['post_id'];
					}
					if ( ! get_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
						$post_id = 0;
					}

					$id = media_handle_upload( 'async-upload', $post_id );
					if ( is_wp_error( $id ) ) {
						/* translators: %s: file name */
						$failed_message = __( '&#8220;%s&#8221; has failed to upload.', 'swarmify' );
						echo '<div class="error-div error">
						<a class="dismiss" href="#" onclick="var item = jQuery(this).parents(\'div.media-item\'); if (window.matchMedia(\'(prefers-reduced-motion: reduce)\').matches) { item.remove(); } else { item.slideUp(200, function(){jQuery(this).remove();}); }">' . esc_html__( 'Dismiss', 'swarmify' ) . '</a>
						<strong>' 
						. sprintf( esc_html( $failed_message ), esc_html( $fileName ) ) . '</strong><br />' .
						esc_html( $id->get_error_message() ) . '</div>';
						exit;
					}

					if ( isset( $_POST['short'] ) && in_array( $_POST['short'], [ '1', 'true' ], true ) ) {
						echo esc_js( (string) $id );
					} elseif ( isset( $_POST['type'] ) ) {
						// Names the async_upload_{$type} filter applied below.
						$type = sanitize_key($_POST['type']);

						/**
						 * Filter the returned ID of an uploaded attachment.
						 *
						 * The dynamic portion of the hook name, `$type`, refers to the attachment type,
						 * such as 'image', 'audio', 'video', 'file', etc.
						 *
						 * @since 1.2.0
						 *
						 * @param int $id Uploaded attachment ID.
						 */

						$allowed_html = array(
							'div'      => array(
								'class' => array(),
								'id'    => array(),
								'style' => array(),
							),
							'span'     => array(
								'class'       => array(),
								'id'          => array(),
								'aria-hidden' => array(),
							),
							'input'    => array(
								'type'     => array(),
								'id'       => array(),
								'name'     => array(),
								'value'    => array(),
								'class'    => array(),
								'required' => array(),
								'onclick'  => array(),
							),
							'a'        => array(
								'class'   => array(),
								'href'    => array(),
								'target'  => array(),
								'id'      => array(),
								'onclick' => array(),
							),
							'table'    => array(
								'class' => array(),
							),
							'thead'    => array(
								'class' => array(),
								'id'    => array(),
							),
							'tbody'    => array(),
							'th'       => array(
								'scope' => array(),
								'class' => array(),
							),
							'tr'       => array(
								'class' => array(),
							),
							'td'       => array(
								'class'   => array(),
								'id'      => array(),
								'colspan' => array(),
								'style'   => array(),
							),
							'p'        => array(
								'class' => array(),
							),
							'strong'   => array(),
							'small'    => array(),
							'textarea' => array(
								'id'       => array(),
								'name'     => array(),
								'required' => array(),
							),
							'img'      => array(
								'class' => array(),
								'src'   => array(),
								'alt'   => array(),
							),
							'br'       => array(
								'class' => array(),
							),
							'label'    => array(
								'for'   => array(),
								'class' => array(),
							),
							'button'   => array(
								'type'                => array(),
								'class'               => array(),
								'data-clipboard-text' => array(),
							),
						);

						echo wp_kses( apply_filters( "async_upload_{$type}", $id ), $allowed_html );
					} else {
						$this->log_debug( 'SmartVideo Upload: unexpected else branch ($_POST short/type unset after isset guard)' );
					}
				}
			} else {
				wp_send_json_success();
			}

			wp_die();
		}
	}
}
