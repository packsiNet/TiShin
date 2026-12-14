<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class MenuCustomFields {
    
    public static function init() {
        add_action('wp_nav_menu_item_custom_fields', [__CLASS__, 'add_custom_fields'], 10, 4);
        add_action('wp_update_nav_menu_item', [__CLASS__, 'save_custom_fields'], 10, 3);
        add_action('admin_enqueue_scripts', [__CLASS__, 'admin_scripts']);
    }

    public static function add_custom_fields($id, $item, $depth, $args) {
        $menu_style = get_post_meta($item->ID, '_dakhl_menu_style', true);
        if (!$menu_style) {
            $menu_style = 'dropdown'; // default
        }
        $menu_icon = get_post_meta($item->ID, '_dakhl_menu_icon', true);
        $is_cat_btn = get_post_meta($item->ID, '_dakhl_menu_is_category_btn', true);
        ?>
        <!-- Icon Field (For all menu items) -->
        <p class="field-dakhl-menu-icon description description-wide" style="margin-top: 10px;">
            <label for="edit-menu-item-dakhl-menu-icon-<?php echo esc_attr($item->ID); ?>">
                <?php _e('نام یا کد آیکون رخسار', 'dakhl'); ?><br>
                <input type="text" id="edit-menu-item-dakhl-menu-icon-<?php echo esc_attr($item->ID); ?>" class="widefat code edit-menu-item-custom" name="dakhl_menu_icon[<?php echo esc_attr($item->ID); ?>]" value="<?php echo esc_attr($menu_icon); ?>" placeholder="مثال: grid, menu, fire, sparkles, tag, star, zap, gift, percent, cart" list="dakhl-icon-list-preset">
                <span class="description" style="font-size: 11px; color: #64748b;">
                    <?php _e('نام آیکون دلخواه را وارد کنید (پیشنهادها: grid, menu, fire, sparkles, tag, star, heart, zap, gift, percent, cart, user, phone, box, truck)', 'dakhl'); ?>
                </span>
            </label>
        </p>

        <!-- Categories Button Flag (For Level 0 items) -->
        <p class="field-dakhl-menu-is-category-btn description description-wide dakhl-menu-root-field" style="margin-top: 8px; padding: 8px 12px; background: #fffbeb; border: 1px dashed #f59e0b; border-radius: 8px;">
            <label for="edit-menu-item-dakhl-is-cat-btn-<?php echo esc_attr($item->ID); ?>" style="display: flex; align-items: center; gap: 8px; font-weight: 700; color: #92400e;">
                <input type="checkbox" id="edit-menu-item-dakhl-is-cat-btn-<?php echo esc_attr($item->ID); ?>" name="dakhl_menu_is_category_btn[<?php echo esc_attr($item->ID); ?>]" value="1" <?php checked($is_cat_btn, '1'); ?>>
                <?php _e('آیا این آیتم، دکمه دسته‌بندی کالاها است؟', 'dakhl'); ?>
            </label>
            <span class="description" style="display:block; margin-top: 4px; font-size: 11.5px; color: #b45309;">
                <?php _e('با فعال‌سازی، این منو با استایل دکمه‌ای مدرن و متمایز از سایر لینک‌ها در هدر نمایش داده می‌شود.', 'dakhl'); ?>
            </span>
        </p>

        <!-- Post Tracking Button Flag (For Level 0 items) -->
        <?php
        $is_tracking_btn = get_post_meta($item->ID, '_dakhl_menu_is_tracking_btn', true);
        ?>
        <p class="field-dakhl-menu-is-tracking-btn description description-wide dakhl-menu-root-field" style="margin-top: 8px; padding: 10px 14px; background: linear-gradient(135deg, #fefce8 0%, #fffbeb 100%); border: 1.5px dashed #eab308; border-radius: 10px;">
            <label for="edit-menu-item-dakhl-is-tracking-btn-<?php echo esc_attr($item->ID); ?>" style="display: flex; align-items: center; gap: 8px; font-weight: 800; color: #854d0e; cursor: pointer;">
                <input type="checkbox" id="edit-menu-item-dakhl-is-tracking-btn-<?php echo esc_attr($item->ID); ?>" class="dakhl-toggle-tracking-chk" name="dakhl_menu_is_tracking_btn[<?php echo esc_attr($item->ID); ?>]" value="1" <?php checked($is_tracking_btn, '1'); ?>>
                <span><?php _e('آیا این آیتم، دکمه اختصاصی رهگیری مرسولات پستی است؟', 'dakhl'); ?></span>
            </label>
            <span class="description" style="display:block; margin-top: 4px; font-size: 11.5px; color: #a16207; line-height: 1.6;">
                <?php _e('با فعال‌سازی، این منو با طراحی کپسولی بهینه و شیک به همراه نشان رسمی شرکت ملی پست در هدر دسکتاپ نمایش داده می‌شود (در موبایل کاملاً به شکل آیتم عادی منو نمایش خواهد یافت).', 'dakhl'); ?>
            </span>
        </p>

        <!-- Datalist of Available Icons -->
        <datalist id="dakhl-icon-list-preset">
            <option value="grid">دسته‌بندی (شبکه ای)</option>
            <option value="menu">منو همبرگری</option>
            <option value="fire">تخفیف داغ / آتشین</option>
            <option value="sparkles">ویژه / طلایی</option>
            <option value="tag">برچسب / حراج</option>
            <option value="percent">درصد تخفیف</option>
            <option value="star">ستاره / برتر</option>
            <option value="heart">علاقه‌مندی‌ها</option>
            <option value="zap">شگفت‌انگیز / فوری</option>
            <option value="gift">کارت هدیه / جایزه</option>
            <option value="cart">سبد خرید</option>
            <option value="user">حساب کاربری</option>
            <option value="phone">تماس و پشتیبانی</option>
            <option value="box">بسته‌ها و سفارشات</option>
            <option value="truck">ارسال سریع</option>
            <option value="shirt">پوشاک و مد</option>
            <option value="layout">صفحات و چیدمان</option>
            <option value="palette">استایل و زیبایی</option>
            <option value="search">جستجو</option>
        </datalist>

        <p class="field-dakhl-menu-style description description-wide dakhl-menu-style-field">
            <label for="edit-menu-item-dakhl-menu-style-<?php echo esc_attr($item->ID); ?>">
                <?php _e('سبک منو', 'dakhl'); ?><br>
                <select id="edit-menu-item-dakhl-menu-style-<?php echo esc_attr($item->ID); ?>" class="widefat" name="dakhl_menu_style[<?php echo esc_attr($item->ID); ?>]">
                    <option value="dropdown" <?php selected($menu_style, 'dropdown'); ?>><?php _e('منوی آبشاری', 'dakhl'); ?></option>
                    <option value="mega" <?php selected($menu_style, 'mega'); ?>><?php _e('مگا منو', 'dakhl'); ?></option>
                </select>
                <span class="description"><?php _e('این گزینه فقط برای منوهای اصلی (مادر) که دارای زیرمنو هستند اعمال می‌شود.', 'dakhl'); ?></span>
            </label>
        </p>
        <?php
    }

    public static function save_custom_fields($menu_id, $menu_item_db_id, $args) {
        // Save Menu Style
        if (isset($_POST['dakhl_menu_style'][$menu_item_db_id])) {
            $value = sanitize_text_field($_POST['dakhl_menu_style'][$menu_item_db_id]);
            update_post_meta($menu_item_db_id, '_dakhl_menu_style', $value);
        } else {
            delete_post_meta($menu_item_db_id, '_dakhl_menu_style');
        }

        // Save Menu Icon
        if (isset($_POST['dakhl_menu_icon'][$menu_item_db_id])) {
            $icon = sanitize_text_field($_POST['dakhl_menu_icon'][$menu_item_db_id]);
            update_post_meta($menu_item_db_id, '_dakhl_menu_icon', $icon);
        } else {
            delete_post_meta($menu_item_db_id, '_dakhl_menu_icon');
        }

        // Save Is Category Button Flag
        if (isset($_POST['dakhl_menu_is_category_btn'][$menu_item_db_id])) {
            update_post_meta($menu_item_db_id, '_dakhl_menu_is_category_btn', '1');
        } else {
            delete_post_meta($menu_item_db_id, '_dakhl_menu_is_category_btn');
        }

        // Save Is Tracking Button Flag
        if (isset($_POST['dakhl_menu_is_tracking_btn'][$menu_item_db_id])) {
            update_post_meta($menu_item_db_id, '_dakhl_menu_is_tracking_btn', '1');
        } else {
            delete_post_meta($menu_item_db_id, '_dakhl_menu_is_tracking_btn');
        }

        // Save Tracking Badge Text
        if (isset($_POST['dakhl_menu_tracking_badge'][$menu_item_db_id])) {
            $badge = sanitize_text_field($_POST['dakhl_menu_tracking_badge'][$menu_item_db_id]);
            update_post_meta($menu_item_db_id, '_dakhl_menu_tracking_badge', $badge);
        } else {
            delete_post_meta($menu_item_db_id, '_dakhl_menu_tracking_badge');
        }
    }

    public static function admin_scripts($hook) {
        if ($hook === 'nav-menus.php') {
            wp_add_inline_script('jquery', '
                jQuery(document).ready(function($) {
                    function checkMenuDepths() {
                        $(".menu-item").each(function() {
                            var $item = $(this);
                            var depthClass = $item.attr("class").match(/menu-item-depth-(\d+)/);
                            var depth = depthClass ? parseInt(depthClass[1], 10) : 0;
                            
                            // Check if it has children
                            var $next = $item.next(".menu-item");
                            var nextDepthClass = $next.length ? $next.attr("class").match(/menu-item-depth-(\d+)/) : null;
                            var nextDepth = nextDepthClass ? parseInt(nextDepthClass[1], 10) : 0;
                            var hasChildren = nextDepth > depth;

                            var $field = $item.find(".dakhl-menu-style-field");
                            
                            if (depth === 0 && hasChildren) {
                                $field.show();
                            } else {
                                $field.hide();
                            }
                        });
                    }

                    // Initial check
                    setTimeout(checkMenuDepths, 500);

                    // Check on drag stop (when menu order is changed)
                    $(document).on("sortstop", "#menu-to-edit", function(event, ui) {
                        setTimeout(checkMenuDepths, 100);
                    });
                    
                    // Check when a menu item is added or removed (using DOMNodeInserted)
                    $("#menu-to-edit").on("DOMNodeInserted DOMNodeRemoved", function() {
                        // debounce
                        clearTimeout(window.dakhlMenuDepthTimer);
                        window.dakhlMenuDepthTimer = setTimeout(checkMenuDepths, 200);
                    });
                });
            ');
        }
    }
}
