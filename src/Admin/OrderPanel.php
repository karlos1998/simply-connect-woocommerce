<?php

/**
 * Order SMS history and manual-send panel.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Admin;

use SimplyConnect\WooCommerce\Infrastructure\Database;
use SimplyConnect\WooCommerce\OrderSmsService;
use Throwable;
use WC_Order;
use WP_Post;

final class OrderPanel
{
    public function __construct(
        private readonly Database $database,
        private readonly OrderSmsService $service
    ) {
    }

    public function register(): void
    {
        add_action('add_meta_boxes_shop_order', array( $this, 'add_legacy_box' ));
        add_action('add_meta_boxes_woocommerce_page_wc-orders', array( $this, 'add_hpos_box' ));
        add_action('admin_post_simply_connect_woocommerce_manual', array( $this, 'send' ));
    }

    public function add_legacy_box(): void
    {
        add_meta_box('simply-connect-sms', __('Simply Connect SMS', 'simply-connect-sms-for-woocommerce'), array( $this, 'render' ), 'shop_order', 'side');
    }

    public function add_hpos_box(): void
    {
        add_meta_box('simply-connect-sms', __('Simply Connect SMS', 'simply-connect-sms-for-woocommerce'), array( $this, 'render' ), 'woocommerce_page_wc-orders', 'side');
    }

    public function render(WC_Order|WP_Post $object): void
    {
        $order = $object instanceof WC_Order ? $object : wc_get_order($object->ID);
        if (! $order instanceof WC_Order) {
            return;
        }
        $history = $this->database->for_order($order->get_id());
        require SIMPLY_CONNECT_WOOCOMMERCE_PATH . 'views/order-panel.php';
    }

    public function send(): void
    {
        if (! current_user_can('edit_shop_orders')) {
            wp_die(esc_html__('You do not have permission to send order messages.', 'simply-connect-sms-for-woocommerce'));
        }
        check_admin_referer('simply_connect_woocommerce_manual');
        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $order = wc_get_order($order_id);
        $body = isset($_POST['body']) ? sanitize_textarea_field(wp_unslash($_POST['body'])) : '';

        try {
            if (! $order instanceof WC_Order) {
                throw new \RuntimeException('Order not found.');
            }
            $this->service->manual($order, $body);
            $notice = 'sms_queued';
        } catch (Throwable $exception) {
            $notice = 'sms_error';
            set_transient('simply_connect_sms_error_' . get_current_user_id(), $exception->getMessage(), 60);
        }

        wp_safe_redirect($order instanceof WC_Order ? $order->get_edit_order_url() . '&sc_notice=' . $notice : admin_url('edit.php?post_type=shop_order'));
        exit;
    }
}
