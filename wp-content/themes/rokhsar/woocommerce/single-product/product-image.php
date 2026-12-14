<?php
/**
 * Single Product Image (Custom Swiper Override)
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_gallery_image_html' ) ) {
	return;
}

global $product;

$parent_thumbnail_id = (int) get_post_thumbnail_id( $product->get_id() );
$has_parent_featured_image = ( $parent_thumbnail_id > 0 );

$post_thumbnail_id = $parent_thumbnail_id;
$attachment_ids    = array();

// If variable product, populate variation images if featured image or gallery is missing
if ( $product && $product->is_type( 'variable' ) ) {
    $variation_image_ids = class_exists( '\Dakhl\Core\WooCommerceCustomizations' ) ? \Dakhl\Core\WooCommerceCustomizations::get_variation_image_ids( $product ) : array();

    if ( $has_parent_featured_image ) {
        // Parent HAS featured image:
        // Main image is the parent thumbnail
        $post_thumbnail_id = $parent_thumbnail_id;

        // Gallery attachments: start with product gallery if exists, then append unique variation images
        $raw_gallery = $product->get_gallery_image_ids();
        $attachment_ids = ! empty( $raw_gallery ) && is_array( $raw_gallery ) ? array_map( 'intval', $raw_gallery ) : array();

        foreach ( $variation_image_ids as $v_img_id ) {
            $v_img_id = (int) $v_img_id;
            if ( $v_img_id > 0 && $v_img_id !== (int) $post_thumbnail_id && ! in_array( $v_img_id, $attachment_ids, true ) ) {
                $attachment_ids[] = $v_img_id;
            }
        }
        $attachment_ids = array_values( array_unique( array_filter( $attachment_ids ) ) );
    } else {
        // Parent has NO featured image:
        // First variation image becomes main image, remaining variation images become gallery slides
        // This preserves the exact natural order of variations (Variation 1, Variation 2, Variation 3, ...)
        if ( ! empty( $variation_image_ids ) ) {
            $post_thumbnail_id = (int) $variation_image_ids[0];
            $attachment_ids    = array_slice( $variation_image_ids, 1 );
        } else {
            $post_thumbnail_id = 0;
            $attachment_ids    = array();
        }
    }
} else {
    $raw_gallery = $product ? $product->get_gallery_image_ids() : array();
    $attachment_ids = ! empty( $raw_gallery ) && is_array( $raw_gallery ) ? $raw_gallery : array();
}

$columns           = apply_filters( 'woocommerce_product_thumbnails_columns', 4 );
$wrapper_classes   = apply_filters(
	'woocommerce_single_product_image_gallery_classes',
	array(
		'dakhl-product-gallery',
		'woocommerce-product-gallery',
		'woocommerce-product-gallery--' . ( $post_thumbnail_id ? 'with-images' : 'without-images' ),
		'woocommerce-product-gallery--columns-' . absint( $columns ),
		'images',
	)
);
?>
<div class="dakhl-right-col-wrapper">
<div class="dakhl-product-gallery-container">
    <!-- Breadcrumb (Top Row inside Gallery Card) -->
    <div class="dakhl-top-row-item dakhl-breadcrumb-item">
        <?php
        $separator_icon = '<span class="dakhl-cat-sep">' . file_get_contents( get_template_directory() . '/assets/icons/arrow-left-2.svg' ) . '</span>';
        $categories_html = wc_get_product_category_list( $product->get_id(), $separator_icon );
        if ( $categories_html ) {
            $cat_icon_path = get_template_directory() . '/assets/icons/category.svg';
            $cat_icon = file_exists($cat_icon_path) ? file_get_contents($cat_icon_path) : '';
            echo '<div class="dakhl-product-categories-breadcrumb">';
            echo '<span class="dakhl-cat-badge-label">';
            if ( $cat_icon ) {
                echo '<span class="dakhl-cat-badge-icon">' . $cat_icon . '</span>';
            }
            echo '<span class="dakhl-cat-badge-text">دسته‌بندی</span>';
            echo '</span>';
            echo '<div class="dakhl-cat-links-wrap">' . $categories_html . '</div>';
            echo '</div>';
            ?>
            <script>
            (function() {
                function setupCatScroll() {
                    var wraps = document.querySelectorAll('.dakhl-cat-links-wrap');
                    if (!wraps.length) return;
                    wraps.forEach(function(wrap) {
                        if (wrap.dataset.catScrollInit) return;
                        wrap.dataset.catScrollInit = '1';

                        // Prevent native image/link drag so mouse drag scroll works 100% reliably
                        wrap.addEventListener('dragstart', function(e) {
                            e.preventDefault();
                            return false;
                        });

                        // Horizontal wheel scroll (Down/Left scrolls into content)
                        wrap.addEventListener('wheel', function(e) {
                            var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : -e.deltaY;
                            if (delta !== 0) {
                                e.preventDefault();
                                wrap.scrollBy({ left: delta, behavior: 'auto' });
                            }
                        }, { passive: false });

                        // Natural 1:1 Drag-to-scroll
                        var isDown = false, startX = 0, lastX = 0, hasMoved = false;

                        wrap.addEventListener('mousedown', function(e) {
                            if (e.button !== 0) return;
                            isDown = true;
                            hasMoved = false;
                            startX = e.clientX;
                            lastX = e.clientX;
                            wrap.style.cursor = 'grabbing';
                        });

                        window.addEventListener('mouseup', function() {
                            if (isDown) {
                                isDown = false;
                                if (wrap) wrap.style.cursor = 'grab';
                            }
                        });

                        window.addEventListener('mousemove', function(e) {
                            if (!isDown) return;
                            var delta = e.clientX - lastX;
                            lastX = e.clientX;
                            if (Math.abs(e.clientX - startX) > 4) {
                                hasMoved = true;
                            }
                            wrap.scrollBy({ left: -delta, behavior: 'instant' });
                        });

                        wrap.addEventListener('click', function(e) {
                            if (hasMoved) {
                                e.preventDefault();
                                e.stopPropagation();
                                hasMoved = false;
                            }
                        }, true);
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', setupCatScroll);
                } else {
                    setupCatScroll();
                }
            })();
            </script>
            <?php
        }
        ?>
    </div>
    <div class="<?php echo esc_attr( implode( ' ', array_map( 'sanitize_html_class', $wrapper_classes ) ) ); ?>">
        
        <!-- Zoom Pane for Drift -->
        <div class="dakhl-zoom-pane"></div>
        
        <!-- Mobile Gallery Grid -->
        <div class="dakhl-mobile-gallery-grid" id="openMobileGalleryModal" data-has-featured-image="<?php echo $has_parent_featured_image ? '1' : '0'; ?>">
            <div class="mobile-main-img" data-attachment-id="<?php echo esc_attr( $post_thumbnail_id ); ?>" data-slide-index="0">
                <?php
                if ( $post_thumbnail_id ) {
                    $main_full = wp_get_attachment_image_url( $post_thumbnail_id, 'woocommerce_single' ) ?: wp_get_attachment_image_url( $post_thumbnail_id, 'full' );
                    $main_alt  = get_post_meta( $post_thumbnail_id, '_wp_attachment_image_alt', true );
                    echo '<img src="' . esc_url( $main_full ) . '" alt="' . esc_attr( $main_alt ) . '" class="wp-post-image" />';
                } else {
                    echo sprintf( '<img src="%s" alt="%s" class="wp-post-image" />', esc_url( wc_placeholder_img_src( 'woocommerce_single' ) ), esc_html__( 'Awaiting product image', 'woocommerce' ) );
                }
                ?>
            </div>
            
            <?php 
            $count = is_array($attachment_ids) ? count($attachment_ids) : 0;
            if ($count > 0): ?>
            <div class="mobile-side-imgs">
                <div class="mobile-side-img-wrapper" data-attachment-id="<?php echo esc_attr( $attachment_ids[0] ); ?>" data-slide-index="1">
                    <?php 
                    $side1_src = wp_get_attachment_image_url( $attachment_ids[0], 'woocommerce_single' ) ?: wp_get_attachment_image_url( $attachment_ids[0], 'full' );
                    $side1_alt = get_post_meta( $attachment_ids[0], '_wp_attachment_image_alt', true );
                    echo '<img src="' . esc_url( $side1_src ) . '" alt="' . esc_attr( $side1_alt ) . '" />';
                    ?>
                </div>
                <?php if ($count > 1): ?>
                <div class="mobile-side-img-wrapper" data-attachment-id="<?php echo esc_attr( $attachment_ids[1] ); ?>" data-slide-index="2">
                    <?php 
                    $side2_src = wp_get_attachment_image_url( $attachment_ids[1], 'woocommerce_single' ) ?: wp_get_attachment_image_url( $attachment_ids[1], 'full' );
                    $side2_alt = get_post_meta( $attachment_ids[1], '_wp_attachment_image_alt', true );
                    echo '<img src="' . esc_url( $side2_src ) . '" alt="' . esc_attr( $side2_alt ) . '" />';
                    ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php
            // Output remaining images as normal size
            if ($count > 2) {
                for ($i = 2; $i < $count; $i++) {
                    $rem_src = wp_get_attachment_image_url( $attachment_ids[$i], 'woocommerce_single' ) ?: wp_get_attachment_image_url( $attachment_ids[$i], 'full' );
                    $rem_alt = get_post_meta( $attachment_ids[$i], '_wp_attachment_image_alt', true );
                    echo '<div class="mobile-main-img" data-attachment-id="' . esc_attr( $attachment_ids[$i] ) . '" data-slide-index="' . ($i + 1) . '">';
                    echo '<img src="' . esc_url( $rem_src ) . '" alt="' . esc_attr( $rem_alt ) . '" />';
                    echo '</div>';
                }
            }
            ?>
        </div>
        
        <!-- Floating Mobile Gallery Overlay -->
        <?php if ($count > 0): ?>
        <div class="dakhl-gallery-mobile-overlay">
            <div class="dakhl-gallery-count">
                <?php echo file_get_contents( get_template_directory() . '/assets/icons/image.svg' ); ?>
                <span class="count-number">
                    <?php 
                        $total_images = $count + ($post_thumbnail_id ? 1 : 0);
                        $persian_digits = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
                        $english_digits = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
                        echo str_replace($english_digits, $persian_digits, $total_images);
                    ?>
                </span>
            </div>
            <div class="dakhl-gallery-progress-bar"><div class="swiper-pagination-progressbar-fill" style="transform: scaleX(0); transform-origin: right center; transition: transform 0.1s;"></div></div>
        </div>
        <?php endif; ?>

    <!-- Main Slider -->
    <div class="dakhl-product-main swiper" dir="rtl" data-has-featured-image="<?php echo $has_parent_featured_image ? '1' : '0'; ?>">
        <div class="swiper-wrapper">
            <?php
            if ( $post_thumbnail_id ) {
                $html = wc_get_gallery_image_html( $post_thumbnail_id, true );
                echo '<div class="swiper-slide" data-attachment-id="' . esc_attr( $post_thumbnail_id ) . '" data-is-featured="1">' . apply_filters( 'woocommerce_single_product_image_thumbnail_html', $html, $post_thumbnail_id ) . '</div>';

                if ( $attachment_ids ) {
                    foreach ( $attachment_ids as $attachment_id ) {
                        // For main slider, we need full size images usually, but wc_get_gallery_image_html does that when second param is true
                        $html = wc_get_gallery_image_html( $attachment_id, true );
                        echo '<div class="swiper-slide" data-attachment-id="' . esc_attr( $attachment_id ) . '">' . apply_filters( 'woocommerce_single_product_image_thumbnail_html', $html, $attachment_id ) . '</div>';
                    }
                }
            } else {
                echo '<div class="swiper-slide woocommerce-product-gallery__image--placeholder">';
                echo sprintf( '<img src="%s" alt="%s" class="wp-post-image" />', esc_url( wc_placeholder_img_src( 'woocommerce_single' ) ), esc_html__( 'Awaiting product image', 'woocommerce' ) );
                echo '</div>';
            }
            ?>
        </div>
        
        <!-- Mobile Gallery Overlay (Bottom Sheet Sync) -->
        <div class="dakhl-gallery-mobile-overlay">
            <div class="dakhl-gallery-count">
                <?php echo file_get_contents( get_template_directory() . '/assets/icons/image.svg' ); ?>
                <span class="count-number">
                    <?php 
                        $total_images = count( $attachment_ids ) + 1;
                        $persian_digits = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
                        $english_digits = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
                        echo str_replace($english_digits, $persian_digits, $total_images);
                    ?>
                </span>
            </div>
            <div class="dakhl-gallery-progress-bar">
                <div class="swiper-pagination"></div>
            </div>
        </div>
        
        <!-- Main Slider Navigation Arrows -->
        <div class="dakhl-main-prev">
            <?php echo file_get_contents( get_template_directory() . '/assets/icons/arrow-left-2.svg' ); ?>
        </div>
        <div class="dakhl-main-next">
            <?php echo file_get_contents( get_template_directory() . '/assets/icons/arrow-right-2.svg' ); ?>
        </div>

        <!-- Desktop Floating Glassmorphic Video Reel Badge -->
        <?php
        $dakhl_video_url = get_post_meta( $product->get_id(), '_dakhl_video_url', true );
        if ( ! empty( $dakhl_video_url ) ) :
            $dakhl_video_title  = get_post_meta( $product->get_id(), '_dakhl_video_title', true );
            $dakhl_video_desc   = get_post_meta( $product->get_id(), '_dakhl_video_desc', true );
            $dakhl_banner_title = \Dakhl\Core\Helper::get_option('product_video_banner_title', 'مشاهده ویدیوی بررسی در پا');
        ?>
        <div class="dakhl-gallery-video-badge dakhl-desktop-only dakhl-vr-thumbnail" data-video-url="<?php echo esc_url($dakhl_video_url); ?>" data-video-title="<?php echo esc_attr($dakhl_video_title); ?>" data-video-desc="<?php echo esc_attr($dakhl_video_desc); ?>" title="<?php echo esc_attr($dakhl_banner_title); ?>">
            <span class="dakhl-gvb-pulse"></span>
            <span class="dakhl-gvb-icon">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
            </span>
            <span class="dakhl-gvb-text"><?php echo esc_html($dakhl_banner_title); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <!-- Thumbnails Slider -->
    <?php if ( $post_thumbnail_id && $attachment_ids ) : ?>
        <div class="dakhl-product-thumbs-wrapper">
            <div class="dakhl-product-thumbs swiper" dir="rtl">
                <div class="swiper-wrapper">
                    <?php
                    // First thumbnail (main image)
                    $html = wc_get_gallery_image_html( $post_thumbnail_id, false );
                    echo '<div class="swiper-slide swiper-slide-thumb-active is-active" data-attachment-id="' . esc_attr( $post_thumbnail_id ) . '" data-is-featured="1">' . apply_filters( 'woocommerce_single_product_image_thumbnail_html', $html, $post_thumbnail_id ) . '</div>';

                    // Rest of thumbnails
                    foreach ( $attachment_ids as $attachment_id ) {
                        $html = wc_get_gallery_image_html( $attachment_id, false );
                        echo '<div class="swiper-slide" data-attachment-id="' . esc_attr( $attachment_id ) . '">' . apply_filters( 'woocommerce_single_product_image_thumbnail_html', $html, $attachment_id ) . '</div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Fullscreen Product Gallery Modal -->
    <div class="dakhl-gallery-modal" id="dakhlGalleryModal">
        <div class="dakhl-gallery-modal-header">
            <span class="dakhl-modal-title">تصاویر محصول</span>
            <button id="closeGalleryModal" class="dakhl-close-modal-btn" aria-label="بستن">
                <?php echo file_get_contents( get_template_directory() . '/assets/icons/fi-sr-cross.svg' ); ?>
            </button>
        </div>
        <div class="swiper dakhl-modal-swiper" dir="rtl">
            <div class="swiper-wrapper">
                <?php
                if ( $post_thumbnail_id ) {
                    $main_full_src = wp_get_attachment_image_url( $post_thumbnail_id, 'full' );
                    $main_alt = get_post_meta( $post_thumbnail_id, '_wp_attachment_image_alt', true );
                    echo '<div class="swiper-slide" data-attachment-id="' . esc_attr( $post_thumbnail_id ) . '"><div class="swiper-zoom-container"><img src="' . esc_url( $main_full_src ) . '" alt="' . esc_attr( $main_alt ) . '" class="dakhl-modal-img" /></div></div>';
                    if ( $attachment_ids ) {
                        foreach ( $attachment_ids as $attachment_id ) {
                            $full_src = wp_get_attachment_image_url( $attachment_id, 'full' );
                            $alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
                            echo '<div class="swiper-slide" data-attachment-id="' . esc_attr( $attachment_id ) . '"><div class="swiper-zoom-container"><img src="' . esc_url( $full_src ) . '" alt="' . esc_attr( $alt ) . '" class="dakhl-modal-img" /></div></div>';
                        }
                    }
                } else {
                    echo '<div class="swiper-slide"><div class="swiper-zoom-container"><img src="' . esc_url( wc_placeholder_img_src( 'woocommerce_single' ) ) . '" alt="' . esc_html__( 'Awaiting product image', 'woocommerce' ) . '" class="dakhl-modal-img" /></div></div>';
                }
                ?>
            </div>
            <div class="swiper-pagination dakhl-modal-pagination"></div>
            <!-- Modal Navigation Arrows -->
            <div class="dakhl-modal-nav dakhl-modal-prev" aria-label="تصویر قبلی">
                <?php echo file_get_contents( get_template_directory() . '/assets/icons/arrow-left-2.svg' ); ?>
            </div>
            <div class="dakhl-modal-nav dakhl-modal-next" aria-label="تصویر بعدی">
                <?php echo file_get_contents( get_template_directory() . '/assets/icons/arrow-right-2.svg' ); ?>
            </div>
        </div>
    </div>

    </div> <!-- closes woocommerce-product-gallery -->

    <!-- Product Dynamic Stats (Inside Gallery Card) -->
    <div class="dakhl-product-stats-container">
        <?php
        $rating_count = $product->get_rating_count();
        $average      = $product->get_average_rating();
        $review_count = $product->get_review_count();
        
        // Custom Product Like System
        $product_id = $product->get_id();
        $likes_count = (int) get_post_meta($product_id, '_dakhl_product_likes', true);
        
        // Check if current user has liked
        $user_id = get_current_user_id();
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $identifier = $user_id ? 'user_' . $user_id : 'ip_' . $user_ip;
        
        $liked_users = get_post_meta($product_id, '_dakhl_product_liked_users', true);
        if (!is_array($liked_users)) {
            $liked_users = [];
        }
        $has_liked = in_array($identifier, $liked_users);
        $liked_class = $has_liked ? ' liked' : '';
        
        $persian_digits = array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹');
        $english_digits = range(0, 9);
        $likes_count_fa = str_replace($english_digits, $persian_digits, $likes_count);
        ?>
        <div class="dakhl-stat-item dakhl-stat-favorites dakhl-product-like-btn dakhl-product-like-display<?php echo $liked_class; ?>" data-product-id="<?php echo $product_id; ?>" title="افزودن به علاقه‌مندی‌ها">
            <span class="stat-icon heart-icon">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
            </span>
            <span class="stat-text dakhl-like-count-text"><span class="dakhl-like-count"><?php echo $likes_count_fa; ?></span> علاقه‌مندی</span>
        </div>
        <div class="dakhl-stat-divider"></div>
        <a href="#reviews" class="dakhl-stat-item dakhl-stat-comments dakhl-stats-scroll-reviews" title="مشاهده دیدگاه‌ها">
            <span class="stat-icon comment-icon">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
            </span>
            <span class="stat-text dakhl-number-convert"><?php echo $review_count; ?> دیدگاه</span>
        </a>
        <div class="dakhl-stat-divider"></div>
        <div class="dakhl-stat-item dakhl-stat-rating" title="امتیاز محصول">
            <span class="stat-icon star-icon">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
            </span>
            <span class="stat-text dakhl-number-convert"><?php echo number_format($average, 1); ?> امتیاز</span>
        </div>
    </div> <!-- closes dakhl-product-stats-container -->

</div> <!-- closes dakhl-product-gallery-container -->

<?php do_action('dakhl_after_product_gallery'); ?>

</div> <!-- closes dakhl-right-col-wrapper -->
