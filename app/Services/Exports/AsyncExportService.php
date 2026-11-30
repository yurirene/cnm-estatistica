<?php

namespace App\Services\Exports;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AsyncExportService
{
    private const TTL = 3600;

    public static function reserve(int $userId, string $downloadName): string
    {
        $token = (string) Str::uuid();
        Cache::put(self::key($token), [
            'user_id' => $userId,
            'status' => 'pending',
            'download_name' => $downloadName,
            'path' => null,
            'error' => null,
        ], self::TTL);

        return $token;
    }

    public static function markReady(string $token, string $relativePath): void
    {
        $meta = Cache::get(self::key($token), []);
        $meta['status'] = 'ready';
        $meta['path'] = $relativePath;
        Cache::put(self::key($token), $meta, self::TTL);
    }

    public static function markFailed(string $token, string $error): void
    {
        $meta = Cache::get(self::key($token), []);
        $meta['status'] = 'failed';
        $meta['error'] = $error;
        Cache::put(self::key($token), $meta, self::TTL);
    }

    public static function meta(string $token): ?array
    {
        return Cache::get(self::key($token));
    }

    public static function storeBinary(string $token, string $contents, string $extension = 'bin'): string
    {
        $relative = 'exports/' . $token . '.' . ltrim($extension, '.');
        Storage::disk('local')->put($relative, $contents);

        return $relative;
    }

    public static function storeFromPath(string $token, string $absolutePath, string $extension = 'zip'): string
    {
        $relative = 'exports/' . $token . '.' . ltrim($extension, '.');
        Storage::disk('local')->put($relative, file_get_contents($absolutePath));
        @unlink($absolutePath);

        return $relative;
    }

    private static function key(string $token): string
    {
        return 'async_export:' . $token;
    }
}
