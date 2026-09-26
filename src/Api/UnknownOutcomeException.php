<?php

/**
 * Lost SMS submission response.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Api;

use RuntimeException;
use Throwable;

final class UnknownOutcomeException extends RuntimeException
{
    public function __construct(
        public readonly string $idempotency_key,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            'The SMS request lost its response. Reconcile or retry only with the same idempotency key.',
            0,
            $previous
        );
    }
}
