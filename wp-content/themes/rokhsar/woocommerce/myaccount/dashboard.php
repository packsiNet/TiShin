<?php
/**
 * My Account Dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$current_user = wp_get_current_user();
?>
<div class="dakhl-dashboard bento-grid">
    
    <!-- Welcome Card Banner (Full Width) -->
    <div class="bento-card welcome-card">
        <div class="welcome-content">
            <div class="user-avatar">
                <?php echo get_avatar( $current_user->user_email, 90 ); ?>
            </div>
            <div class="user-details">
                <span class="greeting">خوش آمدید،</span>
                <h3 class="user-name"><?php echo esc_html( $current_user->display_name ); ?></h3>
                <span class="user-role">مشتری ویژه فروشگاه</span>
            </div>
        </div>
        <div class="welcome-actions">
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-account' ) ); ?>" class="edit-profile-btn">
                <img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/edit.svg' ) ); ?>" alt="ویرایش" width="20">
                ویرایش حساب کاربری
            </a>
        </div>
    </div>

    <!-- Action Card 1: Orders -->
    <a href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>" class="bento-card action-card ac-1">
        <div class="icon-wrap">
            <img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/bag-2.svg' ) ); ?>" alt="سفارشات">
        </div>
        <div class="action-texts">
            <h4>سفارشات من</h4>
            <span>پیگیری خریدهای شما</span>
        </div>
    </a>

    <!-- Action Card 2: Address -->
    <a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address' ) ); ?>" class="bento-card action-card ac-2">
        <div class="icon-wrap">
            <img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/location.svg' ) ); ?>" alt="آدرس">
        </div>
        <div class="action-texts">
            <h4>آدرس‌های من</h4>
            <span>مدیریت آدرس‌ها</span>
        </div>
    </a>

    <!-- Action Card 3: Account -->
    <a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-account' ) ); ?>" class="bento-card action-card ac-3">
        <div class="icon-wrap">
            <img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/profile.svg' ) ); ?>" alt="حساب">
        </div>
        <div class="action-texts">
            <h4>جزئیات حساب</h4>
            <span>تغییر رمز عبور</span>
        </div>
    </a>

    <!-- Support Tickets Bento Card (Full Width) -->
    <?php if ( class_exists( '\Dakhl\Core\Ticketing' ) && \Dakhl\Core\Ticketing::is_enabled() && \Dakhl\Core\Helper::get_option( 'ticketing_dashboard_card', '1' ) === '1' ) : 
        $tk_uid = get_current_user_id();
        $tk_active_count = \Dakhl\Core\Ticketing::get_user_active_count( $tk_uid );
        $tk_unread = \Dakhl\Core\Ticketing::get_user_unread_count( $tk_uid );
        $tk_latest = \Dakhl\Core\Ticketing::get_user_latest_ticket( $tk_uid );
    ?>
    <div class="bento-card ticketing-bento-card" style="grid-column: 1 / -1; background: linear-gradient(135deg, #ffffff 40%, #f0f9ff 100%); border: 1.5px solid #bae6fd; padding: 22px 28px; display: flex; flex-direction: row; align-items: center; justify-content: space-between; border-radius: 20px; box-shadow: 0 4px 20px rgba(14,165,233,0.06); gap: 20px; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 16px;">
            <div style="width: 52px; height: 52px; background: linear-gradient(135deg, #0ea5e9, #38bdf8); border-radius: 16px; display: flex; align-items: center; justify-content: center; color: #ffffff; box-shadow: 0 6px 18px rgba(14,165,233,0.3); flex-shrink: 0;">
                <img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/ticket-star.svg' ) ); ?>" alt="تیکت‌ها" width="28" style="filter: brightness(0) invert(1);">
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <h4 style="margin: 0; font-size: 16.5px; font-weight: 800; color: #0f172a;">مرکز پشتیبانی و تیکت‌ها</h4>
                    <?php if ( $tk_unread > 0 ) : ?>
                        <span style="background: #ef4444; color: #ffffff; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 100px; animation: tk-pulse 1.8s infinite;">
                            <?php echo \Dakhl\Core\Helper::to_persian_num( $tk_unread ); ?> پاسخ جدید
                        </span>
                    <?php elseif ( $tk_active_count > 0 ) : ?>
                        <span style="background: #e0f2fe; color: #0284c7; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 100px;">
                            <?php echo \Dakhl\Core\Helper::to_persian_num( $tk_active_count ); ?> تیکت در حال پیگیری
                        </span>
                    <?php endif; ?>
                </div>
                <p style="margin: 4px 0 0; font-size: 13px; color: #64748b;">
                    <?php if ( $tk_latest ) : ?>
                        آخرین وضعیت: «<?php echo esc_html( wp_trim_words( $tk_latest->subject, 6, '...' ) ); ?>» (<?php echo \Dakhl\Core\Ticketing::time_ago( $tk_latest->updated_at ); ?>)
                    <?php else : ?>
                        ارتباط سریع، مستقیم و ۲۴ ساعته با کارشناسان و پشتیبانی فروشگاه
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
            <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'tickets' ) ); ?>" style="text-decoration: none; background: #ffffff; color: #0f172a; border: 1.5px solid #cbd5e1; padding: 9px 18px; border-radius: 100px; font-size: 13px; font-weight: 700; transition: all 0.2s; white-space: nowrap; font-family: inherit;">
                مشاهده تیکت‌ها
            </a>
            <a href="<?php echo esc_url( add_query_arg('action', 'new', wc_get_account_endpoint_url( 'tickets' )) ); ?>" style="text-decoration: none; background: linear-gradient(135deg, #0ea5e9, #0284c7); color: #ffffff; padding: 9px 20px; border-radius: 100px; font-size: 13px; font-weight: 700; box-shadow: 0 4px 14px rgba(14,165,233,0.3); transition: all 0.2s; white-space: nowrap; font-family: inherit;">
                + ارسال تیکت جدید
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Top Products Horizontal Showcase (Full Width) -->
    <div class="bento-card top-products-horizontal">
        <div class="block-header">
            <div class="title-wrap">
                <h3>پیشنهادات ویژه برای شما</h3>
                <span>محبوب‌ترین محصولات فروشگاه را از دست ندهید</span>
            </div>
            <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="view-all-link">مشاهده فروشگاه</a>
        </div>
        <div class="products-grid">
            <?php
            // Fetch top products
            $args = array(
                'post_type' => 'product',
                'meta_key' => 'total_sales',
                'orderby' => 'meta_value_num',
                'posts_per_page' => 4,
            );
            $top_products = new WP_Query( $args );
            if ( $top_products->have_posts() ) {
                while ( $top_products->have_posts() ) {
                    $top_products->the_post();
                    global $product;
                    ?>
                    <div class="product-card">
                        <div class="p-img">
                            <a href="<?php echo esc_url( get_permalink() ); ?>">
                                <?php echo $product->get_image(array(300,300)); ?>
                            </a>
                        </div>
                        <div class="p-info">
                            <a href="<?php echo esc_url( get_permalink() ); ?>" class="p-name"><?php echo wp_trim_words( get_the_title(), 6, '...' ); ?></a>
                            <div class="p-meta">
                                <span class="p-price"><?php echo $product->get_price_html(); ?></span>
                                <a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" class="buy-btn" title="افزودن به سبد">
                                    <img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/bag.svg' ) ); ?>" alt="خرید" width="18">
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php
                }
                wp_reset_postdata();
            } else {
                echo '<p class="empty-state">محصولی یافت نشد.</p>';
            }
            ?>
        </div>
    </div>

    <!-- Recent Orders table (Full Width) -->
    <div class="bento-card recent-orders-card">
        <div class="block-header">
            <div class="title-wrap">
                <h3>سفارشات اخیر شما</h3>
                <span>آخرین تراکنش‌ها و وضعیت آن‌ها</span>
            </div>
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>" class="view-all-link">مشاهده همه</a>
        </div>
        
        <div class="table-responsive">
            <table class="recent-orders-table">
                <thead>
                    <tr>
                        <th>شماره سفارش</th>
                        <th>تاریخ ثبت</th>
                        <th>وضعیت</th>
                        <th>مبلغ کل</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $customer_orders = wc_get_orders( array(
                        'customer' => get_current_user_id(),
                        'limit'    => 5,
                    ) );
                    
                    if ( $customer_orders ) {
                        foreach ( $customer_orders as $order ) {
                            $item_count = $order->get_item_count() - $order->get_item_count_refunded();
                            ?>
                            <tr>
                                <td class="order-id" data-title="شماره سفارش">#<?php echo esc_html( $order->get_order_number() ); ?></td>
                                <td class="order-date" data-title="تاریخ ثبت"><time datetime="<?php echo esc_attr( $order->get_date_created()->date( 'c' ) ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></time></td>
                                <td class="order-status-col" data-title="وضعیت"><span class="order-status status-<?php echo esc_attr( $order->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span></td>
                                <td class="order-total" data-title="مبلغ کل"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?> <small>(<?php echo $item_count; ?> محصول)</small></td>
                                <td class="order-action" data-title="عملیات">
                                    <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="btn-view">مشاهده جزئیات</a>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="5" class="empty-state">سفارشی ثبت نشده است.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php
do_action( 'woocommerce_before_my_account' );
do_action( 'woocommerce_after_my_account' );
?>
