<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

/**
 * PHPUnit bootstrap for WPZylos Model tests.
 *
 * Provides mock WordPress functions used by the Model layer so tests
 * can run without a real WordPress installation.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

// -------------------------------------------------------------------------
//  WordPress function mocks
// -------------------------------------------------------------------------

if (!function_exists('sanitize_title')) {
    function sanitize_title(string $title): string
    {
        return strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($title)));
    }
}

if (!function_exists('wp_hash_password')) {
    function wp_hash_password(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

if (!function_exists('current_time')) {
    function current_time(string $type = 'mysql'): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}

if (!function_exists('absint')) {
    function absint($maybeint): int
    {
        return abs((int) $maybeint);
    }
}

if (!function_exists('esc_sql')) {
    function esc_sql(string $data): string
    {
        return addslashes($data);
    }
}
