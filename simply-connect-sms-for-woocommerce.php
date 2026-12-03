<?php

/**
 * Plugin Name:       Simply Connect SMS for WooCommerce
 * Plugin URI:        https://simply-connect.ovh
 * Description:       Send transactional WooCommerce SMS messages through your Simply Connect gateways.
 * Version:           0.2.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Simply Connect
 * Author URI:        https://simply-connect.ovh
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simply-connect-sms-for-woocommerce
 * Requires Plugins:  woocommerce
 * WC requires at least: 9.0
 * WC tested up to:   11.1
 *
 * @package SimplyConnect\WooCommerce
 */

defined('ABSPATH') || exit;

define('SIMPLY_CONNECT_WOOCOMMERCE_VERSION', '0.2.0');
define('SIMPLY_CONNECT_WOOCOMMERCE_FILE', __FILE__);
define('SIMPLY_CONNECT_WOOCOMMERCE_PATH', plugin_dir_path(__FILE__));

$simply_connect_release_autoloader = SIMPLY_CONNECT_WOOCOMMERCE_PATH . 'autoload.php';
$simply_connect_development_autoloader = SIMPLY_CONNECT_WOOCOMMERCE_PATH . 'vendor/autoload.php';

if (is_readable($simply_connect_release_autoloader)) {
    require_once $simply_connect_release_autoloader;
} elseif (is_readable($simply_connect_development_autoloader)) {
    require_once $simply_connect_development_autoloader;
}

register_activation_hook(
    __FILE__,
    static function (): void {
        if (class_exists(\SimplyConnect\WooCommerce\Infrastructure\Database::class)) {
            \SimplyConnect\WooCommerce\Plugin::activate();
        }
    }
);

add_action(
    'before_woocommerce_init',
    static function (): void {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                __FILE__,
                true
            );
        }
    }
);

add_action(
    'plugins_loaded',
    static function (): void {
        if (! class_exists('WooCommerce') || ! class_exists(\SimplyConnect\WooCommerce\Plugin::class)) {
            add_action(
                'admin_notices',
                static function (): void {
                    if (current_user_can('activate_plugins')) {
                        echo '<div class="notice notice-error"><p>';
                        echo esc_html__('Simply Connect SMS for WooCommerce requires an active WooCommerce installation and a complete release package.', 'simply-connect-sms-for-woocommerce');
                        echo '</p></div>';
                    }
                }
            );

            return;
        }

        \SimplyConnect\WooCommerce\Plugin::instance()->boot();
    }
);
