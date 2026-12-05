<?php
/**
 * Listing status for the UB eBay Offers block.
 *
 * The status comes from the filter `wp_usefull_blocks_ebay_item_status` ( null, $item_id ) → 'active'|'ended'|null,
 * answered by the Taxmod eBay module (Browse API). Without an answer a listing counts as unknown and stays visible.
 *
 * @package WpUsefullBlocks
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Caches listing states and answers the view script.
 */
final class WP_Usefull_Blocks_Ebay_Status {

	public const FILTER        = 'wp_usefull_blocks_ebay_item_status';
	private const CACHE        = 'wpub_ebay_';
	private const WATCH_OPTION = 'wp_usefull_blocks_ebay_items';
	private const MAX_IDS      = 20;

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	/**
	 * The item number of an eBay listing URL ('' when none).
	 *
	 * @param string $url Listing URL.
	 * @return string
	 */
	public static function item_id( string $url ): string {
		return preg_match( '~^https?://(?:[a-z0-9-]+\.)*ebay\.[a-z.]+/itm/(?:[^/?#]+/)?(\d{9,15})~i', $url, $m ) ? $m[1] : '';
	}

	/**
	 * Cached status: 'active', 'ended' or '' (unknown).
	 *
	 * @param string $item_id Item number.
	 * @return string
	 */
	public static function cached( string $item_id ): string {
		$status = get_transient( self::CACHE . $item_id );
		return is_string( $status ) ? $status : '';
	}

	/**
	 * Remember item numbers shown on pages; only these are looked up for the public endpoint.
	 *
	 * @param string[] $ids Item numbers.
	 */
	public static function watch( array $ids ): void {
		$known = (array) get_option( self::WATCH_OPTION, array() );
		$new   = array_diff( $ids, $known );

		if ( array() !== $new ) {
			update_option( self::WATCH_OPTION, array_values( array_slice( array_unique( array_merge( $known, $new ) ), -200 ) ), false );
		}
	}

	/**
	 * Status from cache or the filter; caches the answer.
	 *
	 * @param string $item_id Item number.
	 * @return string 'active', 'ended' or ''.
	 */
	public static function resolve( string $item_id ): string {
		$cached = self::cached( $item_id );
		if ( '' !== $cached ) {
			return $cached;
		}

		$status = apply_filters( self::FILTER, null, $item_id );
		if ( ! in_array( $status, array( 'active', 'ended' ), true ) ) {
			return '';
		}

		set_transient( self::CACHE . $item_id, $status, 'ended' === $status ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );

		return $status;
	}

	/**
	 * Register the public status route.
	 */
	public static function register_routes(): void {
		register_rest_route(
			'wp-usefull-blocks/v1',
			'/ebay-status',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'rest_status' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * GET /ebay-status?ids=1,2 → { id: status }.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function rest_status( WP_REST_Request $request ): WP_REST_Response {
		$known = (array) get_option( self::WATCH_OPTION, array() );
		$ids   = array_slice( array_unique( array_filter( explode( ',', (string) $request->get_param( 'ids' ) ), static fn( $id ) => (bool) preg_match( '/^\d{9,15}$/', $id ) ) ), 0, self::MAX_IDS );
		$out   = array();

		foreach ( $ids as $id ) {
			$out[ $id ] = in_array( $id, $known, true ) ? self::resolve( $id ) : '';
		}

		$response = new WP_REST_Response( $out, 200 );
		$response->header( 'Cache-Control', 'public, max-age=600' );

		return $response;
	}
}

WP_Usefull_Blocks_Ebay_Status::init();
