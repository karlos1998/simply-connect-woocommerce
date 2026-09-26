<?php

/**
 * Plugin composition root.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce;

use SimplyConnect\WooCommerce\Admin\OrderPanel;
use SimplyConnect\WooCommerce\Admin\SettingsPage;
use SimplyConnect\WooCommerce\Api\ApiClient;
use SimplyConnect\WooCommerce\Domain\TemplateRenderer;
use SimplyConnect\WooCommerce\Infrastructure\Database;
use SimplyConnect\WooCommerce\Infrastructure\Settings;
use SimplyConnect\WooCommerce\Infrastructure\WordPressTransport;
use SimplyConnect\WooCommerce\Jobs\SmsJobManager;
use Throwable;

final class Plugin
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public static function activate(): void
    {
        Database::install();
    }

    public function boot(): void
    {
        if (Database::VERSION !== get_option('simply_connect_woocommerce_db_version')) {
            Database::install();
        }

        $settings = new Settings();
        $database = new Database();

        try {
            $client = new ApiClient(new WordPressTransport(), $settings->base_url(), $settings->api_key());
        } catch (Throwable) {
            $client = new ApiClient(new WordPressTransport(), $settings->base_url(), 'not-configured');
        }

        $jobs = new SmsJobManager($database, $client);
        $service = new OrderSmsService($settings, $database, $jobs, new TemplateRenderer());

        $jobs->register();
        $jobs->ensure_sync_schedule();
        ( new SettingsPage($settings, $client) )->register();
        ( new OrderPanel($database, $service) )->register();

        add_action('woocommerce_order_status_changed', array( $service, 'on_status_changed' ), 10, 4);
        add_filter('plugin_action_links_' . plugin_basename(SIMPLY_CONNECT_WOOCOMMERCE_FILE), array( $this, 'links' ));
    }

    /** @param list<string> $links Existing links. @return list<string> */
    public function links(array $links): array
    {
        array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=simply-connect-sms')) . '">' . esc_html__('Settings', 'simply-connect-sms-for-woocommerce') . '</a>');
        return $links;
    }
}
