<?php
/**
 * The template for displaying all pages
 *
 * @package Dakhl
 */

get_header();
?>

<main class="dakhl-main-content">
    <div class="dakhl-container">
        <?php
        while ( have_posts() ) :
            the_post();

            the_content();

        endwhile; // End of the loop.
        ?>
    </div>
</main>

<?php
get_footer();
