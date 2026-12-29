<?php

declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    public static function tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $file = self::filePath($key);
        $attempts = self::readAttempts($file, $decaySeconds);
        return count($attempts) >= $maxAttempts;
    }

    public static function hit(string $key, int $decaySeconds): void
    {
        $file = self::filePath($key);
        $attempts = self::readAttempts($file, $decaySeconds);
        $attempts[] = time();
        @file_put_contents($file, json_encode($attempts), LOCK_EX);
    }

    public static function clear(string $key): void
    {
        $file = self::filePath($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function filePath(string $key): string
    {
        $dir = (string) config('app.paths.storage') . '/logs/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . '/' . hash('sha256', $key) . '.json';
    }

    /**
     * @return list<int>
     */
    private static function readAttempts(string $file, int $decaySeconds): array
    {
        if (!is_file($file)) {
            return [];
        }

        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $cutoff = time() - $decaySeconds;
        return array_values(array_filter($decoded, static fn ($ts): bool => is_int($ts) && $ts >= $cutoff));
    }
}
