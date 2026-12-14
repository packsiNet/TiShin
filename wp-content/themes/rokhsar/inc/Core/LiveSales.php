<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dakhl Theme - Live Sales Floating Popups (پاپ‌آپ اعلان خرید لحظه‌ای)
 * Boosts buyer trust and conversions with smooth animated live sales notifications.
 */
class LiveSales {

    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_footer', [$this, 'render_toast_container']);
    }

    /**
     * Determine if live sales should be displayed on the current page.
     */
    public function should_display() {
        if (is_admin()) {
            return false;
        }

        $enabled = Helper::get_option('live_sales_enable', '1');
        if ((string) $enabled !== '1') {
            return false;
        }

        $scope = Helper::get_option('live_sales_display_scope', 'home');

        if ($scope === 'all') {
            return true;
        }

        if ($scope === 'home_and_products') {
            return is_front_page() || is_home() || (function_exists('is_product') && is_product());
        }

        // Default: home only
        return is_front_page() || is_home();
    }

    /**
     * Enqueue styles and scripts.
     */
    public function enqueue_assets() {
        if (!$this->should_display()) {
            return;
        }

        $ver = defined('DAKHL_VERSION') ? DAKHL_VERSION : '3.1.0';

        $css_path = get_template_directory() . '/assets/css/dakhl-live-sales.css';
        $css_ver  = file_exists($css_path) ? (string) filemtime($css_path) : $ver;
        wp_enqueue_style(
            'dakhl-live-sales',
            get_template_directory_uri() . '/assets/css/dakhl-live-sales.css',
            ['dakhl-theme-style'],
            $css_ver
        );

        $js_path = get_template_directory() . '/assets/js/dakhl-live-sales.js';
        $js_ver  = file_exists($js_path) ? (string) filemtime($js_path) : $ver;
        wp_enqueue_script(
            'dakhl-live-sales',
            get_template_directory_uri() . '/assets/js/dakhl-live-sales.js',
            [],
            $js_ver,
            true
        );
    }

    /**
     * Prepare live sales data list.
     */
    public function get_items() {
        $default_items = "سارا از تهران 😍 | کیف دوشی چرم طبیعی | | \nرضا از مشهد 🔥 | پالتو زمستانه فوتر کوبیده | | \nمریم از اصفهان 😍 | پلوشرت نخی مردانه | | \nعلی از تبریز 🔥 | نیم‌بوت مردانه چرم | | \nنیلوفر از شیراز 😍 | شال و کلاه بافت پاییزه | | ";
        $raw = Helper::get_option('live_sales_items', $default_items);
        $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $raw))));

        // Fetch recent products from store to fill in missing thumbnails & links (cached for performance)
        $store_products = get_transient('dakhl_live_sales_products_cache');
        if (false === $store_products) {
            $store_products = [];
            if (function_exists('wc_get_products')) {
                $wc_products = wc_get_products([
                    'limit'        => 10,
                    'status'       => 'publish',
                    'stock_status' => 'instock',
                    'orderby'      => 'date',
                    'order'        => 'DESC',
                ]);
                if (!empty($wc_products)) {
                    foreach ($wc_products as $p) {
                        $img_id = $p->get_image_id();
                        $img_url = $img_id ? wp_get_attachment_image_url($img_id, 'thumbnail') : '';
                        $store_products[] = [
                            'title' => $p->get_name(),
                            'image' => $img_url,
                            'link'  => $p->get_permalink(),
                        ];
                    }
                }
            }
            set_transient('dakhl_live_sales_products_cache', $store_products, HOUR_IN_SECONDS);
        }

        $parsed = [];
        $p_count = count($store_products);

        foreach ($lines as $idx => $line) {
            $parts = array_map('trim', explode('|', $line));
            $user  = isset($parts[0]) && $parts[0] !== '' ? $parts[0] : 'کاربر خوش‌شناس 😍';
            $title = isset($parts[1]) && $parts[1] !== '' ? $parts[1] : '';
            $image = isset($parts[2]) && $parts[2] !== '' ? $parts[2] : '';
            $link  = isset($parts[3]) && $parts[3] !== '' ? $parts[3] : '';

            // Smart fallback to store products if image or link are empty
            if ($p_count > 0 && (empty($image) || empty($link) || empty($title))) {
                $matched_p = $store_products[$idx % $p_count];
                if (empty($title)) {
                    $title = $matched_p['title'];
                }
                if (empty($image) && !empty($matched_p['image'])) {
                    $image = $matched_p['image'];
                }
                if (empty($link) && !empty($matched_p['link'])) {
                    $link = $matched_p['link'];
                }
            }

            if (empty($title)) {
                $title = 'کالای منتخب فروشگاه';
            }

            $parsed[] = [
                'user'  => $user,
                'title' => $title,
                'image' => $image,
                'link'  => $link,
            ];
        }

        return $parsed;
    }

    /**
     * Render the floating toast HTML in the footer.
     */
    public function render_toast_container() {
        if (!$this->should_display()) {
            return;
        }

        $items = $this->get_items();
        if (empty($items)) {
            return;
        }

        $position = Helper::get_option('live_sales_position', 'bottom-left');
        $interval = (int) Helper::get_option('live_sales_interval', 12);
        $duration = (int) Helper::get_option('live_sales_duration', 5);
        $theme    = Helper::get_option('live_sales_theme', 'sunset');
        $bg_custom = Helper::get_option('live_sales_bg_custom', '');
        $border_custom = Helper::get_option('live_sales_border_custom', '');

        $config = [
            'interval'      => max(5, $interval),
            'duration'      => max(3, $duration),
            'position'      => $position,
            'theme'         => $theme,
            'bg_custom'     => $bg_custom,
            'border_custom' => $border_custom,
            'items'         => $items,
        ];

        $pos_class   = $position === 'bottom-right' ? 'pos-bottom-right' : 'pos-bottom-left';
        $theme_class = 'theme-' . sanitize_html_class($theme);
        $custom_style = '';
        if ($theme === 'custom') {
            if (!empty($bg_custom)) {
                $custom_style .= 'background: ' . esc_attr($bg_custom) . ' !important; ';
            }
            if (!empty($border_custom)) {
                $custom_style .= 'border-color: ' . esc_attr($border_custom) . ' !important; ';
            }
        }
        ?>
        <!-- Dakhl Theme: Live Sales Floating Toast -->
        <div id="dakhl-live-sales-toast" class="dakhl-live-sale-toast <?php echo esc_attr($pos_class . ' ' . $theme_class); ?>" <?php if (!empty($custom_style)) echo 'style="' . esc_attr($custom_style) . '"'; ?> aria-live="polite">
            <script type="application/json" id="dakhl-live-sales-data"><?php echo wp_json_encode($config); ?></script>
            <div class="dakhl-live-sale-thumb"></div>
            <div class="dakhl-live-sale-content">
                <div class="dakhl-live-sale-user">
                    <span class="dakhl-live-sale-name"></span>
                    <span class="dakhl-live-sale-time"></span>
                </div>
                <a href="#" class="dakhl-live-sale-title"></a>
                <div class="dakhl-live-sale-badge">
                    <span class="dakhl-live-sale-dot"></span>
                    <span>خرید موفق و ثبت سفارش لحظه‌ای</span>
                </div>
            </div>
            <button type="button" class="dakhl-live-sale-close" aria-label="بستن اعلان">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <?php
    }
}
