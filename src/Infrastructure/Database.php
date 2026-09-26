<?php

/**
 * Durable local SMS outbox and order history.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Infrastructure;

use RuntimeException;

final class Database
{
    public const VERSION = '1';

    public static function install(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table   = self::table();
        $charset = $wpdb->get_charset_collate();
        $sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			trigger_type varchar(20) NOT NULL,
			from_status varchar(40) NULL,
			to_status varchar(40) NULL,
			endpoint_id char(36) NOT NULL,
			recipient varchar(32) NOT NULL,
			body text NOT NULL,
			idempotency_key varchar(191) NOT NULL,
			status varchar(40) NOT NULL,
			message_id char(36) NULL,
			dispatch_id char(36) NULL,
			command_id char(36) NULL,
			correlation_id varchar(100) NULL,
			error_kind varchar(40) NULL,
			problem_code varchar(100) NULL,
			error_message text NULL,
			retry_after int unsigned NULL,
			sync_attempts int unsigned NOT NULL DEFAULT 0,
			locked_at datetime NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY idempotency_key (idempotency_key),
			KEY order_created (order_id, created_at),
			KEY status_updated (status, updated_at)
		) {$charset};";

        dbDelta($sql);
        update_option('simply_connect_woocommerce_db_version', self::VERSION, false);

        if (! get_option('simply_connect_woocommerce_site_id')) {
            update_option('simply_connect_woocommerce_site_id', wp_generate_uuid4(), false);
        }
    }

    /**
     * @return int Inserted row identifier.
     */
    public function enqueue(
        int $order_id,
        string $trigger_type,
        ?string $from_status,
        ?string $to_status,
        string $endpoint_id,
        string $recipient,
        string $body
    ): int {
        global $wpdb;

        $now             = current_time('mysql', true);
        $site_id         = (string) get_option('simply_connect_woocommerce_site_id', 'site');
        $idempotency_key = sprintf('woo:%s:%s', $site_id, wp_generate_uuid4());
        $inserted        = $wpdb->insert(
            self::table(),
            array(
                'order_id'       => $order_id,
                'trigger_type'    => $trigger_type,
                'from_status'     => $from_status,
                'to_status'       => $to_status,
                'endpoint_id'     => $endpoint_id,
                'recipient'       => $recipient,
                'body'            => $body,
                'idempotency_key' => $idempotency_key,
                'status'          => 'PENDING',
                'created_at'      => $now,
                'updated_at'      => $now,
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if (false === $inserted) {
            throw new RuntimeException('Could not persist the Simply Connect SMS job.');
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Atomically claim pending or abandoned work.
     */
    public function claim(int $id): bool
    {
        global $wpdb;

        $table  = self::table();
        $now    = current_time('mysql', true);
        $expiry = gmdate('Y-m-d H:i:s', time() - 10 * MINUTE_IN_SECONDS);
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name is derived only from the trusted WordPress database prefix.
        $query  = $wpdb->prepare(
            "UPDATE {$table}
			 SET status = 'SENDING', locked_at = %s, updated_at = %s
			 WHERE id = %d
			 AND (status = 'PENDING' OR (status = 'SENDING' AND locked_at < %s))",
            $now,
            $now,
            $id,
            $expiry
        );

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom outbox requires an atomic, already-prepared claim query.
        return 1 === $wpdb->query($query);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        global $wpdb;

        $table = self::table();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name is derived only from the trusted WordPress database prefix.
        $query = $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- This reads the plugin's own outbox using an already-prepared query.
        $row = $wpdb->get_row($query, ARRAY_A);

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function for_order(int $order_id): array
    {
        global $wpdb;

        $table = self::table();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name is derived only from the trusted WordPress database prefix.
        $query = $wpdb->prepare("SELECT * FROM {$table} WHERE order_id = %d ORDER BY id DESC LIMIT 50", $order_id);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- This reads the plugin's own outbox using an already-prepared query.
        $rows = $wpdb->get_results($query, ARRAY_A);

        return is_array($rows) ? $rows : array();
    }

    /**
     * @param array{messageId: string, dispatchId: string, commandId: string, status: string, correlationId: ?string} $receipt Receipt.
     */
    public function mark_sent(int $id, array $receipt): void
    {
        $this->update(
            $id,
            array(
                'status'         => $receipt['status'],
                'message_id'     => $receipt['messageId'],
                'dispatch_id'    => $receipt['dispatchId'],
                'command_id'     => $receipt['commandId'],
                'correlation_id' => $receipt['correlationId'],
                'locked_at'      => null,
            )
        );
    }

    public function mark_unknown(int $id, string $message): void
    {
        $this->update(
            $id,
            array(
                'status'        => 'UNKNOWN',
                'error_kind'    => 'unknown_outcome',
                'error_message' => $message,
                'locked_at'     => null,
            )
        );
    }

    public function mark_failure(
        int $id,
        string $kind,
        string $message,
        ?string $problem_code,
        ?string $correlation_id,
        ?int $retry_after
    ): void {
        $this->update(
            $id,
            array(
                'status'         => 'FAILED',
                'error_kind'     => $kind,
                'error_message'  => $message,
                'problem_code'   => $problem_code,
                'correlation_id' => $correlation_id,
                'retry_after'    => $retry_after,
                'locked_at'      => null,
            )
        );
    }

    public function mark_pending(int $id, string $kind, string $message, ?int $retry_after): void
    {
        $this->update(
            $id,
            array(
                'status'        => 'PENDING',
                'error_kind'    => $kind,
                'error_message' => $message,
                'retry_after'   => $retry_after,
                'locked_at'     => null,
            )
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function awaiting_status_sync(int $limit = 50): array
    {
        global $wpdb;

        $table = self::table();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name is derived only from the trusted WordPress database prefix.
        $query = $wpdb->prepare(
            "SELECT * FROM {$table} WHERE message_id IS NOT NULL AND status IN ('ACCEPTED', 'QUEUED', 'SENDING', 'UNKNOWN') ORDER BY updated_at ASC LIMIT %d",
            $limit
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- This reads the plugin's own outbox using an already-prepared query.
        $rows = $wpdb->get_results($query, ARRAY_A);

        return is_array($rows) ? $rows : array();
    }

    public function update_delivery_status(int $id, string $status, int $sync_attempts): void
    {
        $this->update(
            $id,
            array(
                'status'        => $status,
                'sync_attempts' => $sync_attempts,
            )
        );
    }

    /**
     * @param array<string, mixed> $values Values to update.
     */
    private function update(int $id, array $values): void
    {
        global $wpdb;

        $values['updated_at'] = current_time('mysql', true);
        $wpdb->update(self::table(), $values, array( 'id' => $id ));
    }

    public static function table(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'simply_connect_sms';
    }
}
