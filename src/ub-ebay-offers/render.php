<?php
/**
 * Server-side render for the UB eBay Offers block.
 *
 * Listings known to have ended are left out; the view script hides those that ended since the page was cached.
 *
 * @package WpUsefullBlocks
 *
 * @var array $attributes Block attributes.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Usefull_Blocks_Ebay_Status' ) ) {
	return;
}

$ub_ebay_items = array();
foreach ( (array) ( $attributes['items'] ?? array() ) as $ub_ebay_item ) {
	$ub_ebay_url = esc_url_raw( (string) ( $ub_ebay_item['url'] ?? '' ) );
	$ub_ebay_id  = WP_Usefull_Blocks_Ebay_Status::item_id( $ub_ebay_url );

	if ( '' === $ub_ebay_id || 'ended' === WP_Usefull_Blocks_Ebay_Status::cached( $ub_ebay_id ) ) {
		continue;
	}

	$ub_ebay_label   = trim( wp_strip_all_tags( (string) ( $ub_ebay_item['label'] ?? '' ) ) );
	$ub_ebay_items[] = array(
		'id'    => $ub_ebay_id,
		'url'   => $ub_ebay_url,
		'label' => '' !== $ub_ebay_label ? $ub_ebay_label : $ub_ebay_url,
	);
}

WP_Usefull_Blocks_Ebay_Status::watch( array_column( $ub_ebay_items, 'id' ) );

if ( array() === $ub_ebay_items ) {
	return;
}

$ub_ebay_wrapper = get_block_wrapper_attributes(
	array(
		'class'               => 'ub-ebay-offers',
		'data-ub-ebay-status' => rest_url( 'wp-usefull-blocks/v1/ebay-status' ),
	)
);
$ub_ebay_heading = (string) ( $attributes['heading'] ?? '' );
$ub_ebay_text    = (string) ( $attributes['text'] ?? '' );
?>
<div <?php echo $ub_ebay_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by helper. ?>>
	<?php if ( '' !== trim( $ub_ebay_heading ) ) : ?>
		<p class="ub-ebay-offers__heading"><?php echo wp_kses_post( $ub_ebay_heading ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== trim( $ub_ebay_text ) ) : ?>
		<p class="ub-ebay-offers__text"><?php echo wp_kses_post( $ub_ebay_text ); ?></p>
	<?php endif; ?>
	<ul class="ub-ebay-offers__list">
		<?php foreach ( $ub_ebay_items as $ub_ebay_item ) : ?>
			<li class="ub-ebay-offers__item" data-ub-ebay-id="<?php echo esc_attr( $ub_ebay_item['id'] ); ?>">
				<a href="<?php echo esc_url( $ub_ebay_item['url'] ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="<?php echo esc_attr( $ub_ebay_item['label'] ); ?>"><?php echo esc_html( $ub_ebay_item['label'] ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
