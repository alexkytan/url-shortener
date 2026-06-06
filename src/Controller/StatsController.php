<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UrlGenerator;
use App\Service\UrlShortenerService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class StatsController
{
    private const TEMPLATE = 'stats.html.twig';

    public function __construct(
        private readonly UrlShortenerService $shortener,
        private readonly Environment         $twig,
        private readonly UrlGenerator        $urlGenerator,
    ) {}

    public function show(Request $request, array $params): Response
    {
        $stats = $this->shortener->getStats($params['code']);

        if ($stats === null) {
            return new Response('Link not found.', Response::HTTP_NOT_FOUND);
        }

        return new Response($this->twig->render(self::TEMPLATE, [
            'url'      => $stats['url'],
            'clicks'   => $stats['clicks'],
            'shortUrl' => $this->urlGenerator->forCode($params['code']),
        ]));
    }
}
