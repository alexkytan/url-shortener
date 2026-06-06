<?php

declare(strict_types=1);

namespace App\Controller;

abstract class AbstractController implements ControllerInterface
{
    abstract protected function getTemplate(): string;
}
