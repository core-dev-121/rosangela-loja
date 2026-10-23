<?php
/**
 * Home page.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$watches   = get_term_by( 'slug', 'relogios', 'product_cat' );
$about     = get_page_by_path( 'a-loja' );
$auth_page = get_page_by_path( 'autenticidade' );
$top_cats  = get_terms( array(
	'taxonomy'   => 'product_cat',
	'parent'     => 0,
	'hide_empty' => false,
	'exclude'    => get_option( 'default_product_cat' ),
	'orderby'    => 'meta_value_num',
	'meta_key'   => 'order',
	'number'     => 4,
) );
$top_cats = is_wp_error( $top_cats ) ? array() : $top_cats;
?>

<section class="hero">
	<div class="wrap hero-grid">
		<div>
			<span class="eyebrow"><?php esc_html_e( 'Relojoaria · Óptica · Joias', 'rosangela' ); ?></span>
			<h1><?php printf( wp_kses( __( 'Desde %s,<br><em>eternizando</em> momentos.', 'rosangela' ), array( 'br' => array(), 'em' => array() ) ), esc_html( rosangela_info( 'since' ) ) ); ?></h1>
			<p><?php esc_html_e( 'Relógios de grife, óculos solares, joias e semijoias selecionados pela Rosangela, com a mesma confiança da nossa loja em Primavera do Leste, entregues na sua casa.', 'rosangela' ); ?></p>
			<div class="btns">
				<a class="btn" href="<?php echo esc_url( $watches ? get_term_link( $watches ) : $shop_url ); ?>"><?php esc_html_e( 'Ver relógios', 'rosangela' ); ?></a>
				<?php if ( $about ) : ?>
					<a class="btn ghost" href="<?php echo esc_url( get_permalink( $about ) ); ?>"><?php esc_html_e( 'Conheça a loja', 'rosangela' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<div class="hero-art"><picture>
			<source type="image/webp" srcset="<?php echo esc_url( ROSANGELA_URI . '/assets/img/hero-relogio-520.webp' ); ?> 520w, <?php echo esc_url( ROSANGELA_URI . '/assets/img/hero-relogio-1000.webp' ); ?> 1000w" sizes="(max-width: 980px) 340px, 470px">
			<img src="<?php echo esc_url( ROSANGELA_URI . '/assets/img/hero-relogio.png' ); ?>" alt="" width="1000" height="1000" fetchpriority="high" decoding="async">
		</picture></div>
	</div>
</section>

<?php get_template_part( 'template-parts/trust-strip' ); ?>

<?php if ( $top_cats ) : ?>
<section class="section">
	<div class="wrap">
		<div class="section-head">
			<div><span class="eyebrow"><?php esc_html_e( 'Coleções', 'rosangela' ); ?></span><h2><?php esc_html_e( 'Compre por categoria', 'rosangela' ); ?></h2></div>
			<a class="link" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Ver tudo', 'rosangela' ); ?></a>
		</div>
		<div class="cats">
			<?php foreach ( $top_cats as $cat ) :
				$thumb = get_term_meta( $cat->term_id, 'thumbnail_id', true ); ?>
				<a class="cat" href="<?php echo esc_url( get_term_link( $cat ) ); ?>">
					<?php echo $thumb ? wp_get_attachment_image( $thumb, 'woocommerce_thumbnail', false, array( 'alt' => '' ) ) : ''; ?>
					<div><h3><?php echo esc_html( $cat->name ); ?></h3><small><?php esc_html_e( 'Ver todos', 'rosangela' ); ?></small></div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
$featured = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'status' => 'publish', 'featured' => true, 'limit' => 8, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) : array();
if ( ! $featured && function_exists( 'wc_get_products' ) ) {
	$featured = wc_get_products( array( 'status' => 'publish', 'limit' => 8 ) );
}
if ( $featured ) :
	?>
<section class="section section-tight">
	<div class="wrap">
		<div class="section-head">
			<div><span class="eyebrow"><?php esc_html_e( 'Selecionados para você', 'rosangela' ); ?></span><h2><?php esc_html_e( 'Destaques da loja', 'rosangela' ); ?></h2></div>
			<div class="tabs" role="group" aria-label="<?php esc_attr_e( 'Filtrar destaques por categoria', 'rosangela' ); ?>" data-filter-target="#destaques">
				<button type="button" class="on" aria-pressed="true" data-filter="*"><?php esc_html_e( 'Todos', 'rosangela' ); ?></button>
				<?php foreach ( $top_cats as $cat ) : ?>
					<button type="button" aria-pressed="false" data-filter="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<ul class="products grid" id="destaques">
			<?php
			foreach ( $featured as $featured_product ) {
				$GLOBALS['product'] = $featured_product;
				$GLOBALS['post']    = get_post( $featured_product->get_id() );
				setup_postdata( $GLOBALS['post'] );
				wc_get_template_part( 'content', 'product' );
			}
			wp_reset_postdata();
			?>
		</ul>
	</div>
</section>
<?php endif; ?>

<section class="auth">
	<div class="wrap auth-grid">
		<div>
			<span class="eyebrow"><?php esc_html_e( 'Compra segura', 'rosangela' ); ?></span>
			<h2><?php echo wp_kses( __( 'Cada relógio com <em>certificado de autenticidade</em> e número de série.', 'rosangela' ), array( 'em' => array() ) ); ?></h2>
			<p><?php esc_html_e( 'Comprar online com a mesma segurança de comprar no balcão. Tudo o que você recebe é original, registrado e com garantia de fábrica.', 'rosangela' ); ?></p>
			<ul class="checks">
				<li><?php echo rosangela_icon( 'check' ); ?><?php esc_html_e( 'Certificado de autenticidade em cada relógio', 'rosangela' ); ?></li>
				<li><?php echo rosangela_icon( 'check' ); ?><?php esc_html_e( 'Número de série informado na nota fiscal', 'rosangela' ); ?></li>
				<li><?php echo rosangela_icon( 'check' ); ?><?php esc_html_e( 'Garantia de fábrica em todos os produtos', 'rosangela' ); ?></li>
				<li><?php echo rosangela_icon( 'check' ); ?><?php esc_html_e( 'Embalagem de presente inclusa', 'rosangela' ); ?></li>
			</ul>
			<?php if ( $auth_page ) : ?>
				<a class="btn ghost" href="<?php echo esc_url( get_permalink( $auth_page ) ); ?>"><?php esc_html_e( 'Como garantimos a autenticidade', 'rosangela' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="auth-art">
			<img class="a1" src="<?php echo esc_url( ROSANGELA_URI . '/assets/img/certificado.png' ); ?>" alt="" width="1000" height="1000" loading="lazy">
			<img class="a2" src="<?php echo esc_url( ROSANGELA_URI . '/assets/img/embalagem.png' ); ?>" alt="" width="1000" height="1000" loading="lazy">
		</div>
	</div>
</section>

<?php get_template_part( 'template-parts/store-visit' ); ?>

<?php
get_footer();
