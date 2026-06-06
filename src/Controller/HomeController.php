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
    protected const string TEMPLATE = 'home.html.twig';

    private const string FIELD_URL = 'url';

    private const string FIELD_TTL = 'ttl';

    private const string TPL_ERRORS        = 'errors';

    private const string TPL_SUBMITTED_URL = 'submitted_url';

    private const string TPL_RESULT        = 'result';

    private const string TPL_SHORT_URL     = 'short_url';

    private const array  ALLOWED_URL_PROTOCOLS = ['http', 'https'];

    private const string MSG_URL_REQUIRED = 'URL is required.';

    private const string MSG_URL_INVALID  = 'Please enter a valid URL (must start with http:// or https://).';

    private const string MSG_TTL_INVALID  = 'Invalid TTL value.';

    public function __construct(
        private readonly UrlShortenerService $shortener,
        private readonly Environment         $twig,
        private readonly ValidatorInterface  $validator,
        private readonly UrlGenerator        $urlGenerator,
    ) {
    }

    public function index(): Response
    {
        return new Response($this->twig->render($this->getTemplate()));
    }

    public function shorten(Request $request): Response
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

    /** @return list<string> */
    private function validate(string $url, string $ttl): array
    {
        $errors = [];

        foreach ($this->validator->validate($url, [
            new Assert\NotBlank(message: self::MSG_URL_REQUIRED),
            new Assert\Url(message: self::MSG_URL_INVALID, protocols: self::ALLOWED_URL_PROTOCOLS),
        ]) as $violation) {
            $errors[] = (string) $violation->getMessage();
        }

        foreach ($this->validator->validate($ttl, [
            new Assert\Choice(choices: UrlShortenerService::ALLOWED_TTLS, message: self::MSG_TTL_INVALID),
        ]) as $violation) {
            $errors[] = (string) $violation->getMessage();
        }

        return $errors;
    }
}
