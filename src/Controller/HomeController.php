<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UrlShortenerService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validation;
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
        $validator = Validation::createValidator();
        $errors    = [];

        $urlViolations = $validator->validate($url, [
            new Assert\NotBlank(message: 'URL is required.'),
            new Assert\Url(
                protocols: ['http', 'https'],
                message:   'Please enter a valid URL (must start with http:// or https://).',
            ),
        ]);

        foreach ($urlViolations as $violation) {
            $errors[] = $violation->getMessage();
        }

        $ttlViolations = $validator->validate($ttl, [
            new Assert\Choice(
                choices:  ['never', '1h', '24h', '7d', '30d'],
                message:  'Invalid TTL value.',
            ),
        ]);

        foreach ($ttlViolations as $violation) {
            $errors[] = $violation->getMessage();
        }

        return $errors;
    }
}
