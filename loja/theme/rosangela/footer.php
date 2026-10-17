<?php defined( 'ABSPATH' ) || exit; ?>
</main>

<footer class="footer">
	<div class="wrap">
		<div class="footer-grid">
			<div>
				<a class="footer-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php rosangela_logo(); ?></a>
				<p><?php esc_html_e( 'Relógios de grife, óculos solares, joias e semijoias.', 'rosangela' ); ?><br>
				<?php printf( esc_html__( 'Desde %s, eternizando momentos.', 'rosangela' ), esc_html( rosangela_info( 'since' ) ) ); ?></p>
			</div>
			<div>
				<h2 class="footer-title"><?php esc_html_e( 'Loja', 'rosangela' ); ?></h2>
				<?php wp_nav_menu( array( 'theme_location' => 'footer-shop', 'container' => false, 'depth' => 1, 'fallback_cb' => 'rosangela_menu_fallback' ) ); ?>
			</div>
			<div>
				<h2 class="footer-title"><?php esc_html_e( 'Atendimento', 'rosangela' ); ?></h2>
				<?php wp_nav_menu( array( 'theme_location' => 'footer-service', 'container' => false, 'depth' => 1, 'fallback_cb' => '__return_empty_string' ) ); ?>
			</div>
			<div>
				<h2 class="footer-title"><?php esc_html_e( 'Contato', 'rosangela' ); ?></h2>
				<ul class="contact-list">
					<li><a href="<?php echo esc_url( rosangela_whatsapp_url() ); ?>" target="_blank" rel="noopener"><?php echo rosangela_icon( 'whatsapp' ); ?><?php echo esc_html( rosangela_info( 'whatsapp_display' ) ); ?></a></li>
					<?php if ( rosangela_info( 'email' ) ) : ?>
						<li><a href="mailto:<?php echo esc_attr( rosangela_info( 'email' ) ); ?>"><?php echo esc_html( rosangela_info( 'email' ) ); ?></a></li>
					<?php endif; ?>
					<?php if ( rosangela_info( 'instagram' ) ) : ?>
						<li><a href="<?php echo esc_url( 'https://www.instagram.com/' . rosangela_info( 'instagram' ) . '/' ); ?>" target="_blank" rel="noopener"><?php echo rosangela_icon( 'instagram' ); ?>@<?php echo esc_html( rosangela_info( 'instagram' ) ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( rosangela_info( 'maps_url' ) ); ?>" target="_blank" rel="noopener"><?php echo rosangela_icon( 'store' ); ?><span><?php echo esc_html( rosangela_info( 'address' ) ); ?><br><?php echo esc_html( rosangela_info( 'city' ) ); ?></span></a></li>
					<li class="hours"><?php echo rosangela_icon( 'clock' ); ?><span><?php echo rosangela_hours_html(); ?></span></li>
				</ul>
			</div>
		</div>
		<div class="footer-bottom">
			<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> · <?php echo esc_html( rosangela_info( 'legal_name' ) ); ?> · CNPJ <?php echo esc_html( rosangela_info( 'cnpj' ) ); ?> · <button type="button" class="consent-open"><?php esc_html_e( 'Preferências de cookies', 'rosangela' ); ?></button></span>
			<div class="pay" aria-label="<?php esc_attr_e( 'Formas de pagamento', 'rosangela' ); ?>">
				<span>Pix</span><span>Visa</span><span>Mastercard</span><span>Elo</span><span>Débito</span><span>Boleto</span><span><?php esc_html_e( 'Site seguro', 'rosangela' ); ?></span>
			</div>
		</div>
	</div>
</footer>

<a class="wa" href="<?php echo esc_url( rosangela_whatsapp_url( __( 'Olá! Vim pelo site e gostaria de ajuda.', 'rosangela' ) ) ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Falar no WhatsApp', 'rosangela' ); ?>"><?php echo rosangela_icon( 'whatsapp' ); ?></a>

<?php wp_footer(); ?>
</body>
</html>
