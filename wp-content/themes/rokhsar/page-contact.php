<?php
/**
 * Template Name: برگه اختصاصی تماس با ما رخسار
 * Template Post Type: page
 *
 * @package Dakhl
 */

get_header();

echo \Dakhl\Core\ContactPage::render_contact_page();
do_action('tishin_rokhsar_section', 'contact');

get_footer();
