<?php

if (! function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags(string $value): string
    {
        return strip_tags($value);
    }
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
