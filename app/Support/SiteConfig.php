<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class SiteConfig
{
    private const FILE = 'site-config.json';

    /**
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::FILE)) {
            return [];
        }

        $decoded = json_decode((string) $disk->get(self::FILE), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function put(array $config): void
    {
        Storage::disk('local')->put(
            self::FILE,
            json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}'
        );
    }
}
