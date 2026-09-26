<?php
/**
 * Plugin uninstall handler.
 *
 * @package SimplyConnect\WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'simply_connect_woocommerce_settings' );
delete_option( 'simply_connect_woocommerce_endpoints' );
delete_option( 'simply_connect_woocommerce_site_id' );
delete_option( 'simply_connect_woocommerce_db_version' );

global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'simply_connect_sms' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
