<?php
/**
 * Helpers for the UB Gallery block.
 *
 * @package WpUsefullBlocks
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Allowed link destinations for the UB Gallery (aligned with core/gallery).
 *
 * @return array<int, string>
 */
function wp_usefull_blocks_ub_gallery_link_destinations(): array {
	return array( 'none', 'media', 'attachment', 'lightbox' );
}

/**
 * Normalize gallery images from block attributes, preferring live attachment data.
 *
 * @param array<int, mixed> $raw_images Raw image attribute values.
 * @param string            $size_slug  Registered image size slug for the focus image.
 * @return array<int, array<string, string|int>>
 */
function wp_usefull_blocks_ub_gallery_normalize_images( array $raw_images, string $size_slug = 'large' ): array {
	$size_slug  = sanitize_key( $size_slug );
	$normalized = array();

	if ( '' === $size_slug ) {
		$size_slug = 'large';
	}

	foreach ( $raw_images as $raw_image ) {
		if ( ! is_array( $raw_image ) ) {
			continue;
		}

		$attachment_id  = isset( $raw_image['id'] ) ? absint( $raw_image['id'] ) : 0;
		$url            = isset( $raw_image['url'] ) ? esc_url_raw( (string) $raw_image['url'] ) : '';
		$full_url       = isset( $raw_image['fullUrl'] ) ? esc_url_raw( (string) $raw_image['fullUrl'] ) : $url;
		$alt            = isset( $raw_image['alt'] ) ? sanitize_text_field( (string) $raw_image['alt'] ) : '';
		$caption        = isset( $raw_image['caption'] ) ? wp_strip_all_tags( (string) $raw_image['caption'] ) : '';
		$srcset         = '';
		$sizes          = '(max-width: 768px) 100vw, 768px';
		$thumb_url      = $url;
		$attachment_url = '';
		$credit         = '';

		if ( $attachment_id > 0 ) {
			$sized = wp_get_attachment_image_src( $attachment_id, $size_slug );
			$full  = wp_get_attachment_image_src( $attachment_id, 'full' );
			$thumb = wp_get_attachment_image_src( $attachment_id, 'thumbnail' );

			if ( ! is_array( $sized ) ) {
				$sized = wp_get_attachment_image_src( $attachment_id, 'large' );
			}

			if ( is_array( $sized ) ) {
				$url = (string) $sized[0];
			}

			if ( is_array( $full ) ) {
				$full_url = (string) $full[0];
			}

			$attachment_alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
			if ( is_string( $attachment_alt ) && '' !== $attachment_alt ) {
				$alt = sanitize_text_field( $attachment_alt );
			}

			$attachment_caption = wp_get_attachment_caption( $attachment_id );
			if ( is_string( $attachment_caption ) && '' !== $attachment_caption ) {
				$caption = wp_strip_all_tags( $attachment_caption );
			}

			$generated_srcset = wp_get_attachment_image_srcset( $attachment_id, $size_slug );
			if ( ! is_string( $generated_srcset ) || '' === $generated_srcset ) {
				$generated_srcset = wp_get_attachment_image_srcset( $attachment_id, 'large' );
			}
			if ( is_string( $generated_srcset ) ) {
				$srcset = $generated_srcset;
			}

			$thumb_url      = is_array( $thumb ) ? (string) $thumb[0] : $url;
			$attachment_url = (string) get_attachment_link( $attachment_id );
			$credit         = wp_usefull_blocks_ub_gallery_credit_text( $attachment_id );
		}

		if ( '' === $url ) {
			continue;
		}

		$normalized[] = array(
			'id'            => $attachment_id,
			'url'           => $url,
			'fullUrl'       => '' !== $full_url ? $full_url : $url,
			'attachmentUrl' => $attachment_url,
			'alt'           => $alt,
			'caption'       => $caption,
			'srcset'        => $srcset,
			'sizes'         => $sizes,
			'thumb'         => $thumb_url,
			'credit'        => $credit,
		);
	}

	return $normalized;
}

/**
 * Resolve the gallery link destination, including legacy onImageClick values.
 *
 * @param array<string, mixed> $attributes Block attributes.
 * @return string
 */
function wp_usefull_blocks_ub_gallery_get_link_to( array $attributes ): string {
	$link_to = isset( $attributes['linkTo'] ) ? sanitize_key( (string) $attributes['linkTo'] ) : '';

	if ( '' === $link_to && isset( $attributes['onImageClick'] ) ) {
		$link_to = sanitize_key( (string) $attributes['onImageClick'] );
	}

	if ( ! in_array( $link_to, wp_usefull_blocks_ub_gallery_link_destinations(), true ) ) {
		return 'lightbox';
	}

	return $link_to;
}

