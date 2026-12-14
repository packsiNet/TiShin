<?php
/**
 * Articles & Blog Archive Controller for Dakhl Theme
 *
 * @package Dakhl
 */

namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class ArticlesArchive {

    public static function init() {
        // Enqueue Assets
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);

        // Register Shortcodes
        add_shortcode('rokhsar_articles', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_articles', [__CLASS__, 'render_shortcode']);
        add_shortcode('rokhsar_articles_archive', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_articles_archive', [__CLASS__, 'render_shortcode']);

        // Template Loaders
        add_filter('theme_page_templates', [__CLASS__, 'register_templates']);
        add_filter('template_include', [__CLASS__, 'load_articles_template']);

        // AJAX Handlers for Live Filtering and Searching
        add_action('wp_ajax_dakhl_filter_articles', [__CLASS__, 'ajax_filter_articles']);
        add_action('wp_ajax_nopriv_dakhl_filter_articles', [__CLASS__, 'ajax_filter_articles']);
    }

    /**
     * Check if current post or page content has articles shortcode
     */
    public static function has_articles_shortcode() {
        if (!is_singular()) {
            return false;
        }
        global $post;
        if (!$post || empty($post->post_content)) {
            return false;
        }
        $shortcodes = ['rokhsar_articles', 'dakhl_articles', 'rokhsar_articles_archive', 'dakhl_articles_archive'];
        foreach ($shortcodes as $sc) {
            if (has_shortcode($post->post_content, $sc)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if currently viewing Articles / Blog Archive
     */
    public static function is_articles_page() {
        if (is_home() || is_category() || is_tag() || is_author() || is_date() || is_post_type_archive('post')) {
            return true;
        }

        if (is_page()) {
            global $post;
            if ($post) {
                $template = get_post_meta($post->ID, '_wp_page_template', true);
                if (in_array($template, ['page-articles.php', 'page-blog.php', 'archive.php'])) {
                    return true;
                }

                $slug = $post->post_name;
                $decoded_slug = urldecode($slug);
                $articles_slugs = ['مقالات', 'وبلاگ', 'مجله', 'articles', 'blog', 'posts', 'mag', 'اخبار'];
                if (in_array($slug, $articles_slugs) || in_array($decoded_slug, $articles_slugs)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Enqueue CSS & JS
     */
    public static function enqueue_assets($force = false) {
        if ($force || self::is_articles_page() || self::has_articles_shortcode()) {
            if (!wp_style_is('dakhl-articles-archive', 'enqueued')) {
                wp_enqueue_style(
                    'dakhl-articles-archive',
                    get_template_directory_uri() . '/assets/css/page-articles.min.css',
                    ['dakhl-theme-style'],
                    defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0'
                );
            }

            if (!wp_script_is('dakhl-articles-archive', 'enqueued')) {
                wp_enqueue_script(
                    'dakhl-articles-archive',
                    get_template_directory_uri() . '/assets/js/page-articles.min.js',
                    ['jquery'],
                    defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0',
                    true
                );

                wp_localize_script('dakhl-articles-archive', 'dakhlArticlesData', [
                    'ajaxUrl'   => admin_url('admin-ajax.php'),
                    'nonce'     => wp_create_nonce('dakhl_articles_nonce'),
                    'copied'    => 'لینک کپی شد! ✅',
                    'searching' => 'در حال جستجو...',
                    'noResults' => 'هیچ مقاله‌ای یافت نشد!',
                ]);
            }
        }

        if (is_singular('post')) {
            wp_enqueue_style(
                'dakhl-single-article',
                get_template_directory_uri() . '/assets/css/single-article.min.css',
                ['dakhl-theme-style'],
                defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0'
            );

            wp_enqueue_script(
                'dakhl-single-article',
                get_template_directory_uri() . '/assets/js/single-article.min.js',
                ['jquery'],
                defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0',
                true
            );
        }
    }

    /**
     * Register Custom Page Templates
     */
    public static function register_templates($templates) {
        $templates['page-articles.php'] = 'برگه اختصاصی آرشیو مقالات رخسار';
        return $templates;
    }

    /**
     * Template Include Filter
     */
    public static function load_articles_template($template) {
        if (is_page()) {
            global $post;
            if ($post) {
                $page_template = get_post_meta($post->ID, '_wp_page_template', true);
                if ($page_template === 'page-articles.php' || $page_template === 'page-blog.php') {
                    $custom_file = get_template_directory() . '/page-articles.php';
                    if (file_exists($custom_file)) {
                        return $custom_file;
                    }
                }

                $slug = $post->post_name;
                $decoded_slug = urldecode($slug);
                $articles_slugs = ['مقالات', 'وبلاگ', 'مجله', 'articles', 'blog', 'posts', 'mag', 'اخبار'];
                if (in_array($slug, $articles_slugs) || in_array($decoded_slug, $articles_slugs)) {
                    $custom_file = get_template_directory() . '/page-articles.php';
                    if (file_exists($custom_file)) {
                        return $custom_file;
                    }
                }
            }
        }

        if (is_home() || is_category() || is_tag() || is_author() || is_date()) {
            $custom_file = get_template_directory() . '/archive.php';
            if (file_exists($custom_file)) {
                return $custom_file;
            }
        }

        return $template;
    }

    /**
     * Calculate Reading Time in Persian
     */
    public static function get_reading_time($post_id = null) {
        if (!$post_id) {
            $post_id = get_the_ID();
        }
        $content = get_post_field('post_content', $post_id);
        $word_count = mb_strlen(strip_tags($content)) / 5; // Persian average word length
        $minutes = max(1, ceil($word_count / 200));
        return Helper::to_persian_num($minutes) . ' دقیقه';
    }

    /**
     * Format Persian Date
     */
    public static function get_persian_date($post_id = null) {
        if (!$post_id) {
            $post_id = get_the_ID();
        }
        $timestamp = get_post_time('U', false, $post_id);
        
        // Month names in Persian
        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
            4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
            7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
            10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
        ];

        if (function_exists('jdate')) {
            return jdate('j F Y', $timestamp);
        }

        return get_the_date('j F Y', $post_id);
    }

    /**
     * Get Archive Settings & Fallbacks
     */
    public static function get_settings() {
        return [
            'hero_badge'        => Helper::get_option('blog_archive_badge', '📚 مجله و مقالات تخصصی رخسار'),
            'hero_title'        => Helper::get_option('blog_archive_title', 'جدیدترین مقالات و راهنماهای کاربردی'),
            'hero_subtitle'     => Helper::fix_newlines(Helper::get_option('blog_archive_subtitle', 'بررسی تخصصی محصولات، راهنماهای خرید هوشمند، اخبار روز و ترفندهای کاربردی')),
            'enable_featured'   => Helper::get_option('blog_archive_enable_featured', '1'),
            'featured_post_id'  => Helper::get_option('blog_archive_featured_post_id', ''),
            'enable_sidebar'    => Helper::get_option('blog_archive_enable_sidebar', '1'),
            'enable_reading_time'=> Helper::get_option('blog_archive_enable_reading_time', '1'),
            'posts_per_page'    => intval(Helper::get_option('blog_archive_posts_per_page', '9')),
            'telegram_url'      => Helper::get_option('social_telegram', 'https://t.me/dakhl'),
            'instagram_url'     => Helper::get_option('social_instagram', 'https://instagram.com/dakhl'),
        ];
    }

    /**
     * AJAX Live Filter & Search Articles
     */
    public static function ajax_filter_articles() {
        check_ajax_referer('dakhl_articles_nonce', 'nonce');

        $paged    = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
        $cat_id   = isset($_POST['cat_id']) ? intval($_POST['cat_id']) : 0;
        $category = isset($_POST['category']) ? trim(wp_unslash($_POST['category'])) : 'all';
        $search   = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $sort     = isset($_POST['sort']) ? sanitize_text_field(wp_unslash($_POST['sort'])) : 'latest';
        $view     = isset($_POST['view']) && $_POST['view'] === 'list' ? 'list' : 'grid';

        $settings = self::get_settings();
        $default_per_page = !empty($settings['posts_per_page']) ? intval($settings['posts_per_page']) : 9;
        $posts_per_page   = isset($_POST['posts_per_page']) && intval($_POST['posts_per_page']) > 0 
            ? intval($_POST['posts_per_page']) 
            : $default_per_page;

        $args = [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'paged'          => $paged,
            'posts_per_page' => $posts_per_page,
        ];

        // Search
        if (!empty($search)) {
            $args['s'] = $search;
        }

        // Category by ID or decoded slug
        if ($cat_id > 0) {
            $args['cat'] = $cat_id;
        } elseif (!empty($category) && $category !== 'all') {
            $decoded = urldecode($category);
            $term = get_term_by('slug', $category, 'category');
            if (!$term) {
                $term = get_term_by('slug', $decoded, 'category');
            }
            if (!$term) {
                $term = get_term_by('name', $decoded, 'category');
            }

            if ($term && !is_wp_error($term)) {
                $args['cat'] = $term->term_id;
            } else {
                $args['category_name'] = $decoded;
            }
        }

        // Sorting
        switch ($sort) {
            case 'views':
            case 'popular':
                $args['orderby']  = 'comment_count';
                $args['order']    = 'DESC';
                break;
            case 'comments':
                $args['orderby']  = 'comment_count';
                $args['order']    = 'DESC';
                break;
            case 'oldest':
                $args['orderby']  = 'date';
                $args['order']    = 'ASC';
                break;
            case 'latest':
            default:
                $args['orderby']  = 'date';
                $args['order']    = 'DESC';
                break;
        }

        $query = new \WP_Query($args);

        ob_start();

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                self::render_article_card(get_the_ID(), $view);
            }
        } else {
            echo '<div class="dakhl-articles-empty">';
            echo '<div class="dakhl-empty-icon">🔍</div>';
            echo '<h3>هیچ مقاله‌ای یافت نشد</h3>';
            echo '<p>متأسفانه با کلمات یا فیلترهای انتخابی شما مقاله‌ای پیدا نشد. لطفاً عبارت دیگری را جستجو فرمایید.</p>';
            echo '</div>';
        }

        $articles_html = ob_get_clean();

        // Pagination HTML
        ob_start();
        self::render_pagination($query, $paged);
        $pagination_html = ob_get_clean();

        wp_reset_postdata();

        wp_send_json_success([
            'html'        => $articles_html,
            'pagination'  => $pagination_html,
            'found_posts' => Helper::to_persian_num($query->found_posts),
            'max_pages'   => $query->max_num_pages,
            'page'        => $paged,
        ]);
    }

    /**
     * Render Single Article Card
     */
    public static function render_article_card($post_id, $view = 'grid') {
        $title       = get_the_title($post_id);
        $permalink   = get_permalink($post_id);
        $categories  = get_the_category($post_id);
        $category    = !empty($categories) ? $categories[0]->name : 'مقاله عمومی';
        $cat_link    = !empty($categories) ? get_category_link($categories[0]->term_id) : '#';
        $date        = self::get_persian_date($post_id);
        $reading_time= self::get_reading_time($post_id);
        $author_name = get_the_author_meta('display_name', get_post_field('post_author', $post_id));
        $author_avatar = get_avatar_url(get_post_field('post_author', $post_id), ['size' => 48]);
        $comment_cnt = get_comments_number($post_id);
        $excerpt     = wp_trim_words(get_the_excerpt($post_id), 18, '...');

        $thumb_url = get_the_post_thumbnail_url($post_id, 'medium_large');
        if (empty($thumb_url)) {
            // High quality fallback gradient banner
            $thumb_url = get_template_directory_uri() . '/assets/img/article-placeholder.jpg';
        }
        ?>
        <article class="dakhl-article-card view-<?php echo esc_attr($view); ?>" data-post-id="<?php echo esc_attr($post_id); ?>">
            <div class="dakhl-card-thumb-wrapper">
                <a href="<?php echo esc_url($permalink); ?>" class="dakhl-card-thumb-link">
                    <?php if (has_post_thumbnail($post_id)) : ?>
                        <?php echo get_the_post_thumbnail($post_id, 'medium_large', ['class' => 'dakhl-card-thumb-img', 'alt' => esc_attr($title), 'loading' => 'lazy']); ?>
                    <?php else : ?>
                        <div class="dakhl-card-thumb-placeholder">
                            <span class="dakhl-thumb-badge-icon">📰</span>
                        </div>
                    <?php endif; ?>
                </a>

                <?php if (!empty($category)) : ?>
                    <a href="<?php echo esc_url($cat_link); ?>" class="dakhl-card-cat-badge">
                        <span><?php echo esc_html($category); ?></span>
                    </a>
                <?php endif; ?>

                <div class="dakhl-card-reading-time">
                    <span>⏱</span>
                    <span><?php echo esc_html($reading_time); ?></span>
                </div>
            </div>

            <div class="dakhl-card-content">
                <div class="dakhl-card-meta-row">
                    <div class="dakhl-card-date">
                        <span>📅</span>
                        <span><?php echo esc_html($date); ?></span>
                    </div>
                    <div class="dakhl-card-comments">
                        <span>💬</span>
                        <span><?php echo esc_html(Helper::to_persian_num($comment_cnt)); ?> نظر</span>
                    </div>
                </div>

                <h3 class="dakhl-card-title">
                    <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
                </h3>

                <p class="dakhl-card-excerpt">
                    <?php echo esc_html($excerpt); ?>
                </p>

                <div class="dakhl-card-footer">
                    <div class="dakhl-card-author">
                        <img src="<?php echo esc_url($author_avatar); ?>" alt="<?php echo esc_attr($author_name); ?>" class="dakhl-author-avatar" loading="lazy">
                        <span class="dakhl-author-name"><?php echo esc_html($author_name ?: 'تیم تحریریه رخسار'); ?></span>
                    </div>

                    <div class="dakhl-card-actions">
                        <button type="button" class="dakhl-share-trigger" data-share-url="<?php echo esc_url($permalink); ?>" data-share-title="<?php echo esc_attr($title); ?>" title="اشتراک‌گذاری">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                        </button>
                        <a href="<?php echo esc_url($permalink); ?>" class="dakhl-read-more-btn">
                            <span>مطالعه</span>
                            <span class="dakhl-btn-arrow">←</span>
                        </a>
                    </div>
                </div>
            </div>
        </article>
        <?php
    }

    /**
     * Render Pagination
     */
    public static function render_pagination($query, $current_page = 1) {
        $total_pages = $query->max_num_pages;
        if ($total_pages <= 1) {
            return;
        }

        echo '<div class="dakhl-articles-pagination">';

        // Prev
        if ($current_page > 1) {
            echo '<button type="button" class="dakhl-page-btn prev" data-page="' . ($current_page - 1) . '">→ قبلی</button>';
        }

        for ($i = 1; $i <= $total_pages; $i++) {
            if ($i == 1 || $i == $total_pages || ($i >= $current_page - 1 && $i <= $current_page + 1)) {
                $active = ($i == $current_page) ? ' is-active' : '';
                echo '<button type="button" class="dakhl-page-num' . $active . '" data-page="' . $i . '">' . Helper::to_persian_num($i) . '</button>';
            } elseif ($i == $current_page - 2 || $i == $current_page + 2) {
                echo '<span class="dakhl-page-dots">...</span>';
            }
        }

        // Next
        if ($current_page < $total_pages) {
            echo '<button type="button" class="dakhl-page-btn next" data-page="' . ($current_page + 1) . '">بعدی ←</button>';
        }

        echo '</div>';
    }

    /**
     * Shortcode Callback
     */
    public static function render_shortcode($atts = []) {
        self::enqueue_assets(true);
        return self::render_articles_archive($atts);
    }

    /**
     * Render Complete Articles & Blog Archive Layout
     */
    public static function render_articles_archive($atts = []) {
        $settings = self::get_settings();

        // Process Shortcode Attributes
        $posts_per_page = !empty($atts['posts_per_page']) && intval($atts['posts_per_page']) > 0 
            ? intval($atts['posts_per_page']) 
            : intval($settings['posts_per_page']);

        $enable_sidebar = isset($atts['sidebar']) 
            ? (!in_array(strtolower(trim((string)$atts['sidebar'])), ['0', 'no', 'false', 'off', 'hide'], true) ? '1' : '0') 
            : $settings['enable_sidebar'];

        $enable_featured = isset($atts['featured']) 
            ? (!in_array(strtolower(trim((string)$atts['featured'])), ['0', 'no', 'false', 'off', 'hide'], true) ? '1' : '0') 
            : $settings['enable_featured'];

        $enable_hero = isset($atts['hero']) 
            ? (!in_array(strtolower(trim((string)$atts['hero'])), ['0', 'no', 'false', 'off', 'hide'], true) ? '1' : '0') 
            : '1';

        $enable_breadcrumbs = isset($atts['breadcrumbs']) 
            ? (!in_array(strtolower(trim((string)$atts['breadcrumbs'])), ['0', 'no', 'false', 'off', 'hide'], true) ? '1' : '0') 
            : '1';

        $hero_title = !empty($atts['title']) ? sanitize_text_field($atts['title']) : $settings['hero_title'];
        $hero_subtitle = !empty($atts['subtitle']) ? sanitize_text_field($atts['subtitle']) : $settings['hero_subtitle'];
        $hero_badge = !empty($atts['badge']) ? sanitize_text_field($atts['badge']) : $settings['hero_badge'];

        if (is_category()) {
            $hero_title = single_cat_title('', false);
            $hero_badge = 'دسته‌بندی موضوعی';
            $cat_desc = category_description();
            if (!empty($cat_desc)) {
                $hero_subtitle = strip_tags($cat_desc);
            }
        } elseif (is_tag()) {
            $hero_title = 'برچسب: ' . single_tag_title('', false);
            $hero_badge = 'برچسب مقالات';
        } elseif (is_author()) {
            $hero_title = 'مقالات نویسنده: ' . get_the_author();
            $hero_badge = 'نویسنده';
        } elseif (is_search()) {
            $hero_title = 'نتایج جستجو برای: ' . get_search_query();
            $hero_badge = 'جستجوی مقالات';
        }

        // Categories list
        $categories = get_categories([
            'orderby'    => 'count',
            'order'      => 'DESC',
            'hide_empty' => true,
        ]);

        $initial_cat_id = 0;
        $current_cat_slug = 'all';

        if (!empty($atts['category'])) {
            $cat_param = trim($atts['category']);
            if (is_numeric($cat_param)) {
                $term = get_term(intval($cat_param), 'category');
            } else {
                $term = get_term_by('slug', $cat_param, 'category');
                if (!$term) {
                    $term = get_term_by('slug', urldecode($cat_param), 'category');
                }
                if (!$term) {
                    $term = get_term_by('name', $cat_param, 'category');
                }
            }
            if ($term && !is_wp_error($term)) {
                $initial_cat_id = $term->term_id;
                $current_cat_slug = $term->slug;
                if (empty($atts['title'])) {
                    $hero_title = $term->name;
                    $hero_badge = 'دسته‌بندی مقالات';
                    if (!empty($term->description)) {
                        $hero_subtitle = strip_tags($term->description);
                    }
                }
            }
        } elseif (is_category()) {
            $current_obj = get_queried_object();
            if ($current_obj && isset($current_obj->slug)) {
                $current_cat_slug = $current_obj->slug;
                $initial_cat_id = $current_obj->term_id;
            }
        }

        // Main query pagination
        $paged = 1;
        if (get_query_var('paged')) {
            $paged = get_query_var('paged');
        } elseif (get_query_var('page')) {
            $paged = get_query_var('page');
        }

        $main_args = [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'paged'          => $paged,
            'posts_per_page' => $posts_per_page,
        ];

        if ($initial_cat_id > 0) {
            $main_args['cat'] = $initial_cat_id;
        } elseif (is_category()) {
            $main_args['cat'] = get_queried_object_id();
        } elseif (is_tag()) {
            $main_args['tag_id'] = get_queried_object_id();
        }

        $articles_query = new \WP_Query($main_args);

        // Featured spotlight
        $featured_post = null;
        if ($paged == 1 && $enable_featured === '1' && !is_search()) {
            if (!empty($settings['featured_post_id']) && !is_category() && !is_tag() && empty($initial_cat_id)) {
                $custom_feat = get_post(intval($settings['featured_post_id']));
                if ($custom_feat && $custom_feat->post_status === 'publish') {
                    $featured_post = $custom_feat;
                }
            }

            if (!$featured_post) {
                $feat_args = [
                    'post_type'      => 'post',
                    'posts_per_page' => 1,
                    'post_status'    => 'publish',
                ];
                if ($initial_cat_id > 0) {
                    $feat_args['cat'] = $initial_cat_id;
                } elseif (is_category()) {
                    $feat_args['cat'] = get_queried_object_id();
                } elseif (is_tag()) {
                    $feat_args['tag_id'] = get_queried_object_id();
                } else {
                    $meta_feat = new \WP_Query([
                        'post_type'      => 'post',
                        'posts_per_page' => 1,
                        'post_status'    => 'publish',
                        'meta_key'       => '_dakhl_is_featured_spotlight',
                        'meta_value'     => '1',
                    ]);
                    if ($meta_feat->have_posts()) {
                        $featured_post = $meta_feat->posts[0];
                    } else {
                        $sticky = get_option('sticky_posts');
                        if (!empty($sticky)) {
                            $feat_args['post__in'] = $sticky;
                        }
                    }
                }

                if (!$featured_post) {
                    $feat_query = new \WP_Query($feat_args);
                    if ($feat_query->have_posts()) {
                        $featured_post = $feat_query->posts[0];
                    }
                }
            }
        }

        ob_start();
        ?>
        <div class="dakhl-articles-page">
            <div class="dakhl-container">

                <!-- 1. BREADCRUMBS -->
                <?php if ($enable_breadcrumbs === '1') : ?>
                    <nav class="dakhl-articles-breadcrumbs" aria-label="مسیر راهنما">
                        <a href="<?php echo esc_url(home_url('/')); ?>">خانه</a>
                        <span class="dakhl-bc-sep">/</span>
                        <span class="dakhl-bc-current">مجله و مقالات</span>
                        <?php if (is_category() || is_tag() || $initial_cat_id > 0) : ?>
                            <span class="dakhl-bc-sep">/</span>
                            <span class="dakhl-bc-current"><?php echo esc_html($hero_title); ?></span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

                <!-- 2. HERO HEADER & SEARCH -->
                <?php if ($enable_hero === '1') : ?>
                    <section class="dakhl-articles-hero">
                        <div class="dakhl-hero-content">
                            <?php if (!empty($hero_badge)) : ?>
                                <div class="dakhl-hero-badge">
                                    <span><?php echo esc_html($hero_badge); ?></span>
                                </div>
                            <?php endif; ?>
                            <h1 class="dakhl-hero-title"><?php echo esc_html($hero_title); ?></h1>
                            <p class="dakhl-hero-subtitle"><?php echo nl2br(esc_html(Helper::fix_newlines($hero_subtitle))); ?></p>
                        </div>

                        <!-- Instant Live Search Bar -->
                        <div class="dakhl-articles-search-wrap">
                            <div class="dakhl-articles-search-box">
                                <span class="dakhl-search-icon">🔍</span>
                                <input type="text" id="dakhl-articles-search-input" placeholder="جستجو در بین مقالات و آموزش‌ها..." autocomplete="off">
                                <button type="button" id="dakhl-articles-search-clear" class="dakhl-search-clear-btn" style="display: none;">✕</button>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- 3. TOP FEATURED SPOTLIGHT ARTICLE -->
                <?php if ($featured_post) : 
                    $f_id        = $featured_post->ID;
                    $f_title     = get_the_title($f_id);
                    $f_link      = get_permalink($f_id);
                    $f_cats      = get_the_category($f_id);
                    $f_cat       = !empty($f_cats) ? $f_cats[0]->name : 'مقاله برگزیده';
                    $f_date      = self::get_persian_date($f_id);
                    $f_read_time = self::get_reading_time($f_id);
                    $f_author    = get_the_author_meta('display_name', $featured_post->post_author);
                    $f_role      = get_the_author_meta('description', $featured_post->post_author) ?: 'نویسنده و پژوهشگر';
                    $f_avatar    = get_avatar_url($featured_post->post_author, ['size' => 64]);
                    $custom_h    = get_post_meta($f_id, '_dakhl_post_highlights', true);
                    $f_excerpt   = !empty($custom_h) ? $custom_h : wp_trim_words(get_the_excerpt($f_id), 30, '...');
                    $f_thumb     = get_the_post_thumbnail_url($f_id, 'large');
                ?>
                    <section class="dakhl-featured-spotlight">
                        <div class="dakhl-spotlight-card">
                            <div class="dakhl-spotlight-thumb-wrap">
                                <a href="<?php echo esc_url($f_link); ?>" class="dakhl-spotlight-thumb-link">
                                    <?php if (!empty($f_thumb)) : ?>
                                        <img src="<?php echo esc_url($f_thumb); ?>" alt="<?php echo esc_attr($f_title); ?>" class="dakhl-spotlight-img" loading="eager">
                                    <?php else : ?>
                                        <div class="dakhl-spotlight-placeholder">
                                            <span>🌟 <?php echo esc_html($f_cat); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </a>
                                <span class="dakhl-spotlight-tag">⭐ مقاله ویژه سردبیر</span>
                            </div>

                            <div class="dakhl-spotlight-info">
                                <div class="dakhl-spotlight-meta">
                                    <span class="dakhl-spotlight-cat"><?php echo esc_html($f_cat); ?></span>
                                    <span class="dakhl-spotlight-date">📅 <?php echo esc_html($f_date); ?></span>
                                    <span class="dakhl-spotlight-time">⏱ <?php echo esc_html($f_read_time); ?></span>
                                </div>

                                <h2 class="dakhl-spotlight-title">
                                    <a href="<?php echo esc_url($f_link); ?>"><?php echo esc_html($f_title); ?></a>
                                </h2>

                                <p class="dakhl-spotlight-desc"><?php echo esc_html($f_excerpt); ?></p>

                                <div class="dakhl-spotlight-footer">
                                    <div class="dakhl-spotlight-author">
                                        <img src="<?php echo esc_url($f_avatar); ?>" alt="<?php echo esc_attr($f_author); ?>" class="dakhl-author-avatar">
                                        <div>
                                            <strong class="dakhl-author-name"><?php echo esc_html($f_author ?: 'تیم تحریریه'); ?></strong>
                                            <span class="dakhl-author-role"><?php echo esc_html($f_role); ?></span>
                                        </div>
                                    </div>

                                    <a href="<?php echo esc_url($f_link); ?>" class="dakhl-spotlight-btn">
                                        <span>مطالعه کامل مقاله</span>
                                        <span class="dakhl-btn-arrow">←</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- 4. CATEGORY CHIPS & CONTROLS BAR -->
                <section class="dakhl-articles-filter-bar">
                    
                    <!-- Category Horizontal Scrollable Chips -->
                    <div class="dakhl-category-chips-wrapper">
                        <button type="button" class="dakhl-cat-chip <?php echo ($current_cat_slug === 'all') ? 'is-active' : ''; ?>" data-cat="all" data-cat-id="0">
                            <span>همه مقالات</span>
                            <span class="dakhl-chip-count"><?php echo esc_html(Helper::to_persian_num(wp_count_posts('post')->publish)); ?></span>
                        </button>

                        <?php if (!empty($categories)) : ?>
                            <?php foreach ($categories as $cat) : ?>
                                <button type="button" class="dakhl-cat-chip <?php echo ($current_cat_slug === $cat->slug || $current_cat_slug === urldecode($cat->slug) || $initial_cat_id == $cat->term_id) ? 'is-active' : ''; ?>" data-cat="<?php echo esc_attr($cat->slug); ?>" data-cat-id="<?php echo esc_attr($cat->term_id); ?>">
                                    <span><?php echo esc_html($cat->name); ?></span>
                                    <span class="dakhl-chip-count"><?php echo esc_html(Helper::to_persian_num($cat->count)); ?></span>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Sorting & View Controls -->
                    <div class="dakhl-controls-wrapper">
                        <div class="dakhl-sort-dropdown-wrap">
                            <label for="dakhl-sort-select">مرتب‌سازی:</label>
                            <select id="dakhl-sort-select" class="dakhl-sort-select">
                                <option value="latest" selected>جدیدترین‌ها</option>
                                <option value="popular">محبوب‌ترین و پربازدید</option>
                                <option value="comments">بیشترین دیدگاه‌ها</option>
                                <option value="oldest">قدیمی‌ترین‌ها</option>
                            </select>
                        </div>

                        <div class="dakhl-view-toggle">
                            <button type="button" class="dakhl-view-btn is-active" data-view="grid" title="نمایش شبکه‌ای">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M4 4h4v4H4zm6 0h4v4h-4zm6 0h4v4h-4zM4 10h4v4H4zm6 0h4v4h-4zm6 0h4v4h-4zM4 16h4v4H4zm6 0h4v4h-4zm6 0h4v4h-4z"/></svg>
                            </button>
                            <button type="button" class="dakhl-view-btn" data-view="list" title="نمایش ردیفی">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M4 6h16v2H4zm0 5h16v2H4zm0 5h16v2H4z"/></svg>
                            </button>
                        </div>
                    </div>

                </section>

                <!-- 5. MAIN CONTENT LAYOUT (ARTICLES GRID + SIDEBAR) -->
                <div class="dakhl-articles-layout">
                    
                    <!-- Articles Stream Container -->
                    <section class="dakhl-articles-stream">
                        
                        <div id="dakhl-articles-grid" class="dakhl-articles-grid view-grid" data-posts-per-page="<?php echo esc_attr($posts_per_page); ?>">
                            <?php
                            if ($articles_query->have_posts()) {
                                while ($articles_query->have_posts()) {
                                    $articles_query->the_post();
                                    self::render_article_card(get_the_ID(), 'grid');
                                }
                            } else {
                                echo '<div class="dakhl-articles-empty">';
                                echo '<div class="dakhl-empty-icon">📰</div>';
                                echo '<h3>هنوز مقاله‌ای منتشر نشده است</h3>';
                                echo '<p>به زودی مقالات و مطالب کاربردی جدیدی در این بخش قرار خواهد گرفت.</p>';
                                echo '</div>';
                            }
                            ?>
                        </div>

                        <!-- AJAX Pagination Container -->
                        <div id="dakhl-pagination-container">
                            <?php self::render_pagination($articles_query, $paged); ?>
                        </div>

                        <?php wp_reset_postdata(); ?>

                    </section>

                    <!-- Sidebar Widgets -->
                    <?php if ($enable_sidebar === '1') : ?>
                        <aside class="dakhl-articles-sidebar">

                            <!-- Widget 1: Trending Top Posts -->
                            <div class="dakhl-sidebar-widget widget-trending">
                                <div class="dakhl-widget-header">
                                    <span class="dakhl-widget-icon">🔥</span>
                                    <h4>محبوب‌ترین مقالات</h4>
                                </div>
                                <div class="dakhl-trending-list">
                                    <?php
                                    $trending_query = new \WP_Query([
                                        'post_type'      => 'post',
                                        'posts_per_page' => 4,
                                        'orderby'        => 'comment_count',
                                        'order'          => 'DESC',
                                        'post_status'    => 'publish',
                                    ]);

                                    if ($trending_query->have_posts()) :
                                        $rank = 1;
                                        while ($trending_query->have_posts()) : $trending_query->the_post();
                                            $t_id   = get_the_ID();
                                            $t_date = self::get_persian_date($t_id);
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

                            <!-- Widget 2: Category Tree & Counts -->
                            <?php if (!empty($categories)) : ?>
                                <div class="dakhl-sidebar-widget widget-categories">
                                    <div class="dakhl-widget-header">
                                        <span class="dakhl-widget-icon">📂</span>
                                        <h4>دسته‌بندی موضوعی</h4>
                                    </div>
                                    <ul class="dakhl-cat-list">
                                        <?php foreach ($categories as $c) : ?>
                                            <li>
                                                <a href="<?php echo esc_url(get_category_link($c->term_id)); ?>" class="dakhl-cat-list-link">
                                                    <span><?php echo esc_html($c->name); ?></span>
                                                    <span class="dakhl-cat-count"><?php echo esc_html(Helper::to_persian_num($c->count)); ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                        </aside>
                    <?php endif; ?>

                </div>

            </div>
        </div>

        <!-- Share Modal Notification -->
        <div id="dakhl-share-toast" class="dakhl-share-toast">
            <span>✅ لینک مقاله با موفقیت کپی شد!</span>
        </div>
        <?php
        return ob_get_clean();
    }
}
