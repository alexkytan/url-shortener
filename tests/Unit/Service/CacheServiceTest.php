<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\CacheService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Redis;

class CacheServiceTest extends TestCase
{
    private Redis&MockObject $redis;

    private CacheService $cache;

    protected function setUp(): void
    {
        $this->redis = $this->createMock(Redis::class);
        $this->cache = new CacheService($this->redis);
    }

    public function testGetReturnsNullWhenRedisReturnsNonString(): void
    {
        $this->redis->method('get')->willReturn(false);

        $this->assertNull($this->cache->get('abc1234'));
    }

    public function testGetReturnsNullWhenValueIsNotValidJson(): void
    {
        $this->redis->method('get')->willReturn('not-valid-json');

        $this->assertNull($this->cache->get('abc1234'));
    }

    public function testGetReturnsNullWhenJsonIsNotAnArray(): void
    {
        $this->redis->method('get')->willReturn('"just-a-string"');

        $this->assertNull($this->cache->get('abc1234'));
    }

    public function testGetReturnsDecodedArrayOnCacheHit(): void
    {
        $data = ['id' => 1, 'original_url' => 'https://example.com'];
        $this->redis->method('get')
            ->with('url:abc1234')
            ->willReturn(json_encode($data));

        $this->assertSame($data, $this->cache->get('abc1234'));
    }

    public function testSetUsesSetexWhenTtlIsPositive(): void
    {
        $data = ['id' => 1, 'original_url' => 'https://example.com'];

        $this->redis->expects($this->once())
            ->method('setex')
            ->with('url:abc1234', 3600, json_encode($data));

        $this->redis->expects($this->never())->method('set');

        $this->cache->set('abc1234', $data, 3600);
    }

    public function testSetUsesSetWhenTtlIsZero(): void
    {
        $data = ['id' => 1, 'original_url' => 'https://example.com'];

        $this->redis->expects($this->once())
            ->method('set')
            ->with('url:abc1234', json_encode($data));

        $this->redis->expects($this->never())->method('setex');

        $this->cache->set('abc1234', $data, 0);
    }

    public function testDeleteCallsDelWithPrefixedKey(): void
    {
        $this->redis->expects($this->once())
            ->method('del')
            ->with('url:abc1234');

        $this->cache->delete('abc1234');
    }
}
