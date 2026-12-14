<?php
defined( 'ABSPATH' ) || exit;
$categories = luxe_editorial_categories();
if ( ! $categories ) {
	return;
}
?>
<details class="luxe-mega" data-luxe-header-disclosure>
	<summary><?php esc_html_e( 'Collections', 'luxe-lingerie' ); ?><?php get_template_part( 'template-parts/icon', null, array( 'name' => 'down' ) ); ?></summary>
	<div class="luxe-header__panel luxe-mega__panel">
		<div class="luxe-container luxe-mega__grid">
			<ul class="luxe-nav-list">
				<?php foreach ( $categories as $category ) : ?>
					<li><a href="<?php echo esc_url( $category['url'] ); ?>"><?php echo esc_html( $category['name'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<?php foreach ( array_slice( $categories, 0, 2 ) as $category ) : ?>
				<a class="luxe-mega__feature" href="<?php echo esc_url( $category['url'] ); ?>">
					<?php get_template_part( 'template-parts/home/picture', null, $category + array( 'size' => 'medium', 'sizes' => '20vw', 'decorative' => true ) ); ?>
					<span><?php echo esc_html( $category['name'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</details>
