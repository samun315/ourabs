<?php

namespace App\Support;

use Elhebert\SubresourceIntegrity\Sri;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CachedSri extends Sri
{
    /** @var array<string, string> */
    private static array $memory = [];

    public function hash(string $path): string
    {
        if ($path === '' || ! config('subresource-integrity.enabled')) {
            return parent::hash($path);
        }

        $absolute = $this->localAssetPath($path);

        if ($absolute === null || ! is_file($absolute)) {
            return parent::hash($path);
        }

        $fingerprint = implode('|', [
            $path,
            (string) filemtime($absolute),
            (string) filesize($absolute),
            (string) config('subresource-integrity.algorithm'),
        ]);

        if (isset(self::$memory[$fingerprint])) {
            return self::$memory[$fingerprint];
        }

        $hash = Cache::store('file')->rememberForever('sri:'.sha1($fingerprint), function () use ($path) {
            return parent::hash($path);
        });

        return self::$memory[$fingerprint] = $hash;
    }

    private function localAssetPath(string $path): ?string
    {
        if (Str::startsWith($path, ['http', 'https', '//'])) {
            return null;
        }

        $path = Str::startsWith($path, '/') ? $path : "/{$path}";
        $path = parse_url($path, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        return config('subresource-integrity.base_path').$path;
    }
}
