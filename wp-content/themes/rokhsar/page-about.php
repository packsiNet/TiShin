<?php
/**
 * Template Name: برگه اختصاصی درباره ما رخسار
 * Template Post Type: page
 *
 * @package Dakhl
 */

get_header();

echo \Dakhl\Core\AboutPage::render_about_page();
do_action('tishin_rokhsar_section', 'about');

get_footer();
