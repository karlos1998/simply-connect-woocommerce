<?php

/**
 * Typed subset of the Simply Connect External API.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Api;

use RuntimeException;

final class ApiClient
{
    public function __construct(
        private readonly Transport $transport,
        private readonly string $base_url,
        private readonly string $api_key
    ) {
        if ('' === trim($base_url) || '' === trim($api_key)) {
            throw new RuntimeException('The Simply Connect API URL and API key are required.');
        }
    }

    /**
     * @return list<array{id: string, name: string, phoneNumber: ?string, enabled: bool}>
     */
    public function endpoints(): array
    {
        $response = $this->send('GET', '/api/external/v1/endpoints');
        $data     = $this->decode($response);

        if (! array_is_list($data)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
            throw new ApiException('Simply Connect returned an invalid endpoint list.', 'server', $response->status);
        }

        $endpoints = array();

        foreach ($data as $endpoint) {
            if (! is_array($endpoint) || ! is_string($endpoint['id'] ?? null) || ! is_string($endpoint['name'] ?? null)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
                throw new ApiException('Simply Connect returned an invalid endpoint item.', 'server', $response->status);
            }

            $endpoints[] = array(
                'id'          => $endpoint['id'],
                'name'        => $endpoint['name'],
                'phoneNumber' => is_string($endpoint['phoneNumber'] ?? null) ? $endpoint['phoneNumber'] : null,
                'enabled'     => true === ( $endpoint['enabled'] ?? false ),
            );
        }

        return $endpoints;
    }

    /**
     * @return array{messageId: string, dispatchId: string, commandId: string, status: string, correlationId: ?string}
     */
    public function send_sms(string $endpoint_id, string $to, string $body, string $idempotency_key): array
    {
        try {
            $response = $this->send(
                'POST',
                '/api/external/v1/messages',
                array(
                    'endpointId' => $endpoint_id,
                    'to'         => $to,
                    'body'       => $body,
                ),
                array( 'Idempotency-Key' => $idempotency_key )
            );
        } catch (RuntimeException $exception) {
            if ($exception instanceof ApiException) {
                throw $exception;
            }

            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
            throw new UnknownOutcomeException($idempotency_key, $exception);
        }

        $data = $this->decode($response);

        foreach (array( 'messageId', 'dispatchId', 'commandId', 'status' ) as $field) {
            if (! is_string($data[ $field ] ?? null)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
                throw new ApiException('Simply Connect returned an invalid SMS receipt.', 'server', $response->status);
            }
        }

        return array(
            'messageId'     => $data['messageId'],
            'dispatchId'    => $data['dispatchId'],
            'commandId'     => $data['commandId'],
            'status'        => $data['status'],
            'correlationId' => $response->header('X-Correlation-Id'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function message(string $message_id): array
    {
        $response = $this->send('GET', '/api/external/v1/messages/' . rawurlencode($message_id));
        $data     = $this->decode($response);

        if (! is_string($data['id'] ?? null) || ! is_string($data['status'] ?? null)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
            throw new ApiException('Simply Connect returned invalid message details.', 'server', $response->status);
        }

        return $data;
    }

    /**
     * @param array<string, mixed>|null $body JSON request body.
     * @param array<string, string>     $extra_headers Additional headers.
     */
    private function send(
        string $method,
        string $path,
        ?array $body = null,
        array $extra_headers = array()
    ): HttpResponse {
        $headers = array_merge(
            array(
                'Accept'           => 'application/json',
                'Content-Type'     => 'application/json',
                'X-API-Key'        => $this->api_key,
                'X-Correlation-Id' => self::uuid(),
            ),
            $extra_headers
        );

        $response = $this->transport->request(
            $method,
            rtrim($this->base_url, '/') . $path,
            $headers,
            $body
        );

        if ($response->status < 200 || $response->status >= 300) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
            throw ApiException::from_response($response);
        }

        return $response;
    }

    /**
     * @return array<mixed>
     */
    private function decode(HttpResponse $response): array
    {
        $data = json_decode($response->body, true);

        if (! is_array($data)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is not rendered here.
            throw new ApiException('Simply Connect returned malformed JSON.', 'server', $response->status);
        }

        return $data;
    }

    private static function uuid(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr(( ord($bytes[6]) & 0x0f ) | 0x40);
        $bytes[8] = chr(( ord($bytes[8]) & 0x3f ) | 0x80);
        $hex      = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20)
        );
    }
}
