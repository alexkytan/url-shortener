<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\UrlGenerator;
use App\Service\UrlShortenerService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Twig\Environment;

class HomeController
{
    private const TEMPLATE = 'home.html.twig';

    public function __construct(
        private readonly UrlShortenerService $shortener,
        private readonly Environment         $twig,
        private readonly ValidatorInterface  $validator,
        private readonly UrlGenerator        $urlGenerator,
    ) {}

    public function index(Request $request, array $params): Response
    {
        return new Response($this->twig->render(self::TEMPLATE));
    }

    public function shorten(Request $request, array $params): Response
    {
        $url = trim((string) $request->request->get('url', ''));
        $ttl = (string) $request->request->get('ttl', UrlShortenerService::DEFAULT_TTL);

        $errors = $this->validate($url, $ttl);
        if ($errors !== []) {
            return new Response(
                $this->twig->render(self::TEMPLATE, ['errors' => $errors, 'submitted_url' => $url]),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $result              = $this->shortener->shorten($url, $ttl);
        $result['short_url'] = $this->urlGenerator->forCode($result['short_code']);

        return new Response($this->twig->render(self::TEMPLATE, ['result' => $result]));
    }

    private function validate(string $url, string $ttl): array
    {
        $errors = [];

        foreach ($this->validator->validate($url, [
            new Assert\NotBlank(message: 'URL is required.'),
            new Assert\Url(protocols: ['http', 'https'], message: 'Please enter a valid URL (must start with http:// or https://).'),
        ]) as $violation) {
            $errors[] = $violation->getMessage();
        }

        foreach ($this->validator->validate($ttl, [
            new Assert\Choice(choices: UrlShortenerService::ALLOWED_TTLS, message: 'Invalid TTL value.'),
        ]) as $violation) {
            $errors[] = $violation->getMessage();
        }

        return $errors;
    }
}
