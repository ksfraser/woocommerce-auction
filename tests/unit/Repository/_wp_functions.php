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
