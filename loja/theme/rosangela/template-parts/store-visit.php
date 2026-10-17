<?php defined( 'ABSPATH' ) || exit; ?>
<section class="section">
	<div class="wrap">
		<div class="store-grid">
			<div class="store-visual">
				<div>
					<img src="<?php echo esc_url( ROSANGELA_URI . '/assets/img/emblema-dourado.svg' ); ?>" alt="" width="246" height="246" loading="lazy">
					<h3><?php printf( esc_html__( 'Desde %s', 'rosangela' ), esc_html( rosangela_info( 'since' ) ) ); ?></h3>
					<p><?php echo esc_html( rosangela_info( 'city' ) ); ?></p>
				</div>
			</div>
			<div class="store-info">
				<span class="eyebrow"><?php esc_html_e( 'Nossa loja', 'rosangela' ); ?></span>
				<h2><?php esc_html_e( 'Venha nos visitar', 'rosangela' ); ?></h2>
				<p><?php esc_html_e( 'Mais de duas décadas cuidando de quem procura um presente especial, um relógio para a vida toda ou o óculos certo. Compre pelo site e retire na loja, ou fale com a gente pelo WhatsApp.', 'rosangela' ); ?></p>
				<dl>
					<dt><?php esc_html_e( 'Endereço', 'rosangela' ); ?></dt><dd><?php echo esc_html( rosangela_info( 'address' ) ); ?> · <?php echo esc_html( rosangela_info( 'city' ) ); ?></dd>
					<dt><?php esc_html_e( 'Horário', 'rosangela' ); ?></dt><dd><?php echo rosangela_hours_html(); ?></dd>
					<dt><?php esc_html_e( 'WhatsApp', 'rosangela' ); ?></dt><dd><?php echo esc_html( rosangela_info( 'whatsapp_display' ) ); ?></dd>
				</dl>
				<div class="btns">
					<a class="btn dark" href="<?php echo esc_url( rosangela_info( 'maps_url' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Como chegar', 'rosangela' ); ?></a>
					<a class="btn line" href="<?php echo esc_url( rosangela_whatsapp_url( __( 'Olá! Vim pelo site e gostaria de ajuda.', 'rosangela' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Falar no WhatsApp', 'rosangela' ); ?></a>
				</div>
			</div>
		</div>
	</div>
</section>
