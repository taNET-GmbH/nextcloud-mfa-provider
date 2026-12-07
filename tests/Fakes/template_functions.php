<?php

declare(strict_types=1);

// No-op replacements for Nextcloud's global template helpers, so app templates
// can be rendered in unit tests without a Nextcloud server.

if (!function_exists('script')) {
    function script(string $app, string|array $file): void {
    }
}

if (!function_exists('style')) {
    function style(string $app, string|array $file): void {
    }
}
