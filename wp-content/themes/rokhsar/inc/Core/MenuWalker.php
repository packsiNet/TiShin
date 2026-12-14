<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Custom Walker for Dakhl Theme Navigation
 * Adds support for Tabbed Mega Menus (Digikala Style)
 */
class MenuWalker extends \Walker_Nav_Menu {

    private $is_mega_menu = false;

    public function start_lvl(&$output, $depth = 0, $args = null) {
        $indent = str_repeat("\t", $depth);
        $classes = array('sub-menu');
        $is_mobile = (isset($args->menu_class) && strpos($args->menu_class, 'dakhl-mobile-menu-list') !== false);

        // Add specific classes based on depth for mega menu (Desktop only)
        if ($this->is_mega_menu && !$is_mobile) {
            if ($depth === 0) {
                $classes[] = 'dakhl-mega-menu-container'; // Main dropdown container
                if (\Dakhl\Core\Helper::get_option('mega_menu_banner_enable', '') === '1') {
                    $classes[] = 'has-global-banner';
                }
            } elseif ($depth === 1) {
                $classes[] = 'dakhl-mega-menu-panel'; // Panel for a specific tab
            }
        }

        $class_names = join(' ', apply_filters('nav_menu_submenu_css_class', $classes, $args, $depth));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';

        $output .= "\n{$indent}<ul$class_names>\n";
    }

