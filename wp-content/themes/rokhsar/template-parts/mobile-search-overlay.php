<?php
$search_banner_img = \Dakhl\Core\Helper::get_option('mobile_search_banner_image', '');
$search_banner_url = \Dakhl\Core\Helper::get_option('mobile_search_banner_url', '#');
if (empty($search_banner_img)) {
    $search_banner_img = site_url('/wp-content/uploads/2026/08/f89b26e3094244b1bfd5abb5d177cb3f.jpeg');
}

$popular_tags_json = \Dakhl\Core\Helper::get_option('mobile_search_popular_tags', '');
$popular_tags = !empty($popular_tags_json) ? json_decode($popular_tags_json, true) : [];
if (empty($popular_tags) || !is_array($popular_tags)) {
    $popular_tags = [
        ['title' => 'آیفون ۱۷ پرومکس', 'link' => esc_url(home_url('/?s=آیفون+۱۷+پرومکس&post_type=product'))],
        ['title' => 'شیائومی', 'link' => esc_url(home_url('/?s=شیائومی&post_type=product'))],
        ['title' => 'جامدادی', 'link' => esc_url(home_url('/?s=جامدادی&post_type=product'))],
        ['title' => 'A26', 'link' => esc_url(home_url('/?s=A26&post_type=product'))],
    ];
}
?>
<div class="dakhl-mobile-search-overlay" id="dakhlMobileSearchOverlay">
    <div class="search-overlay-header">
        <form role="search" method="get" class="search-overlay-form" action="<?php echo esc_url(home_url('/')); ?>">
            <button type="button" class="close-search-btn" id="closeMobileSearchBtn" aria-label="بستن جستجو">
                <?php echo \Dakhl\Core\Helper::get_icon('arrow-right'); ?>
            </button>
            <input type="search" id="mobileSearchInput" class="overlay-search-input" name="s" value="<?php echo get_search_query(); ?>" placeholder="جستجو در همه کالاها..." autocomplete="off">
            <button type="submit" class="search-submit" aria-label="جستجو">
                <?php echo \Dakhl\Core\Helper::get_icon('search'); ?>
            </button>
            <input type="hidden" name="post_type" value="product" />
        </form>
    </div>

    <div class="search-overlay-body" id="mobileSearchBody">
        <div id="mobileSearchResults" style="display: none;"></div>
        
        <div id="mobileSearchDefaultContent">
            <?php if (!empty($search_banner_img)) : ?>
                <div class="search-overlay-banner">
                    <?php if (!empty($search_banner_url) && $search_banner_url !== '#') : ?>
                        <a href="<?php echo esc_url($search_banner_url); ?>">
                            <img src="<?php echo esc_url($search_banner_img); ?>" alt="Banner" loading="lazy">
                        </a>
                    <?php else : ?>
                        <img src="<?php echo esc_url($search_banner_img); ?>" alt="Banner" loading="lazy">
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($popular_tags)) : ?>
                <div class="search-overlay-popular">
                    <div class="popular-title">
                        <?php echo \Dakhl\Core\Helper::get_icon('fi-sr-flame'); ?>
                        جستجوهای پرطرفدار
                    </div>
                    <div class="popular-tags">
                        <?php foreach ($popular_tags as $p_tag) : 
                            $t_title = is_array($p_tag) ? (isset($p_tag['title']) ? $p_tag['title'] : '') : $p_tag;
                            if (empty($t_title)) continue;
                            $t_link = home_url('/?s=' . urlencode($t_title) . '&post_type=product');
                        ?>
                            <a href="<?php echo esc_url($t_link); ?>" class="popular-tag">
                                <span><?php echo esc_html($t_title); ?></span>
                                <?php echo \Dakhl\Core\Helper::get_icon('fi-sr-stats'); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
