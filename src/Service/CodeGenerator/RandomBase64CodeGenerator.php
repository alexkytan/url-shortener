<?php

declare(strict_types=1);

namespace App\Service\CodeGenerator;

class RandomBase64CodeGenerator implements CodeGeneratorInterface
{
    private const CODE_LENGTH = 7;

    public function generate(): string
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, self::CODE_LENGTH);
    }
}
