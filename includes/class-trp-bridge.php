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
 * Registers "usefull-blocks/trp-strings" and "usefull-blocks/trp-save".
 */
final class WP_Usefull_Blocks_Trp_Bridge {

	private const CATEGORY  = 'usefull-blocks';
	private const MAX_ROWS  = 300;
	private const HUMAN     = 2;
	private const META_KEY  = 'post_parent_id';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( self::class, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( self::class, 'register_abilities' ) );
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
				'description'         => __( 'Saves translations for existing TranslatePress strings by their id (from trp-strings) and marks them as human reviewed (status 2). Keep HTML tags, entities and placeholders of the original. An empty translation resets the string to untranslated. Max 300 items per call. Clears the page cache of post_id if given.', 'wp-usefull-blocks' ),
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
		}

		return array(
			'saved'   => count( $update ),
			'missing' => array_values( array_diff( array_keys( $new ), $found ) ),
		);
	}
}

WP_Usefull_Blocks_Trp_Bridge::init();
