<?php
/**
 * Lightweight URL status checks for UB Link / UB File blocks.
 *
 * Status is resolved on page render (cached) and refreshed in the background via WP-Cron.
 * Internal (same-site) URLs are verified via WordPress APIs — never via HTTP loopback
 * (which fails on single-process local servers such as wp-now).
 *
 * @package WpUsefullBlocks
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks remote URL availability.
 */
final class WP_Usefull_Blocks_Url_Status {

	public const STATUS_OK      = 'ok';
	public const STATUS_BROKEN  = 'broken';
	public const STATUS_UNKNOWN = 'unknown';
	public const STATUS_UNPUBLISHED = 'unpublished';

	public const STATUSES = array( self::STATUS_OK, self::STATUS_BROKEN, self::STATUS_UNKNOWN, self::STATUS_UNPUBLISHED );

	private const CACHE_TTL        = 12 * HOUR_IN_SECONDS;
	private const WATCHLIST_OPTION = 'wp_usefull_blocks_url_watchlist';
	private const CRON_HOOK        = 'wp_usefull_blocks_recheck_urls';
	private const BATCH_SIZE       = 10;

	/**
	 * Register cron hooks.
	 */
	public static function init(): void {
		add_action( self::CRON_HOOK, array( self::class, 'cron_recheck' ) );
		add_action( 'init', array( self::class, 'ensure_cron_scheduled' ) );
	}

