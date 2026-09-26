<?php

/**
 * WooCommerce settings page.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Admin;

use SimplyConnect\WooCommerce\Api\ApiClient;
use SimplyConnect\WooCommerce\Infrastructure\Settings;
use Throwable;

final class SettingsPage
{
    public function __construct(
        private readonly Settings $settings,
        private readonly ApiClient $client
    ) {
    }

    public function register(): void
    {
        add_action('admin_menu', array( $this, 'menu' ));
        add_action('admin_post_simply_connect_woocommerce_save', array( $this, 'save' ));
        add_action('admin_post_simply_connect_woocommerce_refresh', array( $this, 'refresh' ));
    }

    public function menu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Simply Connect SMS', 'simply-connect-sms-for-woocommerce'),
            __('Simply Connect SMS', 'simply-connect-sms-for-woocommerce'),
            'manage_woocommerce',
            'simply-connect-sms',
            array( $this, 'render' )
        );
    }

    public function render(): void
    {
        if (! current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to manage this integration.', 'simply-connect-sms-for-woocommerce'));
        }

        $settings = $this->settings;
        $statuses = wc_get_order_statuses();
        $statuses = array_combine(array_map(static fn(string $key): string => str_replace('wc-', '', $key), array_keys($statuses)), array_values($statuses));
        $endpoints = $settings->endpoints();
        require SIMPLY_CONNECT_WOOCOMMERCE_PATH . 'views/settings.php';
    }

    public function save(): void
    {
        $this->authorize('simply_connect_woocommerce_save');
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- authorize() verifies the nonce first; Settings sanitizes every field.
        $input = isset($_POST['simply_connect']) && is_array($_POST['simply_connect'])
            ? wp_unslash($_POST['simply_connect'])
            : array();
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $statuses = wc_get_order_statuses();
        $statuses = array_combine(array_map(static fn(string $key): string => str_replace('wc-', '', $key), array_keys($statuses)), array_values($statuses));
        $this->settings->save($input, $statuses);
        $this->redirect('saved');
    }

    public function refresh(): void
    {
        $this->authorize('simply_connect_woocommerce_refresh');

        try {
            $this->settings->save_endpoints($this->client->endpoints());
            $this->redirect('refreshed');
        } catch (Throwable $exception) {
            $this->redirect('error', $exception->getMessage());
        }
    }

    private function authorize(string $action): void
    {
        if (! current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to manage this integration.', 'simply-connect-sms-for-woocommerce'));
        }
        check_admin_referer($action);
    }

    private function redirect(string $notice, string $message = ''): never
    {
        wp_safe_redirect(add_query_arg(array( 'page' => 'simply-connect-sms', 'sc_notice' => $notice, 'sc_message' => $message ), admin_url('admin.php')));
        exit;
    }
}
