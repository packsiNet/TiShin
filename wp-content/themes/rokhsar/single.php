<?php
/**
 * Single Article / Post Template File
 * Complete Dynamic Theme Options & Post Meta Integration
 *
 * @package Dakhl
 */

get_header();

$elementor_single_post_id = \Dakhl\Core\Helper::get_option('elementor_single_post_id', '');

if (!empty($elementor_single_post_id) && class_exists('\Elementor\Plugin')) {
    echo '<div class="dakhl-elementor-single-wrapper">';
    echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($elementor_single_post_id, true);
    echo '</div>';
    get_footer();
    return;
}

while (have_posts()) :
    the_post();
    $post_id       = get_the_ID();
    $title         = get_the_title();
    $permalink     = get_permalink();
    $categories    = get_the_category();
    $primary_cat   = !empty($categories) ? $categories[0] : null;
    $date          = \Dakhl\Core\ArticlesArchive::get_persian_date($post_id);
    
    // Dynamic Post Meta
    $custom_time   = get_post_meta($post_id, '_dakhl_post_reading_time', true);
    $reading_time  = !empty($custom_time) ? $custom_time : \Dakhl\Core\ArticlesArchive::get_reading_time($post_id);
    $highlights    = get_post_meta($post_id, '_dakhl_post_highlights', true);
    if (empty($highlights) && has_excerpt($post_id)) {
        $highlights = get_the_excerpt($post_id);
    }
    $post_layout   = get_post_meta($post_id, '_dakhl_post_layout', true) ?: 'default';
    $hide_toc_meta = get_post_meta($post_id, '_dakhl_post_hide_toc', true);
    $video_url     = get_post_meta($post_id, '_dakhl_post_video_url', true);

    // Global Theme Options
    $theme_opts    = \Dakhl\Core\SingleArticle::get_single_settings();
    $show_sidebar  = ($post_layout !== 'fullwidth' && $theme_opts['enable_sidebar'] === '1');
    $show_toc      = ($theme_opts['enable_toc'] === '1' && $hide_toc_meta !== '1');

    $author_id     = get_the_author_meta('ID');
    $author_name   = get_the_author_meta('display_name');
    $author_desc   = get_the_author_meta('description');
    $author_avatar = get_avatar_url($author_id, ['size' => 96]);
    $comment_count = get_comments_number();
    $thumb_url     = get_the_post_thumbnail_url($post_id, 'full');
    $tags          = get_the_tags();

    // Previous & Next Posts
    $prev_post = get_previous_post();
    $next_post = get_next_post();

    // Related Posts in same category
    $related_args = [
        'post_type'      => 'post',
        'posts_per_page' => 3,
        'post__not_in'   => [$post_id],
        'orderby'        => 'rand',
    ];
    if ($primary_cat) {
        $related_args['cat'] = $primary_cat->term_id;
    }
    $related_query = new \WP_Query($related_args);
?>

<!-- 1. Reading Progress Bar -->
<?php if ($theme_opts['enable_reading_progress'] === '1') : ?>
    <div id="dakhl-reading-progress-bar" class="dakhl-reading-progress-bar"></div>
<?php endif; ?>

