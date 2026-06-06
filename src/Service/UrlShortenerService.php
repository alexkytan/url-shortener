<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UrlRepository;
use App\Service\CodeGenerator\CodeGeneratorInterface;
use DateInterval;
use DateTimeImmutable;

class UrlShortenerService
{
    public const string TTL_NEVER    = 'never';

    public const string DEFAULT_TTL  = self::TTL_NEVER;

    public const array  ALLOWED_TTLS = [self::TTL_NEVER, '1h', '24h', '7d', '30d'];

    private const int    SECONDS_PER_DAY   = 86400;

    private const int    DEFAULT_CACHE_TTL = 3600;

    public function __construct(
        private readonly UrlRepository          $repository,
        private readonly CacheService           $cache,
        private readonly CodeGeneratorInterface $codeGenerator,
    ) {
    }

    /** @return array{id: int, short_code: string, original_url: string, expires_at: string|null} */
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
            ? max(1, (int) (new DateTimeImmutable())->diff($expiresAt)->days * self::SECONDS_PER_DAY)
            : 0;

        $this->cache->set($shortCode, ['id' => $id, 'original_url' => $originalUrl], $cacheTtl);

        return [
            'id'           => $id,
            'short_code'   => $shortCode,
            'original_url' => $originalUrl,
            'expires_at'   => $expiresAt?->format('Y-m-d H:i:s'),
        ];
    }

    /** @return array{id: int|string, short_code: string, original_url: string}|null */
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

        if ($row['expires_at'] !== null) {
            $expiresAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $row['expires_at']);

            if ($expiresAt !== false && new DateTimeImmutable() > $expiresAt) {
                return null;
            }
        }

        $this->cache->set($shortCode, ['id' => (int) $row['id'], 'original_url' => $row['original_url']], self::DEFAULT_CACHE_TTL);

        return $row;
    }

    /** @return array{url: array<string, mixed>, clicks: list<array<string, mixed>>}|null */
    public function getStats(string $shortCode): ?array
    {
        $row = $this->repository->findByCode($shortCode);

        if ($row === null) {
            return null;
        }

        return [
            'url'    => $row,
            'clicks' => $this->repository->getClickHistory((int) $row['id']),  // id is numeric string from PDO
        ];
    }

    public function trackClick(int $urlId, string $ipAddress, string $userAgent): void
    {
        $this->repository->incrementClickCount($urlId, $ipAddress, $userAgent);
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = $this->codeGenerator->generate();
        } while ($this->repository->findByCode($code) !== null);

        return $code;
    }

    private function resolveTtl(?string $ttl): ?DateTimeImmutable
    {
        if ($ttl === null || $ttl === '' || $ttl === self::TTL_NEVER) {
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
