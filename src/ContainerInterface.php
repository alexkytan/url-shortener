<?php

declare(strict_types=1);

namespace App;

interface ContainerInterface
{
    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public function make(string $class): object;
}
