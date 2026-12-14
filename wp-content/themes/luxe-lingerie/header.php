<?php
defined( 'ABSPATH' ) || exit;

$brand = luxe_lingerie_brand();
$shop  = luxe_lingerie_shop_url();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body id="luxe-top" <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="luxe-skip-link" href="#main-content"><?php esc_html_e( 'Skip to content', 'luxe-lingerie' ); ?></a>
<?php if ( $brand['announcement'] ) : ?>
	<p class="luxe-announcement">
		<?php if ( $brand['announcement_url'] ) : ?>
			<a href="<?php echo esc_url( $brand['announcement_url'] ); ?>"><?php echo esc_html( $brand['announcement'] ); ?></a>
		<?php else : ?>
			<?php echo esc_html( $brand['announcement'] ); ?>
		<?php endif; ?>
	</p>
<?php endif; ?>
<header class="luxe-header">
	<div class="luxe-container luxe-header__row">
		<?php get_template_part( 'template-parts/brand', null, $brand ); ?>

		<nav class="luxe-header__desktop" aria-label="<?php esc_attr_e( 'Primary navigation', 'luxe-lingerie' ); ?>">
			<?php luxe_lingerie_navigation( 'primary', 'luxe-desktop-menu' ); ?>
			<?php if ( luxe_editorial_enabled() ) { get_template_part( 'template-parts/home/mega-menu' ); } ?>
		</nav>

		<div class="luxe-header__actions">
			<details data-luxe-header-disclosure>
				<summary class="luxe-icon-button">
					<?php get_template_part( 'template-parts/icon', null, array( 'name' => 'search' ) ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search', 'luxe-lingerie' ); ?></span>
				</summary>
				<div class="luxe-header__panel luxe-header__search"><?php get_search_form(); ?></div>
			</details>
			<?php if ( luxe_lingerie_woo_page_exists( 'myaccount' ) ) : ?>
				<a class="luxe-icon-button luxe-header__account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
					<?php get_template_part( 'template-parts/icon', null, array( 'name' => 'account' ) ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'My account', 'luxe-lingerie' ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( function_exists( 'WC' ) ) : ?>
				<button type="button" class="luxe-icon-button luxe-wishlist-button" hidden data-luxe-saved-open data-remove-label="<?php esc_attr_e( 'حذف از علاقه‌مندی‌ها', 'luxe-lingerie' ); ?>">
					<?php get_template_part( 'template-parts/icon', null, array( 'name' => 'heart' ) ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'علاقه‌مندی‌ها', 'luxe-lingerie' ); ?></span>
				</button>
			<?php endif; ?>
			<?php if ( luxe_lingerie_woo_page_exists( 'cart' ) ) : ?>
				<a class="luxe-icon-button" data-luxe-cart-open href="<?php echo esc_url( wc_get_cart_url() ); ?>">
					<?php get_template_part( 'template-parts/icon', null, array( 'name' => 'bag' ) ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Cart', 'luxe-lingerie' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
		<?php if ( $shop ) : ?>
			<a class="luxe-header__shop" href="<?php echo esc_url( $shop ); ?>">
				<?php esc_html_e( 'Explore the shop', 'luxe-lingerie' ); ?>
				<span><?php get_template_part( 'template-parts/icon', null, array( 'name' => 'arrow-up-left' ) ); ?></span>
			</a>
		<?php endif; ?>
		<details class="luxe-header__mobile" data-luxe-header-disclosure>
			<summary class="luxe-icon-button">
				<?php get_template_part( 'template-parts/icon', null, array( 'name' => 'menu' ) ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'luxe-lingerie' ); ?></span>
			</summary>
			<nav class="luxe-header__panel" aria-label="<?php esc_attr_e( 'Primary navigation', 'luxe-lingerie' ); ?>">
				<?php luxe_lingerie_navigation( 'primary', 'luxe-mobile-menu' ); ?>
				<?php if ( luxe_editorial_enabled() && luxe_editorial_categories() ) : ?>
					<ul class="luxe-nav-list luxe-mobile-collections">
						<?php foreach ( luxe_editorial_categories() as $category ) : ?>
							<li><a href="<?php echo esc_url( $category['url'] ); ?>"><?php echo esc_html( $category['name'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</nav>
		</details>
	</div>
</header>
