<?php
/**
 * Cookie consent (LGPD): essential cookies always; measurement scripts
 * (Google Analytics 4, Meta Pixel) load only after the visitor accepts.
 *
 * The choice is stored in the `rosangela_consent` cookie: "all" or "essential".
 */

defined( 'ABSPATH' ) || exit;

function rosangela_consent() {
	$value = isset( $_COOKIE['rosangela_consent'] ) ? sanitize_key( wp_unslash( $_COOKIE['rosangela_consent'] ) ) : '';
	return in_array( $value, array( 'all', 'essential' ), true ) ? $value : '';
}

/* Analytics IDs for the front-end loader (scripts are injected by theme.js after consent). */
add_action( 'wp_head', function () {
	$config = array_filter( array(
		'ga4'   => preg_replace( '/[^A-Z0-9-]/', '', strtoupper( (string) rosangela_info( 'ga4_id' ) ) ),
		'pixel' => preg_replace( '/\D/', '', (string) rosangela_info( 'meta_pixel_id' ) ),
	) );
	if ( $config ) {
		printf( "<script>window.rosangelaAnalytics=%s;</script>\n", wp_json_encode( $config ) );
	}
}, 2 );

add_action( 'wp_footer', function () {
	$privacy = get_privacy_policy_url();
	?>
	<div class="consent" id="consent" role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'Aviso de cookies', 'rosangela' ); ?>" <?php echo rosangela_consent() ? 'hidden' : ''; ?>>
		<p>
			<?php esc_html_e( 'Usamos cookies essenciais para o carrinho e o login funcionarem. Com a sua autorização, também usamos cookies de medição para entender como o site é usado e melhorar a sua experiência.', 'rosangela' ); ?>
			<?php if ( $privacy ) : ?>
				<a href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Política de Privacidade', 'rosangela' ); ?></a>
			<?php endif; ?>
		</p>
		<div class="consent-actions">
			<button type="button" class="btn line" data-consent="essential"><?php esc_html_e( 'Só essenciais', 'rosangela' ); ?></button>
			<button type="button" class="btn dark" data-consent="all"><?php esc_html_e( 'Aceitar', 'rosangela' ); ?></button>
		</div>
	</div>
	<?php
}, 5 );
