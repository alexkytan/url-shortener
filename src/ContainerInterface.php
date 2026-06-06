<?php

declare(strict_types=1);

namespace App;

interface ContainerInterface
{
    public function make(string $class): object;
}
