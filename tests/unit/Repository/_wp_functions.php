<?php
/**
 * WordPress function stubs for unit testing.
 * 
 * Defines WordPress global functions that are not available when running
 * unit tests without a full WordPress bootstrap.
 */

if (!function_exists('wp_generate_uuid4')) {
    function wp_generate_uuid4(): string
    {
        return 'test-uuid-' . uniqid('', true);
    }
}

if (!function_exists('wp_json_encode')) {
    function wp_json_encode($value, $flags = 0): string|false
    {
        return json_encode($value, $flags);
    }
}

if (!function_exists('current_time')) {
    function current_time(string $type = 'mysql', $gmt = 0): string
    {
        return '2026-01-01 00:00:00';
    }
}
