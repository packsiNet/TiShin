<?php
/**
 * Template Name: برگه اختصاصی قوانین مرجوعی رخسار
 * Template Post Type: page
 *
 * @package Dakhl
 */

get_header();

echo \Dakhl\Core\ReturnsPage::render_returns_page();
do_action('tishin_rokhsar_section', 'returns');

get_footer();