	/**
	 * Schedule the background recheck if missing.
	 */
	public static function ensure_cron_scheduled(): void {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::CRON_HOOK );
		}
	}

	/**
	 * Normalize relative / protocol-relative URLs to absolute site URLs.
	 *
	 * @param string $url Raw URL (may be site-relative).
	 * @return string Absolute URL or empty string.
	 */
	public static function normalize_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}

		// Protocol-relative: //example.com/path
		if ( str_starts_with( $url, '//' ) ) {
			$scheme = is_ssl() ? 'https:' : 'http:';
			return esc_url_raw( $scheme . $url );
		}

		// Site-relative: /?p=1 or /sample-page/
		if ( str_starts_with( $url, '/' ) ) {
			return esc_url_raw( home_url( $url ) );
		}

		return esc_url_raw( $url );
	}

	/**
	 * Whether a URL points at this WordPress site.
	 *
	 * @param string $url Absolute URL.
	 * @return bool
	 */
	public static function is_internal_url( string $url ): bool {
		$url = self::normalize_url( $url );
		if ( '' === $url ) {
			return false;
		}

		$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$url_host  = wp_parse_url( $url, PHP_URL_HOST );

		if ( ! is_string( $home_host ) || '' === $home_host || ! is_string( $url_host ) || '' === $url_host ) {
			return false;
		}

		return strtolower( $home_host ) === strtolower( $url_host );
	}

	/**
	 * Whether a cached internal status must be re-verified (cheap, no HTTP).
	 *
	 * @param string $status Cached status.
	 * @param string $url    URL.
	 */
	public static function needs_internal_recheck( string $status, string $url ): bool {
		return in_array( $status, array( self::STATUS_BROKEN, self::STATUS_UNPUBLISHED ), true )
			&& self::is_internal_url( $url );
	}

	/**
	 * Whether the current visitor must not follow a link to unpublished internal content.
	 *
	 * Logged-in users who may read the target (e.g. editors) keep a working link.
	 *
	 * @param string $status Resolved status.
	 * @param string $url    URL.
	 */
	public static function is_disabled_for_viewer( string $status, string $url ): bool {
		if ( self::STATUS_UNPUBLISHED !== $status ) {
			return false;
		}

		$post_id = url_to_postid( self::normalize_url( $url ) );

		return ! ( $post_id > 0 && current_user_can( 'read_post', $post_id ) );
	}

	/**
	 * Transient key for a URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function cache_key( string $url ): string {
		return 'ub_url_status_' . md5( $url );
	}

	/**
	 * Remember a URL for background rechecks.
	 *
	 * @param string $url URL.
	 */
	public static function watch( string $url ): void {
		$url = self::normalize_url( $url );
		if ( '' === $url ) {
			return;
		}

		$list = get_option( self::WATCHLIST_OPTION, array() );
		if ( ! is_array( $list ) ) {
			$list = array();
		}

		if ( in_array( $url, $list, true ) ) {
			return;
		}

		$list[] = $url;
		// Cap growth.
		if ( count( $list ) > 200 ) {
			$list = array_slice( $list, -200 );
		}

		update_option( self::WATCHLIST_OPTION, $list, false );
	}

	/**
	 * Store a status result for a URL.
	 *
	 * @param string               $url    URL.
	 * @param array<string, mixed> $result Result payload.
	 */
	public static function store( string $url, array $result ): void {
		$url = self::normalize_url( $url );
		if ( '' === $url ) {
			return;
		}

		$result['checkedAt'] = time();
		/**
		 * Filters the URL status cache TTL.
		 *
		 * @param int    $ttl Cache TTL in seconds.
		 * @param string $url URL.
		 */
		$ttl = (int) apply_filters( 'wp_usefull_blocks_url_status_ttl', self::CACHE_TTL, $url );
		set_transient( self::cache_key( $url ), $result, max( 60, $ttl ) );
		self::watch( $url );
	}

	/**
	 * Get cached status only.
	 *
	 * @param string $url URL.
	 * @return array{status:string,code:int,message:string,checkedAt?:int}|null
	 */
	public static function get_cached( string $url ): ?array {
		$url = self::normalize_url( $url );
		if ( '' === $url ) {
			return null;
		}

		$cached = get_transient( self::cache_key( $url ) );
		if ( ! is_array( $cached ) || empty( $cached['status'] ) ) {
			return null;
		}

		// Results cached before 0.8.5 marked timeouts as broken; only an unknown host is.
		if (
			self::STATUS_BROKEN === $cached['status']
			&& empty( $cached['code'] )
			&& ! self::is_internal_url( $url )
			&& ! self::is_unknown_host( (string) ( $cached['message'] ?? '' ) )
		) {
			$cached['status'] = self::STATUS_UNKNOWN;
		}

		return $cached;
	}

	/**
	 * Resolve status for front-end render: use cache, otherwise check now (page load).
	 *
	 * @param string $url             URL to resolve.
	 * @param string $stored_fallback Fallback status from block attributes.
	 * @return array{status:string,code:int,message:string,checkedAt?:int}
	 */
	public static function resolve_for_render( string $url, string $stored_fallback = 'unknown' ): array {
		$url = self::normalize_url( $url );

		if ( '' === $url ) {
			return array(
				'status'  => self::STATUS_BROKEN,
				'code'    => 0,
				'message' => __( 'Empty URL.', 'wp-usefull-blocks' ),
			);
		}

		$cached = self::get_cached( $url );
		if ( null !== $cached ) {
			// Recover from false "broken" results caused by HTTP loopback to this site.
			$cached_status = isset( $cached['status'] ) ? (string) $cached['status'] : '';
			if ( self::needs_internal_recheck( $cached_status, $url ) ) {
				$result = self::check( $url );
				self::store( $url, $result );
				return $result;
			}

			self::watch( $url );
			return $cached;
		}

		// No cache yet: check on page load, then cache for subsequent views / static HTML rebuilds.
		$result = self::check( $url );
		self::store( $url, $result );

		if ( empty( $result['status'] ) && '' !== $stored_fallback ) {
			$result['status'] = sanitize_key( $stored_fallback );
		}

		return $result;
	}

	/**
	 * Whether the URL matches an entry of the "Do not check" list (Useful → Settings).
	 *
	 * @param string $url URL.
	 */
	public static function is_excluded( string $url ): bool {
		if ( ! class_exists( 'WP_Usefull_Blocks_Settings' ) ) {
			return false;
		}

		foreach ( WP_Usefull_Blocks_Settings::get()['link_check_exclude'] as $pattern ) {
			if ( '' !== $pattern && false !== stripos( $url, $pattern ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check a URL and return a normalised status payload.
	 *
	 * @param string $url URL to check.
	 * @return array{status:string,code:int,message:string}
	 */
	public static function check( string $url ): array {
		$url = self::normalize_url( $url );

		if ( '' === $url ) {
			return array(
				'status'  => self::STATUS_BROKEN,
				'code'    => 0,
				'message' => __( 'Empty URL.', 'wp-usefull-blocks' ),
			);
		}

		if ( self::is_excluded( $url ) ) {
			return array(
				'status'  => self::STATUS_UNKNOWN,
				'code'    => 0,
				'message' => __( 'Excluded from link check.', 'wp-usefull-blocks' ),
			);
		}

		// Same-site URLs: never HTTP-loopback (breaks on wp-now / some hosts).
		if ( self::is_internal_url( $url ) ) {
			return self::check_internal( $url );
		}

		return self::check_remote( $url );
	}

	/**
	 * Verify an internal URL via WordPress APIs / filesystem.
	 *
	 * @param string $url Absolute internal URL.
	 * @return array{status:string,code:int,message:string}
	 */
	private static function check_internal( string $url ): array {
		$post_id = url_to_postid( $url );
		if ( $post_id > 0 ) {
			$status = get_post_status( $post_id );
			// url_to_postid() takes ?p=<id> at face value, so the post may not exist at all.
			if ( false === $status || 'trash' === $status ) {
				return array(
					'status'  => self::STATUS_BROKEN,
					'code'    => 404,
					'message' => __( 'Internal content does not exist.', 'wp-usefull-blocks' ),
				);
			}
			if ( 'publish' === $status ) {
				return array(
					'status'  => self::STATUS_OK,
					'code'    => 200,
					'message' => __( 'Internal content exists.', 'wp-usefull-blocks' ),
				);
			}

			return array(
				'status'  => self::STATUS_UNPUBLISHED,
				'code'    => 0,
				'message' => __( 'Internal content is not published.', 'wp-usefull-blocks' ),
			);
		}

		$home = untrailingslashit( home_url() );
		$norm = untrailingslashit( $url );
		if ( $norm === $home || $norm === untrailingslashit( home_url( '/' ) ) ) {
			return array(
				'status'  => self::STATUS_OK,
				'code'    => 200,
				'message' => __( 'Site home URL.', 'wp-usefull-blocks' ),
			);
		}

		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['baseurl'] ) && ! empty( $uploads['basedir'] ) ) {
			$baseurl = (string) $uploads['baseurl'];
			if ( str_starts_with( $url, $baseurl ) ) {
				$relative = substr( $url, strlen( $baseurl ) );
				$path     = trailingslashit( (string) $uploads['basedir'] ) . ltrim( (string) $relative, '/' );
				// Strip query string from path.
				$query_pos = strpos( $path, '?' );
				if ( false !== $query_pos ) {
					$path = substr( $path, 0, $query_pos );
				}
				if ( is_file( $path ) ) {
					return array(
						'status'  => self::STATUS_OK,
						'code'    => 200,
						'message' => __( 'Local media file exists.', 'wp-usefull-blocks' ),
					);
				}

				return array(
					'status'  => self::STATUS_BROKEN,
					'code'    => 404,
					'message' => __( 'Local media file missing.', 'wp-usefull-blocks' ),
				);
			}
		}

		// Unknown internal route (custom rewrite, etc.) — do not mark broken via loopback.
		return array(
			'status'  => self::STATUS_UNKNOWN,
			'code'    => 0,
			'message' => __( 'Internal URL could not be verified.', 'wp-usefull-blocks' ),
		);
	}

	/**
	 * Verify an external URL via HTTP.
	 *
	 * @param string $url Absolute external URL.
	 * @return array{status:string,code:int,message:string}
	 */
	private static function check_remote( string $url ): array {
		$args = array(
			'timeout'            => 5,
			'redirection'        => 3,
			// Any author may ask for a check; the server must not knock on private addresses for them.
			'reject_unsafe_urls' => true,
			'user-agent'         => 'WP-Usefull-Blocks-LinkCheck/' . WP_USEFULL_BLOCKS_VERSION,
		);

		$response = wp_remote_head( $url, $args );

		if ( is_wp_error( $response ) && ! self::is_hard_transport_failure( $response ) ) {
			// Some hosts reject HEAD — fall back to a ranged GET (skip on DNS/connect/timeout).
			$response = wp_remote_get(
				$url,
				array_merge(
					$args,
					array(
						'headers' => array( 'Range' => 'bytes=0-0' ),
					)
				)
			);
		}

		if ( is_wp_error( $response ) ) {
			// Only an unknown host is a real dead link; timeouts and refused connections are often temporary or bot protection.
			$message = $response->get_error_message();

			return array(
				'status'  => self::is_unknown_host( $message ) ? self::STATUS_BROKEN : self::STATUS_UNKNOWN,
				'code'    => 0,
				'message' => $message,
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code >= 200 && $code < 400 ) {
			$status = self::STATUS_OK;
		} elseif ( in_array( $code, array( 401, 403, 429 ), true ) ) {
			$status = self::STATUS_UNKNOWN;
		} elseif ( 502 === $code || 503 === $code || 504 === $code ) {
			// Transient gateway errors — do not hard-mark as permanently broken.
			$status = self::STATUS_UNKNOWN;
		} else {
			$status = self::STATUS_BROKEN;
		}

		return array(
			'status'  => $status,
			'code'    => $code,
			'message' => (string) wp_remote_retrieve_response_message( $response ),
		);
	}

	/**
	 * Whether a transport error message means the host does not exist.
	 *
	 * @param string $message Error message.
	 */
	private static function is_unknown_host( string $message ): bool {
		$message = strtolower( $message );

		return str_contains( $message, 'could not resolve' ) || str_contains( $message, 'curl error 6:' );
	}

	/**
	 * Whether a transport error is unlikely to succeed with a GET retry (DNS/connect/timeout).
	 *
	 * @param WP_Error $error Request error.
	 */
	private static function is_hard_transport_failure( WP_Error $error ): bool {
		$message = strtolower( $error->get_error_message() );
		$needles = array(
			'could not resolve',
			'failed to connect',
			'connection timed out',
			'operation timed out',
			'network is unreachable',
			'curl error 6',
			'curl error 7',
			'curl error 28',
		);

		foreach ( $needles as $needle ) {
			if ( str_contains( $message, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Background cron: recheck a batch of watched URLs.
	 */
	public static function cron_recheck(): void {
		$list = get_option( self::WATCHLIST_OPTION, array() );
		if ( ! is_array( $list ) || array() === $list ) {
			return;
		}

		$batch = array_slice( $list, 0, self::BATCH_SIZE );
		$rest  = array_slice( $list, self::BATCH_SIZE );

		foreach ( $batch as $url ) {
			if ( ! is_string( $url ) || '' === $url ) {
				continue;
			}
			$result = self::check( $url );
			self::store( $url, $result );
		}

		// Rotate processed URLs to the end so all get rechecked over time.
		$rotated = array_merge( $rest, $batch );
		update_option( self::WATCHLIST_OPTION, $rotated, false );
	}
}

WP_Usefull_Blocks_Url_Status::init();
