<?php
/**
 * Orders
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders ); ?>

<div class="bento-card recent-orders-card" style="width: 100%; grid-column: 1 / -1;">
    <div class="block-header">
        <div class="title-wrap">
            <h3>تاریخچه سفارشات</h3>
            <span>لیست تمامی خریدهای شما در فروشگاه</span>
        </div>
    </div>

    <?php if ( $has_orders ) : ?>
        <div class="table-responsive">
            <table class="recent-orders-table">
                <thead>
                    <tr>
                        <?php foreach ( wc_get_account_orders_columns() as $column_id => $column_name ) : ?>
                            <th><?php echo esc_html( $column_name ); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    foreach ( $customer_orders->orders as $customer_order ) {
                        $order      = wc_get_order( $customer_order );
                        $item_count = $order->get_item_count() - $order->get_item_count_refunded();
                        ?>
                        <tr>
                            <?php foreach ( wc_get_account_orders_columns() as $column_id => $column_name ) : ?>
                                <td class="col-<?php echo esc_attr( $column_id ); ?>" data-title="<?php echo esc_attr( $column_name ); ?>">
                                    <?php if ( has_action( 'woocommerce_my_account_my_orders_column_' . $column_id ) ) : ?>
                                        <?php do_action( 'woocommerce_my_account_my_orders_column_' . $column_id, $order ); ?>

                                    <?php elseif ( 'order-number' === $column_id ) : ?>
                                        <span class="order-id">
                                            <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" style="text-decoration: none; color: inherit;">
                                                #<?php echo esc_html( $order->get_order_number() ); ?>
                                            </a>
                                        </span>

                                    <?php elseif ( 'order-date' === $column_id ) : ?>
                                        <span class="order-date">
                                            <time datetime="<?php echo esc_attr( $order->get_date_created()->date( 'c' ) ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></time>
                                        </span>

                                    <?php elseif ( 'order-status' === $column_id ) : ?>
                                        <span class="order-status status-<?php echo esc_attr( $order->get_status() ); ?>">
                                            <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
                                        </span>

                                    <?php elseif ( 'order-total' === $column_id ) : ?>
                                        <span class="order-total">
                                            <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?> 
                                            <small style="color: var(--mac-text-muted); font-size: 0.8rem;">(<?php echo esc_html( $item_count ); ?> محصول)</small>
                                        </span>

                                    <?php elseif ( 'order-actions' === $column_id ) : ?>
                                        <?php
                                        $actions = wc_get_account_orders_actions( $order );
                                        if ( ! empty( $actions ) ) {
                                            foreach ( $actions as $key => $action ) {
                                                echo '<a href="' . esc_url( $action['url'] ) . '" class="btn-view">' . esc_html( $action['name'] ) . '</a> ';
                                            }
                                        }
                                        ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>

        <?php if ( 1 < $customer_orders->max_num_pages ) : ?>
            <div class="woocommerce-pagination">
                <?php if ( 1 !== $current_page ) : ?>
                    <a class="btn-view" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>">صفحه قبل</a>
                <?php endif; ?>

                <?php if ( intval( $customer_orders->max_num_pages ) !== $current_page ) : ?>
                    <a class="btn-view" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>">صفحه بعد</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php else : ?>
        <div style="text-align: center; padding: 40px;">
            <p style="color: var(--mac-text-muted); margin-bottom: 20px;">سفارشی یافت نشد.</p>
            <a class="btn-view" style="padding: 12px 24px;" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">بازگشت به فروشگاه</a>
        </div>
    <?php endif; ?>

</div>

<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
