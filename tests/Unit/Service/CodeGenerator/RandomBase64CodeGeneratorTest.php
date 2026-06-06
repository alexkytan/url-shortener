<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\CodeGenerator;

use App\Service\CodeGenerator\RandomBase64CodeGenerator;
use PHPUnit\Framework\TestCase;

class RandomBase64CodeGeneratorTest extends TestCase
{
    private RandomBase64CodeGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new RandomBase64CodeGenerator();
    }

    public function testGeneratesSevenCharacterCode(): void
    {
        $code = $this->generator->generate();

        $this->assertSame(7, strlen($code));
    }

    public function testCodeContainsOnlyUrlSafeCharacters(): void
    {
        $code = $this->generator->generate();

        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]+$/', $code);
        $this->assertStringNotContainsString('+', $code);
        $this->assertStringNotContainsString('/', $code);
        $this->assertStringNotContainsString('=', $code);
    }

    public function testGeneratesUniqueCodes(): void
    {
        $codes = [];
        for ($i = 0; $i < 20; $i++) {
            $codes[] = $this->generator->generate();
        }

        // With 7-char base64 codes there are 62^7 possibilities — collisions are astronomically unlikely
        $this->assertSame(count($codes), count(array_unique($codes)));
    }
}
