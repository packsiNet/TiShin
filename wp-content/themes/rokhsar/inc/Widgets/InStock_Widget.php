<?php
namespace Dakhl\Widgets;

use WP_Widget;

if (!defined('ABSPATH')) {
    exit;
}

class InStock_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct(
            'dakhl_instock_widget',
            __('فیلتر کالاهای موجود (رخسار)', 'dakhl'),
            ['description' => __('دکمه سوئیچ برای فیلتر کردن فقط کالاهای موجود.', 'dakhl')]
        );
    }

    public function widget($args, $instance) {
        echo $args['before_widget'];
        
        $is_checked = isset($_GET['instock_filter']) && $_GET['instock_filter'] == '1';
        
        if ($is_checked) {
            $toggle_url = remove_query_arg(['paged', 'dakhl_ajax_products', 'instock_filter']);
        } else {
            $toggle_url = add_query_arg('instock_filter', '1', remove_query_arg(['paged', 'dakhl_ajax_products']));
        }
        $current_url = html_entity_decode(esc_url($toggle_url));

        ?>
        <div class="dakhl-instock-filter">
            <a href="<?php echo esc_url($current_url); ?>" class="dakhl-instock-toggle <?php echo $is_checked ? 'active' : ''; ?>">
                <span class="dakhl-instock-text"><?php esc_html_e('فقط کالاهای موجود', 'dakhl'); ?></span>
                <div class="dakhl-toggle-switch">
                    <span class="dakhl-toggle-knob">
                        <svg class="icon-off" xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        <svg class="icon-on" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    </span>
                </div>
            </a>
        </div>
        <?php
        echo $args['after_widget'];
    }

    public function form($instance) {
        echo '<p>' . esc_html__('این ابزارک تنظیمات خاصی ندارد و مستقیماً کلید نمایش کالاهای موجود را اضافه می‌کند.', 'dakhl') . '</p>';
    }
}
