<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\UrlGenerator;
use PHPUnit\Framework\TestCase;

class UrlGeneratorTest extends TestCase
{
    public function testBuildsShortUrlWithTrailingSlashInBaseUrl(): void
    {
        $generator = new UrlGenerator('http://localhost:8080/');

        $this->assertSame('http://localhost:8080/abc1234', $generator->forCode('abc1234'));
    }

    public function testBuildsShortUrlWithoutTrailingSlashInBaseUrl(): void
    {
        $generator = new UrlGenerator('http://localhost:8080');

        $this->assertSame('http://localhost:8080/abc1234', $generator->forCode('abc1234'));
    }

    public function testAppendsCodeToBaseUrl(): void
    {
        $generator = new UrlGenerator('https://short.ly');

        $this->assertSame('https://short.ly/xYz9876', $generator->forCode('xYz9876'));
    }
}
