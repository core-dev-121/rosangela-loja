<?php
defined( 'ABSPATH' ) || exit;

$max = (int) rosangela_info( 'installments_max' );
?>
<section class="trust">
	<div class="wrap trust-grid">
		<div class="trust-item"><?php echo rosangela_icon( 'shield' ); ?><div><b><?php esc_html_e( 'Autenticidade garantida', 'rosangela' ); ?></b><span><?php esc_html_e( 'Certificado e nº de série', 'rosangela' ); ?></span></div></div>
		<div class="trust-item"><?php echo rosangela_icon( 'clock' ); ?><div><b><?php esc_html_e( 'Garantia de fábrica', 'rosangela' ); ?></b><span><?php esc_html_e( 'Em todos os produtos', 'rosangela' ); ?></span></div></div>
		<div class="trust-item"><?php echo rosangela_icon( 'card' ); ?><div><b><?php echo $max > 1 ? esc_html( sprintf( __( 'Até %dx sem juros', 'rosangela' ), $max ) ) : esc_html__( 'Pagamento seguro', 'rosangela' ); ?></b><span><?php esc_html_e( 'Cartão, Pix ou boleto', 'rosangela' ); ?></span></div></div>
		<div class="trust-item"><?php echo rosangela_icon( 'store' ); ?><div><b><?php esc_html_e( 'Retire na loja', 'rosangela' ); ?></b><span><?php echo esc_html( rosangela_info( 'city' ) ); ?></span></div></div>
	</div>
</section>