/**
 * The picture's credit as plain text ("Source: author, license"), empty without one.
 *
 * @param int $attachment_id Attachment ID.
 * @return string
 */
function wp_usefull_blocks_ub_gallery_credit_text( int $attachment_id ): string {
	if ( ! class_exists( 'WP_Usefull_Blocks_Media_Credit' ) ) {
		return '';
	}

	$credit = WP_Usefull_Blocks_Media_Credit::get_credit( $attachment_id );

	if ( null === $credit ) {
		return '';
	}

	$name = '' !== $credit['author'] ? $credit['author'] : (string) wp_parse_url( $credit['url'], PHP_URL_HOST );
	$name = '' !== $credit['license'] ? $name . ', ' . $credit['license'] : $name;

	/* translators: %s: author (and license) of the picture */
	return sprintf( __( 'Source: %s', 'wp-usefull-blocks' ), $name );
}

/**
 * The line under the focus image: caption and credit, each where there is one.
 *
 * @param array<string, string|int> $image Normalized image.
 * @return string
 */
function wp_usefull_blocks_ub_gallery_focus_line( array $image ): string {
	return implode( ' · ', array_filter( array( trim( (string) ( $image['caption'] ?? '' ) ), trim( (string) ( $image['credit'] ?? '' ) ) ) ) );
}

/**
 * Wrapper attributes for a gallery drawn outside a block (e.g. the Taxmod record head).
 *
 * @param array<string, string> $attributes Attributes; `class` is extended by the block's class so its stylesheet applies.
 * @return string
 */
function wp_usefull_blocks_ub_gallery_plain_wrapper( array $attributes ): string {
	$attributes['class'] = trim( 'wp-block-wp-usefull-blocks-ub-gallery ' . ( $attributes['class'] ?? '' ) );
	$html                = '';

	foreach ( $attributes as $name => $value ) {
		$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
	}

	return ltrim( $html );
}

/**
 * The gallery markup: one large focus image, the thumbnail strip, arrows, "Open image" and the lightbox.
 * The block and the shared gallery (filter `wp_usefull_blocks_gallery_html`) both draw through here, so both look and behave alike.
 *
 * @param array<int, array<string, string|int>> $images  Normalized images ({@see wp_usefull_blocks_ub_gallery_normalize_images()}).
 * @param array<string, mixed>                  $options link_to, link_target, image_crop, caption (gallery caption, kses'ed HTML),
 *                                                       open_button, arrows, focus_caption, layout ('below'|'side'), class,
 *                                                       wrap (callable: attribute array → attribute string).
 * @return string
 */
