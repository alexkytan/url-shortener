<?php

declare(strict_types=1);

namespace App\Service\CodeGenerator;

interface CodeGeneratorInterface
{
    public function generate(): string;
}
