<?php
/**
 * Single product short description
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Dakhl\Templates
 * @version 3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $post, $product;

$short_description = apply_filters( 'woocommerce_short_description', $post->post_excerpt );

if ( ! $short_description || ! trim(strip_tags($short_description)) ) {
	return;
}

$read_more_text = class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::get_option('product_short_desc_more_text', 'مشاهده بیشتر') : 'مشاهده بیشتر';
?>
<div class="woocommerce-product-details__short-description dakhl-short-desc-card">
    <div class="dakhl-short-desc-body">
        <div class="dakhl-short-desc-content">
            <?php echo $short_description; // WPCS: XSS ok. ?>
        </div>
        <div class="dakhl-short-desc-gradient" style="display: none;" title="<?php echo esc_attr($read_more_text); ?>"></div>
    </div>
    <div class="dakhl-short-desc-footer" style="display: none;">
        <button type="button" class="dakhl-short-desc-modal-btn dakhl-open-unified-modal" data-tab="intro" title="<?php echo esc_attr($read_more_text); ?>">
            <span><?php echo esc_html($read_more_text); ?></span>
            <svg viewBox="0 0 24 24" width="13" height="13" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
        </button>
    </div>
</div>

<script>
(function() {
    function initDakhlShortDescCard() {
        var cards = document.querySelectorAll('.dakhl-short-desc-card');
        cards.forEach(function(card) {
            if (card.dataset.descInit) return;
            card.dataset.descInit = 'true';

            var body = card.querySelector('.dakhl-short-desc-body');
            var content = card.querySelector('.dakhl-short-desc-content');
            var gradient = card.querySelector('.dakhl-short-desc-gradient');
            var footer = card.querySelector('.dakhl-short-desc-footer');
            var modalBtn = card.querySelector('.dakhl-short-desc-modal-btn');

            if (!body || !content) return;

            // Height threshold to show comfortable preview (heading + ~2-3 lines of text)
            var clampHeight = 115;

            function checkHeight() {
                if (content.scrollHeight > clampHeight + 15) {
                    body.style.maxHeight = clampHeight + 'px';
                    body.style.overflow = 'hidden';
                    if (gradient) gradient.style.display = 'block';
                    if (footer) footer.style.display = 'flex';
                    card.classList.add('is-clamped');
                } else {
                    body.style.maxHeight = 'none';
                    body.style.overflow = 'visible';
                    if (gradient) gradient.style.display = 'none';
                    if (footer) footer.style.display = 'none';
                    card.classList.remove('is-clamped');
                }
            }

            checkHeight();
            setTimeout(checkHeight, 150);
            setTimeout(checkHeight, 400);

            if (gradient && modalBtn) {
                gradient.addEventListener('click', function(e) {
                    e.preventDefault();
                    modalBtn.click();
                });
            }

            window.addEventListener('resize', checkHeight, { passive: true });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDakhlShortDescCard);
    } else {
        initDakhlShortDescCard();
    }
    setTimeout(initDakhlShortDescCard, 200);
})();
</script>
