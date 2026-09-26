<?php

/**
 * Immutable HTTP response.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Api;

final class HttpResponse
{
    /**
     * @param array<string, string> $headers Response headers.
     */
    public function __construct(
        public readonly int $status,
        public readonly string $body,
        public readonly array $headers = array()
    ) {
    }

    public function header(string $name): ?string
    {
        $needle = strtolower($name);

        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $needle) {
                return $value;
            }
        }

        return null;
    }
}
