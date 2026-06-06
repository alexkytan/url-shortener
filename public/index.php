<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Container;
use App\Router;
use Symfony\Component\HttpFoundation\Request;

$dotenv = dirname(__DIR__) . '/.env';
if (file_exists($dotenv)) {
    foreach (parse_ini_file($dotenv) as $key => $value) {
        $_ENV[$key] = $value;
    }
}

$request   = Request::createFromGlobals();
$container = new Container();
$router    = new Router();

$response = $router->dispatch($request, $container);
$response->send();
