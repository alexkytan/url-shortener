<?php

declare(strict_types=1);

namespace App\Service;

class UrlGenerator
{
    public function __construct(private readonly string $baseUrl)
    {
    }

    public function forCode(string $shortCode): string
    {
        return rtrim($this->baseUrl, '/') . '/' . $shortCode;
    }
}
