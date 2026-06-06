<?php

declare(strict_types=1);

namespace App\Service;

use Redis;

class CacheService
{
    private const KEY_PREFIX = 'url:';

    public function __construct(private readonly Redis $redis) {}

    public function get(string $shortCode): ?string
    {
        $value = $this->redis->get(self::KEY_PREFIX . $shortCode);

        return $value !== false ? $value : null;
    }

    /**
     * @param int $ttl seconds; 0 = no expiry
     */
    public function set(string $shortCode, string $originalUrl, int $ttl = 0): void
    {
        $key = self::KEY_PREFIX . $shortCode;

        if ($ttl > 0) {
            $this->redis->setex($key, $ttl, $originalUrl);
        } else {
            $this->redis->set($key, $originalUrl);
        }
    }

    public function delete(string $shortCode): void
    {
        $this->redis->del(self::KEY_PREFIX . $shortCode);
    }
}
