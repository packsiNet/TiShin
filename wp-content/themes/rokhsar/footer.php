    </div><!-- #content -->

    <!-- Footer Template -->
    <?php do_action('tishin_rokhsar_section', 'footer'); ?>
    <?php
    $elementor_footer_id = \Dakhl\Core\Helper::get_option('elementor_footer_id', '');
    if (!empty($elementor_footer_id) && class_exists('\Elementor\Plugin')) {
        echo '<footer class="dakhl-elementor-footer-wrapper">';
        echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($elementor_footer_id);
        echo '</footer>';
    } else {
    ?>
    <footer class="dakhl-footer-wrapper dakhl-footer dk-footer">
        <div class="dakhl-container">
            <div class="dakhl-footer-box">
            <?php
            $f_custom_logo      = \Dakhl\Core\Helper::get_option('footer_desktop_custom_logo', '0');
            $f_logo_img         = \Dakhl\Core\Helper::get_option('footer_desktop_logo_img', '');
            $f_logo_height      = intval(\Dakhl\Core\Helper::get_option('footer_desktop_logo_height', '30'));
            $f_phone_text       = \Dakhl\Core\Helper::get_option('footer_desktop_phone_text', 'تلفن پشتیبانی: ۶۱۹۳۰۰۰۰ - ۰۲۱');
            $f_hours_text       = \Dakhl\Core\Helper::get_option('footer_desktop_hours_text', '۷ روز هفته، ۲۴ ساعته پاسخگوی شما هستیم');
            $f_btt_enable       = \Dakhl\Core\Helper::get_option('footer_desktop_back_to_top_enable', '1');
            $f_btt_text         = \Dakhl\Core\Helper::get_option('footer_desktop_back_to_top_text', 'بازگشت به بالا');
            $f_features_enable      = \Dakhl\Core\Helper::get_option('footer_desktop_features_enable', '1');
            $f_features_hover_color = \Dakhl\Core\Helper::get_option('footer_desktop_features_hover_color', '#ef4056');
            $f_features_json        = \Dakhl\Core\Helper::get_option('footer_desktop_features_items', '');
            $f_features_items   = !empty($f_features_json) ? json_decode($f_features_json, true) : [];
            if (empty($f_features_items) || !is_array($f_features_items)) {
                $f_features_items = [
                    ['title' => 'امکان تحویل اکسپرس', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-truck-side', 'image' => ''],
                    ['title' => '۷ روز هفته، ۲۴ ساعته', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-headset', 'image' => ''],
                    ['title' => 'امکان پرداخت در محل', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-credit-card', 'image' => ''],
                    ['title' => 'هفت روز ضمانت بازگشت کالا', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-undo', 'image' => ''],
                    ['title' => 'ضمانت اصل بودن کالا', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-shield-check', 'image' => ''],
                ];
            }
            $f_newsletter_enable= \Dakhl\Core\Helper::get_option('footer_desktop_newsletter_enable', '1');
            $f_social_title     = \Dakhl\Core\Helper::get_option('footer_desktop_social_title', 'همراه ما باشید!');
            $f_social_json      = \Dakhl\Core\Helper::get_option('footer_desktop_social_items', '');
            $f_social_items     = !empty($f_social_json) ? json_decode($f_social_json, true) : [];
            if (empty($f_social_items) || !is_array($f_social_items)) {
                $f_social_items = [
                    ['title' => 'اینستاگرام', 'url' => 'https://instagram.com', 'icon' => 'instagram', 'color' => '#E1306C'],
                    ['title' => 'توییتر / X', 'url' => 'https://twitter.com', 'icon' => 'twitter', 'color' => '#1DA1F2'],
                    ['title' => 'لینکدین', 'url' => 'https://linkedin.com', 'icon' => 'linkedin', 'color' => '#0A66C2'],
                    ['title' => 'یوتیوب', 'url' => 'https://youtube.com', 'icon' => 'youtube', 'color' => '#FF0000'],
                ];
            }
            $f_news_title       = \Dakhl\Core\Helper::get_option('footer_desktop_newsletter_title', 'با ثبت ایمیل، از جدیدترین تخفیف‌ها باخبر شوید');
            $f_badges_enable    = \Dakhl\Core\Helper::get_option('footer_desktop_badges_enable', '1');
            $f_badges_json      = \Dakhl\Core\Helper::get_option('footer_desktop_badges_items', '');
            $f_badges_items     = \Dakhl\Core\Helper::safe_json_decode($f_badges_json);
            if (empty($f_badges_items) || !is_array($f_badges_items)) {
                $f_badges_items = [
                    ['title' => 'اینماد', 'type' => 'html', 'html' => '', 'image' => '', 'link' => ''],
                    ['title' => 'ساماندهی', 'type' => 'html', 'html' => '', 'image' => '', 'link' => ''],
                    ['title' => 'عضو اتحادیه کسب‌وکارهای مجازی', 'type' => 'html', 'html' => '', 'image' => '', 'link' => ''],
                ];
            }
            $f_seo_enable       = \Dakhl\Core\Helper::get_option('footer_desktop_seo_enable', '1');
            $f_seo_title        = \Dakhl\Core\Helper::get_option('footer_desktop_seo_title', 'فروشگاه اینترنتی، بررسی، انتخاب و خرید آنلاین');
            $f_seo_text         = \Dakhl\Core\Helper::get_option('footer_desktop_seo_text', 'یک خرید اینترنتی مطمئن، نیازمند فروشگاهی است که بتواند کالاهایی متنوع، باکیفیت و دارای قیمت مناسب را در مدت زمانی کوتاه به دست مشتریان خود برساند و ضمانت بازگشت کالا هم داشته باشد؛ ویژگی‌هایی که فروشگاه ما سال‌هاست بر روی آن‌ها کار کرده و توانسته از این طریق مشتریان ثابت خود را داشته باشد.');
            $f_copyright        = \Dakhl\Core\Helper::get_option('footer_copyright', 'تمامی حقوق مادی و معنوی برای این وب‌سایت محفوظ است.');
            
            $f_pwa_enable       = \Dakhl\Core\Helper::get_option('footer_pwa_enable', '1');
            $f_pwa_title        = \Dakhl\Core\Helper::get_option('footer_pwa_title', 'خرید سریع‌تر');
            $f_pwa_subtitle     = \Dakhl\Core\Helper::get_option('footer_pwa_subtitle', 'تخفیف‌های ویژه');
            $f_pwa_bazaar_url   = \Dakhl\Core\Helper::get_option('footer_pwa_bazaar_url', '');
            $f_pwa_myket_url    = \Dakhl\Core\Helper::get_option('footer_pwa_myket_url', '');
            $f_pwa_icon_id      = intval(\Dakhl\Core\Helper::get_option('pwa_icon_id', 0));
            $f_pwa_icon         = $f_pwa_icon_id > 0 ? wp_get_attachment_image_url($f_pwa_icon_id, 'thumbnail') : '';

            // Mobile footer options
            $f_mob_contact_enable = \Dakhl\Core\Helper::get_option('footer_mobile_contact_enable', '1');
            $f_mob_contact_title  = \Dakhl\Core\Helper::get_option('footer_mobile_contact_title', 'تماس با پشتیبانی');
            $f_mob_contact_sub    = \Dakhl\Core\Helper::get_option('footer_mobile_contact_subtitle', '۷ روز هفته، ۲۴ ساعت');
            $f_mob_contact_phone  = \Dakhl\Core\Helper::get_option('footer_mobile_contact_phone', '02161930000');
            $f_mob_contact_btn    = \Dakhl\Core\Helper::get_option('footer_mobile_contact_btn_text', 'تماس');
            ?>

            <!-- Top Section: Logo, phone, back to top -->
            <div class="dk-footer-top">
                <div class="dk-footer-top-right">
                    <div class="dk-footer-logo">
                        <a href="<?php echo esc_url(home_url('/')); ?>" rel="home" class="dk-footer-logo-link">
                            <?php if (!empty($f_logo_img)) : ?>
                                <img src="<?php echo esc_url($f_logo_img); ?>" alt="<?php bloginfo('name'); ?>" style="height: <?php echo $f_logo_height ? $f_logo_height : 30; ?>px; max-height: <?php echo $f_logo_height ? $f_logo_height : 30; ?>px; width: auto; object-fit: contain;">
                            <?php elseif (has_custom_logo()) : 
                                $custom_logo_id = get_theme_mod('custom_logo');
                                $logo_src = wp_get_attachment_image_src($custom_logo_id, 'full');
                                if ($logo_src) : ?>
                                    <img src="<?php echo esc_url($logo_src[0]); ?>" alt="<?php bloginfo('name'); ?>" style="height: <?php echo $f_logo_height ? $f_logo_height : 30; ?>px; max-height: <?php echo $f_logo_height ? $f_logo_height : 30; ?>px; width: auto; object-fit: contain;">
                                <?php else : 
                                    the_custom_logo();
                                endif;
                            else : ?>
                                <h2 class="site-title"><?php bloginfo('name'); ?></h2>
                            <?php endif; ?>
                        </a>
                    </div>
                    <div class="dk-footer-contact-info desktop-contact">
                        <?php if (!empty($f_phone_text)) : ?>
                            <div class="dk-footer-contact-pill phone-pill">
                                <span class="pill-icon">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                </span>
                                <span><?php echo esc_html($f_phone_text); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($f_hours_text)) : ?>
                            <div class="dk-footer-contact-pill hours-pill">
                                <span class="pill-icon">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                </span>
                                <span><?php echo esc_html($f_hours_text); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($f_mob_contact_enable === '1') : ?>
                    <div class="dk-footer-contact-info mobile-contact">
                        <div class="mobile-contact-right">
                            <div class="mobile-contact-icon">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="22"></line></svg>
                            </div>
                            <div class="mobile-contact-texts">
                                <strong><?php echo esc_html($f_mob_contact_title); ?></strong>
                                <span><?php echo esc_html($f_mob_contact_sub); ?></span>
                            </div>
                        </div>
                        <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $f_mob_contact_phone)); ?>" class="mobile-call-btn"><?php echo esc_html($f_mob_contact_btn); ?></a>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($f_btt_enable === '1') : ?>
                <div class="dk-footer-top-left">
                    <button class="dk-back-to-top" onclick="window.scrollTo({top: 0, behavior: 'smooth'});" aria-label="بازگشت به بالای صفحه">
                        <span><?php echo esc_html(!empty($f_btt_text) ? $f_btt_text : 'بازگشت به بالا'); ?></span>
                        <span class="btt-arrow-icon">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 15l-6-6-6 6"/></svg>
                        </span>
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <!-- Features Bar: Trust & Benefits (Compact & Sleek Bar) -->
            <?php if ($f_features_enable === '1' && !empty($f_features_items) && is_array($f_features_items)) : ?>
            <div class="dk-footer-features">
                <?php foreach ($f_features_items as $f_item) : 
                    $f_title      = isset($f_item['title']) ? trim($f_item['title']) : '';
                    if (empty($f_title)) continue;
                    $f_link       = !empty($f_item['link']) ? $f_item['link'] : '';
                    $f_icon_type  = isset($f_item['icon_type']) ? $f_item['icon_type'] : 'icon';
                    $f_icon       = isset($f_item['icon']) ? $f_item['icon'] : 'fi-sr-shield-check';
                    $f_image      = isset($f_item['image']) ? $f_item['image'] : '';
                    $f_item_hover = !empty($f_item['hover_color']) ? $f_item['hover_color'] : $f_features_hover_color;
                    $has_link     = !empty($f_link) && $f_link !== '#';
                    $tag          = $has_link ? 'a' : 'div';
                    $attr         = $has_link ? 'href="' . esc_url($f_link) . '"' : '';
                ?>
                <<?php echo $tag; ?> <?php echo $attr; ?> class="dk-feature-item" style="--dk-item-hover: <?php echo esc_attr($f_item_hover); ?>;">
                    <div class="feature-icon">
                        <?php if ($f_icon_type === 'image' && !empty($f_image)) : ?>
                            <img src="<?php echo esc_url($f_image); ?>" alt="<?php echo esc_attr($f_title); ?>" loading="lazy" decoding="async">
                        <?php else : ?>
                            <?php echo \Dakhl\Core\Helper::get_icon($f_icon); ?>
                        <?php endif; ?>
                    </div>
                    <span class="feature-item-title"><?php echo esc_html($f_title); ?></span>
                </<?php echo $tag; ?>>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Mobile App PWA Banner Section -->
            <?php if ($f_pwa_enable === '1') : ?>
            <div class="dk-footer-contact-info dk-footer-app-banner">
                <div class="mobile-contact-right">
                    <div class="mobile-contact-icon dk-footer-app-icon">
                        <?php if (!empty($f_pwa_icon)) : ?>
                            <img src="<?php echo esc_url($f_pwa_icon); ?>" alt="<?php echo esc_attr($f_pwa_title); ?>" width="40" height="40" style="width:100%;height:100%;border-radius:50%;object-fit:cover;display:block;">
                        <?php else : ?>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
                        <?php endif; ?>
                    </div>
                    <div class="mobile-contact-texts">
                        <strong><?php echo esc_html($f_pwa_title); ?></strong>
                        <span><?php echo esc_html($f_pwa_subtitle); ?></span>
                    </div>
                </div>

                <div class="dk-app-banner-actions">
                    <button type="button" class="mobile-call-btn dk-footer-app-btn dk-pwa-install-trigger" id="dk-footer-pwa-install">
                        نصب
                    </button>

                    <?php if (!empty($f_pwa_bazaar_url)) : ?>
                        <a href="<?php echo esc_url($f_pwa_bazaar_url); ?>" target="_blank" rel="noopener noreferrer" class="mobile-call-btn dk-app-market-btn" title="دریافت از کافه بازار">
                            کافه بازار
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($f_pwa_myket_url)) : ?>
                        <a href="<?php echo esc_url($f_pwa_myket_url); ?>" target="_blank" rel="noopener noreferrer" class="mobile-call-btn dk-app-market-btn" title="دریافت از مایکت">
                            مایکت
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Widgets and Social Section -->
            <div class="dk-footer-middle">
                <?php
                $active_columns = 0;
                $active_sidebars = [];
                for ($i = 1; $i <= 3; $i++) {
                    if (is_active_sidebar('footer-column-' . $i)) {
                        $active_columns++;
                        $active_sidebars[] = $i;
                    }
                }
                ?>
                <?php if ($active_columns > 0) : ?>
                <div class="dk-footer-widgets columns-<?php echo $active_columns; ?>">
                    <?php foreach ($active_sidebars as $i) : ?>
                        <div class="dk-footer-widget-col">
                            <?php dynamic_sidebar('footer-column-' . $i); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php else : ?>
                <div class="dk-footer-widgets columns-3">
                    <!-- Default placeholders if no widgets are active -->
                    <?php for ($i = 1; $i <= 3; $i++) : ?>
                        <div class="dk-footer-widget-col">
                            <h4 class="footer-widget-title">ستون فوتر <?php echo $i; ?></h4>
                            <ul>
                                <li><a href="#">لینک نمونه ۱</a></li>
                                <li><a href="#">لینک نمونه ۲</a></li>
                                <li><a href="#">لینک نمونه ۳</a></li>
                            </ul>
                        </div>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($f_newsletter_enable === '1') : ?>
                <div class="dk-footer-social-newsletter">
                    <div class="dk-footer-social">
                        <h4><?php echo esc_html($f_social_title); ?></h4>
                        <?php if (!empty($f_social_items) && is_array($f_social_items)) : ?>
                        <div class="dk-social-links">
                            <?php foreach ($f_social_items as $s_item) : 
                                $s_title = isset($s_item['title']) ? $s_item['title'] : '';
                                $s_url   = !empty($s_item['url']) ? $s_item['url'] : '#';
                                $s_icon  = isset($s_item['icon']) ? $s_item['icon'] : 'instagram';
                                $s_color = isset($s_item['color']) ? $s_item['color'] : '';
                            ?>
                            <a href="<?php echo esc_url($s_url); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr($s_title); ?>" <?php if (!empty($s_color)) : ?>style="--dk-social-color: <?php echo esc_attr($s_color); ?>; color: <?php echo esc_attr($s_color); ?>;"<?php endif; ?>>
                                <?php echo \Dakhl\Core\Helper::get_icon($s_icon); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="dk-footer-newsletter">
                        <h4><?php echo esc_html($f_news_title); ?></h4>
                        <form action="#" method="post" class="dk-newsletter-form" id="dakhl-newsletter-form">
                            <div class="dk-newsletter-input-group">
                                <input type="email" name="dakhl_newsletter_email" class="dk-newsletter-email-input" placeholder="ایمیل شما" required>
                                <button type="submit" class="dk-newsletter-submit-btn">
                                    <span class="btn-text">ثبت</span>
                                    <span class="btn-spinner" style="display: none; width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.4); border-top-color: #fff; border-radius: 50%; animation: dk-spin 0.8s linear infinite;"></span>
                                </button>
                            </div>
                            <div class="dk-newsletter-response-msg"></div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Bottom Section: Shortcodes and SEO Text -->
            <div class="dk-footer-bottom">
                <?php if ($f_seo_enable === '1' && (!empty($f_seo_title) || !empty($f_seo_text))) : ?>
                <div class="dk-footer-seo-box">
                    <div class="dk-seo-content">
                        <?php if (!empty($f_seo_title)) : ?>
                            <h1><?php echo esc_html($f_seo_title); ?></h1>
                        <?php endif; ?>
                        <?php if (!empty($f_seo_text)) : ?>
                            <p><?php echo nl2br(esc_html($f_seo_text)); ?></p>
                        <?php endif; ?>
                    </div>
                    <button class="dk-read-more-btn">مشاهده بیشتر <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg></button>
                </div>
                <?php endif; ?>

                <?php if ($f_badges_enable === '1' && !empty($f_badges_items) && is_array($f_badges_items)) : ?>
                <div class="dk-footer-shortcodes">
                    <?php foreach ($f_badges_items as $b_idx => $b_item) : 
                        $b_title = isset($b_item['title']) ? $b_item['title'] : '';
                        $b_type  = isset($b_item['type']) ? $b_item['type'] : 'html';
                        $b_html  = isset($b_item['html']) ? wp_unslash($b_item['html']) : '';
                        $b_image = isset($b_item['image']) ? $b_item['image'] : '';
                        $b_link  = isset($b_item['link']) ? $b_item['link'] : '';
                    ?>
                        <?php if ($b_type === 'image' && !empty($b_image)) : ?>
                            <div class="dk-symbol dk-symbol-image" title="<?php echo esc_attr($b_title); ?>">
                                <?php if (!empty($b_link)) : ?>
                                    <a href="<?php echo esc_url($b_link); ?>" target="_blank" rel="noopener noreferrer">
                                        <img src="<?php echo esc_url($b_image); ?>" alt="<?php echo esc_attr($b_title); ?>">
                                    </a>
                                <?php else : ?>
                                    <img src="<?php echo esc_url($b_image); ?>" alt="<?php echo esc_attr($b_title); ?>">
                                <?php endif; ?>
                            </div>
                        <?php elseif (!empty($b_html)) : 
                            $clean_b_html = \Dakhl\Core\Helper::clean_badge_html($b_html);

                            // Ensure native lazy loading and async decoding on images without breaking src or self-closing tags
                            $processed_badge_html = preg_replace_callback('/<img\b([^>]*)>/i', function($matches) {
                                $raw_attrs = trim($matches[1]);
                                $is_self_closing = false;
                                if (substr($raw_attrs, -1) === '/') {
                                    $is_self_closing = true;
                                    $raw_attrs = trim(substr($raw_attrs, 0, -1));
                                }
                                if (stripos($raw_attrs, 'loading=') === false) {
                                    $raw_attrs .= ' loading="lazy"';
                                }
                                if (stripos($raw_attrs, 'decoding=') === false) {
                                    $raw_attrs .= ' decoding="async"';
                                }
                                return '<img ' . trim($raw_attrs) . ($is_self_closing ? ' />' : '>');
                            }, $clean_b_html);
                        ?>
                            <div class="dk-symbol dk-symbol-custom" title="<?php echo esc_attr($b_title); ?>">
                                <?php echo $processed_badge_html; ?>
                            </div>
                        <?php else : ?>
                            <div class="dk-symbol dk-symbol-placeholder"><?php echo esc_html(!empty($b_title) ? $b_title : 'نماد ' . ($b_idx + 1)); ?></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($f_copyright)) : ?>
            <div class="dk-footer-copyright">
                <p><?php echo esc_html($f_copyright); ?></p>
            </div>
            <?php endif; ?>
            </div><!-- .dakhl-footer-box -->
        </div><!-- .dakhl-container -->
    </footer>
    <?php } ?>

