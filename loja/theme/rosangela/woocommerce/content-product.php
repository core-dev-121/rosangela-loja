<?php
/**
 * Product card in loops.
 *
 * Overrides woocommerce/templates/content-product.php.
 *
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}

$badges = array();
if ( ! $product->is_in_stock() ) {
	$badges[] = __( 'Esgotado', 'rosangela' );
} elseif ( $product->is_on_sale() ) {
	$badges[] = __( 'Oferta', 'rosangela' );
} elseif ( has_term( 'novidade', 'product_tag', $product->get_id() ) ) {
	$badges[] = __( 'Novo', 'rosangela' );
}
?>
<li <?php wc_product_class( rosangela_is_cutout( $product ) ? 'card cutout' : 'card', $product ); ?> data-cats="<?php echo esc_attr( implode( ' ', rosangela_product_top_cats( $product ) ) ); ?>">
	<a class="card-link" href="<?php echo esc_url( $product->get_permalink() ); ?>">
		<div class="ph">
			<?php foreach ( $badges as $badge ) : ?>
				<span class="tag"><?php echo esc_html( $badge ); ?></span>
			<?php endforeach; ?>
			<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); ?>
		</div>
		<div class="meta">
			<small><?php echo esc_html( rosangela_product_label( $product ) ); ?></small>
			<h3 class="woocommerce-loop-product__title"><?php echo esc_html( $product->get_name() ); ?></h3>
			<div class="price"><?php echo $product->get_price_html(); ?></div>
			<?php echo rosangela_price_extras_html( $product, 'loop' ); ?>
		</div>
	</a>
</li>
