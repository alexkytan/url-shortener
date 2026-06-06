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

class HomeController extends AbstractController
{
    private const string TEMPLATE = 'home.html.twig';

    protected function getTemplate(): string
    {
        return self::TEMPLATE;
    }
    private const FIELD_URL    = 'url';
    private const FIELD_TTL    = 'ttl';
    private const TPL_ERRORS        = 'errors';
    private const TPL_SUBMITTED_URL = 'submitted_url';
    private const TPL_RESULT        = 'result';
    private const TPL_SHORT_URL     = 'short_url';
    private const ALLOWED_URL_PROTOCOLS  = ['http', 'https'];
    private const MSG_URL_REQUIRED  = 'URL is required.';
    private const MSG_URL_INVALID   = 'Please enter a valid URL (must start with http:// or https://).';
    private const MSG_TTL_INVALID   = 'Invalid TTL value.';

    public function __construct(
        private readonly UrlShortenerService $shortener,
        private readonly Environment         $twig,
        private readonly ValidatorInterface  $validator,
        private readonly UrlGenerator        $urlGenerator,
    ) {}

    public function index(Request $request, array $params): Response
    {
        return new Response($this->twig->render($this->getTemplate()));
    }

    public function shorten(Request $request, array $params): Response
    {
        $url = trim((string) $request->request->get(self::FIELD_URL, ''));
        $ttl = (string) $request->request->get(self::FIELD_TTL, UrlShortenerService::DEFAULT_TTL);

        $errors = $this->validate($url, $ttl);
        if ($errors !== []) {
            return new Response(
                $this->twig->render($this->getTemplate(), [
                    self::TPL_ERRORS        => $errors,
                    self::TPL_SUBMITTED_URL => $url,
                ]),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $result                      = $this->shortener->shorten($url, $ttl);
        $result[self::TPL_SHORT_URL] = $this->urlGenerator->forCode($result['short_code']);

        return new Response($this->twig->render($this->getTemplate(), [self::TPL_RESULT => $result]));
    }

    private function validate(string $url, string $ttl): array
    {
        $errors = [];

        foreach ($this->validator->validate($url, [
            new Assert\NotBlank(message: self::MSG_URL_REQUIRED),
            new Assert\Url(protocols: self::ALLOWED_URL_PROTOCOLS, message: self::MSG_URL_INVALID),
        ]) as $violation) {
            $errors[] = $violation->getMessage();
        }

        foreach ($this->validator->validate($ttl, [
            new Assert\Choice(choices: UrlShortenerService::ALLOWED_TTLS, message: self::MSG_TTL_INVALID),
        ]) as $violation) {
            $errors[] = $violation->getMessage();
        }

        return $errors;
    }
}
