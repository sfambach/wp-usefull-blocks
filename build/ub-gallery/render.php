<?php
/**
 * Server-side render for the UB Gallery block.
 *
 * Note: WordPress loads this file via require() inside an output buffer.
 * Echo markup; do not return a string (returns are discarded).
 *
 * @package WpUsefullBlocks
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block default content.
 * @var WP_Block $block      Block instance.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wp_usefull_blocks_ub_gallery_normalize_images' ) ) {
	return;
}

$raw_images     = isset( $attributes['images'] ) && is_array( $attributes['images'] ) ? $attributes['images'] : array();
$size_slug      = isset( $attributes['sizeSlug'] ) ? sanitize_key( (string) $attributes['sizeSlug'] ) : 'large';
$images         = wp_usefull_blocks_ub_gallery_normalize_images( $raw_images, $size_slug );
$link_to        = wp_usefull_blocks_ub_gallery_get_link_to( $attributes );
$link_target    = isset( $attributes['linkTarget'] ) ? (string) $attributes['linkTarget'] : '';
$image_crop     = ! isset( $attributes['imageCrop'] ) || (bool) $attributes['imageCrop'];
$random_order   = ! empty( $attributes['randomOrder'] );
$gallery_caption = isset( $attributes['caption'] ) ? wp_kses_post( (string) $attributes['caption'] ) : '';
// Unset (galleries made before 0.16) means off, so they look as before; a newly inserted gallery switches both on (edit.js).
$open_button     = ! empty( $attributes['showOpenButton'] );
$arrows          = ! empty( $attributes['showArrows'] );
$focus_caption   = ! empty( $attributes['showFocusCaption'] );

if ( '_blank' !== $link_target ) {
	$link_target = '';
}

if ( array() === $images ) {
	return;
}

if ( $random_order ) {
	shuffle( $images );
}

// Always start with the first gallery image in focus (editor preview + front end).
$selected_index = 0;

$cache_payload = array(
	'locale'        => get_locale(),
	'images'        => $images,
	'selectedIndex' => $selected_index,
	'linkTo'        => $link_to,
	'linkTarget'    => $link_target,
	'sizeSlug'      => $size_slug,
	'imageCrop'     => $image_crop,
	'caption'       => $gallery_caption,
	'openButton'    => $open_button,
	'arrows'        => $arrows,
	'focusCaption'  => $focus_caption,
);

// Randomized galleries must not be cached across requests.
// v4: shared markup with arrows, "Open image" and the optional caption line under the focus image.
$cache_key   = 'ub_gallery_v4_' . md5( (string) wp_json_encode( $cache_payload ) );
$cached_html = $random_order ? false : get_transient( $cache_key );

if ( is_string( $cached_html ) && '' !== $cached_html ) {
	echo $cached_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Cached markup is built with escaped values below.
	return;
}

$html = wp_usefull_blocks_ub_gallery_markup(
	$images,
	array(
		'link_to'       => $link_to,
		'link_target'   => $link_target,
		'image_crop'    => $image_crop,
		'caption'       => $gallery_caption,
		'open_button'   => $open_button,
		'arrows'        => $arrows,
		'focus_caption' => $focus_caption,
		'wrap'          => 'get_block_wrapper_attributes',
	)
);

/**
 * Filters the cache TTL for a rendered UB Gallery block.
 *
 * @param int                  $ttl        TTL in seconds.
 * @param array<string, mixed> $attributes Block attributes used for the cache key.
 */
$ttl = (int) apply_filters( 'wp_usefull_blocks_ub_gallery_cache_ttl', HOUR_IN_SECONDS, $attributes );
if ( ! $random_order && $ttl > 0 ) {
	set_transient( $cache_key, $html, $ttl );
}

echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup is escaped when built above.
