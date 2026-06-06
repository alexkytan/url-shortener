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
    protected const string TEMPLATE = 'stats.html.twig';

    private const string TPL_URL       = 'url';

    private const string TPL_CLICKS    = 'clicks';

    private const string TPL_SHORT_URL = 'shortUrl';

    private const string MSG_NOT_FOUND = 'Link not found.';

    public function __construct(
        private readonly UrlShortenerService $shortener,
        private readonly Environment         $twig,
        private readonly UrlGenerator        $urlGenerator,
    ) {
    }

    /**
     * @param array<string, mixed> $params
     *
     * @noinspection PhpUnusedParameterInspection $request reserved for future use (e.g. locale, auth)
     */
    public function show(Request $request, array $params): Response
    {
        $code = $params[self::ROUTE_PARAM_CODE];
        assert(is_string($code));

        $stats = $this->shortener->getStats($code);

        if ($stats === null) {
            return new Response(self::MSG_NOT_FOUND, Response::HTTP_NOT_FOUND);
        }

        return new Response($this->twig->render($this->getTemplate(), [
            self::TPL_URL       => $stats['url'],
            self::TPL_CLICKS    => $stats['clicks'],
            self::TPL_SHORT_URL => $this->urlGenerator->forCode($code),
        ]));
    }
}