function wp_usefull_blocks_ub_gallery_markup( array $images, array $options ): string {
	$images = array_values( $images );

	if ( array() === $images ) {
		return '';
	}

	$link_to         = in_array( $options['link_to'] ?? '', wp_usefull_blocks_ub_gallery_link_destinations(), true ) ? (string) $options['link_to'] : 'lightbox';
	$link_target     = '_blank' === ( $options['link_target'] ?? '' ) ? '_blank' : '';
	$image_crop      = ! empty( $options['image_crop'] );
	$gallery_caption = (string) ( $options['caption'] ?? '' );
	$open_button     = ! empty( $options['open_button'] );
	$arrows          = ! empty( $options['arrows'] ) && count( $images ) > 1;
	$focus_caption   = ! empty( $options['focus_caption'] );
	$side            = 'side' === ( $options['layout'] ?? '' );
	$wrap            = isset( $options['wrap'] ) && is_callable( $options['wrap'] ) ? $options['wrap'] : 'wp_usefull_blocks_ub_gallery_plain_wrapper';
	$selected_index  = 0;
	$focus_image     = $images[ $selected_index ];
	$focus_line      = wp_usefull_blocks_ub_gallery_focus_line( $focus_image );
	$focus_href      = '';

	if ( 'media' === $link_to ) {
		$focus_href = (string) $focus_image['fullUrl'];
	} elseif ( 'attachment' === $link_to ) {
		$focus_href = '' !== (string) ( $focus_image['attachmentUrl'] ?? '' ) ? (string) $focus_image['attachmentUrl'] : (string) $focus_image['fullUrl'];
	}

	$context = array(
		'images'          => $images,
		'selectedIndex'   => $selected_index,
		'linkTo'          => $link_to,
		'lightboxOpen'    => false,
		'focusUrl'        => (string) $focus_image['url'],
		'focusSrcset'     => (string) $focus_image['srcset'],
		'focusSizes'      => (string) $focus_image['sizes'],
		'focusAlt'        => (string) $focus_image['alt'],
		'focusFullUrl'    => (string) $focus_image['fullUrl'],
		'focusHref'       => $focus_href,
		'focusCaption'    => (string) $focus_image['caption'],
		'hasFocusCaption' => '' !== trim( (string) $focus_image['caption'] ),
		'focusLine'       => $focus_line,
		'hasFocusLine'    => '' !== $focus_line,
	);

	$classes = array_filter( array( 'ub-gallery', $image_crop ? 'is-cropped' : '', $side ? 'is-side' : '', (string) ( $options['class'] ?? '' ) ) );

	$wrapper_attributes = (string) call_user_func(
		$wrap,
		array(
			'class'                        => implode( ' ', $classes ),
			'style'                        => '--ub-gallery-thumb-count:' . count( $images ) . ';',
			'data-wp-interactive'          => 'wp-usefull-blocks/ub-gallery',
			'data-wp-context'              => (string) wp_json_encode( $context, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP ),
			'data-wp-on-document--keydown' => 'actions.handleKeydown',
		)
	);

	$image_tag = sprintf(
		'<img class="ub-gallery__focus-image" src="%1$s"%2$s alt="%3$s" data-wp-bind--src="context.focusUrl" data-wp-bind--srcset="context.focusSrcset" data-wp-bind--sizes="context.focusSizes" data-wp-bind--alt="context.focusAlt" loading="eager" decoding="async" />',
		esc_url( (string) $focus_image['url'] ),
		'' !== (string) $focus_image['srcset'] ? ' srcset="' . esc_attr( (string) $focus_image['srcset'] ) . '" sizes="' . esc_attr( (string) $focus_image['sizes'] ) . '"' : '',
		esc_attr( (string) $focus_image['alt'] )
	);
	$new_tab   = '_blank' === $link_target ? ' target="_blank" rel="noopener noreferrer"' : '';

	if ( in_array( $link_to, array( 'media', 'attachment' ), true ) ) {
		$focus = '<a class="ub-gallery__focus-media" data-wp-bind--href="context.focusHref" href="' . esc_url( $focus_href ) . '"' . $new_tab . '>' . $image_tag . '</a>';
	} elseif ( 'lightbox' === $link_to ) {
		$focus = '<button type="button" class="ub-gallery__focus-button" data-wp-on--click="actions.openLightbox" aria-label="' . esc_attr__( 'Open image in lightbox', 'wp-usefull-blocks' ) . '">' . $image_tag . '</button>';
	} else {
		$focus = '<div class="ub-gallery__focus-media ub-gallery__focus-media--static">' . $image_tag . '</div>';
	}

	if ( $arrows ) {
		$focus .= '<button type="button" class="ub-gallery__nav ub-gallery__nav--previous" data-wp-on--click="actions.showPrevious" aria-label="' . esc_attr__( 'Previous image', 'wp-usefull-blocks' ) . '" title="' . esc_attr__( 'Previous image', 'wp-usefull-blocks' ) . '">&lsaquo;</button>'
			. '<button type="button" class="ub-gallery__nav ub-gallery__nav--next" data-wp-on--click="actions.showNext" aria-label="' . esc_attr__( 'Next image', 'wp-usefull-blocks' ) . '" title="' . esc_attr__( 'Next image', 'wp-usefull-blocks' ) . '">&rsaquo;</button>';
	}

	// Stefan 2026-12-31: "Bild öffnen" opens the picture in full size in a new browser tab, whatever a click on the picture does.
	if ( $open_button ) {
		$focus .= '<a class="ub-gallery__open" href="' . esc_url( (string) $focus_image['fullUrl'] ) . '" data-wp-bind--href="context.focusFullUrl" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Open image in full size (new tab)', 'wp-usefull-blocks' ) . '"><span aria-hidden="true">&#x2922;</span> ' . esc_html__( 'Open image', 'wp-usefull-blocks' ) . '</a>';
	}

	if ( $focus_caption ) {
		$focus .= '<figcaption class="ub-gallery__focus-caption" data-wp-bind--hidden="!context.hasFocusLine" data-wp-text="context.focusLine"' . ( '' === $focus_line ? ' hidden' : '' ) . '>' . esc_html( $focus_line ) . '</figcaption>';
	}

	$html = '<div ' . $wrapper_attributes . '><figure class="ub-gallery__focus">' . $focus . '</figure>';

	if ( count( $images ) > 1 ) {
		$html .= '<ul class="ub-gallery__thumbs" role="list">';

		foreach ( $images as $index => $image ) {
			$html .= '<li class="ub-gallery__thumb-item"><button type="button" class="ub-gallery__thumb"'
				. ' data-wp-context="' . esc_attr( (string) wp_json_encode( array( 'thumbIndex' => (int) $index ), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP ) ) . '"'
				. ' data-image-index="' . esc_attr( (string) $index ) . '" data-wp-on--click="actions.selectImage"'
				/* translators: %d: image number in the gallery */
				. ' aria-label="' . esc_attr( sprintf( __( 'Show image %d', 'wp-usefull-blocks' ), (int) $index + 1 ) ) . '"'
				. ' aria-selected="' . ( (int) $index === $selected_index ? 'true' : 'false' ) . '" data-wp-bind--aria-selected="state.isThumbSelected">'
				. '<img class="ub-gallery__thumb-image" src="' . esc_url( (string) $image['thumb'] ) . '" alt="" loading="lazy" decoding="async" /></button></li>';
		}

		$html .= '</ul>';
	}

	if ( 'lightbox' === $link_to ) {
		$has_image_caption   = '' !== trim( (string) $focus_image['caption'] );
		$has_gallery_caption = '' !== trim( wp_strip_all_tags( $gallery_caption ) );
		$captions            = '';

		if ( $has_image_caption || $has_gallery_caption ) {
			$captions = '<div class="ub-gallery__lightbox-captions"><p class="ub-gallery__lightbox-caption" data-wp-bind--hidden="!context.hasFocusCaption" data-wp-text="context.focusCaption"' . ( $has_image_caption ? '' : ' hidden' ) . '>'
				. esc_html( (string) $focus_image['caption'] ) . '</p>'
				. ( $has_gallery_caption ? '<div class="ub-gallery__lightbox-gallery-caption">' . $gallery_caption . '</div>' : '' )
				. '</div>';
		}

		$html .= '<div class="ub-gallery__lightbox" data-wp-bind--hidden="!context.lightboxOpen" hidden data-wp-on--click="actions.closeLightbox" role="presentation">'
			. '<div class="ub-gallery__lightbox-dialog" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Image lightbox', 'wp-usefull-blocks' ) . '" data-wp-on--click="actions.stopPropagation">'
			. '<button type="button" class="ub-gallery__lightbox-close" data-wp-on--click="actions.closeLightbox" aria-label="' . esc_attr__( 'Close lightbox', 'wp-usefull-blocks' ) . '">&times;</button>'
			. '<img class="ub-gallery__lightbox-image" src="' . esc_url( (string) $focus_image['fullUrl'] ) . '" alt="' . esc_attr( (string) $focus_image['alt'] ) . '" data-wp-bind--src="context.focusFullUrl" data-wp-bind--alt="context.focusAlt" />'
			. $captions . '</div></div>';
	}

	return $html . '</div>';
}

