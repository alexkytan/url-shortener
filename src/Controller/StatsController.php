<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UrlRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class StatsController
{
    public function __construct(
        private readonly UrlRepository $repository,
        private readonly Environment   $twig,
    ) {}

    public function show(Request $request, array $params): Response
    {
        $row = $this->repository->findByCode($params['code']);

        if ($row === null) {
            return new Response('Link not found.', Response::HTTP_NOT_FOUND);
        }

        $clicks = $this->repository->getClickHistory((int) $row['id']);
        $shortUrl = rtrim($_ENV['APP_BASE_URL'], '/') . '/' . $row['short_code'];

        return new Response($this->twig->render('stats.html.twig', [
            'url'      => $row,
            'clicks'   => $clicks,
            'shortUrl' => $shortUrl,
        ]));
    }
}
