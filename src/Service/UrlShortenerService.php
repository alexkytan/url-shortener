<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UrlRepository;
use DateInterval;
use DateTimeImmutable;

class UrlShortenerService
{
    private const CODE_LENGTH = 7;

    public function __construct(
        private readonly UrlRepository $repository,
        private readonly CacheService  $cache,
    ) {}

    public function shorten(string $originalUrl, ?string $ttl): array
    {
        $existing = $this->repository->findActiveByUrl($originalUrl);
        if ($existing !== null) {
            return [
                'id'           => (int) $existing['id'],
                'short_code'   => $existing['short_code'],
                'original_url' => $existing['original_url'],
                'expires_at'   => $existing['expires_at'],
            ];
        }

        $expiresAt = $this->resolveTtl($ttl);
        $shortCode = $this->generateUniqueCode();

        $id = $this->repository->save($shortCode, $originalUrl, $expiresAt);

        $cacheTtl = $expiresAt !== null
            ? max(1, (int) (new DateTimeImmutable())->diff($expiresAt)->days * 86400)
            : 0;

        $this->cache->set($shortCode, ['id' => $id, 'original_url' => $originalUrl], $cacheTtl);

        return [
            'id'           => $id,
            'short_code'   => $shortCode,
            'original_url' => $originalUrl,
            'expires_at'   => $expiresAt?->format('Y-m-d H:i:s'),
        ];
    }

    public function resolve(string $shortCode): ?array
    {
        $cached = $this->cache->get($shortCode);
        if ($cached !== null) {
            return array_merge($cached, ['short_code' => $shortCode]);
        }

        $row = $this->repository->findByCode($shortCode);
        if ($row === null) {
            return null;
        }

        if ($row['expires_at'] !== null && new DateTimeImmutable() > new DateTimeImmutable($row['expires_at'])) {
            return null;
        }

        $this->cache->set($shortCode, ['id' => (int) $row['id'], 'original_url' => $row['original_url']], 3600);

        return $row;
    }

    public function getStats(string $shortCode): ?array
    {
        $row = $this->repository->findByCode($shortCode);
        if ($row === null) {
            return null;
        }

        return [
            'url'    => $row,
            'clicks' => $this->repository->getClickHistory((int) $row['id']),
        ];
    }

    public function trackClick(int $urlId, string $ipAddress, string $userAgent): void
    {
        $this->repository->incrementClickCount($urlId, $ipAddress, $userAgent);
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = $this->randomCode();
        } while ($this->repository->findByCode($code) !== null);

        return $code;
    }

    private function randomCode(): string
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, self::CODE_LENGTH);
    }

    private function resolveTtl(?string $ttl): ?DateTimeImmutable
    {
        if ($ttl === null || $ttl === '' || $ttl === 'never') {
            return null;
        }

        $map = [
            '1h'  => 'PT1H',
            '24h' => 'PT24H',
            '7d'  => 'P7D',
            '30d' => 'P30D',
        ];

        if (!isset($map[$ttl])) {
            return null;
        }

        return (new DateTimeImmutable())->add(new DateInterval($map[$ttl]));
    }
}
