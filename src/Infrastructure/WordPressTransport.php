<?php

/**
 * WordPress HTTP API transport.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Infrastructure;

use RuntimeException;
use SimplyConnect\WooCommerce\Api\HttpResponse;
use SimplyConnect\WooCommerce\Api\Transport;

final class WordPressTransport implements Transport
{
    public function request(string $method, string $url, array $headers, ?array $body = null): HttpResponse
    {
        $args = array(
            'method'      => $method,
            'timeout'     => 10,
            'redirection' => 0,
            'headers'     => $headers,
            'user-agent'  => 'SimplyConnectWooCommerce/' . SIMPLY_CONNECT_WOOCOMMERCE_VERSION,
        );

        if (null !== $body) {
            $args['body'] = wp_json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
            throw new RuntimeException($response->get_error_message());
        }

        $response_headers = array();

        foreach (wp_remote_retrieve_headers($response) as $name => $value) {
            $response_headers[ (string) $name ] = is_array($value) ? implode(', ', $value) : (string) $value;
        }

        return new HttpResponse(
            wp_remote_retrieve_response_code($response),
            wp_remote_retrieve_body($response),
            $response_headers
        );
    }
}