/**
 * The shared gallery for other plugins (Stefan 2026-12-31: the Taxmod record head draws its pictures with it).
 * A plugin asks with `apply_filters( 'wp_usefull_blocks_gallery_html', '', $attachment_ids, $options )` and keeps its own drawing
 * when the answer stays '' — so neither plugin depends on the other.
 *
 * @param string               $html           Markup from an earlier callback; kept when not empty.
 * @param mixed                $attachment_ids Attachment IDs in display order, the title picture first.
 * @param mixed                $options        size (focus image size, default 'large'), link_to (default 'media'), link_target
 *                                             (default '_blank'), open_button, arrows, focus_caption (default true), image_crop
 *                                             (default false), layout ('side' | 'below', default 'side'), class.
 * @return string
 */
function wp_usefull_blocks_ub_gallery_shared_html( $html, $attachment_ids = array(), $options = array() ): string {
	if ( '' !== (string) $html || ! is_array( $attachment_ids ) ) {
		return (string) $html;
	}

	$options = wp_parse_args(
		is_array( $options ) ? $options : array(),
		array(
			'size'          => 'large',
			'link_to'       => 'media',
			'link_target'   => '_blank',
			'open_button'   => true,
			'arrows'        => true,
			'focus_caption' => true,
			'image_crop'    => false,
			'layout'        => 'side',
			'class'         => '',
		)
	);

	$ids    = array_values( array_unique( array_filter( array_map( 'absint', $attachment_ids ) ) ) );
	$images = wp_usefull_blocks_ub_gallery_normalize_images( array_map( static fn ( int $id ): array => array( 'id' => $id ), $ids ), (string) $options['size'] );

	if ( array() === $images ) {
		return '';
	}

	// The block's own stylesheet and view module, registered from block.json; outside a block nothing enqueues them by itself.
	wp_enqueue_style( generate_block_asset_handle( 'wp-usefull-blocks/ub-gallery', 'style' ) );
	wp_enqueue_script_module( generate_block_asset_handle( 'wp-usefull-blocks/ub-gallery', 'viewScriptModule' ) );

	unset( $options['wrap'], $options['caption'] );

	return wp_usefull_blocks_ub_gallery_markup( $images, $options );
}
add_filter( 'wp_usefull_blocks_gallery_html', 'wp_usefull_blocks_ub_gallery_shared_html', 10, 3 );
