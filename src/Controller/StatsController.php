<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UrlGenerator;
use App\Service\UrlShortenerService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class StatsController extends AbstractController
{
    private const string TEMPLATE = 'stats.html.twig';

    protected function getTemplate(): string
    {
        return self::TEMPLATE;
    }
    private const TPL_URL         = 'url';
    private const TPL_CLICKS      = 'clicks';
    private const TPL_SHORT_URL   = 'shortUrl';
    private const MSG_NOT_FOUND   = 'Link not found.';

    public function __construct(
        private readonly UrlShortenerService $shortener,
        private readonly Environment         $twig,
        private readonly UrlGenerator        $urlGenerator,
    ) {}

    public function show(Request $request, array $params): Response
    {
        $stats = $this->shortener->getStats($params[self::ROUTE_PARAM_CODE]);

        if ($stats === null) {
            return new Response(self::MSG_NOT_FOUND, Response::HTTP_NOT_FOUND);
        }

        return new Response($this->twig->render($this->getTemplate(), [
            self::TPL_URL       => $stats['url'],
            self::TPL_CLICKS    => $stats['clicks'],
            self::TPL_SHORT_URL => $this->urlGenerator->forCode($params[self::ROUTE_PARAM_CODE]),
        ]));
    }
}
