<?php

declare(strict_types=1);

namespace App;

use App\Controller\HomeController;
use App\Controller\RedirectController;
use App\Controller\StatsController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class Router
{
    private RouteCollection $routes;

    public function __construct()
    {
        $this->routes = new RouteCollection();
        $this->routes->add('home',     new Route('/',             ['_controller' => [HomeController::class, 'index'],    '_method' => 'GET']));
        $this->routes->add('shorten',  new Route('/shorten',      ['_controller' => [HomeController::class, 'shorten'],  '_method' => 'POST']));
        $this->routes->add('stats',    new Route('/stats/{code}', ['_controller' => [StatsController::class, 'show'],    '_method' => 'GET']));
        $this->routes->add('redirect', new Route('/{code}',       ['_controller' => [RedirectController::class, 'handle'], '_method' => 'GET']));
    }

    public function dispatch(Request $request, Container $container): Response
    {
        $context = new RequestContext();
        $context->fromRequest($request);

        $matcher = new UrlMatcher($this->routes, $context);

        try {
            $params = $matcher->match($request->getPathInfo());
        } catch (ResourceNotFoundException) {
            return new Response('Not Found', Response::HTTP_NOT_FOUND);
        }

        [$controllerClass, $method] = $params['_controller'];
        $controller = $container->make($controllerClass);

        return $controller->$method($request, $params);
    }
}
