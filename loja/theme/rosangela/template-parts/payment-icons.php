<?php
/**
 * Accepted payment methods as small card-shaped SVG badges (footer).
 */

defined( 'ABSPATH' ) || exit;

$rs_card = function ( $label, $inner, $bg = '#FFFFFF' ) {
	return '<li><svg class="pay-icon" viewBox="0 0 48 30" role="img" aria-label="' . esc_attr( $label ) . '"><title>' . esc_html( $label ) . '</title>'
		. '<rect x=".5" y=".5" width="47" height="29" rx="4" fill="' . $bg . '" stroke="#3A342C"/>' . $inner . '</svg></li>';
};
?>
<ul class="pay" aria-label="<?php esc_attr_e( 'Formas de pagamento', 'rosangela' ); ?>">
	<?php
	echo $rs_card( 'Pix', '<g transform="translate(7 8) scale(.58)" fill="#32BCAD"><path d="M18.6 17.8a3.2 3.2 0 0 1-2.3-.95l-3.3-3.3a.63.63 0 0 0-.87 0l-3.3 3.3a3.2 3.2 0 0 1-2.3.95h-.65l4.2 4.2a3.36 3.36 0 0 0 4.75 0l4.2-4.2zM6.5 6.2a3.2 3.2 0 0 1 2.3.95l3.3 3.3a.62.62 0 0 0 .87 0l3.3-3.3a3.2 3.2 0 0 1 2.3-.95h.4l-4.2-4.2a3.36 3.36 0 0 0-4.75 0L6.1 6.2z"/><path d="m22 9.6-2.5-2.5a.5.5 0 0 1-.18.04h-1.15a2.3 2.3 0 0 0-1.6.66l-3.3 3.3a1.58 1.58 0 0 1-2.24 0l-3.3-3.3a2.3 2.3 0 0 0-1.6-.66H4.7a.5.5 0 0 1-.17-.03L2 9.6a3.36 3.36 0 0 0 0 4.75l2.5 2.5a.5.5 0 0 1 .17-.03h1.4a2.3 2.3 0 0 0 1.6-.66l3.3-3.3a1.62 1.62 0 0 1 2.24 0l3.3 3.3a2.3 2.3 0 0 0 1.6.66h1.15a.5.5 0 0 1 .18.04L22 14.35a3.36 3.36 0 0 0 0-4.75"/></g><text x="31.5" y="19" font-family="Arial,Helvetica,sans-serif" font-size="9" font-weight="700" fill="#4D4D4D" text-anchor="middle">pix</text>' );
	echo $rs_card( 'Visa', '<text x="24" y="20" font-family="Arial,Helvetica,sans-serif" font-size="12.5" font-weight="900" font-style="italic" fill="#1A1F71" text-anchor="middle" letter-spacing=".3">VISA</text>' );
	echo $rs_card( 'Mastercard', '<circle cx="19.5" cy="15" r="8" fill="#EB001B"/><circle cx="28.5" cy="15" r="8" fill="#F79E1B"/><path d="M24 8.4a8 8 0 0 1 0 13.2 8 8 0 0 1 0-13.2" fill="#FF5F00"/>' );
	echo $rs_card( 'Elo', '<text x="25.5" y="20" font-family="Arial,Helvetica,sans-serif" font-size="13" font-weight="700" fill="#FFFFFF" text-anchor="middle">elo</text><circle cx="11" cy="10" r="2.1" fill="#FFCB05"/><circle cx="9.4" cy="15" r="2.1" fill="#00A4E0"/><circle cx="11" cy="20" r="2.1" fill="#EF4123"/>', '#000000' );
	echo $rs_card( __( 'Cartão de débito', 'rosangela' ), '<rect x="9" y="7" width="16" height="11" rx="1.6" fill="none" stroke="#1A1714" stroke-width="1.4"/><path d="M9 10.5h16" stroke="#1A1714" stroke-width="2"/><text x="24" y="25.5" font-family="Arial,Helvetica,sans-serif" font-size="6.2" font-weight="700" fill="#1A1714" text-anchor="middle" letter-spacing=".3">DÉBITO</text><circle cx="33" cy="12.5" r="4.4" fill="#E4A541"/><path d="m31.2 12.5 1.3 1.3 2.4-2.6" fill="none" stroke="#000" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>' );
	echo $rs_card( 'Boleto', '<g fill="#1A1714"><rect x="9" y="7" width="1.6" height="12"/><rect x="12" y="7" width=".8" height="12"/><rect x="14.2" y="7" width="2.2" height="12"/><rect x="17.6" y="7" width=".8" height="12"/><rect x="19.6" y="7" width="1.4" height="12"/><rect x="22.4" y="7" width="2.4" height="12"/><rect x="26" y="7" width=".8" height="12"/><rect x="28" y="7" width="1.6" height="12"/><rect x="30.8" y="7" width=".8" height="12"/><rect x="33" y="7" width="2.2" height="12"/><rect x="36.4" y="7" width="1.2" height="12"/></g><text x="24" y="25.5" font-family="Arial,Helvetica,sans-serif" font-size="6.2" font-weight="700" fill="#1A1714" text-anchor="middle" letter-spacing=".3">BOLETO</text>' );
	?>
	<li class="pay-secure"><?php echo rosangela_icon( 'shield' ); ?><span><?php esc_html_e( 'Site seguro', 'rosangela' ); ?></span></li>
</ul>
