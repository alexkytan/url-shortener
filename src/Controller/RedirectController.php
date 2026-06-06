<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UrlShortenerService;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectController
{
    public function __construct(private readonly UrlShortenerService $shortener) {}

    public function handle(Request $request, array $params): Response
    {
        $row = $this->shortener->resolve($params['code']);

        if ($row === null) {
            return new Response('Link not found or expired.', Response::HTTP_NOT_FOUND);
        }

        $this->shortener->trackClick(
            (int) $row['id'],
            $request->getClientIp() ?? '',
            $request->headers->get('User-Agent', ''),
        );

        return new RedirectResponse($row['original_url'], Response::HTTP_MOVED_PERMANENTLY);
    }
}
