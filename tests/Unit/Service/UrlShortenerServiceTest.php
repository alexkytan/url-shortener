<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Repository\UrlRepository;
use App\Service\CacheService;
use App\Service\CodeGenerator\CodeGeneratorInterface;
use App\Service\UrlShortenerService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class UrlShortenerServiceTest extends TestCase
{
    private UrlRepository&MockObject $repository;

    private CacheService&MockObject $cache;

    private CodeGeneratorInterface&MockObject $codeGenerator;

    private UrlShortenerService $service;

    protected function setUp(): void
    {
        $this->repository    = $this->createMock(UrlRepository::class);
        $this->cache         = $this->createMock(CacheService::class);
        $this->codeGenerator = $this->createMock(CodeGeneratorInterface::class);

        $this->service = new UrlShortenerService(
            $this->repository,
            $this->cache,
            $this->codeGenerator,
        );
    }

    // --- shorten() ---

    public function testShortenReturnsExistingCodeWhenActiveUrlExists(): void
    {
        $this->repository->method('findActiveByUrl')->willReturn($this->makeRow('abc1234'));
        $this->repository->expects($this->never())->method('save');
        $this->codeGenerator->expects($this->never())->method('generate');

        $result = $this->service->shorten('https://example.com', 'never');

        $this->assertSame('abc1234', $result['short_code']);
        $this->assertSame('https://example.com', $result['original_url']);
    }

    public function testShortenCreatesNewEntryWhenNoActiveUrlExists(): void
    {
        $this->repository->method('findActiveByUrl')->willReturn(null);
        $this->repository->method('findByCode')->willReturn(null);
        $this->repository->expects($this->once())->method('save')->willReturn(42);
        $this->codeGenerator->method('generate')->willReturn('abc1234');
        $this->cache->expects($this->once())->method('set');

        $result = $this->service->shorten('https://example.com', 'never');

        $this->assertSame(42, $result['id']);
        $this->assertSame('abc1234', $result['short_code']);
        $this->assertSame('https://example.com', $result['original_url']);
        $this->assertNull($result['expires_at']);
    }

    public function testShortenWithNeverTtlSetsNullExpiresAt(): void
    {
        $this->repository->method('findActiveByUrl')->willReturn(null);
        $this->repository->method('findByCode')->willReturn(null);
        $this->repository->method('save')->willReturn(1);
        $this->codeGenerator->method('generate')->willReturn('abc1234');

        $result = $this->service->shorten('https://example.com', UrlShortenerService::TTL_NEVER);

        $this->assertNull($result['expires_at']);
    }

    public function testShortenWithTtlSetsNonNullExpiresAt(): void
    {
        $this->repository->method('findActiveByUrl')->willReturn(null);
        $this->repository->method('findByCode')->willReturn(null);
        $this->repository->method('save')->willReturn(1);
        $this->codeGenerator->method('generate')->willReturn('abc1234');

        $result = $this->service->shorten('https://example.com', '7d');

        $this->assertNotNull($result['expires_at']);
    }

    public function testShortenRetriesCodeGenerationOnCollision(): void
    {
        $this->repository->method('findActiveByUrl')->willReturn(null);
        $this->repository->method('save')->willReturn(1);

        // First code collides, second is free
        $this->codeGenerator->expects($this->exactly(2))
            ->method('generate')
            ->willReturn('collide1', 'abc1234');

        $this->repository->expects($this->exactly(2))
            ->method('findByCode')
            ->willReturn($this->makeRow('collide1'), null);

        $result = $this->service->shorten('https://example.com', 'never');

        $this->assertSame('abc1234', $result['short_code']);
    }

    // --- resolve() ---

    public function testResolveReturnsCachedDataWithoutHittingDatabase(): void
    {
        $cached = ['id' => 1, 'original_url' => 'https://example.com'];
        $this->cache->method('get')->willReturn($cached);
        $this->repository->expects($this->never())->method('findByCode');

        $result = $this->service->resolve('abc1234');

        $this->assertNotNull($result);
        $this->assertSame('https://example.com', $result['original_url']);
        $this->assertSame('abc1234', $result['short_code']);
    }

    public function testResolveFallsBackToDatabaseOnCacheMiss(): void
    {
        $this->cache->method('get')->willReturn(null);
        $this->repository->method('findByCode')->willReturn($this->makeRow('abc1234'));
        $this->cache->expects($this->once())->method('set');

        $result = $this->service->resolve('abc1234');

        $this->assertNotNull($result);
        $this->assertSame('https://example.com', $result['original_url']);
    }

    public function testResolveReturnsNullWhenCodeNotFound(): void
    {
        $this->cache->method('get')->willReturn(null);
        $this->repository->method('findByCode')->willReturn(null);

        $this->assertNull($this->service->resolve('unknown'));
    }

    public function testResolveReturnsNullForExpiredLink(): void
    {
        $row = $this->makeRow('abc1234', '2020-01-01 00:00:00');
        $this->cache->method('get')->willReturn(null);
        $this->repository->method('findByCode')->willReturn($row);

        $this->assertNull($this->service->resolve('abc1234'));
    }

    public function testResolveWarmsTheCacheOnDatabaseHit(): void
    {
        $this->cache->method('get')->willReturn(null);
        $this->repository->method('findByCode')->willReturn($this->makeRow('abc1234'));

        $this->cache->expects($this->once())
            ->method('set')
            ->with('abc1234', $this->arrayHasKey('original_url'), $this->greaterThan(0));

        $this->service->resolve('abc1234');
    }

    // --- getStats() ---

    public function testGetStatsReturnsNullWhenNotFound(): void
    {
        $this->repository->method('findByCode')->willReturn(null);

        $this->assertNull($this->service->getStats('unknown'));
    }

    public function testGetStatsReturnsUrlAndClickHistory(): void
    {
        $row    = $this->makeRow('abc1234');
        $clicks = [
            ['clicked_at' => '2026-01-01 00:00:00', 'ip_address' => '127.0.0.1', 'user_agent' => 'curl'],
        ];

        $this->repository->method('findByCode')->willReturn($row);
        $this->repository->method('getClickHistory')->willReturn($clicks);

        $result = $this->service->getStats('abc1234');

        $this->assertNotNull($result);
        $this->assertSame($row, $result['url']);
        $this->assertSame($clicks, $result['clicks']);
    }

    // --- trackClick() ---

    public function testTrackClickDelegatesToRepository(): void
    {
        $this->repository->expects($this->once())
            ->method('incrementClickCount')
            ->with(1, '127.0.0.1', 'Mozilla/5.0');

        $this->service->trackClick(1, '127.0.0.1', 'Mozilla/5.0');
    }

    // --- helpers ---

    /**
     * @return array{id: string, short_code: string, original_url: string, created_at: string, expires_at: string|null, click_count: string}
     */
    private function makeRow(string $shortCode, ?string $expiresAt = null): array
    {
        return [
            'id'           => '1',
            'short_code'   => $shortCode,
            'original_url' => 'https://example.com',
            'created_at'   => '2026-01-01 00:00:00',
            'expires_at'   => $expiresAt,
            'click_count'  => '0',
        ];
    }
}