    public function end_lvl(&$output, $depth = 0, $args = null) {
        $indent = str_repeat("\t", $depth);
        $is_mobile = (isset($args->menu_class) && strpos($args->menu_class, 'dakhl-mobile-menu-list') !== false);
        
        if ($depth === 0 && $this->is_mega_menu && !$is_mobile) {
            $banner_enabled = \Dakhl\Core\Helper::get_option('mega_menu_banner_enable', '');
            if ($banner_enabled === '1') {
                $banner_type = \Dakhl\Core\Helper::get_option('mega_menu_banner_type', 'gradient_card');
                
                if ($banner_type === 'image_banner') {
                    $banner_img = \Dakhl\Core\Helper::get_option('mega_menu_banner_image', '');
                    $banner_img_url = \Dakhl\Core\Helper::get_option('mega_menu_banner_image_url', '#');
                    if (!empty($banner_img)) {
                        $output .= '<div class="dakhl-mega-menu-global-banner is-image-banner">';
                        $output .= '<a href="' . esc_url($banner_img_url) . '" class="dakhl-mega-menu-image-link">';
                        $output .= '<img src="' . esc_url($banner_img) . '" alt="بنر مگامنو" class="dakhl-mega-banner-img">';
                        $output .= '</a>';
                        $output .= '</div>';
                    }
                } else {
                    $title     = \Dakhl\Core\Helper::get_option('mega_menu_banner_title', 'فروش ویژه فصل');
                    $subtitle  = \Dakhl\Core\Helper::get_option('mega_menu_banner_subtitle', 'تا ۷۰٪ تخفیف روی کالاهای منتخب');
                    $btn_text  = \Dakhl\Core\Helper::get_option('mega_menu_banner_link_text', 'مشاهده محصولات');
                    $btn_url   = \Dakhl\Core\Helper::get_option('mega_menu_banner_link_url', '#');
                    $gradient  = \Dakhl\Core\Helper::get_option('mega_menu_banner_gradient', 'theme');
                    $custom_gr = \Dakhl\Core\Helper::get_option('mega_menu_banner_custom_gradient', '');

                    $style_attr = '';
                    if ($gradient === 'custom' && !empty($custom_gr)) {
                        $style_attr = ' style="background: ' . esc_attr($custom_gr) . ' !important;"';
                    } elseif ($gradient === 'gold') {
                        $style_attr = ' style="background: linear-gradient(135deg, #FFB800 0%, #F59E0B 100%) !important;"';
                    } elseif ($gradient === 'aurora' || $gradient === 'sky') {
                        $style_attr = ' style="background: linear-gradient(135deg, #0284c7 0%, #38bdf8 100%) !important;"';
                    } elseif ($gradient === 'cyber') {
                        $style_attr = ' style="background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%) !important;"';
                    } elseif ($gradient === 'emerald') {
                        $style_attr = ' style="background: linear-gradient(135deg, #059669 0%, #10b981 100%) !important;"';
                    } elseif ($gradient === 'ocean') {
                        $style_attr = ' style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%) !important;"';
                    } elseif ($gradient === 'sunset') {
                        $style_attr = ' style="background: linear-gradient(135deg, #ea580c 0%, #f97316 100%) !important;"';
                    } elseif ($gradient === 'ruby') {
                        $style_attr = ' style="background: linear-gradient(135deg, #e11d48 0%, #be123c 100%) !important;"';
                    } elseif ($gradient === 'rose') {
                        $style_attr = ' style="background: linear-gradient(135deg, #db2777 0%, #f472b6 100%) !important;"';
                    } elseif ($gradient === 'coral') {
                        $style_attr = ' style="background: linear-gradient(135deg, #f43f5e 0%, #fb7185 100%) !important;"';
                    } elseif ($gradient === 'amber') {
                        $style_attr = ' style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%) !important;"';
                    } elseif ($gradient === 'teal') {
                        $style_attr = ' style="background: linear-gradient(135deg, #0d9488 0%, #2dd4bf 100%) !important;"';
                    } elseif ($gradient === 'lime') {
                        $style_attr = ' style="background: linear-gradient(135deg, #65a30d 0%, #84cc16 100%) !important;"';
                    } elseif ($gradient === 'orchid') {
                        $style_attr = ' style="background: linear-gradient(135deg, #c026d3 0%, #e879f9 100%) !important;"';
                    } elseif ($gradient === 'charcoal') {
                        $style_attr = ' style="background: linear-gradient(135deg, #1e293b 0%, #475569 100%) !important;"';
                    } elseif ($gradient === 'bronze') {
                        $style_attr = ' style="background: linear-gradient(135deg, #b45309 0%, #f59e0b 100%) !important;"';
                    } elseif ($gradient === 'indigo') {
                        $style_attr = ' style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%) !important;"';
                    } elseif ($gradient === 'violet') {
                        $style_attr = ' style="background: linear-gradient(135deg, #9333ea 0%, #c084fc 100%) !important;"';
                    } elseif ($gradient === 'tangerine') {
                        $style_attr = ' style="background: linear-gradient(135deg, #f97316 0%, #fb923c 100%) !important;"';
                    } elseif ($gradient === 'earth') {
                        $style_attr = ' style="background: linear-gradient(135deg, #78350f 0%, #a16207 100%) !important;"';
                    } elseif ($gradient === 'cyan') {
                        $style_attr = ' style="background: linear-gradient(135deg, #0891b2 0%, #38bdf8 100%) !important;"';
                    } elseif ($gradient === 'crimson') {
                        $style_attr = ' style="background: linear-gradient(135deg, #dc2626 0%, #f87171 100%) !important;"';
                    } elseif ($gradient === 'ochre') {
                        $style_attr = ' style="background: linear-gradient(135deg, #ca8a04 0%, #fde047 100%) !important;"';
                    } elseif ($gradient === 'galaxy') {
                        $style_attr = ' style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%) !important;"';
                    } elseif ($gradient === 'honey') {
                        $style_attr = ' style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%) !important;"';
                    } elseif ($gradient === 'lavender') {
                        $style_attr = ' style="background: linear-gradient(135deg, #a855f7 0%, #e879f9 100%) !important;"';
                    } elseif ($gradient === 'oxford') {
                        $style_attr = ' style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%) !important;"';
                    } elseif ($gradient === 'forest') {
                        $style_attr = ' style="background: linear-gradient(135deg, #15803d 0%, #4ade80 100%) !important;"';
                    } elseif ($gradient === 'aqua') {
                        $style_attr = ' style="background: linear-gradient(135deg, #06b6d4 0%, #38bdf8 100%) !important;"';
                    } elseif ($gradient === 'carbon') {
                        $style_attr = ' style="background: linear-gradient(135deg, #0f172a 0%, #334155 100%) !important;"';
                    } elseif ($gradient === 'espresso') {
                        $style_attr = ' style="background: linear-gradient(135deg, #713f12 0%, #a16207 100%) !important;"';
                    } elseif ($gradient === 'olive') {
                        $style_attr = ' style="background: linear-gradient(135deg, #4d7c0f 0%, #84cc16 100%) !important;"';
                    } elseif ($gradient === 'obsidian') {
                        $style_attr = ' style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%) !important;"';
                    } else {
                        $style_attr = ' style="background: linear-gradient(135deg, var(--dakhl-primary, #0284c7) 0%, var(--dakhl-secondary, #0369a1) 100%) !important;"';
                    }
                    
                    $output .= '<div class="dakhl-mega-menu-global-banner is-gradient-card"' . $style_attr . '>';
                    $output .= '<span class="mega-menu-banner-title">' . esc_html($title) . '</span>';
                    if (!empty($subtitle)) {
                        $output .= '<span class="mega-menu-banner-subtitle">' . esc_html($subtitle) . '</span>';
                    }
                    if (!empty($btn_text)) {
                        $output .= '<a href="' . esc_url($btn_url) . '" class="mega-menu-banner-btn">' . esc_html($btn_text) . '</a>';
                    }
                    $output .= '</div>';
                }
            }
        }
        $output .= "\n{$indent}</ul>\n";
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0) {
        $is_mobile = (isset($args->menu_class) && strpos($args->menu_class, 'dakhl-mobile-menu-list') !== false);
        if ($depth === 0) {
            $menu_style = get_post_meta($item->ID, '_dakhl_menu_style', true);
            $this->is_mega_menu = ($menu_style === 'mega' && !$is_mobile);
        }

        $indent = ($depth) ? str_repeat("\t", $depth) : '';

        $classes = empty($item->classes) ? array() : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;
        
        $menu_icon = get_post_meta($item->ID, '_dakhl_menu_icon', true);
        $is_cat_btn = ($depth === 0) ? get_post_meta($item->ID, '_dakhl_menu_is_category_btn', true) : '';
        $is_tracking_btn = ($depth === 0) ? get_post_meta($item->ID, '_dakhl_menu_is_tracking_btn', true) : '';
        $tracking_badge  = ($depth === 0) ? get_post_meta($item->ID, '_dakhl_menu_tracking_badge', true) : '';
        if ($tracking_badge === '') {
            $tracking_badge = __('مرسولات پستی رو مستقیم پیگیری کن', 'dakhl');
        }

        // Add mega menu container class to the parent li (Desktop only)
        if ($depth === 0 && $this->is_mega_menu && !$is_mobile) {
            $classes[] = 'dakhl-mega-menu-item';
            $classes[] = 'mega-menu';
        }

        if ($is_cat_btn === '1') {
            $classes[] = 'dakhl-menu-cat-btn-item';
            if (empty($menu_icon)) {
                $menu_icon = Helper::get_option('header_category_btn_icon', 'category');
            }
        } elseif ($is_tracking_btn === '1' && !$is_mobile) {
            $classes[] = 'dakhl-menu-post-tracking-item';
        }
        
        if ($depth === 1 && $this->is_mega_menu && !$is_mobile) {
            $classes[] = 'dakhl-mega-menu-tab';
        }

        $is_mega_col = ($depth === 2 && $this->is_mega_menu && !$is_mobile);
        $is_mega_sub = ($depth === 3 && $this->is_mega_menu && !$is_mobile);

        if ($is_mega_col) {
            $classes[] = 'dakhl-mega-col-card';
        }
        if ($is_mega_sub) {
            $classes[] = 'dakhl-mega-sub-item';
        }

        $args = apply_filters('nav_menu_item_args', $args, $item, $depth);
        $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args, $depth));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';

        $id = apply_filters('nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args, $depth);
        $id = $id ? ' id="' . esc_attr($id) . '"' : '';

        $output .= $indent . '<li' . $id . $class_names . '>';

        $atts = array();
        $atts['title']  = !empty($item->attr_title) ? $item->attr_title : '';
        $atts['target'] = !empty($item->target) ? $item->target : '';
        if ('_blank' === $item->target && empty($item->xfn)) {
            $atts['rel'] = 'noopener';
        } else {
            $atts['rel'] = $item->xfn;
        }
        $atts['href']         = !empty($item->url) ? $item->url : '';
        $atts['aria-current'] = $item->current ? 'page' : '';

        if ($is_cat_btn === '1') {
            $atts['class'] = 'dakhl-category-trigger-btn';
        } elseif ($is_tracking_btn === '1' && !$is_mobile) {
            $atts['class'] = 'dakhl-menu-tracking-link';
        }

        $is_mega_tab = ($depth === 1 && $this->is_mega_menu && !$is_mobile);
        if ($is_mega_tab) {
            $atts['class'] = !empty($atts['class']) ? $atts['class'] . ' dakhl-mega-tab-link' : 'dakhl-mega-tab-link';
        } elseif ($is_mega_col) {
            $atts['class'] = !empty($atts['class']) ? $atts['class'] . ' dakhl-mega-col-title' : 'dakhl-mega-col-title';
        } elseif ($is_mega_sub) {
            $atts['class'] = !empty($atts['class']) ? $atts['class'] . ' dakhl-mega-sub-link' : 'dakhl-mega-sub-link';
        }

        $atts = apply_filters('nav_menu_link_attributes', $atts, $item, $args, $depth);

        $attributes = '';
        foreach ($atts as $attr => $value) {
            if (is_scalar($value) && '' !== $value && false !== $value) {
                $value       = ('href' === $attr) ? esc_url($value) : esc_attr($value);
                $attributes .= ' ' . $attr . '="' . $value . '"';
            }
        }

        $title = apply_filters('the_title', $item->title, $item->ID);
        $title = apply_filters('nav_menu_item_title', $title, $item, $args, $depth);

        if ($is_mega_tab) {
            $term = null;
            // 1. Direct WooCommerce category taxonomy object
            if (isset($item->object) && $item->object === 'product_cat' && !empty($item->object_id)) {
                $term = get_term((int) $item->object_id, 'product_cat');
            }
            // 2. Fallback: Lookup by URL path slug
            if ((empty($term) || is_wp_error($term)) && !empty($item->url)) {
                $path = trim(wp_parse_url($item->url, PHP_URL_PATH), '/');
                $segments = explode('/', $path);
                $slug = end($segments);
                if ($slug) {
                    $t = get_term_by('slug', $slug, 'product_cat');
                    if ($t && !is_wp_error($t)) {
                        $term = $t;
                    }
                }
            }
            // 3. Fallback: Lookup by title
            if (empty($term) || is_wp_error($term)) {
                $t = get_term_by('name', $item->title, 'product_cat');
                if ($t && !is_wp_error($t)) {
                    $term = $t;
                }
            }

            // Category Thumbnail Image (dynamically from WooCommerce)
            $thumb_url = '';
            if ($term && !is_wp_error($term)) {
                $thumbnail_id = get_term_meta($term->term_id, 'thumbnail_id', true);
                if ($thumbnail_id) {
                    $thumb_url = wp_get_attachment_image_url($thumbnail_id, 'thumbnail');
                }
            }
            if (empty($thumb_url) && function_exists('wc_placeholder_img_src')) {
                $thumb_url = wc_placeholder_img_src();
            }

            // Category Product Count (dynamically from WooCommerce, including all child subcategories)
            $count = 0;
            if ($term && !is_wp_error($term)) {
                $term_id = (int) $term->term_id;
                $cache_key = 'dakhl_cat_full_count_' . $term_id;
                $cached_count = get_transient($cache_key);
                if ($cached_count !== false) {
                    $count = (int) $cached_count;
                } else {
                    global $wpdb;
                    $children = get_term_children($term_id, 'product_cat');
                    $term_ids = array_merge([$term_id], is_array($children) ? $children : []);
                    $placeholders = implode(',', array_map('intval', $term_ids));
                    if (!empty($placeholders)) {
                        $count = (int) $wpdb->get_var("
                            SELECT COUNT(DISTINCT p.ID)
                            FROM {$wpdb->posts} p
                            INNER JOIN {$wpdb->term_relationships} tr ON (p.ID = tr.object_id)
                            INNER JOIN {$wpdb->term_taxonomy} tt ON (tr.term_taxonomy_id = tt.term_taxonomy_id)
                            WHERE tt.taxonomy = 'product_cat'
                              AND tt.term_id IN ($placeholders)
                              AND p.post_type = 'product'
                              AND p.post_status = 'publish'
                        ");
                    } else {
                        $count = (int) $term->count;
                    }
                    set_transient($cache_key, $count, 12 * HOUR_IN_SECONDS);
                }
            }
            $count_text = Helper::to_persian_num($count) . ' محصول';

            $img_html = '';
            if (!empty($thumb_url)) {
                $img_html = '<span class="dakhl-mega-tab-thumb"><img src="' . esc_url($thumb_url) . '" alt="' . esc_attr($title) . '" loading="lazy" width="46" height="46" /></span>';
            } else {
                $img_html = '<span class="dakhl-mega-tab-thumb is-fallback"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="3"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg></span>';
            }

            $arrow_svg = '<svg class="dakhl-mega-tab-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>';

            $item_output  = $args->before;
            $item_output .= '<a' . $attributes . '>';
            $item_output .= $img_html;
            $item_output .= '<span class="dakhl-mega-tab-details">';
            $item_output .= '<span class="dakhl-mega-tab-title">' . $title . '</span>';
            $item_output .= '<span class="dakhl-mega-tab-count">' . esc_html($count_text) . '</span>';
            $item_output .= '</span>';
            $item_output .= $arrow_svg;
            $item_output .= '</a>';
            $item_output .= $args->after;
        } elseif ($is_mega_col) {
            $arrow_svg = '<svg class="dakhl-mega-col-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>';

            $item_output  = $args->before;
            $item_output .= '<a' . $attributes . '>';
            $item_output .= '<span class="dakhl-mega-col-title-wrap">';
            $item_output .= '<span class="dakhl-mega-col-badge"></span>';
            $item_output .= '<span class="dakhl-mega-col-title-text">' . $title . '</span>';
            $item_output .= '</span>';
            $item_output .= $arrow_svg;
            $item_output .= '</a>';
            $item_output .= $args->after;
        } elseif ($is_mega_sub) {
            $item_output  = $args->before;
            $item_output .= '<a' . $attributes . '>';
            $item_output .= '<span class="dakhl-mega-sub-dot"></span>';
            $item_output .= '<span class="dakhl-mega-sub-text">' . $title . '</span>';
            $item_output .= '</a>';
            $item_output .= $args->after;
        } else {
            if ($is_cat_btn === '1' && empty($menu_icon)) {
                $menu_icon = Helper::get_option('header_category_btn_icon', 'category');
            }

            // Smart fallback icons for common items if no custom icon was set
            if (empty($menu_icon) && $depth === 0) {
                $t = mb_strtolower(trim($item->title));
                if (mb_strpos($t, 'رهگیری') !== false || mb_strpos($t, 'پست') !== false) {
                    $menu_icon = 'fi-sr-truck-side';
                } elseif (mb_strpos($t, 'دسته') !== false) {
                    $menu_icon = 'category';
                } elseif (mb_strpos($t, 'حساب') !== false || mb_strpos($t, 'پروفایل') !== false || mb_strpos($t, 'کاربر') !== false) {
                    $menu_icon = 'user';
                } elseif (mb_strpos($t, 'پرداخت') !== false || mb_strpos($t, 'تسویه') !== false || mb_strpos($t, 'کیف') !== false) {
                    $menu_icon = 'wallet';
                } elseif (mb_strpos($t, 'سبد') !== false || mb_strpos($t, 'خرید') !== false) {
                    $menu_icon = 'cart';
                } elseif (mb_strpos($t, 'تماس') !== false) {
                    $menu_icon = 'phone';
                } elseif (mb_strpos($t, 'درباره') !== false) {
                    $menu_icon = 'info';
                } elseif (mb_strpos($t, 'خانه') !== false || mb_strpos($t, 'اصلی') !== false) {
                    $menu_icon = 'home';
                } elseif (mb_strpos($t, 'فروشگاه') !== false) {
                    $menu_icon = 'shop';
                }
            }

            if ($is_tracking_btn === '1' && !$is_mobile) {
                $logo_url = get_template_directory_uri() . '/assets/img/iran-post-logo.png';

                $item_output  = $args->before;
                $item_output .= '<a' . $attributes . '>';
                $item_output .= '<span class="dakhl-trk-menu-logo-box"><img src="' . esc_url($logo_url) . '" alt="' . esc_attr__('شرکت ملی پست', 'dakhl') . '" width="22" height="20" class="dakhl-trk-menu-logo" /></span>';
                $item_output .= '<span class="dakhl-trk-menu-title">' . $title . '</span>';
                $item_output .= '</a>';
                $item_output .= $args->after;
            } else {
                $icon_html = '';
                if (!empty($menu_icon)) {
                    $icon_svg = Helper::get_icon($menu_icon);
                    if (!empty($icon_svg)) {
                        $icon_html = '<span class="dakhl-menu-icon-wrap">' . $icon_svg . '</span>';
                    }
                }

                $item_output  = $args->before;
                $item_output .= '<a' . $attributes . '>';
                $item_output .= $args->link_before . $icon_html . '<span class="dakhl-menu-title-text">' . $title . '</span>' . $args->link_after;
                $item_output .= '</a>';
                $item_output .= $args->after;
            }
        }

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }
}
