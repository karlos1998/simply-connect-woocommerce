<?php

/**
 * Converts WooCommerce orders into durable SMS jobs.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce;

use RuntimeException;
use SimplyConnect\WooCommerce\Domain\TemplateRenderer;
use SimplyConnect\WooCommerce\Infrastructure\Database;
use SimplyConnect\WooCommerce\Infrastructure\Settings;
use SimplyConnect\WooCommerce\Jobs\SmsJobManager;
use WC_Order;

final class OrderSmsService
{
    public function __construct(
        private readonly Settings $settings,
        private readonly Database $database,
        private readonly SmsJobManager $jobs,
        private readonly TemplateRenderer $renderer
    ) {
    }

    public function on_status_changed(int $order_id, string $from, string $to, WC_Order $order): void
    {
        if (! in_array($to, $this->settings->enabled_statuses(), true)) {
            return;
        }

        $this->create_job($order, $this->settings->template_for($to), 'status', $from, $to);
    }

    public function manual(WC_Order $order, string $body): int
    {
        return $this->create_job($order, $body, 'manual', null, $order->get_status());
    }

    private function create_job(WC_Order $order, string $template, string $trigger, ?string $from, ?string $to): int
    {
        $endpoint = $this->settings->endpoint_id();
        $recipient = preg_replace('/[^0-9+]/', '', (string) $order->get_billing_phone()) ?? '';

        if ('' === $endpoint || '' === $recipient || '' === trim($template)) {
            throw new RuntimeException('Endpoint, billing phone and SMS body are required.');
        }

        $body = $this->renderer->render(
            $template,
            array(
                'order_number'       => $order->get_order_number(),
                'customer_first_name' => $order->get_billing_first_name(),
                'customer_last_name'  => $order->get_billing_last_name(),
                'order_total'         => wp_strip_all_tags($order->get_formatted_order_total()),
                'order_status'        => wc_get_order_status_name($order->get_status()),
                'shop_name'           => get_bloginfo('name'),
            )
        );

        $id = $this->database->enqueue($order->get_id(), $trigger, $from, $to, $endpoint, $recipient, $body);
        $this->jobs->schedule($id);

        return $id;
    }
}
