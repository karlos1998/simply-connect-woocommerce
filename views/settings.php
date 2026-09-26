<?php
/** @var \SimplyConnect\WooCommerce\Infrastructure\Settings $settings */
/** @var array<string, string> $statuses */
/** @var list<array{id:string,name:string,phoneNumber:?string,enabled:bool}> $endpoints */
defined('ABSPATH') || exit;
?>
<div class="wrap">
    <h1><?php esc_html_e('Simply Connect SMS for WooCommerce', 'simply-connect-sms-for-woocommerce'); ?></h1>
    <?php if (isset($_GET['sc_notice'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <div class="notice <?php echo 'error' === $_GET['sc_notice'] ? 'notice-error' : 'notice-success'; ?> is-dismissible"><p>
            <?php echo esc_html('error' === $_GET['sc_notice'] ? sanitize_text_field(wp_unslash($_GET['sc_message'] ?? '')) : __('Settings updated.', 'simply-connect-sms-for-woocommerce')); ?>
        </p></div>
    <?php endif; ?>
    <p><?php esc_html_e('Create an API key with SMS_SEND and MESSAGES_READ permissions in Simply Connect. Test stores should point SIMPLY_CONNECT_API_BASE_URL at the included mock server.', 'simply-connect-sms-for-woocommerce'); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="simply_connect_woocommerce_save">
        <?php wp_nonce_field('simply_connect_woocommerce_save'); ?>
        <table class="form-table" role="presentation">
            <tr><th scope="row"><label for="sc-api-key"><?php esc_html_e('API key', 'simply-connect-sms-for-woocommerce'); ?></label></th>
            <td><input id="sc-api-key" name="simply_connect[api_key]" type="password" class="regular-text" autocomplete="new-password" placeholder="<?php echo $settings->has_api_key() ? esc_attr__('Configured — leave blank to keep', 'simply-connect-sms-for-woocommerce') : ''; ?>" <?php disabled(defined('SIMPLY_CONNECT_API_KEY')); ?>></td></tr>
            <tr><th scope="row"><label for="sc-endpoint"><?php esc_html_e('SMS endpoint', 'simply-connect-sms-for-woocommerce'); ?></label></th>
            <td><select id="sc-endpoint" name="simply_connect[endpoint_id]">
                <option value=""><?php esc_html_e('Select an endpoint', 'simply-connect-sms-for-woocommerce'); ?></option>
                <?php foreach ($endpoints as $endpoint) :
                    if (! $endpoint['enabled']) {
                        continue;
                    } ?>
                    <option value="<?php echo esc_attr($endpoint['id']); ?>" <?php selected($settings->endpoint_id(), $endpoint['id']); ?>><?php echo esc_html($endpoint['name'] . ( $endpoint['phoneNumber'] ? ' — ' . $endpoint['phoneNumber'] : '' )); ?></option>
                <?php endforeach; ?>
            </select>
            <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=simply_connect_woocommerce_refresh'), 'simply_connect_woocommerce_refresh')); ?>"><?php esc_html_e('Refresh endpoints', 'simply-connect-sms-for-woocommerce'); ?></a></td></tr>
        </table>
        <h2><?php esc_html_e('Order status messages', 'simply-connect-sms-for-woocommerce'); ?></h2>
        <p><?php esc_html_e('Available placeholders: {order_number}, {customer_first_name}, {customer_last_name}, {order_total}, {order_status}, {shop_name}.', 'simply-connect-sms-for-woocommerce'); ?></p>
        <table class="widefat striped"><thead><tr><th><?php esc_html_e('Send', 'simply-connect-sms-for-woocommerce'); ?></th><th><?php esc_html_e('Status', 'simply-connect-sms-for-woocommerce'); ?></th><th><?php esc_html_e('Message template', 'simply-connect-sms-for-woocommerce'); ?></th></tr></thead><tbody>
        <?php foreach ($statuses as $slug => $label) : ?>
            <tr><td><input type="checkbox" name="simply_connect[enabled_statuses][]" value="<?php echo esc_attr($slug); ?>" <?php checked(in_array($slug, $settings->enabled_statuses(), true)); ?>></td><td><?php echo esc_html($label); ?></td><td><textarea class="large-text" rows="2" name="simply_connect[templates][<?php echo esc_attr($slug); ?>]"><?php echo esc_textarea($settings->template_for($slug)); ?></textarea></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php submit_button(); ?>
    </form>
</div>
