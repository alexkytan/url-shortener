<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UrlShortenerService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class HomeController
{
    public function __construct(
        private readonly UrlShortenerService $shortener,
        private readonly Environment         $twig,
    ) {}

    public function index(Request $request, array $params): Response
    {
        return new Response($this->twig->render('home.html.twig'));
    }

    public function shorten(Request $request, array $params): Response
    {
        $url = trim((string) $request->request->get('url', ''));
        $ttl = (string) $request->request->get('ttl', 'never');

        $errors = $this->validate($url, $ttl);
        if ($errors !== []) {
            return new Response(
                $this->twig->render('home.html.twig', ['errors' => $errors, 'submitted_url' => $url]),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $result = $this->shortener->shorten($url, $ttl);

        return new Response($this->twig->render('home.html.twig', ['result' => $result]));
    }

    private function validate(string $url, string $ttl): array
    {
        $errors = [];

        if ($url === '') {
            $errors[] = 'URL is required.';
        } elseif (!filter_var($url, FILTER_VALIDATE_URL)) {
            $errors[] = 'Please enter a valid URL (must start with http:// or https://).';
        } elseif (!in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            $errors[] = 'Only http and https URLs are allowed.';
        }

        if (!in_array($ttl, ['never', '1h', '24h', '7d', '30d'], true)) {
            $errors[] = 'Invalid TTL value.';
        }

        return $errors;
    }
}
