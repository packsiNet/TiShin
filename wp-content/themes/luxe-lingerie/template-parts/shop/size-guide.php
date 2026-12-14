<?php
defined( 'ABSPATH' ) || exit;
?>
<details class="luxe-size-guide" data-luxe-size>
	<summary><?php esc_html_e( 'راهنمای اندازه', 'luxe-lingerie' ); ?></summary>
	<table><thead><tr><th scope="col"><?php esc_html_e( 'اندازه', 'luxe-lingerie' ); ?></th><th scope="col"><?php esc_html_e( 'دور سینه (سانتی‌متر)', 'luxe-lingerie' ); ?></th></tr></thead><tbody>
	<?php foreach ( $args['chart'] as $row ) : ?>
		<tr data-from="<?php echo esc_attr( (string) $row['min'] ); ?>" data-to="<?php echo esc_attr( (string) $row['max'] ); ?>">
			<th scope="row" data-size><?php echo esc_html( $row['size'] ); ?></th>
			<td><bdi><?php echo esc_html( $row['min'] . '–' . $row['max'] ); ?></bdi></td>
		</tr>
	<?php endforeach; ?>
	</tbody></table>
	<div hidden data-size-control>
		<label><?php esc_html_e( 'دور سینه شما (سانتی‌متر)', 'luxe-lingerie' ); ?> <input type="text" inputmode="decimal" data-size-input></label>
		<button type="button" class="luxe-button luxe-button--outline" data-size-submit><?php esc_html_e( 'پیشنهاد اندازه', 'luxe-lingerie' ); ?></button>
		<p aria-live="polite" data-size-result data-none="<?php esc_attr_e( 'اندازه‌ای در این جدول پیدا نشد.', 'luxe-lingerie' ); ?>" data-invalid="<?php esc_attr_e( 'اندازه دور سینه را به سانتی‌متر وارد کنید.', 'luxe-lingerie' ); ?>"></p>
	</div>
	<p><?php esc_html_e( 'پیشنهاد اندازه بر اساس این جدول تقریبی است.', 'luxe-lingerie' ); ?></p>
</details>
