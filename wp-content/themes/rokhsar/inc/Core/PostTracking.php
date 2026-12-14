<?php
/**
 * Iran Post & WooCommerce Order Tracking Service Handler
 *
 * @package Dakhl
 */

namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class PostTracking {

    /**
     * Target Post Tracking URL
     */
    const POST_URL = 'https://tracking.post.ir/';

    /**
     * Transient prefix for tracking sessions
     */
    const TRANSIENT_PREFIX = 'dakhl_post_trk_';

    /**
     * Transient lifetime in seconds (15 minutes)
     */
    const SESSION_EXPIRATION = 900;

    /**
     * Physical network interface fallback (if running behind VPN on local)
     */
    private static $detected_interface = null;

    /**
     * Initialize Hooks & Shortcodes
     */
    public static function init() {
        // AJAX: Post Tracking
        add_action('wp_ajax_dakhl_post_tracking_init', [__CLASS__, 'ajax_init_session']);
        add_action('wp_ajax_nopriv_dakhl_post_tracking_init', [__CLASS__, 'ajax_init_session']);

        add_action('wp_ajax_dakhl_post_tracking_refresh', [__CLASS__, 'ajax_refresh_captcha']);
        add_action('wp_ajax_nopriv_dakhl_post_tracking_refresh', [__CLASS__, 'ajax_refresh_captcha']);

        add_action('wp_ajax_dakhl_post_tracking_query', [__CLASS__, 'ajax_query_tracking']);
        add_action('wp_ajax_nopriv_dakhl_post_tracking_query', [__CLASS__, 'ajax_query_tracking']);

        // AJAX: WooCommerce Order Tracking
        add_action('wp_ajax_dakhl_order_tracking_query', [__CLASS__, 'ajax_order_tracking_query']);
        add_action('wp_ajax_nopriv_dakhl_order_tracking_query', [__CLASS__, 'ajax_order_tracking_query']);

        // Register Shortcode
        add_shortcode('dakhl_post_tracking', [__CLASS__, 'render_shortcode']);
        add_shortcode('rokhsar_post_tracking', [__CLASS__, 'render_shortcode']);

        // Register Page Template
        add_filter('theme_page_templates', [__CLASS__, 'register_tracking_template']);
        add_filter('template_include', [__CLASS__, 'load_tracking_template']);

        // WooCommerce Admin Order Tracking Metabox
        add_action('add_meta_boxes', [__CLASS__, 'add_order_metabox']);
        add_action('woocommerce_process_shop_order_meta', [__CLASS__, 'save_order_metabox']);
        add_action('save_post_shop_order', [__CLASS__, 'save_order_metabox']);

        // WooCommerce My Account Order Action
        add_filter('woocommerce_my_account_my_orders_actions', [__CLASS__, 'add_my_account_order_action'], 25, 2);

        // Enqueue Assets when needed
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
    }

    /**
     * Get tracking page permalink
     */
    public static function get_tracking_page_url($barcode = '', $tab = '') {
        $pages = get_pages([
            'meta_key'   => '_wp_page_template',
            'meta_value' => 'page-tracking.php',
            'number'     => 1
        ]);

        if (!empty($pages)) {
            $url = get_permalink($pages[0]->ID);
        } else {
            // Check by slug
            $page = get_page_by_path('tracking');
            if (!$page) {
                $page = get_page_by_path('post-tracking');
            }
            if ($page) {
                $url = get_permalink($page->ID);
            } else {
                $url = home_url('/?dakhl_tracking=1');
            }
        }

        if (!empty($barcode)) {
            $url = add_query_arg('barcode', urlencode($barcode), $url);
        }
        if (!empty($tab)) {
            $url = add_query_arg('tab', urlencode($tab), $url);
        }

        return $url;
    }

    /**
     * Get tracking code from WooCommerce order
     */
    public static function get_order_tracking_code($order) {
        if (!$order) {
            return '';
        }
        $meta_keys = [
            '_post_tracking_code',
            '_tracking_number',
            '_dakhl_tracking_code',
            '_post_barcode',
            'tracking_code',
            'post_barcode',
            '_shipping_tracking_number',
            'barcode'
        ];
        foreach ($meta_keys as $key) {
            $val = $order->get_meta($key);
            if (!empty($val)) {
                return trim($val);
            }
        }
        return '';
    }

    /**
     * Add tracking button to My Account -> Orders list
     */
    public static function add_my_account_order_action($actions, $order) {
        $code = self::get_order_tracking_code($order);
        if (!empty($code)) {
            $actions['dakhl_post_track'] = [
                'url'  => self::get_tracking_page_url($code, 'post'),
                'name' => __('رهگیری پستی', 'dakhl'),
            ];
        } else {
            $actions['dakhl_order_track'] = [
                'url'  => add_query_arg('order_id', $order->get_id(), self::get_tracking_page_url('', 'order')),
                'name' => __('پیگیری سفارش', 'dakhl'),
            ];
        }
        return $actions;
    }

    /**
     * Register metabox in WooCommerce single order screen
     */
    public static function add_order_metabox() {
        $screen_ids = ['shop_order'];
        if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
            $screen_ids[] = wc_get_page_screen_id('shop-order');
        }
        foreach ($screen_ids as $screen) {
            add_meta_box(
                'dakhl_post_tracking_metabox',
                __('کد رهگیری مرسوله پستی (رخسار)', 'dakhl'),
                [__CLASS__, 'render_order_metabox'],
                $screen,
                'side',
                'high'
            );
        }
    }

    /**
     * Render WooCommerce order tracking metabox
     */
    public static function render_order_metabox($post_or_order) {
        $order = ($post_or_order instanceof \WC_Order) ? $post_or_order : wc_get_order($post_or_order->ID);
        if (!$order) {
            return;
        }
        $code = self::get_order_tracking_code($order);
        wp_nonce_field('dakhl_save_post_tracking_meta', 'dakhl_post_tracking_nonce_field');
        ?>
        <div style="padding: 6px 0;">
            <label for="dakhl_post_tracking_input" style="display:block; font-size:12px; font-weight:700; margin-bottom:6px; color:#334155;">
                <?php esc_html_e('کد مرسوله پستی (بارکد ۲۴ رقمی):', 'dakhl'); ?>
            </label>
            <input 
                type="text" 
                id="dakhl_post_tracking_input" 
                name="dakhl_post_tracking_code" 
                value="<?php echo esc_attr($code); ?>" 
                style="width:100%; height:36px; direction:ltr; text-align:left; font-family:monospace; font-size:13px; border-radius:6px;" 
                placeholder="مثال: 123456789012345678901234"
                autocomplete="off"
            />
            <p style="font-size:11px; color:#64748b; margin:6px 0 0 0; line-height:1.4;">
                <?php esc_html_e('این کد در پیگیری سفارش خریدار و حساب کاربری نمایش داده می‌شود و خریدار می‌تواند سیر مرسوله را مستقیماً رهگیری کند.', 'dakhl'); ?>
            </p>
            <?php if (!empty($code)) : ?>
                <div style="margin-top:10px; padding-top:10px; border-top:1px dashed #e2e8f0; text-align:center;">
                    <a href="<?php echo esc_url(self::get_tracking_page_url($code, 'post')); ?>" target="_blank" class="button button-small" style="display:inline-flex; align-items:center; gap:4px;">
                        <span><?php esc_html_e('مشاهده وضعیت در سایت', 'dakhl'); ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Save WooCommerce order tracking metabox
     */
    public static function save_order_metabox($order_id) {
        if (!isset($_POST['dakhl_post_tracking_nonce_field']) || !wp_verify_nonce($_POST['dakhl_post_tracking_nonce_field'], 'dakhl_save_post_tracking_meta')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_shop_orders', $order_id) && !current_user_can('edit_post', $order_id)) {
            return;
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        if (isset($_POST['dakhl_post_tracking_code'])) {
            $code = sanitize_text_field($_POST['dakhl_post_tracking_code']);
            $code = self::normalize_numbers($code);
            $code = preg_replace('/[^0-9]/', '', $code);

            $order->update_meta_data('_post_tracking_code', $code);
            $order->update_meta_data('_tracking_number', $code);
            $order->update_meta_data('_dakhl_tracking_code', $code);
            $order->save();

            if (!empty($code)) {
                do_action('dakhl_post_tracking_code_saved', $order_id, $code, $order);
            }
        }
    }

    /**
     * Render full tracking page
     */
    public static function render_tracking_page() {
        ob_start();
        ?>
        <div class="dakhl-post-tracking-page">
            <?php echo self::render_shortcode([]); ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Register tracking template in page attributes
     */
    public static function register_tracking_template($templates) {
        $templates['page-tracking.php'] = __('رهگیری مرسولات پستی', 'dakhl');
        return $templates;
    }

    /**
     * Load tracking template if selected
     */
    public static function load_tracking_template($template) {
        if (isset($_GET['dakhl_tracking']) || is_page_template('page-tracking.php')) {
            $file = get_template_directory() . '/page-tracking.php';
            if (file_exists($file)) {
                return $file;
            }
        }
        return $template;
    }

    /**
     * Check if current screen needs tracking assets
     */
    public static function is_tracking_page() {
        if (isset($_GET['dakhl_tracking']) || is_page_template('page-tracking.php')) {
            return true;
        }
        if (is_singular()) {
            global $post;
            if ($post) {
                $slug = urldecode($post->post_name);
                $title = $post->post_title;
                if (in_array($slug, ['tracking', 'post-tracking', 'iran-post', 'پیگیری-مرسوله', 'رهگیری-مرسوله', 'رهگیری-پست', 'پیگیری-سفارش'], true) ||
                    mb_strpos($title, 'رهگیری مرسوله') !== false ||
                    mb_strpos($title, 'پیگیری مرسوله') !== false) {
                    return true;
                }
                if (!empty($post->post_content) && (has_shortcode($post->post_content, 'dakhl_post_tracking') || has_shortcode($post->post_content, 'rokhsar_post_tracking'))) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Enqueue styles and scripts
     */
    public static function enqueue_assets() {
        if (!self::is_tracking_page()) {
            return;
        }

        wp_enqueue_style(
            'dakhl-post-tracking',
            get_template_directory_uri() . '/assets/css/post-tracking.css',
            [],
            DAKHL_VERSION
        );

        wp_enqueue_script(
            'dakhl-post-tracking',
            get_template_directory_uri() . '/assets/js/post-tracking.js',
            ['jquery'],
            DAKHL_VERSION,
            true
        );

        wp_localize_script('dakhl-post-tracking', 'dakhlPostTracking', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('dakhl_post_tracking_nonce'),
            'strings'  => [
                'loading'          => __('در حال بارگذاری اطلاعات...', 'dakhl'),
                'searching'        => __('در حال استعلام از سامانه پست...', 'dakhl'),
                'searching_order'  => __('در حال بررسی سفارش و فاکتور...', 'dakhl'),
                'error_network'    => __('خطا در ارتباط با سرور سامانه پست. لطفاً لحظاتی دیگر تلاش کنید.', 'dakhl'),
                'error_empty_code' => __('لطفاً شماره مرسوله پستی را وارد نمایید.', 'dakhl'),
                'error_empty_order'=> __('لطفاً شماره سفارش یا فاکتور را وارد نمایید.', 'dakhl'),
                'error_empty_phone'=> __('لطفاً شماره موبایل ثبت‌شده در سفارش را وارد نمایید.', 'dakhl'),
                'error_empty_cap'  => __('لطفاً کد امنیتی را وارد نمایید.', 'dakhl'),
                'copy_success'     => __('کد رهگیری در کلیپ‌بورد کپی شد.', 'dakhl'),
                'switch_prompt'    => __('کد مرسوله از سفارش شما منتقل شد. کد تصویر امنیتی را وارد فرمایید.', 'dakhl')
            ]
        ]);
    }

    /**
     * Detect best network interface for local/VPN environments
     */
    private static function get_network_interface() {
        if (self::$detected_interface !== null) {
            return self::$detected_interface;
        }

        // On local machines with singbox/vpn tunnels, detect active physical interface with default route
        if (DIRECTORY_SEPARATOR === '/' && file_exists('/proc/net/route')) {
            $content = @file_get_contents('/proc/net/dev');
            $has_vpn = $content && (strpos($content, 'singbox_tun') !== false || strpos($content, 'tun') !== false);

            if ($has_vpn) {
                $lines = @file('/proc/net/route');
                if ($lines) {
                    foreach ($lines as $line) {
                        $parts = preg_split('/\s+/', trim($line));
                        if (isset($parts[1]) && $parts[1] === '00000000' && !empty($parts[0])) {
                            $iface = $parts[0];
                            if (!preg_match('/^(tun|tap|docker|lo|br-|veth)/', $iface)) {
                                $carrier_file = '/sys/class/net/' . $iface . '/carrier';
                                if (!file_exists($carrier_file) || trim(@file_get_contents($carrier_file)) === '1') {
                                    self::$detected_interface = $iface;
                                    return self::$detected_interface;
                                }
                            }
                        }
                    }
                }
            }
        }

        self::$detected_interface = false;
        return false;
    }

    /**
     * Perform HTTP request to tracking.post.ir with session cookies & error handling
     */
    private static function request($url, $options = []) {
        $ch = curl_init($url);

        $timeout     = !empty($options['timeout']) ? min((int) $options['timeout'], 6) : 6;
        $post_fields = !empty($options['post_fields']) ? $options['post_fields'] : null;
        $cookie_str  = !empty($options['cookie_str']) ? $options['cookie_str'] : '';

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 4);

        $iface = self::get_network_interface();
        if ($iface) {
            curl_setopt($ch, CURLOPT_INTERFACE, $iface);
        }

        $headers = [
            'User-Agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language: fa,en-US;q=0.9,en;q=0.8',
            'Cache-Control: no-cache',
            'Pragma: no-cache'
        ];

        if (!empty($cookie_str)) {
            curl_setopt($ch, CURLOPT_COOKIE, $cookie_str);
        }

        if ($post_fields !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $headers[] = 'Origin: https://tracking.post.ir';
            $headers[] = 'Referer: https://tracking.post.ir/';
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response   = curl_exec($ch);
        $curl_error = curl_error($ch);
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $http_code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || !empty($curl_error)) {
            return [
                'success' => false,
                'error'   => $curl_error ?: 'Connection failed'
            ];
        }

        $headers_raw = substr($response, 0, $header_size);
        $body        = substr($response, $header_size);

        // Parse Cookies from Set-Cookie headers
        $cookies = [];
        if (preg_match_all('/^Set-Cookie:\s*([^;]+)/mi', $headers_raw, $matches)) {
            foreach ($matches[1] as $c) {
                $c = trim($c);
                if (!empty($c)) {
                    $parts = explode('=', $c, 2);
                    if (count($parts) === 2) {
                        $cookies[trim($parts[0])] = trim($parts[1]);
                    }
                }
            }
        }

        return [
            'success'   => true,
            'http_code' => $http_code,
            'headers'   => $headers_raw,
            'cookies'   => $cookies,
            'body'      => $body
        ];
    }

    /**
     * Format cookie array to Cookie header string
     */
    private static function build_cookie_string($cookie_arr) {
        $pairs = [];
        foreach ($cookie_arr as $k => $v) {
            $pairs[] = "$k=$v";
        }
        return implode('; ', $pairs);
    }

    /**
     * Start a new session on tracking.post.ir and download fresh captcha
     */
    public static function create_session() {
        $res = self::request(self::POST_URL);
        if (!$res['success']) {
            return [
                'success' => false,
                'message' => __('امکان برقراری ارتباط با سامانه رهگیری پست وجود ندارد.', 'dakhl') . ' (' . $res['error'] . ')'
            ];
        }

        $html = $res['body'];
        $cookies = $res['cookies'];

        // Extract ASP.NET Hidden Fields
        $viewstate = '';
        $generator = '';
        $eventval  = '';

        if (preg_match('/id="__VIEWSTATE"\s+value="([^"]+)"/', $html, $m)) {
            $viewstate = $m[1];
        }
        if (preg_match('/id="__VIEWSTATEGENERATOR"\s+value="([^"]+)"/', $html, $m)) {
            $generator = $m[1];
        }
        if (preg_match('/id="__EVENTVALIDATION"\s+value="([^"]+)"/', $html, $m)) {
            $eventval = $m[1];
        }

        if (empty($viewstate)) {
            return [
                'success' => false,
                'message' => __('پاسخ دریافتی از سامانه پست معتبر نیست.', 'dakhl')
            ];
        }

        $cookie_str = self::build_cookie_string($cookies);

        // Fetch Captcha Image
        $captcha_url = self::POST_URL . 'search.aspx?captcha=1&t=' . round(microtime(true) * 1000);
        $cap_res = self::request($captcha_url, [
            'cookie_str' => $cookie_str,
            'timeout'    => 10
        ]);

        if (!$cap_res['success'] || empty($cap_res['body'])) {
            return [
                'success' => false,
                'message' => __('خطا در دریافت تصویر امنیتی از سامانه پست.', 'dakhl')
            ];
        }

        if (!empty($cap_res['cookies'])) {
            $cookies = array_merge($cookies, $cap_res['cookies']);
            $cookie_str = self::build_cookie_string($cookies);
        }

        $captcha_base64 = 'data:image/png;base64,' . base64_encode($cap_res['body']);
        $session_token = wp_generate_password(32, false);

        $session_data = [
            'cookies'         => $cookies,
            'cookie_str'      => $cookie_str,
            'viewstate'       => $viewstate,
            'generator'       => $generator,
            'eventvalidation' => $eventval,
            'created'         => time()
        ];

        set_transient(self::TRANSIENT_PREFIX . $session_token, $session_data, self::SESSION_EXPIRATION);

        return [
            'success'       => true,
            'token'         => $session_token,
            'captcha_image' => $captcha_base64
        ];
    }

    /**
     * Refresh captcha for an existing session
     */
    public static function refresh_session_captcha($token) {
        $token = sanitize_text_field($token);
        $session = get_transient(self::TRANSIENT_PREFIX . $token);

        if (!$session || empty($session['cookie_str'])) {
            return self::create_session();
        }

        $captcha_url = self::POST_URL . 'search.aspx?captcha=1&t=' . round(microtime(true) * 1000);
        $cap_res = self::request($captcha_url, [
            'cookie_str' => $session['cookie_str'],
            'timeout'    => 10
        ]);

        if (!$cap_res['success'] || empty($cap_res['body'])) {
            return self::create_session();
        }

        if (!empty($cap_res['cookies'])) {
            $session['cookies'] = array_merge($session['cookies'], $cap_res['cookies']);
            $session['cookie_str'] = self::build_cookie_string($session['cookies']);
            set_transient(self::TRANSIENT_PREFIX . $token, $session, self::SESSION_EXPIRATION);
        }

        return [
            'success'       => true,
            'token'         => $token,
            'captcha_image' => 'data:image/png;base64,' . base64_encode($cap_res['body'])
        ];
    }

    /**
     * Submit tracking search to tracking.post.ir
     */
    public static function query_tracking($token, $tracking_code, $captcha_value) {
        $token = sanitize_text_field($token);
        $session = get_transient(self::TRANSIENT_PREFIX . $token);

        if (!$session) {
            return [
                'success'    => false,
                'error_type' => 'session_expired',
                'message'    => __('اعتبار نشست شما به پایان رسیده است. تصویر امنیتی جدید بارگذاری شد، لطفاً مجدداً تلاش کنید.', 'dakhl'),
                'renew'      => self::create_session()
            ];
        }

        $tracking_code = self::normalize_numbers($tracking_code);
        $tracking_code = preg_replace('/[^0-9]/', '', $tracking_code);

        $captcha_value = trim(sanitize_text_field($captcha_value));
        $captcha_value = self::normalize_numbers($captcha_value);

        if (empty($tracking_code)) {
            return [
                'success'    => false,
                'error_type' => 'validation',
                'message'    => __('لطفاً شماره مرسوله پستی را وارد کنید.', 'dakhl')
            ];
        }

        if (empty($captcha_value)) {
            return [
                'success'    => false,
                'error_type' => 'validation',
                'message'    => __('لطفاً کد امنیتی را وارد کنید.', 'dakhl')
            ];
        }

        // Prepare POST fields
        $post_data = [
            '__EVENTTARGET'        => 'btnSearch',
            '__EVENTARGUMENT'      => '',
            '__VIEWSTATE'          => $session['viewstate'],
            '__VIEWSTATEGENERATOR' => $session['generator'],
            '__VIEWSTATEENCRYPTED' => '',
            '__EVENTVALIDATION'    => $session['eventvalidation'],
            'txtbSearch'           => $tracking_code,
            'txtCaptcha'           => $captcha_value
        ];

        $post_query = http_build_query($post_data);

        $res = self::request(self::POST_URL, [
            'cookie_str'  => $session['cookie_str'],
            'post_fields' => $post_query,
            'timeout'     => 15
        ]);

        if (!$res['success']) {
            return [
                'success'    => false,
                'error_type' => 'network',
                'message'    => __('خطا در دریافت پاسخ از سرور پست: ', 'dakhl') . $res['error']
            ];
        }

        $html = $res['body'];

        // 1. Check for Captcha Error
        if (strpos($html, 'کد امنیتی اشتباه است') !== false) {
            $new_cap = self::refresh_session_captcha($token);
            return [
                'success'     => false,
                'error_type'  => 'captcha',
                'message'     => __('کد امنیتی اشتباه است. لطفاً کد جدید نمایش‌داده‌شده را وارد کنید.', 'dakhl'),
                'new_captcha' => !empty($new_cap['captcha_image']) ? $new_cap['captcha_image'] : null,
                'new_token'   => !empty($new_cap['token']) ? $new_cap['token'] : $token
            ];
        }

        // 2. Check for Invalid Barcode
        if (strpos($html, 'بارکد نامعتبر است') !== false || strpos($html, 'مرسوله ای با مشخصات وارد شده یافت نشد') !== false) {
            $new_cap = self::refresh_session_captcha($token);
            return [
                'success'     => false,
                'error_type'  => 'not_found',
                'message'     => __('مرسوله‌ای با این بارکد در سامانه پست یافت نشد. لطفاً از صحت شماره ۲۴ رقمی اطمینان حاصل فرمایید.', 'dakhl'),
                'new_captcha' => !empty($new_cap['captcha_image']) ? $new_cap['captcha_image'] : null,
                'new_token'   => !empty($new_cap['token']) ? $new_cap['token'] : $token
            ];
        }

        // 3. Check for Expired Archive Notice (more than 6 months old)
        if (strpos($html, 'بیش از شش ماه گذشته') !== false) {
            $new_cap = self::refresh_session_captcha($token);
            return [
                'success'     => false,
                'error_type'  => 'expired',
                'message'     => __('از آخرین سیر این مرسوله بیش از ۶ ماه گذشته و اطلاعات آن در سامانه پست بایگانی شده است.', 'dakhl'),
                'new_captcha' => !empty($new_cap['captcha_image']) ? $new_cap['captcha_image'] : null,
                'new_token'   => !empty($new_cap['token']) ? $new_cap['token'] : $token
            ];
        }

        // 4. Extract Tracking Results
        $parsed = self::parse_tracking_html($html, $tracking_code);

        if (!$parsed['found']) {
            $new_cap = self::refresh_session_captcha($token);
            return [
                'success'     => false,
                'error_type'  => 'empty_result',
                'message'     => __('نتیجه‌ای برای این بارکد بازگردانده نشد.', 'dakhl'),
                'new_captcha' => !empty($new_cap['captcha_image']) ? $new_cap['captcha_image'] : null
            ];
        }

        return [
            'success'       => true,
            'tracking_code' => $tracking_code,
            'summary'       => $parsed['summary'],
            'timeline'      => $parsed['timeline'],
            'html'          => self::render_result_markup($parsed, $tracking_code)
        ];
    }

    /**
     * Parse HTML response from tracking.post.ir
     */
    private static function parse_tracking_html($html, $tracking_code) {
        $result = [
            'found'    => false,
            'summary'  => [],
            'timeline' => [],
            'raw_pnl'  => ''
        ];

        // Isolate pnlResult container
        if (preg_match('/<div[^>]*id=["\']pnlResult["\'][^>]*>(.*?)<\/div>\s*<div[^>]*id=["\']pnlCheckNumber["\']/s', $html, $matches)) {
            $pnl_content = $matches[1];
        } elseif (preg_match('/<div[^>]*id=["\']pnlResult["\'][^>]*>(.*?)<\/div>\s*<\/div>/s', $html, $matches)) {
            $pnl_content = $matches[1];
        } else {
            $pnl_content = $html;
        }

        $result['raw_pnl'] = $pnl_content;

        if (empty(trim(strip_tags($pnl_content)))) {
            return $result;
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $pnl_content);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        // 1. Extract Summary pairs
        $summary_items = [];
        $header_nodes = $xpath->query("//*[contains(@class, 'newcolheader') or contains(@class, 'colheader')]");
        if ($header_nodes && $header_nodes->length > 0) {
            foreach ($header_nodes as $hn) {
                $label = trim($hn->textContent);
                $parent = $hn->parentNode;
                if ($parent) {
                    $data_node = $xpath->query(".//*[contains(@class, 'newcoldata') or contains(@class, 'coldata')]", $parent);
                    if ($data_node && $data_node->length > 0) {
                        $val = trim($data_node->item(0)->textContent);
                        if (!empty($label) && !empty($val)) {
                            $summary_items[$label] = $val;
                        }
                    }
                }
            }
        }

        // 2. Extract Table rows
        $timeline = [];
        $tables = $dom->getElementsByTagName('table');
        foreach ($tables as $tbl) {
            $rows = $tbl->getElementsByTagName('tr');
            $headers = [];
            foreach ($rows as $rowIndex => $row) {
                $th_cells = $row->getElementsByTagName('th');
                if ($th_cells->length > 0) {
                    $headers = [];
                    foreach ($th_cells as $th) {
                        $headers[] = trim($th->textContent);
                    }
                    continue;
                }

                $td_cells = $row->getElementsByTagName('td');
                if ($td_cells->length > 0) {
                    $row_data = [];
                    foreach ($td_cells as $colIndex => $td) {
                        $key = isset($headers[$colIndex]) ? $headers[$colIndex] : "col_{$colIndex}";
                        $row_data[$key] = trim(preg_replace('/\s+/', ' ', $td->textContent));
                    }
                    if (!empty($row_data)) {
                        $timeline[] = $row_data;
                    }
                }
            }
        }

        if (!empty($timeline) || !empty($summary_items)) {
            $result['found'] = true;
            $result['summary'] = $summary_items;
            $result['timeline'] = $timeline;
        } elseif (strpos($pnl_content, 'table') !== false || strlen(strip_tags($pnl_content)) > 40) {
            $result['found'] = true;
        }

        return $result;
    }

    /**
     * Render Post Tracking Result HTML
     */
    public static function render_result_markup($data, $tracking_code) {
        $summary = $data['summary'];
        $timeline = $data['timeline'];

        $is_delivered = false;
        $last_step_text = __('در حال انتقال', 'dakhl');

        if (!empty($timeline)) {
            $last_event = end($timeline);
            foreach ($last_event as $k => $v) {
                if (mb_strpos($v, 'تحویل') !== false || mb_strpos($v, 'توزیع شد') !== false) {
                    $is_delivered = true;
                }
                if (mb_strpos($k, 'وضعیت') !== false || mb_strpos($k, 'رویداد') !== false) {
                    $last_step_text = $v;
                }
            }
        }

        ob_start();
        ?>
        <div class="dakhl-tracking-result animate-fade-in">
            <!-- Header Overview Card -->
            <div class="dakhl-trk-card dakhl-trk-overview">
                <div class="dakhl-trk-header">
                    <div class="dakhl-trk-code-badge">
                        <span class="dakhl-trk-label"><?php esc_html_e('کد مرسوله:', 'dakhl'); ?></span>
                        <strong class="dakhl-trk-code"><?php echo esc_html($tracking_code); ?></strong>
                        <button type="button" class="dakhl-trk-copy-btn" data-code="<?php echo esc_attr($tracking_code); ?>" title="<?php esc_attr_e('کپی کد', 'dakhl'); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        </button>
                    </div>

                    <div class="dakhl-trk-status-pill <?php echo $is_delivered ? 'status-delivered' : 'status-in-transit'; ?>">
                        <span class="status-dot"></span>
                        <span class="status-text"><?php echo $is_delivered ? esc_html__('تحویل داده شد', 'dakhl') : esc_html__('در حال انتقال و سیر پستی', 'dakhl'); ?></span>
                    </div>
                </div>

                <?php if (!empty($summary)) : ?>
                    <div class="dakhl-trk-summary-grid">
                        <?php foreach ($summary as $lbl => $val) : ?>
                            <div class="dakhl-trk-meta-item">
                                <span class="dakhl-trk-meta-label"><?php echo esc_html($lbl); ?>:</span>
                                <span class="dakhl-trk-meta-val"><?php echo esc_html($val); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Steps Timeline -->
            <?php if (!empty($timeline)) : ?>
                <div class="dakhl-trk-card dakhl-trk-timeline-wrapper">
                    <h3 class="dakhl-trk-section-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                        <?php esc_html_e('مراحل سیر و جابجایی مرسوله', 'dakhl'); ?>
                    </h3>

                    <div class="dakhl-trk-timeline">
                        <?php
                        $total_steps = count($timeline);
                        foreach ($timeline as $idx => $step) :
                            $is_latest = ($idx === $total_steps - 1);

                            $date = '';
                            $time = '';
                            $point = '';
                            $desc = '';
                            $sign = '';

                            foreach ($step as $k => $v) {
                                if (mb_strpos($k, 'تاریخ') !== false) $date = $v;
                                elseif (mb_strpos($k, 'ساعت') !== false) $time = $v;
                                elseif (mb_strpos($k, 'نقطه') !== false || mb_strpos($k, 'واحد') !== false) $point = $v;
                                elseif (mb_strpos($k, 'رویداد') !== false || mb_strpos($k, 'شرح') !== false || mb_strpos($k, 'وضعیت') !== false) $desc = $v;
                                elseif (mb_strpos($k, 'امضا') !== false || mb_strpos($k, 'نامه‌رسان') !== false) $sign = $v;
                            }

                            if (empty($desc)) {
                                $vals = array_values($step);
                                $desc = isset($vals[4]) ? $vals[4] : (isset($vals[3]) ? $vals[3] : '');
                            }
                        ?>
                            <div class="dakhl-trk-step <?php echo $is_latest ? 'is-latest' : ''; ?>">
                                <div class="dakhl-trk-marker">
                                    <span class="marker-circle"></span>
                                    <span class="marker-line"></span>
                                </div>
                                <div class="dakhl-trk-content">
                                    <div class="dakhl-trk-time-badge">
                                        <?php if (!empty($date)) : ?>
                                            <span class="dakhl-date"><?php echo esc_html($date); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($time)) : ?>
                                            <span class="dakhl-time"><?php echo esc_html($time); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($point)) : ?>
                                        <h4 class="dakhl-trk-point">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                            <?php echo esc_html($point); ?>
                                        </h4>
                                    <?php endif; ?>

                                    <?php if (!empty($desc)) : ?>
                                        <p class="dakhl-trk-desc"><?php echo esc_html($desc); ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($sign)) : ?>
                                        <div class="dakhl-trk-agent">
                                            <span class="agent-label"><?php esc_html_e('تحویل‌گیرنده / نامه‌رسان:', 'dakhl'); ?></span>
                                            <span class="agent-name"><?php echo esc_html($sign); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else : ?>
                <div class="dakhl-trk-card dakhl-trk-raw-content">
                    <?php echo wp_kses_post($data['raw_pnl']); ?>
                </div>
            <?php endif; ?>

            <!-- Action buttons -->
            <div class="dakhl-trk-actions">
                <button type="button" class="dakhl-btn-new-query" onclick="window.dakhlResetPostTracking()">
                    <span><?php esc_html_e('استعلام مرسوله دیگر', 'dakhl'); ?></span>
                    <svg class="btn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                </button>
                <button type="button" class="dakhl-btn-print" onclick="window.print()">
                    <span><?php esc_html_e('چاپ وضعیت مرسوله', 'dakhl'); ?></span>
                    <svg class="btn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                </button>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX: WooCommerce Order Tracking
     */
    public static function ajax_order_tracking_query() {
        check_ajax_referer('dakhl_post_tracking_nonce', 'nonce');

        $order_id = isset($_POST['order_id']) ? sanitize_text_field($_POST['order_id']) : '';
        $phone    = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';

        $order_id = self::normalize_numbers($order_id);
        $order_id = preg_replace('/[^0-9]/', '', $order_id);

        $phone = self::normalize_numbers($phone);
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (empty($order_id)) {
            wp_send_json_error([
                'message' => __('لطفاً شماره سفارش یا فاکتور را وارد نمایید.', 'dakhl')
            ]);
        }

        if (!function_exists('wc_get_order')) {
            wp_send_json_error([
                'message' => __('ووکامرس بر روی این سایت فعال نیست.', 'dakhl')
            ]);
        }

        $order = wc_get_order((int) $order_id);
        if (!$order) {
            wp_send_json_error([
                'message' => __('سفارشی با این شماره در سیستم یافت نشد. لطفاً از صحت شماره سفارش یا فاکتور اطمینان حاصل فرمایید.', 'dakhl')
            ]);
        }

        // Verify Phone if required
        $require_phone = Helper::get_option('tracking_require_phone', '1') === '1';
        if ($require_phone) {
            if (empty($phone)) {
                wp_send_json_error([
                    'message' => __('جهت حفظ امنیت سفارش، وارد کردن شماره همراه ثبت‌شده الزامی است.', 'dakhl')
                ]);
            }

            $order_phone = $order->get_billing_phone();
            $order_phone_clean = self::normalize_numbers($order_phone);
            $order_phone_clean = preg_replace('/[^0-9]/', '', $order_phone_clean);

            $p1 = substr($phone, -7);
            $p2 = substr($order_phone_clean, -7);

            if (empty($order_phone_clean) || $p1 !== $p2) {
                wp_send_json_error([
                    'message' => __('شماره همراه وارد شده با اطلاعات ثبت‌شده برای این سفارش مطابقت ندارد.', 'dakhl')
                ]);
            }
        }

        $tracking_code = self::get_order_tracking_code($order);
        $status_slug = $order->get_status();
        $status_name = wc_get_order_status_name($status_slug);

        // Progress step calculation
        $active_step = 3;
        $status_type = 'processing';

        if (in_array($status_slug, ['completed'], true)) {
            $active_step = 5;
            $status_type = 'completed';
        } elseif (in_array($status_slug, ['shipped', 'shipping'], true)) {
            $active_step = 4;
            $status_type = 'shipped';
        } elseif (in_array($status_slug, ['processing'], true)) {
            $active_step = (!empty($tracking_code)) ? 4 : 3;
            $status_type = (!empty($tracking_code)) ? 'shipped' : 'processing';
        } elseif (in_array($status_slug, ['on-hold'], true)) {
            $active_step = 2;
            $status_type = 'on-hold';
        } elseif (in_array($status_slug, ['pending'], true)) {
            $active_step = 1;
            $status_type = 'pending';
        } elseif (in_array($status_slug, ['cancelled', 'refunded', 'failed'], true)) {
            $active_step = 0;
            $status_type = 'cancelled';
        }

        // Collect Items
        $items_data = [];
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $img_url = '';
            if ($product) {
                $img_id = $product->get_image_id();
                $img_url = $img_id ? wp_get_attachment_image_url($img_id, 'thumbnail') : wc_placeholder_img_src();
            }
            $items_data[] = [
                'name'  => $item->get_name(),
                'qty'   => $item->get_quantity(),
                'total' => wc_price($item->get_total(), ['currency' => $order->get_currency()]),
                'image' => $img_url ?: wc_placeholder_img_src()
            ];
        }

        $date_created = $order->get_date_created() ? date_i18n('Y/m/d - H:i', $order->get_date_created()->getTimestamp()) : '';
        $shipping_method = $order->get_shipping_method() ?: __('روش ارسال استاندارد', 'dakhl');
        $customer_name = trim($order->get_formatted_billing_full_name());
        $city = $order->get_shipping_city() ?: $order->get_billing_city();
        $state = $order->get_shipping_state() ?: $order->get_billing_state();
        $total_formatted = $order->get_formatted_order_total();

        $rendered_html = self::render_order_result_markup([
            'order_id'        => $order->get_id(),
            'status_slug'     => $status_slug,
            'status_name'     => $status_name,
            'status_type'     => $status_type,
            'active_step'     => $active_step,
            'tracking_code'   => $tracking_code,
            'date_created'    => $date_created,
            'shipping_method' => $shipping_method,
            'customer_name'   => $customer_name,
            'city_state'      => trim("$state - $city", ' -'),
            'total_formatted' => $total_formatted,
            'items'           => $items_data
        ]);

        wp_send_json_success([
            'order_id'      => $order->get_id(),
            'tracking_code' => $tracking_code,
            'html'          => $rendered_html
        ]);
    }

    /**
     * Render WooCommerce Order Result Markup
     */
    public static function render_order_result_markup($data) {
        $order_id        = $data['order_id'];
        $status_name     = $data['status_name'];
        $status_type     = $data['status_type'];
        $active_step     = $data['active_step'];
        $tracking_code   = $data['tracking_code'];
        $date_created    = $data['date_created'];
        $shipping_method = $data['shipping_method'];
        $customer_name   = $data['customer_name'];
        $city_state      = $data['city_state'];
        $total_formatted = $data['total_formatted'];
        $items           = $data['items'];

        $steps = [
            1 => ['title' => __('ثبت سفارش', 'dakhl'), 'icon' => 'check'],
            2 => ['title' => __('تأیید مالی', 'dakhl'), 'icon' => 'credit-card'],
            3 => ['title' => __('بسته‌بندی در انبار', 'dakhl'), 'icon' => 'package'],
            4 => ['title' => __('تحویل به پست / پیک', 'dakhl'), 'icon' => 'truck'],
            5 => ['title' => __('تحویل به خریدار', 'dakhl'), 'icon' => 'home']
        ];

        ob_start();
        ?>
        <div class="dakhl-order-tracking-result animate-fade-in">
            <!-- Order Header Card -->
            <div class="dakhl-trk-card dakhl-order-header-card">
                <div class="dakhl-order-header-top">
                    <div class="dakhl-order-id-group">
                        <span class="dakhl-order-badge"><?php echo sprintf(esc_html__('سفارش #%s', 'dakhl'), $order_id); ?></span>
                        <?php if (!empty($date_created)) : ?>
                            <span class="dakhl-order-date"><?php echo esc_html($date_created); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dakhl-trk-status-pill status-<?php echo esc_attr($status_type); ?>">
                        <span class="status-dot"></span>
                        <span class="status-text"><?php echo esc_html($status_name); ?></span>
                    </div>
                </div>

                <!-- 5-Step Progress Bar -->
                <?php if ($active_step > 0) : ?>
                    <div class="dakhl-order-steps-bar">
                        <div class="dakhl-steps-track">
                            <div class="dakhl-steps-progress" style="width: <?php echo min(100, max(0, ($active_step - 1) * 25)); ?>%;"></div>
                        </div>
                        <div class="dakhl-steps-items">
                            <?php foreach ($steps as $st_idx => $st_info) :
                                $is_done = ($st_idx <= $active_step);
                                $is_current = ($st_idx === $active_step);
                            ?>
                                <div class="dakhl-step-item <?php echo $is_done ? 'is-done' : ''; ?> <?php echo $is_current ? 'is-current' : ''; ?>">
                                    <div class="dakhl-step-dot">
                                        <?php if ($is_done && !$is_current) : ?>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        <?php else : ?>
                                            <span><?php echo esc_html($st_idx); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="dakhl-step-text"><?php echo esc_html($st_info['title']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="dakhl-order-active-step-badge">
                            <span class="active-step-dot"></span>
                            <span><?php echo sprintf(esc_html__('مرحله فعلی سفارش: %s', 'dakhl'), isset($steps[$active_step]['title']) ? esc_html($steps[$active_step]['title']) : ''); ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Spotlight: Post Tracking Highlight Card -->
            <?php if (!empty($tracking_code)) : ?>
                <div class="dakhl-trk-card dakhl-post-spotlight-card">
                    <div class="dakhl-spotlight-inner">
                        <div class="dakhl-spotlight-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="1" y="3" width="15" height="13"></rect>
                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                <circle cx="18.5" cy="18.5" r="2.5"></circle>
                            </svg>
                        </div>
                        <div class="dakhl-spotlight-content">
                            <span class="dakhl-spotlight-tag"><?php esc_html_e('مرسوله تحویل شرکت پست شد', 'dakhl'); ?></span>
                            <h3 class="dakhl-spotlight-title"><?php esc_html_e('کد رهگیری مرسوله پستی سفارش شما صادر شد', 'dakhl'); ?></h3>
                            <div class="dakhl-spotlight-code-row">
                                <span class="code-label"><?php esc_html_e('بارکد ۲۴ رقمی:', 'dakhl'); ?></span>
                                <code class="code-value"><?php echo esc_html($tracking_code); ?></code>
                                <button type="button" class="dakhl-trk-copy-btn" data-code="<?php echo esc_attr($tracking_code); ?>" title="<?php esc_attr_e('کپی کد', 'dakhl'); ?>">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                </button>
                            </div>
                        </div>
                        <div class="dakhl-spotlight-action">
                            <button type="button" class="dakhl-btn-switch-to-post" data-barcode="<?php echo esc_attr($tracking_code); ?>">
                                <span><?php esc_html_e('مشاهده سیر لحظه‌ای در سامانه پست', 'dakhl'); ?></span>
                                <svg class="btn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </button>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <div class="dakhl-trk-card dakhl-post-pending-card">
                    <div class="dakhl-pending-icon">📦</div>
                    <div class="dakhl-pending-content">
                        <h4><?php esc_html_e('سفارش در حال آماده‌سازی و بسته‌بندی در انبار است', 'dakhl'); ?></h4>
                        <p><?php esc_html_e('به محض تحویل بسته به واحد ارسال شرکت ملی پست، بارکد اختصاصی ۲۴ رقمی در این قسمت قرار خواهد گرفت.', 'dakhl'); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Order Details Bento Grid -->
            <div class="dakhl-trk-card dakhl-order-details-grid">
                <?php if (!empty($customer_name)) : ?>
                    <div class="dakhl-trk-meta-item">
                        <span class="dakhl-trk-meta-label"><?php esc_html_e('تحویل‌گیرنده:', 'dakhl'); ?></span>
                        <span class="dakhl-trk-meta-val"><?php echo esc_html($customer_name); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($city_state)) : ?>
                    <div class="dakhl-trk-meta-item">
                        <span class="dakhl-trk-meta-label"><?php esc_html_e('مقصد ارسال:', 'dakhl'); ?></span>
                        <span class="dakhl-trk-meta-val"><?php echo esc_html($city_state); ?></span>
                    </div>
                <?php endif; ?>

                <div class="dakhl-trk-meta-item">
                    <span class="dakhl-trk-meta-label"><?php esc_html_e('روش ارسال:', 'dakhl'); ?></span>
                    <span class="dakhl-trk-meta-val"><?php echo esc_html($shipping_method); ?></span>
                </div>

                <div class="dakhl-trk-meta-item">
                    <span class="dakhl-trk-meta-label"><?php esc_html_e('مبلغ کل فاکتور:', 'dakhl'); ?></span>
                    <span class="dakhl-trk-meta-val dakhl-total-price"><?php echo wp_kses_post($total_formatted); ?></span>
                </div>
            </div>

            <!-- Ordered Items List -->
            <?php if (!empty($items)) : ?>
                <div class="dakhl-trk-card dakhl-order-items-card">
                    <h3 class="dakhl-trk-section-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        <?php esc_html_e('اقلام ثبت‌شده در سفارش', 'dakhl'); ?>
                    </h3>
                    <div class="dakhl-order-items-list">
                        <?php foreach ($items as $itm) : ?>
                            <div class="dakhl-order-item-row">
                                <img src="<?php echo esc_url($itm['image']); ?>" alt="<?php echo esc_attr($itm['name']); ?>" class="dakhl-item-thumb" />
                                <div class="dakhl-item-info">
                                    <h4 class="dakhl-item-name"><?php echo esc_html($itm['name']); ?></h4>
                                    <span class="dakhl-item-qty"><?php echo sprintf(esc_html__('تعداد: %s عدد', 'dakhl'), $itm['qty']); ?></span>
                                </div>
                                <div class="dakhl-item-price">
                                    <?php echo wp_kses_post($itm['total']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Action buttons -->
            <div class="dakhl-trk-actions">
                <button type="button" class="dakhl-btn-new-query" onclick="window.dakhlResetOrderTracking()">
                    <span><?php esc_html_e('پیگیری سفارش دیگر', 'dakhl'); ?></span>
                    <svg class="btn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                </button>
                <button type="button" class="dakhl-btn-print" onclick="window.print()">
                    <span><?php esc_html_e('چاپ فاکتور سفارش', 'dakhl'); ?></span>
                    <svg class="btn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                </button>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Convert Persian and Arabic numerals to English
     */
    public static function normalize_numbers($string) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $string = str_replace($persian, $english, $string);
        return str_replace($arabic, $english, $string);
    }

    /**
     * AJAX: Initialize Session & Fetch First Captcha
     */
    public static function ajax_init_session() {
        check_ajax_referer('dakhl_post_tracking_nonce', 'nonce');
        $res = self::create_session();
        if ($res['success']) {
            wp_send_json_success($res);
        } else {
            wp_send_json_error($res);
        }
    }

    /**
     * AJAX: Refresh Captcha for active session
     */
    public static function ajax_refresh_captcha() {
        check_ajax_referer('dakhl_post_tracking_nonce', 'nonce');
        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        $res = self::refresh_session_captcha($token);
        if ($res['success']) {
            wp_send_json_success($res);
        } else {
            wp_send_json_error($res);
        }
    }

    /**
     * AJAX: Submit Query
     */
    public static function ajax_query_tracking() {
        check_ajax_referer('dakhl_post_tracking_nonce', 'nonce');

        $token         = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        $tracking_code = isset($_POST['tracking_code']) ? sanitize_text_field($_POST['tracking_code']) : '';
        $captcha_value = isset($_POST['captcha']) ? sanitize_text_field($_POST['captcha']) : '';

        $res = self::query_tracking($token, $tracking_code, $captcha_value);

        if ($res['success']) {
            wp_send_json_success($res);
        } else {
            wp_send_json_error($res);
        }
    }

    /**
     * Render Shortcode Form with Dual Mode & Ultra-Modern Bento Design
     */
    public static function render_shortcode($atts) {
        $initial_barcode = isset($_GET['barcode']) ? sanitize_text_field($_GET['barcode']) : '';
        if (empty($initial_barcode) && isset($_GET['track'])) {
            $initial_barcode = sanitize_text_field($_GET['track']);
        }
        $initial_barcode = self::normalize_numbers($initial_barcode);

        $initial_order_id = isset($_GET['order_id']) ? sanitize_text_field($_GET['order_id']) : '';
        $initial_order_id = self::normalize_numbers($initial_order_id);

        $initial_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : (!empty($initial_barcode) ? 'post' : 'order');

        // Theme Options
        $enable_hero        = Helper::get_option('tracking_page_enable_hero', '1') === '1';
        $title              = Helper::get_option('tracking_page_title', 'سامانه رهگیری سفارش و مرسولات پستی');
        $subtitle           = Helper::fix_newlines(Helper::get_option('tracking_page_subtitle', 'با وارد کردن شماره سفارش یا بارکد پستی، از آخرین وضعیت پردازش و جابجایی بسته خود مطلع شوید.'));
        $enable_order_tab   = Helper::get_option('tracking_enable_order_tab', '1') === '1';
        $enable_post_tab    = Helper::get_option('tracking_enable_post_tab', '1') === '1';
        $require_phone      = Helper::get_option('tracking_require_phone', '1') === '1';
        $order_title        = Helper::get_option('tracking_order_title', 'پیگیری با شماره فاکتور');
        $order_desc         = Helper::fix_newlines(Helper::get_option('tracking_order_desc', 'شماره سفارش (فاکتور) و شماره همراه ثبت‌شده هنگام خرید را وارد فرمایید.'));
        $post_title         = Helper::get_option('tracking_post_title', 'رهگیری مستقیم بارکد پستی');
        $post_desc          = Helper::fix_newlines(Helper::get_option('tracking_post_desc', 'کد ۲۴ رقمی مرسوله پستی را همراه با کد امنیتی تصویر وارد فرمایید.'));
        $enable_demo_btn    = Helper::get_option('tracking_enable_demo_btn', '1') === '1';
        $demo_order_id      = Helper::get_option('tracking_demo_order_id', '3031');
        $demo_phone         = Helper::get_option('tracking_demo_phone', '09121234567');
        $demo_barcode       = Helper::get_option('tracking_demo_barcode', '109720324100018540000114');

        if (!$enable_order_tab && $enable_post_tab) {
            $initial_tab = 'post';
        }

        ob_start();
        ?>
        <div class="dakhl-post-tracking-container" id="dakhl-post-tracking-app" data-active-tab="<?php echo esc_attr($initial_tab); ?>">
            
            <!-- Hero Header -->
            <?php if ($enable_hero) : ?>
                <div class="dakhl-trk-hero">
                    <h1 class="dakhl-trk-hero-title"><?php echo esc_html($title); ?></h1>
                    <p class="dakhl-trk-hero-subtitle"><?php echo nl2br(esc_html($subtitle)); ?></p>
                    
                    <!-- Floating Truck Illustration Animation -->
                    <div class="dakhl-trk-hero-visual">
                        <div class="dakhl-float-truck">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="1" y="3" width="15" height="13" rx="2"></rect>
                                <polygon points="16 8 20 8 23 11 23 16 16 16 8"></polygon>
                                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                <circle cx="18.5" cy="18.5" r="2.5"></circle>
                            </svg>
                        </div>
                        <div class="dakhl-truck-road"></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Main Interactive Card -->
            <div class="dakhl-trk-card dakhl-trk-main-card">
                
                <!-- Segmented Tabs (Order vs Direct Post) -->
                <?php if ($enable_order_tab && $enable_post_tab) : ?>
                    <div class="dakhl-trk-tabs-wrap">
                        <div class="dakhl-trk-segmented-control" role="tablist">
                            <button type="button" class="dakhl-tab-btn <?php echo ($initial_tab === 'order') ? 'is-active' : ''; ?>" data-target="order" role="tab">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                <span><?php echo esc_html($order_title); ?></span>
                            </button>
                            <button type="button" class="dakhl-tab-btn <?php echo ($initial_tab === 'post') ? 'is-active' : ''; ?>" data-target="post" role="tab">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                                <span><?php echo esc_html($post_title); ?></span>
                            </button>
                            <div class="dakhl-tab-indicator"></div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Tab 1: Order / Invoice Tracking -->
                <?php if ($enable_order_tab) : ?>
                    <div class="dakhl-tab-panel <?php echo ($initial_tab === 'order') ? 'is-active' : ''; ?>" id="dakhl-tab-order" role="tabpanel">
                        <div class="dakhl-panel-intro">
                            <p class="dakhl-panel-desc"><?php echo nl2br(esc_html($order_desc)); ?></p>
                            <?php if ($enable_demo_btn && !empty($demo_order_id)) : ?>
                                <div class="dakhl-trk-demo-wrap">
                                    <button type="button" class="dakhl-btn-demo dakhl-btn-demo-order" data-order="<?php echo esc_attr($demo_order_id); ?>" data-phone="<?php echo esc_attr($demo_phone); ?>">
                                        <svg class="demo-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 2v7.31L4.69 18.2a2 2 0 0 0 1.69 2.8h15.24a2 2 0 0 0 1.69-2.8L18 9.31V2"></path><path d="M8 2h8"></path><path d="M6 13h12"></path></svg>
                                        <span><?php esc_html_e('تست سریع با اطلاعات نمونه (سفارش #', 'dakhl'); ?><?php echo esc_html($demo_order_id); ?>)</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <form id="dakhl-order-form" class="dakhl-form" onsubmit="return false;">
                            <div class="dakhl-trk-form-grid <?php echo $require_phone ? 'two-cols' : 'one-col'; ?>">
                                <div class="dakhl-trk-field-group">
                                    <label for="dakhl-order-id" class="dakhl-trk-label">
                                        <?php esc_html_e('شماره سفارش یا فاکتور', 'dakhl'); ?>
                                        <span class="required">*</span>
                                    </label>
                                    <div class="dakhl-trk-input-wrap">
                                        <input 
                                            type="text" 
                                            id="dakhl-order-id" 
                                            class="dakhl-trk-input ltr-input" 
                                            placeholder="مثال: 1042" 
                                            value="<?php echo esc_attr($initial_order_id); ?>"
                                            autocomplete="off"
                                            dir="ltr"
                                            required
                                        />
                                        <span class="dakhl-trk-input-icon">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="9" x2="20" y2="9"></line><line x1="4" y1="15" x2="20" y2="15"></line><line x1="10" y1="3" x2="8" y2="21"></line><line x1="16" y1="3" x2="14" y2="21"></line></svg>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($require_phone) : ?>
                                    <div class="dakhl-trk-field-group">
                                        <label for="dakhl-order-phone" class="dakhl-trk-label">
                                            <?php esc_html_e('شماره همراه ثبت‌شده', 'dakhl'); ?>
                                            <span class="required">*</span>
                                        </label>
                                        <div class="dakhl-trk-input-wrap">
                                            <input 
                                                type="tel" 
                                                id="dakhl-order-phone" 
                                                class="dakhl-trk-input ltr-input" 
                                                placeholder="مثال: 09121234567" 
                                                autocomplete="tel"
                                                dir="ltr"
                                                required
                                            />
                                            <span class="dakhl-trk-input-icon">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                            </span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div id="dakhl-order-alert" class="dakhl-trk-alert" style="display:none;"></div>

                            <div class="dakhl-trk-submit-wrap">
                                <button type="submit" id="dakhl-order-submit" class="dakhl-btn-primary">
                                    <span class="btn-spinner" style="display:none;"></span>
                                    <span class="btn-text">
                                        <span class="btn-label"><?php esc_html_e('استعلام وضعیت سفارش', 'dakhl'); ?></span>
                                        <svg class="btn-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Tab 2: Direct Post Tracking -->
                <?php if ($enable_post_tab) : ?>
                    <div class="dakhl-tab-panel <?php echo ($initial_tab === 'post') ? 'is-active' : ''; ?>" id="dakhl-tab-post" role="tabpanel">
                        <div class="dakhl-panel-intro">
                            <p class="dakhl-panel-desc"><?php echo nl2br(esc_html($post_desc)); ?></p>
                            <?php if ($enable_demo_btn && !empty($demo_barcode)) : ?>
                                <div class="dakhl-trk-demo-wrap">
                                    <button type="button" class="dakhl-btn-demo dakhl-btn-demo-barcode" data-barcode="<?php echo esc_attr($demo_barcode); ?>">
                                        <svg class="demo-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 2v7.31L4.69 18.2a2 2 0 0 0 1.69 2.8h15.24a2 2 0 0 0 1.69-2.8L18 9.31V2"></path><path d="M8 2h8"></path><path d="M6 13h12"></path></svg>
                                        <span><?php esc_html_e('درج بارکد ۲۴ رقمی نمونه جهت تست', 'dakhl'); ?></span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <form id="dakhl-trk-form" class="dakhl-form" onsubmit="return false;">
                            <input type="hidden" id="dakhl-trk-token" value="" />

                            <!-- Barcode Input -->
                            <div class="dakhl-trk-field-group">
                                <label for="dakhl-trk-barcode" class="dakhl-trk-label">
                                    <?php esc_html_e('شماره مرسوله (بارکد)', 'dakhl'); ?>
                                    <span class="required">*</span>
                                </label>
                                <div class="dakhl-trk-input-wrap">
                                    <input 
                                        type="text" 
                                        id="dakhl-trk-barcode" 
                                        class="dakhl-trk-input ltr-input" 
                                        placeholder="مثال: 123456789012345678901234" 
                                        maxlength="30"
                                        value="<?php echo esc_attr($initial_barcode); ?>"
                                        autocomplete="off"
                                        dir="ltr"
                                        required
                                    />
                                    <span class="dakhl-trk-input-icon">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="5" x2="3" y2="19"></line><line x1="7" y1="5" x2="7" y2="19"></line><line x1="11" y1="5" x2="11" y2="19"></line><line x1="15" y1="5" x2="15" y2="19"></line><line x1="19" y1="5" x2="19" y2="19"></line><line x1="21" y1="5" x2="21" y2="19"></line></svg>
                                    </span>
                                </div>
                                <span class="dakhl-trk-input-hint"><?php esc_html_e('بارکد پستی معمولاً ۱۳، ۱۴ یا ۲۴ رقمی است.', 'dakhl'); ?></span>
                            </div>

                            <!-- Captcha Input & Image -->
                            <div class="dakhl-trk-field-group">
                                <label for="dakhl-trk-captcha" class="dakhl-trk-label">
                                    <?php esc_html_e('کد امنیتی', 'dakhl'); ?>
                                    <span class="required">*</span>
                                </label>
                                <div class="dakhl-trk-captcha-row">
                                    <div class="dakhl-trk-captcha-img-box">
                                        <div id="dakhl-trk-captcha-loading" class="dakhl-trk-spinner-sm"></div>
                                        <img id="dakhl-trk-captcha-img" src="" alt="<?php esc_attr_e('کد امنیتی پست', 'dakhl'); ?>" style="display:none;" />
                                        <button type="button" id="dakhl-trk-captcha-refresh" class="dakhl-trk-refresh-btn" title="<?php esc_attr_e('تغییر تصویر امنیتی', 'dakhl'); ?>">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="23 4 23 10 17 10"></polyline>
                                                <polyline points="1 20 1 14 7 14"></polyline>
                                                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="dakhl-trk-captcha-input-box">
                                        <input 
                                            type="text" 
                                            id="dakhl-trk-captcha" 
                                            class="dakhl-trk-input ltr-input" 
                                            placeholder="<?php esc_attr_e('کد تصویر را وارد کنید', 'dakhl'); ?>" 
                                            maxlength="10"
                                            autocomplete="off"
                                            dir="ltr"
                                            required
                                        />
                                    </div>
                                </div>
                            </div>

                            <div id="dakhl-trk-alert" class="dakhl-trk-alert" style="display: none;"></div>

                            <div class="dakhl-trk-submit-wrap">
                                <button type="submit" id="dakhl-trk-submit" class="dakhl-btn-primary">
                                    <span class="btn-spinner" style="display:none;"></span>
                                    <span class="btn-text">
                                        <span class="btn-label"><?php esc_html_e('پیگیری و رهگیری مرسوله پستی', 'dakhl'); ?></span>
                                        <svg class="btn-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

            </div>

            <!-- Dynamic Order Results Container -->
            <div id="dakhl-order-result-container" class="dakhl-trk-results" style="display: none;"></div>

            <!-- Dynamic Post Results Container -->
            <div id="dakhl-trk-result-container" class="dakhl-trk-results" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
}
