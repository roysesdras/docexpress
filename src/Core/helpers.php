<?php

declare(strict_types=1);

use App\Core\AntiBot;
use App\Core\Csrf;
use App\Core\Session;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $cache = [];

        $segments = explode('.', $key);
        $file = array_shift($segments);

        if (!isset($cache[$file])) {
            $path = dirname(__DIR__, 2) . '/config/' . $file . '.php';
            $cache[$file] = is_file($path) ? require $path : [];
        }

        $value = $cache[$file];
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim((string) config('app.url', ''), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        $fullPath = dirname(__DIR__, 2) . '/public/assets/' . $clean;
        $version = is_file($fullPath) ? (string) filemtime($fullPath) : '1';
        return '/assets/' . $clean . '?v=' . $version;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('antibot_fields')) {
    function antibot_fields(string $formName): string
    {
        return AntiBot::renderFields($formName);
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): string
    {
        $old = Session::get('_old_input', []);
        return e($old[$key] ?? $default);
    }
}
