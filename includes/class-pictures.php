<?php
/**
 * Keeps copies of the pictures, so that visitors' browsers never contact the
 * storage of Kadenz on their own.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * The copies lie in uploads/kadenz-pictures. One option remembers which widget
 * shows which file; a file no widget shows any more is deleted.
 */
class Pictures {

	const OPTION    = 'kadenz_pictures';
	const FOLDER    = 'kadenz-pictures';
	const HOOK      = 'kadenz_sweep';
	const MAX_BYTES = 5242880;  // One picture; Kadenz takes uploads up to 5 MB.
	const MAX_FILES = 100;
	const MAX_TOTAL = 52428800; // All copies together.
	const MAX_AGE   = 604800;   // A copy is fetched again after a week.
	const EXPIRY    = 86400;    // Deleted if Kadenz has not confirmed it for a day.
	const UNUSED    = 172800;   // Deleted if no page has shown the widget for 2 days.
	const TOUCH     = 43200;    // "shown" is renewed after half a day, so daily views keep the copies.
	const TIMEOUT   = 3;
	const BUDGET    = 4;        // Seconds one page may spend on fetching pictures.
	const RETRY     = 600;      // Pause after a picture could not be fetched.
	const PAUSE     = 60;       // Pause for all pictures while the storage is busy or down.
	const PAUSE_KEY = 'kadenz_picture_pause';
	const TYPES     = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	);

	/**
	 * Seconds this request has already spent on fetching.
	 *
	 * @var float
	 */
	public static $spent = 0.0;

	/**
	 * Replaces every picture address by the address of the own copy. A picture
	 * without a copy is left out: the remote address is never printed.
	 *
	 * @param string $html Clean fragment.
	 * @param string $url  Address of the widget's .html endpoint.
	 * @return string
	 */
	public static function localize( $html, $url ) {
		$folder = self::folder();
		$files  = array();
		$html   = (string) preg_replace_callback(
			'#<img\b[^>]*>#',
			static function ( $found ) use ( $folder, &$files ) {
				if ( ! $folder || ! preg_match( '#\ssrc="([^"]*)"#', $found[0], $src ) ) {
					return '';
				}
				$file = self::copy( htmlspecialchars_decode( $src[1], ENT_QUOTES ), $folder['path'] );
				if ( null === $file ) {
					return '';
				}
				$files[] = $file;
				return str_replace( $src[0], ' src="' . esc_url( $folder['url'] . '/' . $file ) . '"', $found[0] );
			},
			$html
		);
		self::remember( $url, array_values( array_unique( $files ) ) );
		return $html;
	}

	/**
	 * Kadenz says there is no such profile: forget all its widgets.
	 *
	 * @param string $slug Profile name.
	 */
	public static function forget_slug( $slug ) {
		$index = self::index();
		foreach ( $index as $url => $entry ) {
			if ( false === strpos( $url, '/account/' . $slug . '.html?' ) ) {
				continue;
			}
			// Another widget of this profile must not show a cached copy either.
			$cached = get_transient( Fetcher::cache_key( $url ) );
			if ( is_array( $cached ) && isset( $cached['status'] ) && 'ok' === $cached['status'] ) {
				delete_transient( Fetcher::cache_key( $url ) );
			}
			unset( $index[ $url ] );
			self::delete_unlisted( $entry['files'], $index );
		}
		self::save( $index );
	}

	/**
	 * Runs hourly: asks Kadenz again for every widget with copies, so that
	 * pictures also disappear while nobody visits the page.
	 */
	public static function sweep() {
		$settings = Options::all();
		if ( 'server' !== $settings['mode'] || 'copy' !== $settings['pictures'] ) {
			self::delete_all();
			return;
		}

		$folder = self::folder();
		foreach ( array_keys( self::index() ) as $url ) {
			// Read anew: forget_slug() may have removed entries meanwhile.
			$index = self::index();
			if ( ! isset( $index[ $url ] ) ) {
				continue;
			}
			$entry = $index[ $url ];
			$now   = time();
			$keep  = $entry['files'];

			if ( $now - $entry['shown'] > self::UNUSED ) {
				unset( $index[ $url ] );
			} else {
				$answer = Fetcher::get( $url );
				if ( 'missing' === $answer['status'] && preg_match( '#/account/([a-z0-9-]+)\.html\?#', $url, $match ) ) {
					self::forget_slug( $match[1] );
					continue;
				}
				if ( 'ok' === $answer['status'] ) {
					preg_match_all( '#<img\b[^>]*\ssrc="([^"]*)"#', $answer['html'], $sources );
					$wanted = array();
					foreach ( $sources[1] as $source ) {
						$wanted[] = md5( htmlspecialchars_decode( $source, ENT_QUOTES ) );
					}
					$index[ $url ]['files']     = array_values(
						array_filter(
							$entry['files'],
							static function ( $file ) use ( $wanted ) {
								return in_array( strtok( $file, '.' ), $wanted, true );
							}
						)
					);
					$index[ $url ]['confirmed'] = $now;
				} elseif ( $now - $entry['confirmed'] > self::EXPIRY ) {
					unset( $index[ $url ] );
				}
			}
			self::delete_unlisted( $keep, $index );
			self::save( $index );
		}

		// Leftovers of requests that ran at the same time.
		$listed = self::listed( self::index() );
		foreach ( self::files( $folder ) as $path ) {
			if ( ! in_array( basename( $path ), $listed, true ) && time() - filemtime( $path ) > 3600 ) {
				wp_delete_file( $path );
			}
		}
		if ( ! self::index() ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Nothing would delete the copies while the plugin is off. WordPress calls
	 * this once, so for a whole network every site has to be visited.
	 *
	 * @param bool $network_wide Whether the plugin is switched off for the network.
	 */
	public static function deactivate( $network_wide = false ) {
		if ( ! $network_wide || ! is_multisite() ) {
			self::delete_all();
			return;
		}
		$sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		foreach ( $sites as $site ) {
			switch_to_blog( $site );
			self::delete_all();
			restore_current_blog();
		}
	}

	/**
	 * Removes every copy, the folder, the list and the hourly task.
	 */
	public static function delete_all() {
		$folder = self::folder();
		if ( $folder && is_dir( $folder['path'] ) ) {
			foreach ( (array) glob( $folder['path'] . '/*' ) as $path ) {
				wp_delete_file( $path );
			}
			rmdir( $folder['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		delete_option( self::OPTION );
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * The file name of the own copy, fetching it if needed.
	 *
	 * @param string $source Address at Kadenz.
	 * @param string $path   Folder of the copies.
	 * @return string|null Null if there is no copy.
	 */
	private static function copy( $source, $path ) {
		if ( ! Fragment::is_allowed_url( $source, Fragment::IMAGE_BASES ) ) {
			return null;
		}
		$name = md5( $source );
		foreach ( self::TYPES as $extension ) {
			$file = $path . '/' . $name . '.' . $extension;
			if ( is_file( $file ) ) {
				if ( time() - filemtime( $file ) < self::MAX_AGE ) {
					return $name . '.' . $extension;
				}
				wp_delete_file( $file );
			}
		}

		$lock = 'kadenz_img_' . $name;
		if ( self::$spent >= self::BUDGET || get_transient( self::PAUSE_KEY ) || get_transient( $lock ) ) {
			return null;
		}
		// Stays after a failure; others do not fetch the same picture meanwhile.
		set_transient( $lock, 1, self::RETRY );

		$start        = microtime( true );
		$response     = wp_safe_remote_get(
			$source,
			array(
				'timeout'             => self::TIMEOUT,
				'redirection'         => 0,
				'limit_response_size' => self::MAX_BYTES + 1,
				'user-agent'          => 'Kadenz-WordPress/' . KADENZ_VERSION,
			)
		);
		self::$spent += microtime( true ) - $start;

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			// No connection, busy or down: further pictures would only wait as well.
			if ( 0 === $code || 429 === $code || $code >= 500 ) {
				set_transient( self::PAUSE_KEY, 1, self::PAUSE );
			}
			return null;
		}
		$body = (string) wp_remote_retrieve_body( $response );
		$file = self::store( $body, $name, $path );
		if ( null !== $file ) {
			delete_transient( $lock );
		}
		return $file;
	}

	/**
	 * Writes a picture if size and type are acceptable.
	 *
	 * @param string $body Bytes.
	 * @param string $name Name without extension.
	 * @param string $path Folder.
	 * @return string|null File name.
	 */
	private static function store( $body, $name, $path ) {
		$size = strlen( $body );
		if ( 0 === $size || $size > self::MAX_BYTES || ! wp_mkdir_p( $path ) ) {
			return null;
		}
		$files = self::files( array( 'path' => $path ) );
		if ( count( $files ) >= self::MAX_FILES || array_sum( array_map( 'filesize', $files ) ) + $size > self::MAX_TOTAL ) {
			return null;
		}
		// Keeps servers from listing the folder.
		if ( ! is_file( $path . '/index.php' ) ) {
			file_put_contents( $path . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		$temporary = $path . '/' . $name . '.tmp';
		if ( file_put_contents( $temporary, $body ) !== $size ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			wp_delete_file( $temporary );
			return null;
		}
		// The bytes decide, not what the answer calls itself.
		$type = wp_get_image_mime( $temporary );
		if ( ! $type || ! isset( self::TYPES[ $type ] ) ) {
			wp_delete_file( $temporary );
			return null;
		}
		$file = $name . '.' . self::TYPES[ $type ];
		return rename( $temporary, $path . '/' . $file ) ? $file : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * Notes what a widget shows now and deletes what it no longer shows.
	 *
	 * @param string   $url   Widget.
	 * @param string[] $files Its files.
	 */
	private static function remember( $url, array $files ) {
		$index = self::index();
		$old   = isset( $index[ $url ] ) ? $index[ $url ] : null;
		$now   = time();

		// Not a database write on every page view.
		if ( $old && $old['files'] === $files && $now - $old['confirmed'] < 3600 && $now - $old['shown'] < self::TOUCH ) {
			return;
		}
		if ( ! $old && ! $files ) {
			return;
		}
		$index[ $url ] = array(
			'files'     => $files,
			'confirmed' => $now,
			'shown'     => $now,
		);
		if ( $old ) {
			self::delete_unlisted( $old['files'], $index );
		}
		self::save( $index );
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( $now + 3600, 'hourly', self::HOOK );
		}
	}

	/**
	 * The list of widgets and their files.
	 *
	 * @return array<string,array{files:string[],confirmed:int,shown:int}>
	 */
	private static function index() {
		$index = get_option( self::OPTION, array() );
		return is_array( $index ) ? $index : array();
	}

	/**
	 * Stores the list.
	 *
	 * @param array<string,mixed> $index List.
	 */
	private static function save( array $index ) {
		update_option( self::OPTION, $index, false );
	}

	/**
	 * All files any widget shows.
	 *
	 * @param array<string,array<string,mixed>> $index List.
	 * @return string[]
	 */
	private static function listed( array $index ) {
		$listed = array();
		foreach ( $index as $entry ) {
			$listed = array_merge( $listed, $entry['files'] );
		}
		return $listed;
	}

	/**
	 * Deletes those of the given files that no widget shows.
	 *
	 * @param string[]                          $files Candidates.
	 * @param array<string,array<string,mixed>> $index List after the change.
	 */
	private static function delete_unlisted( array $files, array $index ) {
		$folder = self::folder();
		if ( ! $folder ) {
			return;
		}
		foreach ( array_diff( $files, self::listed( $index ) ) as $file ) {
			wp_delete_file( $folder['path'] . '/' . basename( $file ) );
		}
	}

	/**
	 * The copies on disk.
	 *
	 * @param array<string,string>|null $folder Folder.
	 * @return string[] Paths.
	 */
	private static function files( $folder ) {
		if ( ! $folder ) {
			return array();
		}
		$files = array();
		foreach ( array_merge( array_values( self::TYPES ), array( 'tmp' ) ) as $extension ) {
			$files = array_merge( $files, (array) glob( $folder['path'] . '/*.' . $extension ) );
		}
		return $files;
	}

	/**
	 * Path and address of the folder.
	 *
	 * @return array{path:string,url:string}|null Null without a usable uploads folder.
	 */
	private static function folder() {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return null;
		}
		return array(
			'path' => $uploads['basedir'] . '/' . self::FOLDER,
			'url'  => set_url_scheme( $uploads['baseurl'] ) . '/' . self::FOLDER,
		);
	}
}
