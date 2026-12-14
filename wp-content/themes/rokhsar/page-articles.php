<?php
/**
 * Template Name: برگه اختصاصی آرشیو مقالات رخسار
 * Template Post Type: page
 *
 * @package Dakhl
 */

get_header();

echo \Dakhl\Core\ArticlesArchive::render_articles_archive();
do_action('tishin_rokhsar_section', 'blog');

get_footer();
