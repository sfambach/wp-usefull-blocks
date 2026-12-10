<?php
/**
 * Abilities to read and write TranslatePress translations, so translations can be
 * written by a person or an AI connector instead of a paid machine translation engine.
 *
 * @package WpUsefullBlocks
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers "usefull-blocks/trp-strings", "trp-save", "trp-generate" and "trp-overview".
 */
final class WP_Usefull_Blocks_Trp_Bridge {

	private const CATEGORY  = 'usefull-blocks';
	private const MAX_ROWS  = 300;
	private const HUMAN     = 2;
	private const META_KEY  = 'post_parent_id';
	private const GEN_PARAM = 'wpub_trp_gen';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( self::class, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( self::class, 'register_abilities' ) );
		add_filter( 'determine_current_user', array( self::class, 'generate_user' ), 30 );
	}

	/**
	 * Ability category.
	 */
	public static function register_category(): void {
		if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( self::CATEGORY ) ) {
			return;
		}
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Usefull Blocks', 'wp-usefull-blocks' ),
				'description' => __( 'Helpers of the WP Usefull Blocks plugin.', 'wp-usefull-blocks' ),
			)
		);
	}

	/**
	 * Abilities.
	 */
	public static function register_abilities(): void {
		$row = array(
			'type'       => 'object',
			'properties' => array(
				'id'         => array( 'type' => 'integer' ),
				'original'   => array( 'type' => 'string' ),
				'translated' => array( 'type' => 'string' ),
				'status'     => array( 'type' => 'integer' ),
				'block_type' => array( 'type' => 'integer' ),
			),
		);

		wp_register_ability(
			self::CATEGORY . '/trp-strings',
			array(
				'label'               => __( 'List TranslatePress strings', 'wp-usefull-blocks' ),
				'description'         => __( 'Lists TranslatePress regular strings (original, translation, status 0 = untranslated, 1 = machine, 2 = human, 3 = similar) of one post, or of the whole site (post_id 0, e.g. menus and widgets). A string only exists after the page was viewed once in the target language. Paged with offset/limit (max 300). Filter with search (part of the original), originals (exact originals) and max_length (skip long texts such as excerpts); any_post searches all strings regardless of post_id.', 'wp-usefull-blocks' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'language'     => array(
							'type'        => 'string',
							'description' => 'Target language code, e.g. en_GB.',
						),
						'post_id'      => array(
							'type'        => 'integer',
							'description' => 'Post/page ID; 0 = strings that belong to no post.',
						),
						'untranslated' => array(
							'type'        => 'boolean',
							'description' => 'Only strings without a human translation (status 0, 1 or 3). Default true.',
						),
						'search'       => array(
							'type'        => 'string',
							'description' => 'Only strings whose original contains this text (case-insensitive).',
						),
						'originals'    => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string' ),
							'description' => 'Only strings whose original is exactly one of these (max 300), HTML entities as stored.',
						),
						'max_length'   => array(
							'type'        => 'integer',
							'description' => 'Only originals with at most this many characters.',
						),
						'any_post'     => array(
							'type'        => 'boolean',
							'description' => 'Ignore post_id and search all strings. Default false.',
						),
						'offset'       => array( 'type' => 'integer' ),
						'limit'        => array( 'type' => 'integer' ),
					),
					'required'             => array( 'language', 'post_id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'total' => array( 'type' => 'integer' ),
						'rows'  => array(
							'type'  => 'array',
							'items' => $row,
						),
					),
				),
				'execute_callback'    => array( self::class, 'strings' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'meta'                => array(
					'show_in_rest' => true,
					'public'       => true,
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);

		wp_register_ability(
			self::CATEGORY . '/trp-save',
			array(
				'label'               => __( 'Save TranslatePress translations', 'wp-usefull-blocks' ),
				'description'         => __( 'Saves translations for existing TranslatePress strings by their id (from trp-strings) and marks them as human reviewed (status 2). Keep HTML tags, entities and placeholders of the original. An empty translation resets the string to untranslated. Max 300 items per call. Clears the page cache of post_id if given, including its page in the target language.', 'wp-usefull-blocks' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'language' => array( 'type' => 'string' ),
						'post_id'  => array(
							'type'        => 'integer',
							'description' => 'Optional: post whose cached pages are cleared afterwards.',
						),
						'items'    => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'id'         => array( 'type' => 'integer' ),
									'translated' => array( 'type' => 'string' ),
								),
								'required'             => array( 'id', 'translated' ),
								'additionalProperties' => false,
							),
						),
					),
					'required'             => array( 'language', 'items' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'saved'   => array( 'type' => 'integer' ),
						'missing' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
					),
				),
				'execute_callback'    => array( self::class, 'save' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'meta'                => array(
					'show_in_rest' => true,
					'public'       => true,
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);

		$count = array(
			'type'       => 'object',
			'properties' => array(
				'id'       => array( 'type' => 'integer' ),
				'title'    => array( 'type' => 'string' ),
				'type'     => array( 'type' => 'string' ),
				'modified' => array( 'type' => 'string' ),
				'url'      => array( 'type' => 'string' ),
				'strings'  => array( 'type' => 'integer' ),
				'open'     => array( 'type' => 'integer' ),
			),
		);

		wp_register_ability(
			self::CATEGORY . '/trp-generate',
			array(
				'label'               => __( 'Generate TranslatePress strings of a post', 'wp-usefull-blocks' ),
				'description'         => __( 'Loads the page of a post once in the target language on the server itself (loopback, bypassing the page cache), so TranslatePress creates its strings. Works for drafts and pending posts too (token only for a front-end preview of this post, valid during the call, 2 minutes at most). Returns error if the page did not answer 200. Returns the HTTP status and the number of strings and open strings of the post afterwards. Use before trp-strings instead of calling the /en/ page from outside.', 'wp-usefull-blocks' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'language' => array(
							'type'        => 'string',
							'description' => 'Target language code, e.g. en_GB.',
						),
						'post_id'  => array( 'type' => 'integer' ),
					),
					'required'             => array( 'language', 'post_id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'http'    => array( 'type' => 'integer' ),
						'url'     => array( 'type' => 'string' ),
						'strings' => array( 'type' => 'integer' ),
						'new'     => array( 'type' => 'integer' ),
						'open'    => array( 'type' => 'integer' ),
						'error'   => array( 'type' => 'string' ),
					),
				),
				'execute_callback'    => array( self::class, 'generate' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'meta'                => array(
					'show_in_rest' => true,
					'public'       => true,
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);

		wp_register_ability(
			self::CATEGORY . '/trp-overview',
			array(
				'label'               => __( 'TranslatePress overview per post', 'wp-usefull-blocks' ),
				'description'         => __( 'Lists published posts and pages with their number of TranslatePress strings and of open strings (not human reviewed) in one call. strings 0 means the page was never loaded in the target language (use trp-generate). Filter by post_ids, post_types and modified_after; only_open (default true) leaves out fully translated posts. Newest change first, paged with offset/limit (max 300).', 'wp-usefull-blocks' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'language'       => array( 'type' => 'string' ),
						'post_ids'       => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
						'post_types'     => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string' ),
							'description' => 'Default post and page.',
						),
						'modified_after' => array(
							'type'        => 'string',
							'description' => 'Only posts changed after this date/time (e.g. 2026-12-09 03:00, site time).',
						),
						'only_open'      => array(
							'type'        => 'boolean',
							'description' => 'Only posts with open or no strings. Default true.',
						),
						'offset'         => array( 'type' => 'integer' ),
						'limit'          => array( 'type' => 'integer' ),
					),
					'required'             => array( 'language' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'total' => array( 'type' => 'integer' ),
						'rows'  => array(
							'type'  => 'array',
							'items' => $count,
						),
					),
				),
				'execute_callback'    => array( self::class, 'overview' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'meta'                => array(
					'show_in_rest' => true,
					'public'       => true,
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);
	}

	/**
	 * Only administrators.
	 */
	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * TranslatePress query component, or an error.
	 *
	 * @return object|WP_Error
	 */
	private static function query() {
		if ( ! class_exists( 'TRP_Translate_Press' ) ) {
			return new WP_Error( 'trp_missing', __( 'TranslatePress is not active.', 'wp-usefull-blocks' ) );
		}
		$query = TRP_Translate_Press::get_trp_instance()->get_component( 'query' );
		if ( ! $query ) {
			return new WP_Error( 'trp_missing', __( 'TranslatePress query component not found.', 'wp-usefull-blocks' ) );
		}
		return $query;
	}

	/**
	 * Dictionary table of a language, or an error.
	 *
	 * @param object $query    TRP_Query.
	 * @param string $language Language code.
	 * @return string|WP_Error
	 */
	private static function table( $query, string $language ) {
		$settings = TRP_Translate_Press::get_trp_instance()->get_component( 'settings' )->get_settings();
		if ( ! in_array( $language, (array) $settings['translation-languages'], true ) || $language === $settings['default-language'] ) {
			return new WP_Error( 'trp_language', __( 'Not a translation language of this site.', 'wp-usefull-blocks' ) );
		}
		$table = $query->get_table_name( $language );
		if ( ! $query->table_exists( $table ) ) {
			return new WP_Error( 'trp_table', __( 'No dictionary table for this language yet.', 'wp-usefull-blocks' ) );
		}
		return $table;
	}

	/**
	 * Lists strings.
	 *
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function strings( array $input ) {
		global $wpdb;

		$query = self::query();
		if ( is_wp_error( $query ) ) {
			return $query;
		}
		$table = self::table( $query, (string) $input['language'] );
		if ( is_wp_error( $table ) ) {
			return $table;
		}

		$post_id = (int) $input['post_id'];
		$limit   = max( 1, min( self::MAX_ROWS, (int) ( $input['limit'] ?? 100 ) ) );
		$offset  = max( 0, (int) ( $input['offset'] ?? 0 ) );
		$open    = ! isset( $input['untranslated'] ) || (bool) $input['untranslated'];
		$meta    = $query->get_table_name_for_original_meta();

		$where = 'd.block_type <> 2';
		if ( $open ) {
			$where .= ' AND d.status <> ' . self::HUMAN;
		}
		$search    = trim( (string) ( $input['search'] ?? '' ) );
		$originals = array_slice( array_values( array_filter( array_map( 'strval', (array) ( $input['originals'] ?? array() ) ), 'strlen' ) ), 0, self::MAX_ROWS );
		$max_len   = (int) ( $input['max_length'] ?? 0 );
		if ( '' !== $search ) {
			$where .= $wpdb->prepare( ' AND d.original LIKE %s', '%' . $wpdb->esc_like( $search ) . '%' );
		}
		if ( $originals ) {
			$in     = $wpdb->prepare( implode( ', ', array_fill( 0, count( $originals ), '%s' ) ), $originals ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders only.
			$where .= " AND d.original IN ( {$in} )";
		}
		if ( $max_len > 0 ) {
			$where .= $wpdb->prepare( ' AND CHAR_LENGTH( d.original ) <= %d', $max_len );
		}

		if ( ! empty( $input['any_post'] ) ) {
			// No post filter.
		} elseif ( $post_id > 0 ) {
			$where .= $wpdb->prepare( " AND d.original_id IN ( SELECT original_id FROM `{$meta}` WHERE meta_key = %s AND meta_value = %s )", self::META_KEY, (string) $post_id );
		} else {
			$where .= $wpdb->prepare( " AND d.original_id NOT IN ( SELECT original_id FROM `{$meta}` WHERE meta_key = %s )", self::META_KEY );
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from TranslatePress, values are prepared above.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}` d WHERE {$where}" );
		$rows  = $wpdb->get_results(
			"SELECT d.id, d.original, d.translated, d.status, d.block_type FROM `{$table}` d WHERE {$where} ORDER BY d.id LIMIT {$limit} OFFSET {$offset}",
			ARRAY_A
		);
		// phpcs:enable

		$out = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array(
				'id'         => (int) $r['id'],
				'original'   => (string) $r['original'],
				'translated' => (string) $r['translated'],
				'status'     => (int) $r['status'],
				'block_type' => (int) $r['block_type'],
			);
		}

		return array(
			'total' => $total,
			'rows'  => $out,
		);
	}

	/**
	 * Saves translations.
	 *
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function save( array $input ) {
		$query = self::query();
		if ( is_wp_error( $query ) ) {
			return $query;
		}
		$language = (string) $input['language'];
		$table    = self::table( $query, $language );
		if ( is_wp_error( $table ) ) {
			return $table;
		}

		$items = array_slice( (array) $input['items'], 0, self::MAX_ROWS );
		$new   = array();
		foreach ( $items as $item ) {
			$new[ (int) $item['id'] ] = (string) $item['translated'];
		}
		if ( ! $new ) {
			return array(
				'saved'   => 0,
				'missing' => array(),
			);
		}

		$rows    = $query->get_string_rows( array_keys( $new ), array(), $language, ARRAY_A );
		$update  = array();
		$found   = array();
		foreach ( (array) $rows as $r ) {
			$id         = (int) $r['id'];
			$found[]    = $id;
			$translated = trim( $new[ $id ] );
			$update[]   = array(
				'id'          => $id,
				'original'    => $r['original'],
				'translated'  => $translated,
				'status'      => '' === $translated ? 0 : self::HUMAN,
				'block_type'  => (int) $r['block_type'],
				'original_id' => (int) $r['original_id'],
			);
		}

		if ( $update ) {
			$query->update_strings( $update, $language );
		}

		$post_id = (int) ( $input['post_id'] ?? 0 );
		if ( $post_id > 0 ) {
			clean_post_cache( $post_id );
			if ( function_exists( 'wp_cache_post_change' ) ) {
				wp_cache_post_change( $post_id );
			}
			self::purge_language_page( $post_id, $language );
		}

		return array(
			'saved'   => count( $update ),
			'missing' => array_values( array_diff( array_keys( $new ), $found ) ),
		);
	}

	/**
	 * Loads a post in the target language on the server so TranslatePress creates its strings.
	 *
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function generate( array $input ) {
		$query = self::query();
		if ( is_wp_error( $query ) ) {
			return $query;
		}
		$language = (string) $input['language'];
		$table    = self::table( $query, $language );
		if ( is_wp_error( $table ) ) {
			return $table;
		}
		$post = get_post( (int) $input['post_id'] );
		if ( ! $post || ! is_post_type_viewable( $post->post_type ) || in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return new WP_Error( 'trp_post', __( 'Post not found.', 'wp-usefull-blocks' ) );
		}

		$public = 'publish' === $post->post_status && '' === $post->post_password;
		$base   = $public ? get_permalink( $post ) : get_preview_post_link( $post );
		$url    = self::language_url( (string) $base, $language );
		if ( '' === $url ) {
			return new WP_Error( 'trp_url', __( 'No URL in the target language.', 'wp-usefull-blocks' ) );
		}

		$token = wp_generate_password( 32, false );
		$key   = self::GEN_PARAM . '_' . md5( $token );
		if ( ! $public ) {
			set_transient(
				$key,
				array(
					'user' => get_current_user_id(),
					'post' => $post->ID,
				),
				2 * MINUTE_IN_SECONDS
			);
		}
		$before = self::post_counts( $query, $table, $post->ID );

		$response = wp_remote_get(
			add_query_arg( self::GEN_PARAM, $token, $url ),
			array(
				'timeout'     => 60,
				'redirection' => 3,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		delete_transient( $key );
		$http = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

		$after = self::post_counts( $query, $table, $post->ID );
		$out   = array(
			'http'    => $http,
			'url'     => $url,
			'strings' => $after['strings'],
			'new'     => max( 0, $after['strings'] - $before['strings'] ),
			'open'    => $after['open'],
		);
		if ( 200 !== $http ) {
			$out['error'] = is_wp_error( $response ) ? $response->get_error_message() : sprintf( 'HTTP %d', $http );
		}
		return $out;
	}

	/**
	 * Logs the loopback request of trp-generate in as the requesting administrator (drafts only).
	 *
	 * Only a front-end GET preview of exactly the post the token was made for. The token stays
	 * valid until trp-generate has finished (so redirects of the loopback keep working) and is
	 * deleted there; it expires after 2 minutes at the latest.
	 *
	 * @param int|false $user_id Current user.
	 * @return int|false
	 */
	public static function generate_user( $user_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- one-time token instead of a nonce.
		if ( $user_id || empty( $_GET[ self::GEN_PARAM ] ) || ! self::is_frontend_get() ) {
			return $user_id;
		}
		$token = sanitize_text_field( wp_unslash( $_GET[ self::GEN_PARAM ] ) );
		$grant = get_transient( self::GEN_PARAM . '_' . md5( $token ) );
		if ( ! is_array( $grant ) || empty( $grant['user'] ) || empty( $grant['post'] ) ) {
			return $user_id;
		}
		$target = (int) ( $_GET['p'] ?? ( $_GET['page_id'] ?? 0 ) );
		$wanted = isset( $_GET['preview'] ) && 'true' === $_GET['preview'];
		// phpcs:enable
		if ( ! $wanted || $target !== (int) $grant['post'] ) {
			return $user_id;
		}
		return user_can( (int) $grant['user'], 'manage_options' ) ? (int) $grant['user'] : $user_id;
	}

	/**
	 * True for a plain front-end GET request (no admin, REST, AJAX, cron or XML-RPC).
	 */
	private static function is_frontend_get(): bool {
		if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
			return false;
		}
		$uri = (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH );
		foreach ( array( '/' . rest_get_url_prefix() . '/', '/wp-admin/', '/wp-login.php', '/xmlrpc.php', '/wp-cron.php' ) as $part ) {
			if ( false !== strpos( $uri, $part ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Lists posts with their string counts.
	 *
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function overview( array $input ) {
		global $wpdb;

		$query = self::query();
		if ( is_wp_error( $query ) ) {
			return $query;
		}
		$language = (string) $input['language'];
		$table    = self::table( $query, $language );
		if ( is_wp_error( $table ) ) {
			return $table;
		}

		$types = array_values( array_filter( array_map( 'sanitize_key', (array) ( $input['post_types'] ?? array( 'post', 'page' ) ) ) ) );
		$args  = array(
			'post_type'        => $types ? $types : array( 'post', 'page' ),
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'modified',
			'order'            => 'DESC',
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		);
		$ids   = array_filter( array_map( 'intval', (array) ( $input['post_ids'] ?? array() ) ) );
		if ( $ids ) {
			$args['post__in'] = array_slice( $ids, 0, self::MAX_ROWS );
		}
		$after = trim( (string) ( $input['modified_after'] ?? '' ) );
		if ( '' !== $after ) {
			$args['date_query'] = array(
				array(
					'column' => 'post_modified',
					'after'  => $after,
				),
			);
		}
		$posts = array_map( 'intval', get_posts( $args ) );

		$counts = array();
		if ( $posts ) {
			$meta = $query->get_table_name_for_original_meta();
			$in   = implode( ', ', $posts );
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from TranslatePress, ids are integers.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT m.meta_value AS pid, COUNT(*) AS strings, SUM( d.status <> %d ) AS open FROM `{$table}` d INNER JOIN `{$meta}` m ON m.original_id = d.original_id AND m.meta_key = %s WHERE d.block_type <> 2 AND m.meta_value IN ( {$in} ) GROUP BY m.meta_value",
					self::HUMAN,
					self::META_KEY
				),
				ARRAY_A
			);
			// phpcs:enable
			foreach ( (array) $rows as $r ) {
				$counts[ (int) $r['pid'] ] = array( (int) $r['strings'], (int) $r['open'] );
			}
		}

		$only_open = ! isset( $input['only_open'] ) || (bool) $input['only_open'];
		$list      = array();
		foreach ( $posts as $id ) {
			list( $strings, $open ) = $counts[ $id ] ?? array( 0, 0 );
			if ( $only_open && $strings > 0 && 0 === $open ) {
				continue;
			}
			$list[] = array( $id, $strings, $open );
		}

		$limit  = max( 1, min( self::MAX_ROWS, (int) ( $input['limit'] ?? 100 ) ) );
		$offset = max( 0, (int) ( $input['offset'] ?? 0 ) );
		$out    = array();
		foreach ( array_slice( $list, $offset, $limit ) as $item ) {
			$post  = get_post( $item[0] );
			$out[] = array(
				'id'       => $item[0],
				'title'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES ),
				'type'     => (string) $post->post_type,
				'modified' => (string) $post->post_modified,
				'url'      => self::language_url( (string) get_permalink( $post ), $language ),
				'strings'  => $item[1],
				'open'     => $item[2],
			);
		}

		return array(
			'total' => count( $list ),
			'rows'  => $out,
		);
	}

	/**
	 * Number of strings and open strings of a post.
	 *
	 * @param object $query   TRP_Query.
	 * @param string $table   Dictionary table.
	 * @param int    $post_id Post ID.
	 * @return array{strings:int,open:int}
	 */
	private static function post_counts( $query, string $table, int $post_id ): array {
		global $wpdb;
		$meta = $query->get_table_name_for_original_meta();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from TranslatePress.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS strings, COALESCE( SUM( d.status <> %d ), 0 ) AS open FROM `{$table}` d WHERE d.block_type <> 2 AND d.original_id IN ( SELECT original_id FROM `{$meta}` WHERE meta_key = %s AND meta_value = %s )",
				self::HUMAN,
				self::META_KEY,
				(string) $post_id
			),
			ARRAY_A
		);
		// phpcs:enable
		return array(
			'strings' => (int) ( $row['strings'] ?? 0 ),
			'open'    => (int) ( $row['open'] ?? 0 ),
		);
	}

	/**
	 * URL in a TranslatePress language.
	 *
	 * @param string $url      URL in the default language.
	 * @param string $language Language code.
	 */
	private static function language_url( string $url, string $language ): string {
		if ( '' === $url ) {
			return '';
		}
		$converter = TRP_Translate_Press::get_trp_instance()->get_component( 'url_converter' );
		return $converter ? (string) $converter->get_url_for_language( $language, $url, '' ) : '';
	}

	/**
	 * Clears the WP Super Cache copy of a post's page in the target language.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $language Language code.
	 */
	private static function purge_language_page( int $post_id, string $language ): void {
		if ( ! function_exists( 'wpsc_delete_url_cache' ) || 'publish' !== get_post_status( $post_id ) ) {
			return;
		}
		$url = self::language_url( (string) get_permalink( $post_id ), $language );
		if ( '' !== $url ) {
			wpsc_delete_url_cache( $url );
		}
	}
}

WP_Usefull_Blocks_Trp_Bridge::init();