<main class="dakhl-single-article-page">
    <div class="dakhl-container">

        <!-- 2. BREADCRUMBS -->
        <nav class="dakhl-article-breadcrumbs" aria-label="مسیر راهنما">
            <a href="<?php echo esc_url(home_url('/')); ?>">خانه</a>
            <span class="dakhl-bc-sep">/</span>
            <a href="<?php echo esc_url(home_url('/مقالات/')); ?>">مجله و مقالات</a>
            <?php if ($primary_cat) : ?>
                <span class="dakhl-bc-sep">/</span>
                <a href="<?php echo esc_url(get_category_link($primary_cat->term_id)); ?>"><?php echo esc_html($primary_cat->name); ?></a>
            <?php endif; ?>
            <span class="dakhl-bc-sep">/</span>
            <span class="dakhl-bc-current"><?php echo esc_html(wp_trim_words($title, 6, '...')); ?></span>
        </nav>

        <!-- 3. ARTICLE HERO HEADER -->
        <header class="dakhl-single-header">
            
            <div class="dakhl-header-cat-row">
                <?php if (!empty($categories)) : ?>
                    <?php foreach ($categories as $cat) : ?>
                        <a href="<?php echo esc_url(get_category_link($cat->term_id)); ?>" class="dakhl-header-cat-badge">
                            <span><?php echo esc_html($cat->name); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <h1 class="dakhl-single-main-title"><?php echo esc_html($title); ?></h1>

            <div class="dakhl-single-meta-bar">
                <div class="dakhl-meta-author-wrap">
                    <img src="<?php echo esc_url($author_avatar); ?>" alt="<?php echo esc_attr($author_name); ?>" class="dakhl-meta-avatar" loading="lazy">
                    <div>
                        <strong class="dakhl-meta-author-name"><?php echo esc_html($author_name ?: 'تیم تحریریه رخسار'); ?></strong>
                        <span class="dakhl-meta-author-role">نویسنده و پژوهشگر</span>
                    </div>
                </div>

                <div class="dakhl-meta-specs-wrap">
                    <div class="dakhl-meta-spec-item" title="تاریخ انتشار">
                        <span class="dakhl-meta-icon">📅</span>
                        <span><?php echo esc_html($date); ?></span>
                    </div>

                    <div class="dakhl-meta-spec-item" title="زمان مطالعه">
                        <span class="dakhl-meta-icon">⏱</span>
                        <span><?php echo esc_html($reading_time); ?></span>
                    </div>

                    <div class="dakhl-meta-spec-item" title="دیدگاه‌های کاربران">
                        <span class="dakhl-meta-icon">💬</span>
                        <span><?php echo esc_html(\Dakhl\Core\Helper::to_persian_num($comment_count)); ?> دیدگاه</span>
                    </div>
                </div>

                <div class="dakhl-meta-actions">
                    <button type="button" class="dakhl-action-share-btn" data-share-url="<?php echo esc_url($permalink); ?>" data-share-title="<?php echo esc_attr($title); ?>" title="اشتراک‌گذاری مقاله">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                        <span>اشتراک</span>
                    </button>
                </div>
            </div>

            <!-- Optional Video Embed or Cover Image -->
            <?php if (!empty($video_url)) : ?>
                <div class="dakhl-single-featured-media dakhl-video-wrap" style="aspect-ratio: 16/9; margin-top: 24px;">
                    <?php if (strpos($video_url, 'aparat.com') !== false) : 
                        $aparat_id = basename(parse_url($video_url, PHP_URL_PATH));
                    ?>
                        <iframe src="https://www.aparat.com/video/video/embed/videohash/<?php echo esc_attr($aparat_id); ?>/vt/frame" allowFullScreen="true" webkitallowfullscreen="true" mozallowfullscreen="true" style="width: 100%; height: 100%; border: none; border-radius: 20px;"></iframe>
                    <?php elseif (strpos($video_url, '.mp4') !== false) : ?>
                        <video controls style="width: 100%; height: 100%; border-radius: 20px; object-fit: cover;">
                            <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                        </video>
                    <?php else : ?>
                        <iframe src="<?php echo esc_url($video_url); ?>" allowfullscreen style="width: 100%; height: 100%; border: none; border-radius: 20px;"></iframe>
                    <?php endif; ?>
                </div>
            <?php elseif (!empty($thumb_url)) : ?>
                <div class="dakhl-single-featured-media">
                    <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($title); ?>" class="dakhl-featured-cover-img" loading="eager">
                </div>
            <?php endif; ?>

        </header>

        <!-- 4. ARTICLE BODY & SIDEBAR LAYOUT -->
        <div class="dakhl-single-body-layout <?php echo !$show_sidebar ? 'has-no-sidebar' : ''; ?>">
            
            <!-- MAIN CONTENT COLUMN -->
            <article id="post-<?php the_ID(); ?>" <?php post_class('dakhl-single-content-wrap'); ?>>
                
                <!-- Highlights / Key Takeaways Box -->
                <?php if (!empty($highlights)) : ?>
                    <div class="dakhl-article-highlights-box">
                        <div class="dakhl-highlights-header">
                            <span class="dakhl-highlights-icon">✨</span>
                            <strong>چکیده و پیام کلیدی مقاله</strong>
                        </div>
                        <p class="dakhl-highlights-text"><?php echo nl2br(esc_html($highlights)); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Table of Contents Auto Box (Generated by JS) -->
                <?php if ($show_toc) : ?>
                    <div id="dakhl-article-toc" class="dakhl-article-toc" style="display: none;">
                        <div class="dakhl-toc-header">
                            <div class="dakhl-toc-title">
                                <span class="dakhl-toc-icon">📑</span>
                                <strong>فهرست عناوین این مقاله</strong>
                            </div>
                            <button type="button" class="dakhl-toc-toggle-btn" aria-label="نمایش/بستن فهرست">
                                <span>بستن</span>
                                <span class="dakhl-toc-arrow">▲</span>
                            </button>
                        </div>
                        <nav class="dakhl-toc-nav" id="dakhl-toc-list"></nav>
                    </div>
                <?php endif; ?>

                <!-- Rich Entry Content -->
                <div class="dakhl-entry-content-body">
                    <?php the_content(); ?>
                </div>

                <!-- Tags Row -->
                <?php if (!empty($tags)) : ?>
                    <div class="dakhl-article-tags-wrap">
                        <span class="dakhl-tags-label">🏷️ برچسب‌ها:</span>
                        <div class="dakhl-tags-list">
                            <?php foreach ($tags as $t) : ?>
                                <a href="<?php echo esc_url(get_tag_link($t->term_id)); ?>" class="dakhl-tag-pill">
                                    #<?php echo esc_html($t->name); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Article Feedback / Helpful Box -->
                <?php if ($theme_opts['enable_feedback_box'] === '1') : ?>
                    <div class="dakhl-article-feedback-card">
                        <div class="dakhl-feedback-text">
                            <h4>آیا این مقاله برای شما مفید و کاربردی بود؟</h4>
                            <p>با بازخورد خود به ما در بهبود کیفیت محتوا کمک کنید.</p>
                        </div>
                        <div class="dakhl-feedback-btns">
                            <button type="button" class="dakhl-feedback-btn like" data-type="like">
                                <span>👍 مفید بود</span>
                            </button>
                            <button type="button" class="dakhl-feedback-btn dislike" data-type="dislike">
                                <span>👎 نیاز به بهبود</span>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Social Share Bar -->
                <?php if ($theme_opts['enable_social_share'] === '1') : ?>
                    <div class="dakhl-social-share-box">
                        <span class="dakhl-share-label">اشتراک‌گذاری این مقاله با دوستان:</span>
                        <div class="dakhl-share-links">
                            <a href="https://t.me/share/url?url=<?php echo urlencode($permalink); ?>&text=<?php echo urlencode($title); ?>" target="_blank" rel="noopener" class="dakhl-share-btn telegram" title="ارسال در تلگرام">
                                <span>تلگرام</span>
                            </a>
                            <a href="https://api.whatsapp.com/send?text=<?php echo urlencode($title . ' ' . $permalink); ?>" target="_blank" rel="noopener" class="dakhl-share-btn whatsapp" title="ارسال در واتس‌اپ">
                                <span>واتس‌اپ</span>
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode($permalink); ?>&text=<?php echo urlencode($title); ?>" target="_blank" rel="noopener" class="dakhl-share-btn twitter" title="اشتراک در توییتر/X">
                                <span>توییتر</span>
                            </a>
                            <button type="button" class="dakhl-share-btn copy dakhl-copy-url-btn" data-url="<?php echo esc_url($permalink); ?>">
                                <span>🔗 کپی لینک</span>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Author Bio Card -->
                <?php if ($theme_opts['enable_author_box'] === '1') : ?>
                    <div class="dakhl-author-bio-card">
                        <img src="<?php echo esc_url($author_avatar); ?>" alt="<?php echo esc_attr($author_name); ?>" class="dakhl-author-bio-avatar" loading="lazy">
                        <div class="dakhl-author-bio-info">
                            <div class="dakhl-author-bio-header">
                                <div>
                                    <h4 class="dakhl-author-bio-name"><?php echo esc_html($author_name ?: 'تیم تحریریه رخسار'); ?></h4>
                                    <span class="dakhl-author-bio-role">نویسنده ارشد و کارشناس محتوا</span>
                                </div>
                                <a href="<?php echo esc_url(get_author_posts_url($author_id)); ?>" class="dakhl-author-bio-link">
                                    <span>مقالات نویسنده</span>
                                    <span>←</span>
                                </a>
                            </div>
                            <p class="dakhl-author-bio-desc">
                                <?php echo esc_html($author_desc ?: 'علاقه‌مند به تکنولوژی، بررسی تخصصی جدیدترین کالاها و ارائه راهنماهای جامع خرید هوشمند برای کاربران فروشگاه اینترنتی رخسار.'); ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Next & Prev Posts Nav -->
                <?php if ($theme_opts['enable_post_nav'] === '1' && ($prev_post || $next_post)) : ?>
                    <div class="dakhl-post-nav-wrapper">
                        <?php if ($prev_post) : 
                            $prev_thumb = get_the_post_thumbnail_url($prev_post->ID, 'thumbnail');
                        ?>
                            <a href="<?php echo esc_url(get_permalink($prev_post->ID)); ?>" class="dakhl-post-nav-card prev">
                                <span class="dakhl-post-nav-badge">← مقاله قبلی</span>
                                <div class="dakhl-post-nav-content">
                                    <?php if (!empty($prev_thumb)) : ?>
                                        <img src="<?php echo esc_url($prev_thumb); ?>" alt="<?php echo esc_attr(get_the_title($prev_post->ID)); ?>" class="dakhl-nav-thumb">
                                    <?php endif; ?>
                                    <h5><?php echo esc_html(get_the_title($prev_post->ID)); ?></h5>
                                </div>
                            </a>
                        <?php else : ?>
                            <div class="dakhl-post-nav-card empty"></div>
                        <?php endif; ?>

                        <?php if ($next_post) : 
                            $next_thumb = get_the_post_thumbnail_url($next_post->ID, 'thumbnail');
                        ?>
                            <a href="<?php echo esc_url(get_permalink($next_post->ID)); ?>" class="dakhl-post-nav-card next">
                                <span class="dakhl-post-nav-badge">مقاله بعدی →</span>
                                <div class="dakhl-post-nav-content">
                                    <h5><?php echo esc_html(get_the_title($next_post->ID)); ?></h5>
                                    <?php if (!empty($next_thumb)) : ?>
                                        <img src="<?php echo esc_url($next_thumb); ?>" alt="<?php echo esc_attr(get_the_title($next_post->ID)); ?>" class="dakhl-nav-thumb">
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php else : ?>
                            <div class="dakhl-post-nav-card empty"></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Related Articles Showcase -->
                <?php if ($theme_opts['enable_related_posts'] === '1' && $related_query->have_posts()) : ?>
                    <section class="dakhl-related-posts-section">
                        <div class="dakhl-section-header">
                            <span class="dakhl-section-badge">✨ پیشنهاد مطالعه</span>
                            <h3 class="dakhl-section-title">مقالات مرتبط و پیشنهادی</h3>
                        </div>

                        <div class="dakhl-related-grid">
                            <?php 
                            while ($related_query->have_posts()) : 
                                $related_query->the_post();
                                \Dakhl\Core\ArticlesArchive::render_article_card(get_the_ID(), 'grid');
                            endwhile;
                            wp_reset_postdata();
                            ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Comments Section -->
                <?php
                if (comments_open() || get_comments_number()) {
                    comments_template();
                }
                ?>

            </article>

            <!-- STICKY SIDEBAR COLUMN -->
            <?php if ($show_sidebar) : ?>
                <aside class="dakhl-single-sidebar">
                    
                    <!-- Widget 1: Table of Contents Sticky (Desktop) -->
                    <?php if ($show_toc) : ?>
                        <div class="dakhl-sidebar-widget widget-sticky-toc" id="dakhl-sidebar-toc-wrap" style="display: none;">
                            <div class="dakhl-widget-header">
                                <span class="dakhl-widget-icon">📑</span>
                                <h4>فهرست بخش‌های مقاله</h4>
                            </div>
                            <nav class="dakhl-sidebar-toc-nav" id="dakhl-sidebar-toc-list"></nav>
                        </div>
                    <?php endif; ?>

                    <!-- Widget 3: Trending Top Articles -->
                    <div class="dakhl-sidebar-widget widget-trending">
                        <div class="dakhl-widget-header">
                            <span class="dakhl-widget-icon">🔥</span>
                            <h4>داغ‌ترین مقالات مجله</h4>
                        </div>
                        <div class="dakhl-trending-list">
                            <?php
                            $side_trending = new \WP_Query([
                                'post_type'      => 'post',
                                'posts_per_page' => 4,
                                'post__not_in'   => [$post_id],
                                'orderby'        => 'comment_count',
                                'order'          => 'DESC',
                            ]);

                            if ($side_trending->have_posts()) :
                                $rank = 1;
                                while ($side_trending->have_posts()) : $side_trending->the_post();
                                    $t_id   = get_the_ID();
                                    $t_date = \Dakhl\Core\ArticlesArchive::get_persian_date($t_id);
                                    $t_thumb= get_the_post_thumbnail_url($t_id, 'thumbnail');
                            ?>
                                <a href="<?php the_permalink(); ?>" class="dakhl-trending-item">
                                    <span class="dakhl-trending-rank">0<?php echo $rank++; ?></span>
                                    <div class="dakhl-trending-content">
                                        <h5><?php the_title(); ?></h5>
                                        <span class="dakhl-trending-date">📅 <?php echo esc_html($t_date); ?></span>
                                    </div>
                                    <?php if (!empty($t_thumb)) : ?>
                                        <img src="<?php echo esc_url($t_thumb); ?>" alt="<?php the_title_attribute(); ?>" class="dakhl-trending-img" loading="lazy">
                                    <?php endif; ?>
                                </a>
                            <?php 
                                endwhile;
                                wp_reset_postdata();
                            endif;
                            ?>
                        </div>
                    </div>

                </aside>
            <?php endif; ?>

        </div>

    </div>
</main>

<!-- Share Modal Notification -->
<div id="dakhl-share-toast" class="dakhl-share-toast">
    <span>✅ لینک مقاله با موفقیت کپی شد!</span>
</div>

<?php
endwhile;

get_footer();
