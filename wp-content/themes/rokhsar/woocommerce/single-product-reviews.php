<?php
/**
 * Custom template for displaying single product reviews
 */
defined('ABSPATH') || exit;

global $product;

if (!comments_open()) {
    return;
}
?>

<div id="reviews" class="dakhl-custom-reviews">
    <div id="comments">
        
        <div class="dakhl-reviews-header">
            <div class="dakhl-reviews-title-area">
                <h2 class="woocommerce-Reviews-title">دیدگاه کاربرها</h2>
                <div class="dakhl-reviews-stats dakhl-desktop-only">
                    <?php 
                    $rating_count = $product->get_rating_count();
                    $review_count = $product->get_review_count();
                    $average = $product->get_average_rating();
                    
                    $persian_digits = array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹');
                    $english_digits = range(0, 9);
                    
                    $fa_average = str_replace($english_digits, $persian_digits, number_format($average, 1));
                    $fa_review_count = str_replace($english_digits, $persian_digits, $review_count);
                    
                    
                    if ($rating_count > 0) {
                        echo '<div class="dakhl-average-rating">';
                        echo '<svg class="dakhl-star-icon" viewBox="0 0 24 24" width="16" height="16" fill="#f59e0b"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
                        echo '<span>' . esc_html($fa_average) . ' امتیاز</span>';
                        echo '</div>';
                    }
                    
                    if ($rating_count > 0 && $review_count > 0) {
                        echo '<span class="dakhl-stat-separator"></span>';
                    }

                    if ($review_count > 0) {
                        echo '<div class="dakhl-review-count">';
                        echo '<svg class="dakhl-comment-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>';
                        echo '<span>' . esc_html($fa_review_count) . ' دیدگاه</span>';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
            
            <div class="dakhl-add-review-btn-area dakhl-desktop-only">
                <?php $btn_add_review = \Dakhl\Core\Helper::get_option('product_btn_add_review_text', 'افزودن دیدگاه'); ?>
                <a href="#review_form_wrapper" class="dakhl-add-review-btn dakhl-open-write-review-modal">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span><?php echo esc_html($btn_add_review); ?></span>
                </a>
            </div>
            <div class="dakhl-view-all-reviews-mobile dakhl-mobile-only">
                <?php if ($review_count > 0) : ?>
                    <button type="button" id="dakhlOpenMobileReviewsBtn" class="dakhl-open-mobile-reviews">
                        مشاهده <?php echo esc_html($fa_review_count); ?> دیدگاه 
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    </button>
                <?php else : ?>
                    <button type="button" class="dakhl-empty-pill-write-btn dakhl-open-write-review-modal">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        ثبت دیدگاه
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php 
        // Gather images from all comments
        $comments = get_comments(array(
            'post_id' => $product->get_id(),
            'status' => 'approve'
        ));
        $all_images = [];
        foreach ($comments as $comment) {
            $images = get_comment_meta($comment->comment_ID, '_review_images', true);
            if (is_array($images)) {
                foreach ($images as $img_id) {
                    $all_images[] = [
                        'img_id' => $img_id,
                        'comment' => $comment
                    ];
                }
            }
        }
        
        if (!empty($all_images)) : 
            $count = count($all_images);
            $persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            $fa_count = str_replace(range(0, 9), $persianDigits, $count);
        ?>
            <div class="dakhl-buyer-images dakhl-buyer-images-showcase">
                <div class="dakhl-buyer-images-header">
                    <div class="dakhl-buyer-images-title-wrap">
                        <span class="dakhl-buyer-images-icon">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="4" ry="4"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                        </span>
                        <h4 class="dakhl-buyer-images-heading">تصاویر ارسالی خریداران</h4>
                        <span class="dakhl-buyer-images-count"><?php echo $fa_count; ?> تصویر</span>
                    </div>
                    <?php if ($count > 3) : ?>
                    <div class="dakhl-buyer-images-nav dakhl-desktop-only">
                        <button type="button" class="dakhl-buyer-images-nav-btn dakhl-buyer-images-nav-prev" aria-label="تصاویر قبلی" title="قبلی">
                            <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                        <button type="button" class="dakhl-buyer-images-nav-btn dakhl-buyer-images-nav-next" aria-label="تصاویر بعدی" title="بعدی">
                            <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="dakhl-buyer-images-list" data-product-id="<?php echo esc_attr($product->get_id()); ?>">
                    <?php 
                    foreach ($all_images as $item) {
                        $img_id = $item['img_id'];
                        $c = $item['comment'];
                        $img_src = wp_get_attachment_image_src($img_id, 'thumbnail');
                        $full_src = wp_get_attachment_image_src($img_id, 'full');
                        if ($img_src) {
                            $author = esc_attr($c->comment_author);
                            $fa_date = \Dakhl\Core\ReviewCustomizations::get_formatted_comment_date($c);
                            
                            $is_buyer = wc_customer_bought_product($c->comment_author_email, $c->user_id, $c->comment_post_ID);
                            $badge = $is_buyer ? 'خریدار' : 'مهمان';
                            $content = esc_attr($c->comment_content);
                            $upvotes = (int) get_comment_meta($c->comment_ID, '_helpful_upvotes', true);
                            
                            echo '<a href="javascript:void(0);" role="button" class="dakhl-buyer-img-trigger" ';
                            echo 'data-full-img="'.esc_url($full_src[0]).'" ';
                            echo 'data-author="'.$author.'" ';
                            echo 'data-date="'.$fa_date.'" ';
                            echo 'data-badge="'.$badge.'" ';
                            echo 'data-content="'.$content.'" ';
                            echo 'data-upvotes="'.$upvotes.'" ';
                            echo 'data-comment-id="'.$c->comment_ID.'">';
                            echo '<div class="dakhl-buyer-img-thumb-frame">';
                            echo '<img src="' . esc_url($img_src[0]) . '" alt="تصویر خریدار">';
                            echo '<span class="dakhl-buyer-img-hover-badge"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg></span>';
                            echo '</div>';
                            echo '</a>';
                        }
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (have_comments()) : ?>
            <?php
            $current_page = isset($_GET['review_page']) ? intval($_GET['review_page']) : 1;
            if ($current_page < 1) $current_page = 1;
            $per_page = 4;

            // Calculate total pages for top-level comments
            $top_level_comments = 0;
            foreach ($comments as $cmt) {
                if ($cmt->comment_parent == 0) {
                    $top_level_comments++;
                }
            }
            $pages = ceil($top_level_comments / $per_page);
            ?>
            <div id="dakhl-comments-wrapper">
                <ol class="dakhl-commentlist">
                    <?php 
                    $enable_summary = get_post_meta($product->get_id(), '_dakhl_enable_review_summary', true);
                    $summary_text   = get_post_meta($product->get_id(), '_dakhl_review_summary_text', true);
                    $summary_title  = 'خلاصه دیدگاه‌های خریداران';
                    if ($enable_summary !== 'no' && !empty($summary_text)) :
                    ?>
                    <li class="dakhl-comment dakhl-ai-summary-card dakhl-mobile-only" id="dakhlAiSummaryCardBtn">
                        <div class="dakhl-ai-card-header">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="#a855f7" stroke="#a855f7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"></path></svg>
                            <span class="dakhl-ai-card-title"><?php echo esc_html($summary_title); ?></span>
                        </div>
                        <div class="dakhl-ai-card-content">
                            <?php echo esc_html(wp_trim_words($summary_text, 18, '...')); ?>
                        </div>
                        <div class="dakhl-ai-card-more">مشاهده بیشتر</div>
                    </li>
                    <?php endif; ?>
                    <?php 
                    wp_list_comments(apply_filters('woocommerce_product_review_list_args', array(
                        'callback' => array('\Dakhl\Core\ReviewCustomizations', 'custom_review_callback'),
                        'per_page' => 5, // We set this to 5 for the mobile scroll
                        'page'     => $current_page,
                        'reverse_top_level' => false
                    )), $comments); 
                    ?>
                    <li class="dakhl-view-all-card dakhl-mobile-only dakhl-open-mobile-reviews">
                        <div class="dakhl-view-all-circle">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        </div>
                        <span class="dakhl-view-all-text">مشاهده همه</span>
                    </li>
                </ol>
                <?php if ($pages > 1) :
                    echo '<nav class="woocommerce-pagination">';
                    echo paginate_links(array(
                        'base'      => add_query_arg('review_page', '%#%'),
                        'format'    => '',
                        'total'     => $pages,
                        'current'   => $current_page,
                        'prev_text' => '&rarr;',
                        'next_text' => '&larr;',
                        'type'      => 'list',
                    ));
                    echo '</nav>';
                endif; ?>
            </div>
        <?php else : ?>
            <div class="dakhl-reviews-empty-state-card">
                <div class="dakhl-empty-icon-circle">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path><path d="M12 7v4"></path><path d="M12 15h.01"></path></svg>
                </div>
                <h4 class="dakhl-empty-title">هنوز دیدگاهی برای این محصول ثبت نشده است</h4>
                <p class="dakhl-empty-subtitle">تجربه شما می‌تواند به انتخاب بهتر دیگر خریداران کمک کند.</p>
            </div>
        <?php endif; ?>

        <!-- Mobile Fixed Write Review Bar (Show when reviews exist) -->
        <?php if (have_comments()) : ?>
        <div class="dakhl-mobile-write-review-bar dakhl-mobile-only">
            <button class="dakhl-mobile-write-btn dakhl-open-write-review-modal" id="dakhlMobileWriteReviewBtn" type="button">
                <span class="icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg></span>
                <span class="text">دیدگاه خود را درباره این کالا بنویسید</span>
                <span class="chevron"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Full Mobile Reviews Modal -->
        <div class="dakhl-unified-modal-overlay" id="dakhlFullReviewsModal">
            <div class="dakhl-unified-modal-content">
                <div class="dakhl-unified-modal-handle-bar">
                    <div class="dakhl-unified-modal-handle"></div>
                </div>
                <div class="dakhl-unified-modal-header" style="justify-content:center; position:relative; padding-bottom:15px; border-bottom:1px solid #e2e8f0;">
                    <div class="dakhl-unified-modal-title" style="margin:0; font-size:16px;">دیدگاه کاربرها</div>
                    <button class="dakhl-unified-modal-close" id="dakhlCloseFullReviewsBtn" style="position:absolute; right:20px; background:none; border:none; padding:0; cursor:pointer;">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>
                <div class="dakhl-unified-modal-body" style="padding:0;">
                    <div id="dakhlModalReviewsContainer">
                        <!-- Cloned reviews will be appended here via JS -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Single Mobile Review Modal -->
        <div class="dakhl-unified-modal-overlay" id="dakhlSingleReviewModal">
            <div class="dakhl-unified-modal-content">
                <div class="dakhl-unified-modal-handle-bar">
                    <div class="dakhl-unified-modal-handle"></div>
                </div>
                <div class="dakhl-unified-modal-header" style="justify-content:center; position:relative; padding-bottom:15px; border-bottom:1px solid #e2e8f0;">
                    <div class="dakhl-unified-modal-title" style="margin:0; font-size:16px;">دیدگاه کاربر</div>
                    <button class="dakhl-unified-modal-close" id="dakhlCloseSingleReviewBtn" style="position:absolute; right:20px; background:none; border:none; padding:0; cursor:pointer;">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>
                <div class="dakhl-unified-modal-body" style="padding:20px;">
                    <div id="dakhlSingleReviewContainer">
                        <!-- Cloned single review will be appended here via JS -->
                    </div>
                </div>
            </div>
        </div>

    <!-- Buyer Image Modal -->
    <div id="dakhl-buyer-image-modal" class="dakhl-modal dakhl-buyer-modal" role="dialog" aria-modal="true" aria-labelledby="dakhl-buyer-modal-title">
        <div class="dakhl-modal-overlay"></div>
        <div class="dakhl-modal-content dakhl-buyer-modal-content">
            <!-- Mobile Drag Handle -->
            <div class="dakhl-unified-modal-handle-bar dakhl-mobile-only" style="display:flex !important; justify-content:center !important; align-items:center !important; text-align:center !important; width:100% !important; margin:0 auto !important;">
                <div class="dakhl-unified-modal-handle" style="margin:0 auto !important; display:block !important;"></div>
            </div>

            <!-- Header -->
            <div class="dakhl-buyer-modal-header">
                <div class="dakhl-buyer-modal-title" id="dakhl-buyer-modal-title">
                    <span class="dakhl-buyer-modal-title-icon">
                        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </span>
                    <span>دیدگاه کاربر</span>
                </div>
                <button class="dakhl-buyer-modal-close-btn dakhl-modal-close" type="button" aria-label="بستن">
                    <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <div class="dakhl-buyer-modal-body">
                <!-- Image Container with floating arrows and counter -->
                <div class="dakhl-buyer-modal-image-wrap">
                    <div class="dakhl-buyer-modal-counter" id="dakhl-buyer-modal-counter">۱ از ۱</div>
                    <img id="dakhl-modal-main-img" src="" alt="تصویر کاربر" draggable="false">

                    <!-- Floating Image Navigation (Desktop + Mobile) -->
                    <button id="dakhl-buyer-image-next" class="dakhl-buyer-image-nav-btn dakhl-buyer-image-nav-next" type="button" aria-label="دیدگاه بعدی" title="بعدی">
                        <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                    </button>
                    <button id="dakhl-buyer-image-prev" class="dakhl-buyer-image-nav-btn dakhl-buyer-image-nav-prev" type="button" aria-label="دیدگاه قبلی" title="قبلی">
                        <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </button>
                </div>

                <!-- Review Details -->
                <div class="dakhl-buyer-modal-details">
                    <div class="dakhl-buyer-modal-user-row">
                        <div class="dakhl-buyer-modal-avatar" id="dakhl-modal-avatar">ک</div>
                        <div class="dakhl-buyer-modal-user-info">
                            <div class="dakhl-buyer-modal-user-meta-top">
                                <span class="dakhl-author-name" id="dakhl-modal-author"></span>
                                <span class="dakhl-buyer-badge" id="dakhl-modal-badge"></span>
                            </div>
                            <div class="dakhl-buyer-modal-date-wrap">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                                <time class="dakhl-review-date" id="dakhl-modal-date"></time>
                            </div>
                        </div>
                    </div>

                    <!-- Review Text -->
                    <div class="dakhl-buyer-modal-content-box">
                        <div class="dakhl-review-content" id="dakhl-modal-content"></div>
                    </div>

                    <!-- Footer -->
                    <div class="dakhl-buyer-modal-footer">
                        <div class="dakhl-modal-likes">
                            <span class="dakhl-helpful-vote" id="dakhl-modal-helpful-vote-container" data-comment-id="">
                                <span class="dakhl-helpful-text">این دیدگاه مفید بود؟</span>
                                <button class="dakhl-vote-btn dakhl-buyer-modal-vote-btn" data-type="up" type="button" aria-label="مفید بود">
                                    <strong id="dakhl-modal-upvotes" class="dakhl-vote-count">۰</strong> 
                                    <svg viewBox="0 0 24 24" width="17" height="17" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path>
                                    </svg>
                                </button>
                            </span>
                        </div>
                        <div class="dakhl-buyer-footer-nav">
                            <button id="dakhl-modal-prev" class="dakhl-buyer-footer-btn dakhl-buyer-footer-prev" type="button" aria-label="دیدگاه قبلی">
                                <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                                <span>قبلی</span>
                            </button>
                            <button id="dakhl-modal-next" class="dakhl-buyer-footer-btn dakhl-buyer-footer-next" type="button" aria-label="دیدگاه بعدی">
                                <span>بعدی</span>
                                <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Add Review Modal -->
    <div id="dakhl-review-form-modal" class="dakhl-unified-modal-overlay">
        <div class="dakhl-unified-modal-content dakhl-review-form-content">
            <div class="dakhl-unified-modal-handle-bar">
                <div class="dakhl-unified-modal-handle"></div>
            </div>
            <div class="dakhl-unified-modal-header">
                <div class="dakhl-unified-modal-title">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    <span>ثبت دیدگاه جدید</span>
                </div>
                <button class="dakhl-unified-modal-close dakhl-review-form-close" type="button" aria-label="بستن">
                    <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="dakhl-unified-modal-body dakhl-review-form-body">
                <?php if (get_option('woocommerce_review_rating_verification_required') === 'no' || wc_customer_bought_product('', get_current_user_id(), $product->get_id())) : ?>
                    <div id="review_form_wrapper">
                        <div id="review_form">
                            <?php
                            $commenter    = wp_get_current_commenter();
                            $btn_submit_review = \Dakhl\Core\Helper::get_option('product_btn_submit_review_text', 'ثبت دیدگاه');
                            $comment_form = array(
                                'title_reply'         => '',
                                'title_reply_to'      => 'پاسخ به %s',
                                'title_reply_before'  => '<span id="reply-title" class="comment-reply-title" style="display:none;">',
                                'title_reply_after'   => '</span>',
                                'comment_notes_after' => '',
                                'label_submit'        => $btn_submit_review,
                                'logged_in_as'        => '',
                                'comment_field'       => '',
                            );

                            $name_email_required = (bool) get_option('require_name_email', 1);
                            $fields              = array(
                                'author' => array(
                                    'label'        => 'نام شما',
                                    'type'         => 'text',
                                    'value'        => $commenter['comment_author'],
                                    'required'     => $name_email_required,
                                    'autocomplete' => 'name',
                                ),
                                'email'  => array(
                                    'label'        => 'ایمیل شما',
                                    'type'         => 'email',
                                    'value'        => $commenter['comment_author_email'],
                                    'required'     => $name_email_required,
                                    'autocomplete' => 'email',
                                ),
                            );

                            $comment_form['fields'] = array();

                            foreach ($fields as $key => $field) {
                                $field_html  = '<p class="comment-form-' . esc_attr($key) . ' dakhl-form-row">';
                                $field_html .= '<input id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" type="' . esc_attr($field['type']) . '" autocomplete="' . esc_attr($field['autocomplete']) . '" value="' . esc_attr($field['value']) . '" size="30" ' . ($field['required'] ? 'required' : '') . ' placeholder="' . esc_attr($field['label']) . ($field['required'] ? ' *' : '') . '" /></p>';
                                $comment_form['fields'][$key] = $field_html;
                            }

                            if (wc_review_ratings_enabled()) {
                                $comment_form['comment_field'] = '<div class="comment-form-rating dakhl-form-row dakhl-rating-card dakhl-rating-row">
                                    <div class="dakhl-rating-card-header">
                                        <div class="dakhl-rating-card-title">
                                            <svg viewBox="0 0 24 24" width="17" height="17" fill="#f59e0b" stroke="#f59e0b" stroke-width="1.5">
                                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                            </svg>
                                            <span>امتیاز شما به این محصول' . (wc_review_ratings_required() ? ' <span class="required">*</span>' : '') . '</span>
                                        </div>
                                        <span class="dakhl-rating-badge" id="dakhl-rating-status">انتخاب کنید</span>
                                    </div>
                                    <select name="rating" id="rating" required style="display:none;">
                                        <option value="">' . 'امتیاز دهید&hellip;' . '</option>
                                        <option value="5">' . 'عالی' . '</option>
                                        <option value="4">' . 'خوب' . '</option>
                                        <option value="3">' . 'معمولی' . '</option>
                                        <option value="2">' . 'ضعیف' . '</option>
                                        <option value="1">' . 'خیلی بد' . '</option>
                                    </select>
                                    <div class="dakhl-interactive-stars-wrap">
                                        <div class="dakhl-interactive-stars">';
                                for ($i=1; $i<=5; $i++) {
                                    $comment_form['comment_field'] .= '<span class="dakhl-star-select" data-val="'.$i.'" role="button" aria-label="'.$i.' ستاره">
                                        <svg viewBox="0 0 24 24" width="32" height="32" stroke="#cbd5e1" stroke-width="1.8" fill="none">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                        </svg>
                                    </span>';
                                }
                                $comment_form['comment_field'] .= '</div></div></div>';
                            }

                            $comment_form['comment_field'] .= '<div class="comment-form-comment dakhl-form-row dakhl-textarea-row">
                                <textarea id="comment" name="comment" cols="45" rows="4" required placeholder="نظرتان را درباره این محصول بنویسید... (کیفیت، نقاط قوت یا ویژگی‌ها)"></textarea>
                                <div class="dakhl-textarea-footer">
                                    <span class="dakhl-textarea-tip">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        دیدگاه شما پس از بررسی منتشر خواهد شد
                                    </span>
                                </div>
                            </div>';
                            
                            // Add styled Image Upload Field
                            $comment_form['comment_field'] .= '<div class="comment-form-images dakhl-form-row dakhl-file-upload-row">
                                <label for="review_images" class="dakhl-file-upload-label">
                                    <div class="dakhl-upload-icon-circle">
                                        <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="17 8 12 3 7 8"></polyline>
                                            <line x1="12" y1="3" x2="12" y2="15"></line>
                                        </svg>
                                    </div>
                                    <div class="dakhl-upload-text-group">
                                        <strong class="dakhl-upload-title">افزودن تصویر محصول</strong>
                                        <span class="dakhl-upload-hint">اختیاری - حداکثر ۵ تصویر (JPG یا PNG)</span>
                                    </div>
                                </label>
                                <input type="file" id="review_images" name="review_images[]" multiple accept="image/jpeg,image/png,image/webp" style="display:none;">
                                <div id="dakhl-file-upload-preview" class="dakhl-file-upload-preview"></div>
                            </div>';

                            comment_form(apply_filters('woocommerce_product_review_comment_form_args', $comment_form));
                            ?>
                            <script>
                                var cf = document.getElementById("commentform");
                                if(cf) cf.enctype = "multipart/form-data";
                            </script>
                        </div>
                    </div>
                <?php else : ?>
                    <p class="woocommerce-verification-required">فقط خریداران این محصول می‌توانند دیدگاه ثبت کنند.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="clear"></div>
</div>

<!-- TikTok Style Video Review Modal -->
<div id="dakhl-video-review-modal" class="dakhl-modal dakhl-vr-modal-wrapper" role="dialog" aria-modal="true" aria-label="ویدیوی بررسی محصول">
    <div class="dakhl-modal-overlay"></div>
    <div class="dakhl-modal-content dakhl-vr-modal-content">
        <div class="dakhl-vr-header">
            <div class="dakhl-vr-header-info">
                <div class="dakhl-vr-badge">
                    <span class="dakhl-vr-badge-dot"></span>
                    <span>بررسی ویدئویی</span>
                </div>
                <h3 class="dakhl-vr-modal-title"></h3>
            </div>
            <div class="dakhl-vr-header-actions">
                <button type="button" class="dakhl-vr-btn-action dakhl-vr-mute-toggle" aria-label="قطع و وصل صدا" title="صدا">
                    <svg class="dakhl-vr-icon-unmuted" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                        <path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path>
                    </svg>
                    <svg class="dakhl-vr-icon-muted" style="display:none;" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                        <line x1="23" y1="9" x2="17" y2="15"></line>
                        <line x1="17" y1="9" x2="23" y2="15"></line>
                    </svg>
                </button>
                <button type="button" class="dakhl-vr-btn-action dakhl-vr-close" aria-label="بستن">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>
        
        <div class="dakhl-vr-video-container">
            <video id="dakhl-vr-player" playsinline preload="auto"></video>
            <div class="dakhl-vr-play-pause-btn">
                <svg class="dakhl-vr-play-icon" viewBox="0 0 24 24" width="34" height="34" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
            </div>
            
            <div class="dakhl-vr-bottom-area">
                <div class="dakhl-vr-description">
                    <p class="dakhl-vr-desc-text"></p>
                    <button type="button" class="dakhl-vr-read-more">مشاهده بیشتر</button>
                </div>
                
                <div class="dakhl-vr-progress-wrapper">
                    <div class="dakhl-vr-progress-bar">
                        <div class="dakhl-vr-progress-filled">
                            <span class="dakhl-vr-progress-thumb"></span>
                        </div>
                    </div>
                    <div class="dakhl-vr-time-display">
                        <span class="dakhl-vr-time-current">۰۰:۰۰</span> / <span class="dakhl-vr-time-total">۰۰:۰۰</span>
                    </div>
                </div>

                <a href="<?php echo esc_url($product->get_permalink()); ?>" class="dakhl-vr-product-card" id="dakhl-vr-product-link">
                    <div class="dakhl-vr-product-img-wrap">
                        <img id="dakhl-vr-product-img" src="<?php echo esc_url(get_the_post_thumbnail_url($product->get_id(), 'thumbnail')); ?>" alt="<?php echo esc_attr($product->get_name()); ?>">
                    </div>
                    <div class="dakhl-vr-product-info">
                        <h4 class="dakhl-vr-product-title" id="dakhl-vr-product-title"><?php echo esc_html($product->get_name()); ?></h4>
                        <div class="dakhl-vr-product-price" id="dakhl-vr-product-price">
                            <?php 
                            if ($product->is_type('variable')) {
                                $min_price = $product->get_variation_price('min', true);
                                echo wc_price($min_price);
                            } else {
                                echo $product->get_price_html();
                            }
                            ?>
                        </div>
                    </div>
                    <div class="dakhl-vr-product-cta">
                        <span>خرید</span>
                        <svg class="dakhl-vr-product-arrow" viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
