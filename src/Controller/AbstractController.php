<?php

declare(strict_types=1);

namespace App\Controller;

abstract class AbstractController
{
    protected const string ROUTE_PARAM_CODE = 'code';

    protected function getTemplate(): string
    {
        $template = static::TEMPLATE;
        assert(is_string($template));

        return $template;
    }
}
