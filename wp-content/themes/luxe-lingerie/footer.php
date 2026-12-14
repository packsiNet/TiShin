<?php
defined( 'ABSPATH' ) || exit;

$brand = luxe_lingerie_brand();
$phone = str_replace(
	array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
	str_split( '01234567890123456789' ),
	$brand['support_phone']
);
$phone = preg_replace( '/[^0-9+]/', '', $phone );
$tel   = preg_match( '/^\+?[0-9]+$/D', $phone ) ? 'tel:' . $phone : '';
?>
<footer class="luxe-footer">
	<div class="luxe-container luxe-footer__inner">
		<span class="luxe-footer__watermark" aria-hidden="true"><?php echo esc_html( $brand['name'] ); ?></span>
		<div class="luxe-footer__row">
			<div>
				<?php get_template_part( 'template-parts/brand', null, $brand ); ?>
				<?php if ( $brand['footer_note'] ) : ?>
					<p class="luxe-footer__note"><?php echo esc_html( $brand['footer_note'] ); ?></p>
				<?php endif; ?>
			</div>
			<nav class="luxe-footer__nav" aria-label="<?php esc_attr_e( 'Footer navigation', 'luxe-lingerie' ); ?>">
				<?php luxe_lingerie_navigation( 'footer', 'luxe-footer-menu' ); ?>
			</nav>
			<?php if ( $brand['support_phone'] || $brand['support_address'] ) : ?>
				<div class="luxe-footer__contact">
					<?php if ( $brand['support_phone'] ) : ?>
						<p class="luxe-footer__phone">
							<span><?php esc_html_e( 'تلفن پشتیبانی', 'luxe-lingerie' ); ?></span>
							<?php if ( $tel ) : ?>
								<a href="<?php echo esc_url( $tel ); ?>">
									<bdi dir="ltr"><?php echo esc_html( $brand['support_phone'] ); ?></bdi>
									<?php get_template_part( 'template-parts/icon', null, array( 'name' => 'arrow-up-left' ) ); ?>
								</a>
							<?php else : ?>
								<bdi dir="ltr"><?php echo esc_html( $brand['support_phone'] ); ?></bdi>
							<?php endif; ?>
						</p>
					<?php endif; ?>
					<?php if ( $brand['support_address'] ) : ?>
						<address class="luxe-footer__note"><?php echo esc_html( $brand['support_address'] ); ?></address>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="luxe-footer__bar">
			<small><?php
				/* translators: %s: Store name. */
				echo esc_html( sprintf( __( 'تمام حقوق این وب‌سایت متعلق به %s است.', 'luxe-lingerie' ), $brand['name'] ) );
			?></small>
			<a class="luxe-footer__top" href="#luxe-top"><?php esc_html_e( 'بازگشت به بالا', 'luxe-lingerie' ); ?> <span aria-hidden="true">↑</span></a>
			<?php if ( get_privacy_policy_url() ) : ?>
				<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Privacy policy', 'luxe-lingerie' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