</div><!-- #page -->

<?php 
if ( \Dakhl\Core\Helper::is_mobile_bottom_nav_visible() ) {
    echo '<div id="dakhl-mobile-nav">';
    get_template_part('template-parts/mobile-nav'); 
    echo '</div>';
}
?>
<?php wp_footer(); ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobile Footer Accordion Logic (Robust Event Delegation)
    document.addEventListener('click', function(e) {
        if (window.innerWidth > 768 && !window.matchMedia('(max-width: 768px)').matches) return;
        const title = e.target.closest('.footer-widget-title, .widget-title, .widgettitle, .dk-footer-widget-col h2, .dk-footer-widget-col h3, .dk-footer-widget-col h4');
        if (!title) return;
        const widget = title.closest('.dk-footer-widget-col');
        if (!widget) return;
        
        e.preventDefault();
        const isActive = widget.classList.contains('active');
        
        // Close all other widget columns
        document.querySelectorAll('.dk-footer-widget-col').forEach(function(w) {
            w.classList.remove('active');
        });
        
        // Toggle current
        if (!isActive) {
            widget.classList.add('active');
        }
    });

    // SEO Text Read More Logic
    const seoBox = document.querySelector('.dk-footer-seo-box');
    const readMoreBtn = document.querySelector('.dk-read-more-btn');
    
    if (seoBox && readMoreBtn) {
        readMoreBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const isExpanded = seoBox.classList.toggle('expanded');
            const content = seoBox.querySelector('.dk-seo-content');
            if (content) content.classList.toggle('expanded', isExpanded);
            readMoreBtn.classList.toggle('expanded', isExpanded);
            const arrowSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
            readMoreBtn.innerHTML = (isExpanded ? 'مشاهده کمتر' : 'مشاهده بیشتر') + ' ' + arrowSvg;
        });
    }

    let savedScrollY = 0;
    function lockBodyScroll() {
        if (!document.body.classList.contains('dakhl-modal-open')) {
            savedScrollY = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
            document.body.classList.add('dakhl-modal-open');
            document.documentElement.classList.add('dakhl-modal-open');
            document.body.style.top = `-${savedScrollY}px`;
        }
    }

    function unlockBodyScroll() {
        if (document.body.classList.contains('dakhl-modal-open')) {
            document.body.classList.remove('dakhl-modal-open');
            document.documentElement.classList.remove('dakhl-modal-open');
            document.body.style.top = '';
            window.scrollTo(0, savedScrollY);
        }
    }

    function openMobileFilters() {
        const filterSidebar = document.querySelector('.dakhl-shop-layout aside.dakhl-shop-sidebar');
        const filterOverlay = document.querySelector('.dakhl-sidebar-overlay');
        if (filterSidebar && filterOverlay) {
            filterSidebar.classList.add('active');
            filterOverlay.classList.add('active');
            lockBodyScroll();
        }
    }

    function closeMobileFilters() {
        const filterSidebar = document.querySelector('.dakhl-shop-layout aside.dakhl-shop-sidebar');
        const filterOverlay = document.querySelector('.dakhl-sidebar-overlay');
        const currentSpecificModal = document.querySelector('.dakhl-specific-filter-modal');
        if (filterSidebar && filterOverlay) {
            filterSidebar.classList.remove('active');
            if (!currentSpecificModal || !currentSpecificModal.classList.contains('active')) {
                filterOverlay.classList.remove('active');
                unlockBodyScroll();
            }
        }
    }

    let specificModal = document.querySelector('.dakhl-specific-filter-modal');
    if (!specificModal) {
        specificModal = document.createElement('div');
        specificModal.className = 'dakhl-specific-filter-modal';
        specificModal.innerHTML = `
            <div class="dakhl-sidebar-header-mobile">
                <span class="dakhl-specific-modal-close dakhl-sidebar-close">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </span>
                <h3 class="dakhl-specific-modal-title"></h3>
            </div>
            <div class="dakhl-sidebar-inner dakhl-specific-modal-inner"></div>
            <div class="dakhl-sidebar-footer-mobile">
                <button class="dakhl-apply-specific-filter-btn dakhl-apply-filters-btn">مشاهده کالاها</button>
                <button class="dakhl-clear-specific-filter-btn">حذف فیلتر</button>
            </div>
        `;
        document.body.appendChild(specificModal);
    }
    
    const specificModalInner = specificModal.querySelector('.dakhl-specific-modal-inner');
    const specificModalTitle = specificModal.querySelector('.dakhl-specific-modal-title');

    let currentActiveWidget = null;
    let currentOriginalParent = null;
    let pendingFilterAction = null;

    function closeSpecificModal() {
        if (currentActiveWidget && currentOriginalParent) {
            currentActiveWidget.querySelectorAll('.temp-chosen').forEach(el => el.classList.remove('temp-chosen'));
            currentOriginalParent.appendChild(currentActiveWidget);
            const titleEl = currentOriginalParent.querySelector('.widget-title');
            if (titleEl && titleEl.classList.contains('closed')) {
                currentActiveWidget.style.display = 'none';
            } else {
                currentActiveWidget.style.display = 'block';
            }
        }
        specificModal.classList.remove('active');
        if (specificModalInner) specificModalInner.innerHTML = '';
        const currentOverlay = document.querySelector('.dakhl-sidebar-overlay');
        const mainShopSidebar = document.querySelector('.dakhl-shop-layout aside.dakhl-shop-sidebar');
        if (currentOverlay && (!mainShopSidebar || !mainShopSidebar.classList.contains('active'))) {
            currentOverlay.classList.remove('active');
            unlockBodyScroll();
        }
        currentActiveWidget = null;
        currentOriginalParent = null;
        pendingFilterAction = null;
        const modalFooter = specificModal.querySelector('.dakhl-sidebar-footer-mobile');
        if (modalFooter) modalFooter.style.display = 'flex';
    }

    function updateActiveFilterBadges() {
        let totalActive = 0;
        const pills = document.querySelectorAll('.dakhl-mobile-widget-pill');
        pills.forEach(pill => {
            const title = pill.querySelector('span').textContent.trim();
            let isActive = false;
            const widgetsList = document.querySelectorAll('.dakhl-sidebar-inner:not(.dakhl-specific-modal-inner) .widget, .dakhl-moved-widget-content');
            widgetsList.forEach(w => {
                const wTitleEl = w.querySelector('.widget-title');
                const wTitle = wTitleEl ? (wTitleEl.innerText || wTitleEl.textContent).trim() : '';
                if (wTitle === title || w.getAttribute('data-title') === title) {
                    if (w.querySelector('.chosen, .current-cat') || w.querySelector('input[type="checkbox"]:checked')) {
                        isActive = true;
                        if (wTitleEl) wTitleEl.classList.add('has-active-items');
                    } else if (w.classList.contains('widget_price_filter')) {
                        const minIn = w.querySelector('#min_price');
                        const maxIn = w.querySelector('#max_price');
                        if (minIn && maxIn) {
                            if (minIn.value !== minIn.getAttribute('data-min') || maxIn.value !== maxIn.getAttribute('data-max')) {
                                isActive = true;
                                if (wTitleEl) wTitleEl.classList.add('has-active-items');
                            }
                        }
                    } else {
                        if (wTitleEl) wTitleEl.classList.remove('has-active-items');
                    }
                    if (!w.hasAttribute('data-title')) w.setAttribute('data-title', title);
                }
            });
            if (isActive) { pill.classList.add('active-filter'); totalActive++; } else { pill.classList.remove('active-filter'); }
        });

        const activeSort = document.querySelector('.dakhl-sort-option.active');
        const sortPillSpan = document.querySelector('.dakhl-mobile-sort-toggle span');
        if (activeSort && sortPillSpan) {
            sortPillSpan.textContent = activeSort.textContent.trim();
            if (activeSort.getAttribute('data-sort') !== 'popularity') {
                document.querySelector('.dakhl-mobile-sort-toggle').classList.add('active-filter');
            } else {
                document.querySelector('.dakhl-mobile-sort-toggle').classList.remove('active-filter');
            }
        }

        const mainToggle = document.querySelector('.dakhl-mobile-filter-toggle');
        if (mainToggle) {
            let badge = mainToggle.querySelector('.dakhl-filter-badge');
            if (totalActive > 0) {
                if (!badge) { badge = document.createElement('span'); badge.className = 'dakhl-filter-badge'; mainToggle.appendChild(badge); }
                badge.textContent = '';
            } else if (badge) { badge.remove(); }
        }
    }

    function initDakhlMobileFilters() {
        const filterBar = document.querySelector('.dakhl-mobile-filter-bar');
        const filterSidebarInner = document.querySelector('.dakhl-shop-layout .dakhl-sidebar-inner');
        if (filterBar && filterSidebarInner) {
            filterBar.querySelectorAll('.dakhl-mobile-widget-pill').forEach(p => p.remove());
            const widgets = filterSidebarInner.querySelectorAll('.widget');
            widgets.forEach((widget) => {
                const titleElement = widget.querySelector('.widget-title');
                if (titleElement) {
                    const title = titleElement.innerText || titleElement.textContent;
                    const pillBtn = document.createElement('button');
                    pillBtn.className = 'dakhl-mobile-widget-pill';
                    const iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
                    pillBtn.innerHTML = `<span>${title}</span>${iconSvg}`;
                    filterBar.appendChild(pillBtn);
                }
            });
            updateActiveFilterBadges();
        }
    }

    setTimeout(initDakhlMobileFilters, 100);

    document.body.addEventListener('click', function(e) {
        const mainFilterToggle = e.target.closest('.dakhl-mobile-filter-toggle');
        if (mainFilterToggle) { openMobileFilters(); return; }
        
        const closeMainFilters = e.target.closest('.dakhl-sidebar-close, .dakhl-apply-filters-btn');
        if (closeMainFilters && !e.target.closest('.dakhl-specific-filter-modal')) { closeMobileFilters(); }
        
        const currentFilterOverlay = document.querySelector('.dakhl-sidebar-overlay');
        const currentSpecificModal = document.querySelector('.dakhl-specific-filter-modal');
        
        if (currentFilterOverlay && currentSpecificModal) {
            if (e.target === currentFilterOverlay && !currentSpecificModal.classList.contains('active')) { closeMobileFilters(); }
            if (e.target === currentFilterOverlay && currentSpecificModal.classList.contains('active')) { closeSpecificModal(); }
        }
        
        const specificCloseBtn = e.target.closest('.dakhl-specific-modal-close');
        if (specificCloseBtn) { closeSpecificModal(); return; }
        
        const clearBtn = e.target.closest('.dakhl-clear-specific-filter-btn');
        if (clearBtn) {
            if (currentActiveWidget) {
                currentActiveWidget.querySelectorAll('input[type="checkbox"]:checked').forEach(chk => chk.checked = false);
                currentActiveWidget.querySelectorAll('.temp-chosen').forEach(el => el.classList.remove('temp-chosen'));
                
                if (currentActiveWidget.classList.contains('widget_price_filter') || currentActiveWidget.classList.contains('is-price-filter')) {
                    const minInput = currentActiveWidget.querySelector('#min_price');
                    const maxInput = currentActiveWidget.querySelector('#max_price');
                    if (minInput && maxInput) {
                        const minData = minInput.getAttribute('data-min') || 0;
                        const maxData = maxInput.getAttribute('data-max') || 10000;
                        minInput.value = minData;
                        maxInput.value = maxData;
                        
                        const cMin = currentActiveWidget.querySelector('.dakhl-custom-min-price');
                        const cMax = currentActiveWidget.querySelector('.dakhl-custom-max-price');
                        if (cMin) cMin.value = Number(minData).toLocaleString('fa-IR');
                        if (cMax) cMax.value = Number(maxData).toLocaleString('fa-IR');
                        
                        if (typeof jQuery !== 'undefined') {
                            const $slider = jQuery(currentActiveWidget).find('.price_slider');
                            if ($slider.length && $slider.hasClass('ui-slider')) {
                                $slider.slider('values', [parseFloat(minData), parseFloat(maxData)]);
                            }
                            jQuery(document.body).trigger('price_slider_updated');
                            jQuery(minInput.closest('form')).trigger('submit');
                        }
                        closeSpecificModal();
                        return;
                    }
                }
                
                // Categories
                if (currentActiveWidget.classList.contains('widget_product_categories')) {
                    let url = new URL(window.location.href);
                    if (url.pathname.includes('/product-category/')) {
                        url.pathname = url.pathname.replace(/\/product-category\/[^\/]+\/?/, '/shop/');
                    }
                    url.searchParams.delete('product_cat');
                    closeSpecificModal();
                    if (typeof window.performShopAjaxFilter === 'function') {
                        window.performShopAjaxFilter(url.toString());
                    } else {
                        window.location.href = url.toString();
                    }
                    return;
                }
                
                // Attributes
                let paramNameToRemove = null;
                const links = currentActiveWidget.querySelectorAll('a');
                for (let link of links) {
                    if (link.href && link.href.includes('filter_')) {
                        const urlParams = new URL(link.href).searchParams;
                        for (let [key, value] of urlParams.entries()) {
                            if (key.startsWith('filter_')) {
                                paramNameToRemove = key;
                                break;
                            }
                        }
                    }
                    if (paramNameToRemove) break;
                }
                
                if (paramNameToRemove) {
                    let url = new URL(window.location.href);
                    url.searchParams.delete(paramNameToRemove);
                    url.searchParams.delete('query_type_' + paramNameToRemove.replace('filter_', ''));
                    closeSpecificModal();
                    if (typeof window.performShopAjaxFilter === 'function') {
                        window.performShopAjaxFilter(url.toString());
                    } else {
                        window.location.href = url.toString();
                    }
                    return;
                }
                
                // Fallback
                const chosenLink = currentActiveWidget.querySelector('.chosen a, .current-cat a');
                if (chosenLink) {
                    closeSpecificModal();
                    if (typeof window.performShopAjaxFilter === 'function') {
                        window.performShopAjaxFilter(chosenLink.href);
                    } else {
                        window.location.href = chosenLink.href;
                    }
                    return;
                }
                
                pendingFilterAction = 'reset';
                closeSpecificModal(); // If nothing to clear, just close
            }
            return;
        }

        const applySpecificBtn = e.target.closest('.dakhl-apply-specific-filter-btn');
        if (applySpecificBtn) {
            e.preventDefault();
            if (pendingFilterAction) {
                if (typeof pendingFilterAction === 'string' && pendingFilterAction !== 'reset') { window.location.href = pendingFilterAction; } 
                else if (pendingFilterAction === 'reset') {
                    const form = currentActiveWidget.querySelector('form');
                    if (form) form.submit(); else window.location.href = window.location.pathname;
                } else if (typeof pendingFilterAction === 'object') { pendingFilterAction.click(); }
            } else {
                const form = currentOriginalParent ? currentOriginalParent.closest('form') : null;
                if (form) form.submit(); else closeSpecificModal();
            }
            return;
        }

        const pillBtn = e.target.closest('.dakhl-mobile-widget-pill');
        if (pillBtn) {
            const title = pillBtn.querySelector('span').textContent.trim();
            const widgets = document.querySelectorAll('.dakhl-shop-layout .dakhl-sidebar-inner .widget');
            widgets.forEach(widget => {
                const wTitleEl = widget.querySelector('.widget-title');
                const wTitle = wTitleEl ? (wTitleEl.innerText || wTitleEl.textContent).trim() : '';
                if (wTitle === title) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'dakhl-moved-widget-content';
                    wrapper.setAttribute('data-title', title);
                    Array.from(widget.children).forEach(el => { 
                        if (!el.classList.contains('widget-title')) {
                            el.style.display = '';
                            wrapper.appendChild(el); 
                        }
                    });
                    if (widget.classList.contains('widget_price_filter')) {
                        wrapper.classList.add('is-price-filter');
                    }
                    currentActiveWidget = wrapper; currentOriginalParent = widget;
                    specificModalTitle.textContent = title;
                    specificModalInner.innerHTML = ''; specificModalInner.appendChild(wrapper);
                const currentOverlay = document.querySelector('.dakhl-sidebar-overlay');
                specificModal.classList.add('active'); 
                if (currentOverlay) currentOverlay.classList.add('active'); 
                lockBodyScroll();
                if (widget.classList.contains('widget_price_filter') && typeof jQuery !== 'undefined') {
                    setTimeout(() => {
                        const $slider = jQuery(wrapper).find('.price_slider');
                        const $minInput = jQuery(wrapper).find('#min_price');
                        const $maxInput = jQuery(wrapper).find('#max_price');
                        
                        if ($slider.length && typeof jQuery.ui !== 'undefined' && typeof jQuery.ui.slider !== 'undefined') {
                            if ($slider.hasClass('ui-slider')) $slider.slider('destroy');
                            
                            const minData = parseFloat($minInput.attr('data-min')) || 0;
                            const maxData = parseFloat($maxInput.attr('data-max')) || 10000;
                            const minVal = parseFloat($minInput.val()) || minData;
                            const maxVal = parseFloat($maxInput.val()) || maxData;
                            
                            $slider.slider({
                                range: true,
                                animate: true,
                                min: minData,
                                max: maxData,
                                values: [ minVal, maxVal ],
                                slide: function( event, ui ) {
                                    $minInput.val( ui.values[0] );
                                    $maxInput.val( ui.values[1] );
                                    const cMin = wrapper.querySelector('.dakhl-custom-min-price');
                                    const cMax = wrapper.querySelector('.dakhl-custom-max-price');
                                    if(cMin) cMin.value = Number(ui.values[0]).toLocaleString('fa-IR');
                                    if(cMax) cMax.value = Number(ui.values[1]).toLocaleString('fa-IR');
                                    jQuery(document.body).trigger('price_slider_slide', [ ui.values[0], ui.values[1] ]);
                                },
                                change: function( event, ui ) {
                                    jQuery(document.body).trigger('price_slider_change', [ ui.values[0], ui.values[1] ]);
                                    $slider.closest('form').trigger('submit');
                                }
                            });
                        }
                    }, 50);
                }
            }
        });
        return;
    }

    const sortToggle = e.target.closest('.dakhl-mobile-sort-toggle');
    if (sortToggle) {
        e.preventDefault(); e.stopPropagation();
        specificModalTitle.textContent = 'مرتب سازی';
        const sortMenu = document.querySelector('.dakhl-sort-menu');
        if (sortMenu) {
            const sortMenuClone = sortMenu.cloneNode(true);
            sortMenuClone.classList.add('dakhl-mobile-sort-menu-active');
            
            currentActiveWidget = sortMenuClone;
            currentOriginalParent = null; 
            
            specificModalInner.innerHTML = '';
            specificModalInner.appendChild(sortMenuClone);
            
            if (specificModal.querySelector('.dakhl-sidebar-footer-mobile')) {
                specificModal.querySelector('.dakhl-sidebar-footer-mobile').style.display = 'none';
            }
            
            const currentOverlay = document.querySelector('.dakhl-sidebar-overlay');
            specificModal.classList.add('active');
            if (currentOverlay) currentOverlay.classList.add('active');
            lockBodyScroll();
        }
        return;
    }

    });

    // Intercept clicks on links inside specific modal
    if (specificModalInner) {
        specificModalInner.addEventListener('click', function(e) {
            // Sort Option Click
            const sortOption = e.target.closest('.dakhl-sort-option');
            if (sortOption) {
                const allOptions = specificModalInner.querySelectorAll('.dakhl-sort-option');
                allOptions.forEach(opt => opt.classList.remove('active', 'temp-chosen'));
                sortOption.classList.add('active');
                
                setTimeout(closeSpecificModal, 50);
                return;
            }

            // Other Links (Auto-apply via AJAX)
            const link = e.target.closest('a');
            if (link && link.href && link.href.indexOf('#') === -1 && link.closest('li')) {
                e.preventDefault();
                e.stopPropagation();
                
                const url = link.href;
                
                // Close modal first to restore DOM structure so AJAX can safely replace it
                closeSpecificModal();
                
                // Navigate to filter URL via smooth AJAX
                if (typeof window.performShopAjaxFilter === 'function') {
                    window.performShopAjaxFilter(url);
                } else {
                    window.location.href = url;
                }
            }
        }, true);
    }

    // Initialize Custom Price UI globally for all price widgets
    function initAllCustomPriceUIs() {
        document.querySelectorAll('.widget_price_filter').forEach(widget => {
            const existingCustom = widget.querySelector('.dakhl-custom-price-ui');
            if (!existingCustom) {
                const minInput = widget.querySelector('#min_price');
                const maxInput = widget.querySelector('#max_price');
                if (minInput && maxInput) {
                    const customPriceUI = document.createElement('div');
                    customPriceUI.className = 'dakhl-custom-price-ui';
                    customPriceUI.innerHTML = `<div class="dakhl-price-inputs"><div class="dakhl-price-box"><span class="dakhl-price-label">از</span><div class="dakhl-price-input-wrap"><input type="text" class="dakhl-custom-min-price" value="${Number(minInput.value || minInput.getAttribute('data-min')).toLocaleString('fa-IR')}" placeholder="۰"><span class="currency">تومان</span></div></div><div class="dakhl-price-box"><span class="dakhl-price-label">تا</span><div class="dakhl-price-input-wrap"><input type="text" class="dakhl-custom-max-price" value="${Number(maxInput.value || maxInput.getAttribute('data-max')).toLocaleString('fa-IR')}" placeholder="۰"><span class="currency">تومان</span></div></div></div>`;
                    
                    const sliderWrapper = widget.querySelector('.price_slider_wrapper');
                    if (sliderWrapper) {
                        sliderWrapper.insertBefore(customPriceUI, sliderWrapper.firstChild);
                    } else {
                        widget.appendChild(customPriceUI);
                    }
                    
                    customPriceUI.querySelector('.dakhl-custom-min-price').addEventListener('change', (e) => { minInput.value = e.target.value.replace(/\D/g, ''); jQuery(document.body).trigger('price_slider_updated'); jQuery(minInput.closest('form')).trigger('submit'); });
                    customPriceUI.querySelector('.dakhl-custom-max-price').addEventListener('change', (e) => { maxInput.value = e.target.value.replace(/\D/g, ''); jQuery(document.body).trigger('price_slider_updated'); jQuery(maxInput.closest('form')).trigger('submit'); });
                }
            }
        });
    }
    
    // Expose functions globally for AJAX filter engine
    window.initDakhlMobileFilters = initDakhlMobileFilters;
    window.initAllCustomPriceUIs = initAllCustomPriceUIs;
    
    // Run initialization
    initAllCustomPriceUIs();
    // Also run it when AJAX finishes, just in case WooCommerce reloads the widget
    if (typeof jQuery !== 'undefined') {
        jQuery(document).on('ajaxComplete', function() {
            setTimeout(initAllCustomPriceUIs, 100);
        });
        
        // Sync custom inputs when standard WooCommerce slider is dragged
        jQuery(document.body).on('price_slider_slide', function(e, min, max) {
            document.querySelectorAll('.dakhl-custom-min-price').forEach(el => {
                if (el) el.value = Number(min).toLocaleString('fa-IR');
            });
            document.querySelectorAll('.dakhl-custom-max-price').forEach(el => {
                if (el) el.value = Number(max).toLocaleString('fa-IR');
            });
        });
        
        // Auto-submit form when slider is released
        jQuery(document.body).on('price_slider_change', function(e, min, max) {
            const form = jQuery('.widget_price_filter form');
            if (form.length) form.trigger('submit');
        });
    }

});
</script>

</body>
</html>
