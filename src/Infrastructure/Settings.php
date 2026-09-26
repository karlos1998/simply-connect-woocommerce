<?php

/**
 * Plugin settings and encrypted API-key storage.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Infrastructure;

use RuntimeException;

final class Settings
{
    private const OPTION = 'simply_connect_woocommerce_settings';

    private const ENDPOINTS_OPTION = 'simply_connect_woocommerce_endpoints';

    public function base_url(): string
    {
        if (defined('SIMPLY_CONNECT_API_BASE_URL') && is_string(SIMPLY_CONNECT_API_BASE_URL)) {
            return rtrim(SIMPLY_CONNECT_API_BASE_URL, '/');
        }

        return 'https://api.simply-connect.ovh';
    }

    public function api_key(): string
    {
        if (defined('SIMPLY_CONNECT_API_KEY') && is_string(SIMPLY_CONNECT_API_KEY)) {
            return trim(SIMPLY_CONNECT_API_KEY);
        }

        $settings = $this->all();
        $cipher   = $settings['api_key'] ?? '';

        return is_string($cipher) && '' !== $cipher ? $this->decrypt($cipher) : '';
    }

    public function endpoint_id(): string
    {
        $value = $this->all()['endpoint_id'] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * @return list<string>
     */
    public function enabled_statuses(): array
    {
        $value = $this->all()['enabled_statuses'] ?? array();

        return is_array($value)
            ? array_values(array_filter($value, 'is_string'))
            : array();
    }

    public function template_for(string $status): string
    {
        $templates = $this->all()['templates'] ?? array();

        if (is_array($templates) && is_string($templates[ $status ] ?? null)) {
            return $templates[ $status ];
        }

        return self::default_templates()[ $status ] ?? '';
    }

    /**
     * Save administrator-provided settings.
     *
     * @param array<string, mixed> $input Submitted settings.
     * @param array<string, string> $known_statuses WooCommerce status labels indexed by slug.
     */
    public function save(array $input, array $known_statuses): void
    {
        $current = $this->all();
        $api_key = isset($input['api_key']) && is_string($input['api_key'])
            ? trim($input['api_key'])
            : '';

        if ('' !== $api_key && ! defined('SIMPLY_CONNECT_API_KEY')) {
            $current['api_key'] = $this->encrypt($api_key);
        }

        $current['endpoint_id'] = isset($input['endpoint_id']) && is_string($input['endpoint_id'])
            ? sanitize_text_field($input['endpoint_id'])
            : '';

        $enabled = isset($input['enabled_statuses']) && is_array($input['enabled_statuses'])
            ? $input['enabled_statuses']
            : array();
        $current['enabled_statuses'] = array_values(
            array_intersect(
                array_keys($known_statuses),
                array_map('sanitize_key', $enabled)
            )
        );

        $templates = isset($input['templates']) && is_array($input['templates'])
            ? $input['templates']
            : array();
        $current['templates'] = array();

        foreach (array_keys($known_statuses) as $status) {
            $template = is_string($templates[ $status ] ?? null) ? $templates[ $status ] : '';
            $current['templates'][ $status ] = sanitize_textarea_field($template);
        }

        update_option(self::OPTION, $current, false);
    }

    /**
     * @param list<array{id: string, name: string, phoneNumber: ?string, enabled: bool}> $endpoints Endpoints.
     */
    public function save_endpoints(array $endpoints): void
    {
        update_option(self::ENDPOINTS_OPTION, $endpoints, false);
    }

    /**
     * @return list<array{id: string, name: string, phoneNumber: ?string, enabled: bool}>
     */
    public function endpoints(): array
    {
        $value = get_option(self::ENDPOINTS_OPTION, array());

        return is_array($value) ? array_values($value) : array();
    }

    public function has_api_key(): bool
    {
        try {
            return '' !== $this->api_key();
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function all(): array
    {
        $value = get_option(self::OPTION, array());

        return is_array($value) ? $value : array();
    }

    /**
     * @return array<string, string>
     */
    private static function default_templates(): array
    {
        return array(
            'pending'    => 'Order #{order_number} is waiting for payment.',
            'processing' => 'Thank you, {customer_first_name}. We are processing order #{order_number}.',
            'on-hold'    => 'Order #{order_number} is currently on hold.',
            'completed'  => 'Order #{order_number} has been completed. Thank you for shopping with {shop_name}.',
            'cancelled'  => 'Order #{order_number} has been cancelled.',
            'refunded'   => 'A refund was registered for order #{order_number}.',
            'failed'     => 'Payment for order #{order_number} was not completed.',
        );
    }

    private function encrypt(string $secret): string
    {
        if (! function_exists('sodium_crypto_secretbox')) {
            throw new RuntimeException('The Sodium PHP extension is required to store the API key.');
        }

        $nonce      = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($secret, $nonce, $this->encryption_key());

        return 'v1:' . base64_encode($nonce . $ciphertext);
    }

    private function decrypt(string $encoded): string
    {
        if (! str_starts_with($encoded, 'v1:') || ! function_exists('sodium_crypto_secretbox_open')) {
            throw new RuntimeException('The stored Simply Connect API key cannot be decrypted.');
        }

        $payload = base64_decode(substr($encoded, 3), true);

        if (false === $payload || strlen($payload) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('The stored Simply Connect API key is invalid.');
        }

        $nonce      = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext  = sodium_crypto_secretbox_open($ciphertext, $nonce, $this->encryption_key());

        if (false === $plaintext) {
            throw new RuntimeException('The stored Simply Connect API key cannot be decrypted.');
        }

        return $plaintext;
    }

    private function encryption_key(): string
    {
        return hash('sha256', wp_salt('auth') . '|simply-connect-sms-for-woocommerce', true);
    }
}
