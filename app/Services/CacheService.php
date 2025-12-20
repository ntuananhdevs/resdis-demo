<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class CacheService
{
    private const DEFAULT_TTL = 3600; // 1 hour

    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        $ttl = $ttl ?? self::DEFAULT_TTL;

        // Sử dụng connection cache riêng để tránh conflict
        $redis = Redis::connection('cache');

        $cached = $redis->get($key);

        if ($cached !== null) {
            return $cached;
        }

        $value = $callback();

        if ($value !== null) {
            $redis->setex($key, $ttl, $value);
        }

        return $value;
    }

    public function forget(string $key): bool
    {
        return Redis::connection('cache')->del($key) > 0;
    }

    public function flushTags(array $tags): bool
    {
        try {
            $redis = Redis::connection('cache');
            $pattern = $tags[0] . ':*';
            $keys = $redis->keys($pattern);

            if (!empty($keys)) {
                $redis->del(...$keys);
            }

            return true;
        } catch (\Exception) {
            return false;
        }
    }
}
