<?php

/**
 * Durable asynchronous SMS processing.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Jobs;

use SimplyConnect\WooCommerce\Api\ApiClient;
use SimplyConnect\WooCommerce\Api\ApiException;
use SimplyConnect\WooCommerce\Api\UnknownOutcomeException;
use SimplyConnect\WooCommerce\Infrastructure\Database;
use Throwable;

final class SmsJobManager
{
    public const SEND_HOOK = 'simply_connect_woocommerce_send_sms';

    public const SYNC_HOOK = 'simply_connect_woocommerce_sync_statuses';

    public function __construct(
        private readonly Database $database,
        private readonly ApiClient $client
    ) {
    }

    public function register(): void
    {
        add_action(self::SEND_HOOK, array( $this, 'process' ), 10, 2);
        add_action(self::SYNC_HOOK, array( $this, 'sync' ));
    }

    public function schedule(int $job_id, int $attempt = 0, int $delay = 0): void
    {
        if (function_exists('as_schedule_single_action')) {
            as_schedule_single_action(time() + $delay, self::SEND_HOOK, array( $job_id, $attempt ), 'simply-connect');
            return;
        }

        wp_schedule_single_event(time() + $delay, self::SEND_HOOK, array( $job_id, $attempt ));
    }

    public function ensure_sync_schedule(): void
    {
        if (function_exists('as_has_scheduled_action') && ! as_has_scheduled_action(self::SYNC_HOOK, array(), 'simply-connect')) {
            as_schedule_recurring_action(time() + HOUR_IN_SECONDS, HOUR_IN_SECONDS, self::SYNC_HOOK, array(), 'simply-connect');
        } elseif (! function_exists('as_has_scheduled_action') && ! wp_next_scheduled(self::SYNC_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', self::SYNC_HOOK);
        }
    }

    public function process(int $job_id, int $attempt = 0): void
    {
        if (! $this->database->claim($job_id)) {
            return;
        }

        $job = $this->database->find($job_id);
        if (null === $job) {
            return;
        }

        try {
            $receipt = $this->client->send_sms(
                (string) $job['endpoint_id'],
                (string) $job['recipient'],
                (string) $job['body'],
                (string) $job['idempotency_key']
            );
            $this->database->mark_sent($job_id, $receipt);
        } catch (UnknownOutcomeException $exception) {
            $this->database->mark_unknown($job_id, $exception->getMessage());
        } catch (ApiException $exception) {
            if (in_array($exception->kind, array( 'rate_limit', 'server' ), true) && $attempt < 5) {
                $delay = $exception->retry_after ?? min(3600, 60 * ( 2 ** $attempt ));
                $this->database->mark_pending($job_id, $exception->kind, $exception->getMessage(), $delay);
                $this->schedule($job_id, $attempt + 1, $delay);
                return;
            }

            $this->database->mark_failure(
                $job_id,
                $exception->kind,
                $exception->getMessage(),
                $exception->problem_code,
                $exception->correlation_id,
                $exception->retry_after
            );
        } catch (Throwable $exception) {
            $this->database->mark_failure($job_id, 'client', $exception->getMessage(), null, null, null);
        }
    }

    public function sync(): void
    {
        foreach ($this->database->awaiting_status_sync() as $job) {
            if (empty($job['message_id'])) {
                continue;
            }

            try {
                $message = $this->client->message((string) $job['message_id']);
                $this->database->update_delivery_status(
                    (int) $job['id'],
                    (string) $message['status'],
                    (int) $job['sync_attempts'] + 1
                );
            } catch (Throwable) {
                $this->database->update_delivery_status((int) $job['id'], (string) $job['status'], (int) $job['sync_attempts'] + 1);
            }
        }
    }
}
