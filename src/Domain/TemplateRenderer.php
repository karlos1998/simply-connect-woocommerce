<?php

/**
 * Allowlisted order SMS template renderer.
 *
 * @package SimplyConnect\WooCommerce
 */

namespace SimplyConnect\WooCommerce\Domain;

final class TemplateRenderer
{
    /**
     * @param array<string, scalar|null> $values Template values without braces.
     */
    public function render(string $template, array $values): string
    {
        $replacements = array();

        foreach (self::tokens() as $token) {
            $value = $values[ $token ] ?? '';
            $replacements[ '{' . $token . '}' ] = $this->plain_text((string) $value);
        }

        return trim(strtr($template, $replacements));
    }

    /**
     * @return list<string>
     */
    public static function tokens(): array
    {
        return array(
            'order_number',
            'customer_first_name',
            'customer_last_name',
            'order_total',
            'order_status',
            'shop_name',
        );
    }

    private function plain_text(string $value): string
    {
        $value = html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/\s+/u', ' ', $value) ?? '';
    }
}
