<?php
/**
 * Template Name: برگه اختصاصی رهگیری مرسولات پستی
 * Template Post Type: page
 *
 * @package Dakhl
 */

get_header();

echo \Dakhl\Core\PostTracking::render_tracking_page();
do_action('tishin_rokhsar_section', 'tracking');

get_footer();
