<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UrlShortenerService;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectController
{
    private const string ROUTE_PARAM_CODE      = 'code';

    private const string HEADER_USER_AGENT     = 'User-Agent';

    private const string MSG_NOT_FOUND_OR_EXPIRED = 'Link not found or expired.';

    public function __construct(private readonly UrlShortenerService $shortener)
    {
    }

    /** @param array<string, mixed> $params */
    public function handle(Request $request, array $params): Response
    {
        $code = $params[self::ROUTE_PARAM_CODE];
        assert(is_string($code));

        $row = $this->shortener->resolve($code);

        if ($row === null) {
            return new Response(self::MSG_NOT_FOUND_OR_EXPIRED, Response::HTTP_NOT_FOUND);
        }

        $this->shortener->trackClick(
            (int) $row['id'],
            $request->getClientIp() ?? '',
            $request->headers->get(self::HEADER_USER_AGENT) ?? '',
        );

        return new RedirectResponse($row['original_url'], Response::HTTP_MOVED_PERMANENTLY);

    }
}
