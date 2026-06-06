<?php

declare(strict_types=1);

namespace App\Service\CodeGenerator;

class RandomBase64CodeGenerator implements CodeGeneratorInterface
{
    private const int CODE_LENGTH         = 7;

    private const int RANDOM_BYTES_LENGTH = 9;

    public function generate(): string
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(self::RANDOM_BYTES_LENGTH))), 0, self::CODE_LENGTH);
    }
}
