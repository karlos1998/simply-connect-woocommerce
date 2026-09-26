<?php

/**
 * External API failure.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Api;

use RuntimeException;

class ApiException extends RuntimeException
{
    /**
     * @param array<string, mixed> $context Problem Details payload.
     */
    public function __construct(
        string $message,
        public readonly string $kind,
        public readonly ?int $status_code = null,
        public readonly ?string $problem_code = null,
        public readonly ?string $correlation_id = null,
        public readonly ?int $retry_after = null,
        public readonly array $context = array()
    ) {
        parent::__construct($message, $status_code ?? 0);
    }

    public static function from_response(HttpResponse $response): self
    {
        $data           = json_decode($response->body, true);
        $problem        = is_array($data) ? $data : array();
        $detail         = is_string($problem['detail'] ?? null)
            ? $problem['detail']
            : sprintf('Simply Connect request failed with HTTP %d.', $response->status);
        $problem_code   = is_string($problem['code'] ?? null) ? $problem['code'] : null;
        $correlation_id = is_string($problem['correlationId'] ?? null)
            ? $problem['correlationId']
            : $response->header('X-Correlation-Id');
        $retry_header   = $response->header('Retry-After');
        $retry_after    = is_string($retry_header) && ctype_digit($retry_header)
            ? (int) $retry_header
            : null;

        $kind = match (true) {
            in_array($response->status, array( 400, 422 ), true) => 'validation',
            in_array($response->status, array( 401, 403 ), true) => 'authentication',
            404 === $response->status => 'not_found',
            409 === $response->status => 'idempotency_conflict',
            429 === $response->status => 'rate_limit',
            $response->status >= 500 => 'server',
            default => 'request',
        };

        return new self(
            $detail,
            $kind,
            $response->status,
            $problem_code,
            $correlation_id,
            $retry_after,
            $problem
        );
    }
}
