<?php
/** @var \WC_Order $order */
/** @var list<array<string,mixed>> $history */
defined('ABSPATH') || exit;
?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="simply_connect_woocommerce_manual">
    <input type="hidden" name="order_id" value="<?php echo esc_attr((string) $order->get_id()); ?>">
    <?php wp_nonce_field('simply_connect_woocommerce_manual'); ?>
    <p><label for="sc-manual-body"><strong><?php esc_html_e('Send a message', 'simply-connect-sms-for-woocommerce'); ?></strong></label></p>
    <textarea id="sc-manual-body" name="body" rows="4" style="width:100%" maxlength="1000" required></textarea>
    <p><button type="submit" class="button button-primary"><?php esc_html_e('Queue SMS', 'simply-connect-sms-for-woocommerce'); ?></button></p>
</form>
<hr>
<p><strong><?php esc_html_e('Recent messages', 'simply-connect-sms-for-woocommerce'); ?></strong></p>
<?php if (empty($history)) : ?>
    <p><?php esc_html_e('No messages for this order.', 'simply-connect-sms-for-woocommerce'); ?></p>
<?php else : ?>
    <ul>
    <?php foreach ($history as $item) : ?>
        <li><code><?php echo esc_html((string) $item['status']); ?></code> <?php echo esc_html((string) $item['recipient']); ?><br><small><?php echo esc_html((string) $item['created_at']); ?></small><br><?php echo esc_html((string) $item['body']); ?><?php if (! empty($item['error_message'])) :
            ?><br><span style="color:#b32d2e"><?php echo esc_html((string) $item['error_message']); ?></span><?php
                  endif; ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
