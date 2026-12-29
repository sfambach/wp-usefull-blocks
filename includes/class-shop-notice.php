<?php
/**
 * Shop notice: a small box under every post that links to the seller's listings (shop stage 0).
 * It gets its own section heading and goes before a trailing log section.
 *
 * @package WpUsefullBlocks
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Appends one shop box to single posts; text, link and categories are set in Useful → Settings.
 */
final class WP_Usefull_Blocks_Shop_Notice {

	public const OPTION      = 'wp_usefull_blocks_shop_notice';
	private const SECTION    = 'wp_usefull_blocks_shop';
	private const STYLE      = 'wp-usefull-blocks-shop-notice';
	private const OFFERS     = 'wp-usefull-blocks/ub-ebay-offers';
	private const DEFAULT_URL = 'https://www.ebay.de/sch/i.html?_ssn=stefam76';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'register_settings' ) );
		add_filter( 'the_content', array( self::class, 'append' ), 30 );
	}

	/**
	 * Default option values.
	 *
	 * @return array{enabled:bool,url:string,section:string,heading:string,text:string,link_text:string,categories:int[]}
	 */
	public static function defaults(): array {
		return array(
			'enabled'    => false,
			'url'        => self::DEFAULT_URL,
			'section'    => __( 'Post Scriptum', 'wp-usefull-blocks' ),
			'heading'    => __( 'Boards, kits and retro hardware', 'wp-usefull-blocks' ),
			'text'       => __( 'Spare boards, kits and tested retro hardware from my projects are for sale now and then, at honest prices.', 'wp-usefull-blocks' ),
			'link_text'  => __( 'My current items on eBay', 'wp-usefull-blocks' ),
			'categories' => array(),
		);
	}

	/**
	 * Stored settings merged with defaults; empty texts fall back to the defaults.
	 *
	 * @return array{enabled:bool,url:string,section:string,heading:string,text:string,link_text:string,categories:int[]}
	 */
	public static function get(): array {
		$stored = get_option( self::OPTION, array() );
		$clean  = self::sanitize( is_array( $stored ) ? $stored : array() );
		$base   = self::defaults();

		foreach ( array( 'url', 'section', 'heading', 'text', 'link_text' ) as $key ) {
			if ( '' === $clean[ $key ] ) {
				$clean[ $key ] = $base[ $key ];
			}
		}

		return $clean;
	}

	/**
	 * Sanitize the option array.
	 *
	 * @param mixed $input Raw input.
	 * @return array{enabled:bool,url:string,section:string,heading:string,text:string,link_text:string,categories:int[]}
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$cats  = $input['categories'] ?? array();
		$cats  = is_array( $cats ) ? $cats : preg_split( '/[\s,;]+/', (string) $cats );

		return array(
			'enabled'    => ! empty( $input['enabled'] ),
			'url'        => esc_url_raw( trim( (string) ( $input['url'] ?? '' ) ) ),
			'section'    => sanitize_text_field( (string) ( $input['section'] ?? '' ) ),
			'heading'    => sanitize_text_field( (string) ( $input['heading'] ?? '' ) ),
			'text'       => sanitize_textarea_field( (string) ( $input['text'] ?? '' ) ),
			'link_text'  => sanitize_text_field( (string) ( $input['link_text'] ?? '' ) ),
			'categories' => array_values( array_unique( array_filter( array_map( 'absint', (array) $cats ) ) ) ),
		);
	}

	/**
	 * Whether the box belongs under the given post.
	 *
	 * @param WP_Post $post     Post.
	 * @param array   $settings Settings from get().
	 * @return bool
	 */
	public static function applies( WP_Post $post, array $settings ): bool {
		if ( empty( $settings['enabled'] ) || '' === $settings['url'] || 'post' !== $post->post_type ) {
			return false;
		}

		if ( has_block( self::OFFERS, $post ) ) {
			return false;
		}

		return array() === $settings['categories'] || in_category( $settings['categories'], $post );
	}

	/**
	 * Append the box to the main content of a single post.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function append( $content ): string {
		$content = (string) $content;
		if ( is_admin() || is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post     = get_post();
		$settings = self::get();
		if ( ! $post instanceof WP_Post || ! self::applies( $post, $settings ) ) {
			return $content;
		}

		wp_enqueue_style( self::STYLE, WP_USEFULL_BLOCKS_URL . 'assets/shop-notice.css', array(), WP_USEFULL_BLOCKS_VERSION );

		return self::insert( $content, self::section_markup( $settings ) . self::markup( $settings ) );
	}

	/**
	 * Put the notice before a trailing log section, otherwise at the end.
	 *
	 * A log section is the last heading of the content when nothing but whitespace
	 * or a Change Log table follows it (the global Change Log is appended later).
	 *
	 * @param string $content Post content.
	 * @param string $notice  Notice markup.
	 * @return string
	 */
	public static function insert( string $content, string $notice ): string {
		if ( ! preg_match_all( '/<h[1-6][\s>]/i', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return $content . $notice;
		}

		$start = (int) end( $matches[0] )[1];
		if ( ! preg_match( '/<\/h[1-6]>/i', $content, $close, PREG_OFFSET_CAPTURE, $start ) ) {
			return $content . $notice;
		}

		$rest = ltrim( substr( $content, (int) $close[0][1] + strlen( $close[0][0] ) ) );
		if ( '' !== $rest && ! preg_match( '/^<[a-z]+[^>]*class="[^"]*(wpc-change-log|wp-block-changelog-table)/i', $rest ) ) {
			return $content . $notice;
		}

		return substr( $content, 0, $start ) . $notice . "\n\n" . substr( $content, $start );
	}

	/**
	 * Section heading above the box (same level as the log heading).
	 *
	 * @param array $settings Settings from get().
	 * @return string
	 */
	public static function section_markup( array $settings ): string {
		return sprintf(
			'<h2 class="wp-block-heading ub-shop-notice-section" id="%1$s">%2$s</h2>',
			esc_attr( sanitize_title( $settings['section'] ) ),
			esc_html( $settings['section'] )
		);
	}

	/**
	 * Box markup.
	 *
	 * @param array $settings Settings from get().
	 * @return string
	 */
	public static function markup( array $settings ): string {
		return sprintf(
			'<aside class="ub-shop-notice"><p class="ub-shop-notice__heading">%1$s</p><p class="ub-shop-notice__text">%2$s</p><p class="ub-shop-notice__link"><a href="%3$s" target="_blank" rel="noopener noreferrer nofollow" title="%4$s">%5$s</a></p></aside>',
			esc_html( $settings['heading'] ),
			nl2br( esc_html( $settings['text'] ) ),
			esc_url( $settings['url'] ),
			esc_attr( $settings['link_text'] ),
			esc_html( $settings['link_text'] )
		);
	}

	/**
	 * Register the option and its fields on the Useful settings page.
	 */
	public static function register_settings(): void {
		register_setting(
			'wp_usefull_blocks_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			self::SECTION,
			__( 'Shop notice', 'wp-usefull-blocks' ),
			static function (): void {
				echo '<p>' . esc_html__(
					'A box under every post that links to your items for sale. Posts with a "UB eBay Offers" block show that block instead.',
					'wp-usefull-blocks'
				) . '</p>';
			},
			WP_Usefull_Blocks_Settings::PAGE_SLUG
		);

		$fields = array(
			'enabled'    => __( 'Show the box', 'wp-usefull-blocks' ),
			'url'        => __( 'Link', 'wp-usefull-blocks' ),
			'section'    => __( 'Section heading', 'wp-usefull-blocks' ),
			'heading'    => __( 'Heading', 'wp-usefull-blocks' ),
			'text'       => __( 'Text', 'wp-usefull-blocks' ),
			'link_text'  => __( 'Link text', 'wp-usefull-blocks' ),
			'categories' => __( 'Only in categories', 'wp-usefull-blocks' ),
		);

		foreach ( $fields as $key => $label ) {
			add_settings_field(
				'shop_notice_' . $key,
				$label,
				array( self::class, 'render_field' ),
				WP_Usefull_Blocks_Settings::PAGE_SLUG,
				self::SECTION,
				array( 'key' => $key )
			);
		}
	}

	/**
	 * Render one settings field.
	 *
	 * @param array{key:string} $args Field args.
	 */
	public static function render_field( array $args ): void {
		$key      = (string) ( $args['key'] ?? '' );
		$settings = self::get();
		$id       = 'wp_usefull_blocks_shop_notice_' . $key;
		$name     = self::OPTION . '[' . $key . ']';

		switch ( $key ) {
			case 'enabled':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( $settings['enabled'], true, false ),
					esc_html__( 'Enabled', 'wp-usefull-blocks' )
				);
				break;
			case 'text':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( $settings['text'] )
				);
				break;
			case 'categories':
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text code" /><p class="description">%4$s</p>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( implode( ', ', $settings['categories'] ) ),
					esc_html__( 'Category IDs, separated by commas. Empty: all posts.', 'wp-usefull-blocks' )
				);
				break;
			default:
				printf(
					'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="large-text" />',
					'url' === $key ? 'url' : 'text',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $settings[ $key ] )
				);
		}
	}
}

WP_Usefull_Blocks_Shop_Notice::init();
