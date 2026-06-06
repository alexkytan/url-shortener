<?php

declare(strict_types=1);

namespace App\Service;

use Redis;

class CacheService
{
    private const KEY_PREFIX = 'url:';

    public function __construct(private readonly Redis $redis) {}

    /**
     * @return array{id: int, original_url: string}|null
     */
    public function get(string $shortCode): ?array
    {
        $value = $this->redis->get(self::KEY_PREFIX . $shortCode);
        if ($value === false) {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array{id: int, original_url: string} $data
     * @param int $ttl seconds; 0 = no expiry
     */
    public function set(string $shortCode, array $data, int $ttl = 0): void
    {
        $key     = self::KEY_PREFIX . $shortCode;
        $encoded = json_encode($data);

        if ($ttl > 0) {
            $this->redis->setex($key, $ttl, $encoded);
        } else {
            $this->redis->set($key, $encoded);
        }
    }

    public function delete(string $shortCode): void
    {
        $this->redis->del(self::KEY_PREFIX . $shortCode);
    }
}
