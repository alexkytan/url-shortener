<?php

declare(strict_types=1);

namespace App;

use App\Controller\HomeController;
use App\Controller\RedirectController;
use App\Controller\StatsController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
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
        $this->routes->add('home', new Route('/', ['_controller' => [HomeController::class,    'index']], methods: ['GET']));
        $this->routes->add('shorten', new Route('/shorten', ['_controller' => [HomeController::class,    'shorten']], methods: ['POST']));
        $this->routes->add('stats', new Route('/stats/{code}', ['_controller' => [StatsController::class,  'show']], methods: ['GET']));
        $this->routes->add('redirect', new Route('/{code}', ['_controller' => [RedirectController::class, 'handle']], methods: ['GET']));
    }

    public function dispatch(Request $request, ContainerInterface $container): Response
    {
        $context = new RequestContext();
        $context->fromRequest($request);

        $matcher = new UrlMatcher($this->routes, $context);

        try {
            $params = $matcher->match($request->getPathInfo());
        } catch (MethodNotAllowedException) {
            return new Response('Method Not Allowed', Response::HTTP_METHOD_NOT_ALLOWED);
        } catch (ResourceNotFoundException) {
            return new Response('Not Found', Response::HTTP_NOT_FOUND);
        }

        $definition = $params['_controller'];
        assert(is_array($definition) && isset($definition[0], $definition[1]));
        assert(is_string($definition[0]) && is_string($definition[1]));

        /** @var class-string $controllerClass */
        [$controllerClass, $method] = $definition;
        $controller = $container->make($controllerClass);

        $response = $controller->$method($request, $params);
        assert($response instanceof Response);

        return $response;
    }
}
