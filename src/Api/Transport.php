<?php

/**
 * HTTP transport abstraction.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Api;

interface Transport
{
    /**
     * Send one HTTP request.
     *
     * @param array<string, string> $headers Request headers.
     * @param array<string, mixed>|null $body JSON request body.
     *
     * @throws \RuntimeException When no HTTP response can be obtained.
     */
    public function request(string $method, string $url, array $headers, ?array $body = null): HttpResponse;
}
