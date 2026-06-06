<?php

declare(strict_types=1);

namespace App\Service;

use Redis;

class CacheService
{
    private const string KEY_PREFIX = 'url:';

    public function __construct(private readonly Redis $redis)
    {
    }

    /**
     * @return array{id: int, original_url: string}|null
     */
    public function get(string $shortCode): ?array
    {
        $value = $this->redis->get(self::KEY_PREFIX . $shortCode);

        if (!is_string($value)) {
            return null;
        }

        $decoded = json_decode($value, true);

        if (!is_array($decoded)) {
            return null;
        }

        /** @var array{id: int, original_url: string} $decoded */
        return $decoded;
    }

    /**
     * @param array{id: int, original_url: string} $data
     * @param int $ttl seconds; 0 = no expiry
     *
     * @throws \JsonException
     */
    public function set(string $shortCode, array $data, int $ttl = 0): void
    {
        $key     = self::KEY_PREFIX . $shortCode;
        $encoded = json_encode($data, JSON_THROW_ON_ERROR);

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
