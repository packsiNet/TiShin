<?php
/**
 * Template for displaying individual Dakhl Templates (Elementor Editor Preview)
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
    <style>
        /* Reset margins for header/footer templates in preview */
        body { margin: 0; padding: 0; background: #f8fafc; }
    </style>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div class="dakhl-template-canvas">
    <?php
    if (have_posts()) :
        while (have_posts()) :
            the_post();
            the_content();
        endwhile;
    endif;
    ?>
</div>

<?php wp_footer(); ?>
</body>
</html>
