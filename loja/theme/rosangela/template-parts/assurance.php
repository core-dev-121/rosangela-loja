<?php
/**
 * Trust box on the product page.
 */

defined( 'ABSPATH' ) || exit;

$product  = $args['product'] ?? null;
$is_watch = $product && in_array( 'relogios', rosangela_product_top_cats( $product ), true );
$warranty = $product ? $product->get_meta( '_rosangela_warranty' ) : '';
?>
<div class="assure">
	<div><?php echo rosangela_icon( 'shield' ); ?><p><b><?php esc_html_e( 'Produto original', 'rosangela' ); ?></b><span><?php echo $is_watch ? esc_html__( 'Acompanha certificado de autenticidade.', 'rosangela' ) : esc_html__( 'Vendido com nota fiscal da loja.', 'rosangela' ); ?></span></p></div>
	<?php if ( $is_watch ) : ?>
		<div><?php echo rosangela_icon( 'doc' ); ?><p><b><?php esc_html_e( 'Número de série na nota fiscal', 'rosangela' ); ?></b><span><?php esc_html_e( 'Rastreabilidade completa da sua peça.', 'rosangela' ); ?></span></p></div>
	<?php endif; ?>
	<div><?php echo rosangela_icon( 'clock' ); ?><p><b><?php echo $warranty ? esc_html( sprintf( __( 'Garantia de fábrica: %s', 'rosangela' ), $warranty ) ) : esc_html__( 'Garantia de fábrica', 'rosangela' ); ?></b><span><?php esc_html_e( 'Conforme a marca, além da garantia legal de 90 dias.', 'rosangela' ); ?></span></p></div>
	<div><?php echo rosangela_icon( 'swap' ); ?><p><b><?php esc_html_e( 'Troca ou devolução em até 7 dias', 'rosangela' ); ?></b><span><?php esc_html_e( 'Após o recebimento, com frete de devolução por nossa conta.', 'rosangela' ); ?></span></p></div>
	<div><?php echo rosangela_icon( 'store' ); ?><p><b><?php esc_html_e( 'Retire grátis na loja', 'rosangela' ); ?></b><span><?php echo esc_html( rosangela_info( 'address' ) ); ?></span></p></div>
</div>
