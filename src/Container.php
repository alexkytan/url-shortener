<?php

declare(strict_types=1);

namespace App;

use App\Controller\HomeController;
use App\Controller\RedirectController;
use App\Controller\StatsController;
use App\Repository\UrlRepository;
use App\Service\CacheService;
use App\Service\CodeGenerator\CodeGeneratorInterface;
use App\Service\CodeGenerator\RandomBase64CodeGenerator;
use App\Service\UrlGenerator;
use App\Service\UrlShortenerService;
use PDO;
use Redis;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class Container implements ContainerInterface
{
    /** @var array<string, object> */
    private array $instances = [];

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public function make(string $class): object
    {
        if (!isset($this->instances[$class])) {
            $this->instances[$class] = $this->build($class);
        }

        return $this->instances[$class];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function build(string $class): object
    {
        return match ($class) {
            PDO::class                    => $this->buildPdo(),
            Redis::class                  => $this->buildRedis(),
            Environment::class            => $this->buildTwig(),
            ValidatorInterface::class     => Validation::createValidator(),
            UrlGenerator::class           => new UrlGenerator($this->envString('APP_BASE_URL')),
            CodeGeneratorInterface::class => new RandomBase64CodeGenerator(),
            UrlRepository::class          => new UrlRepository($this->make(PDO::class)),
            CacheService::class           => new CacheService($this->make(Redis::class)),
            UrlShortenerService::class    => new UrlShortenerService(
                $this->make(UrlRepository::class),
                $this->make(CacheService::class),
                $this->make(CodeGeneratorInterface::class),
            ),
            HomeController::class         => new HomeController(
                $this->make(UrlShortenerService::class),
                $this->make(Environment::class),
                $this->make(ValidatorInterface::class),
                $this->make(UrlGenerator::class),
            ),
            RedirectController::class     => new RedirectController(
                $this->make(UrlShortenerService::class),
            ),
            StatsController::class        => new StatsController(
                $this->make(UrlShortenerService::class),
                $this->make(Environment::class),
                $this->make(UrlGenerator::class),
            ),
            default => throw new \RuntimeException("Cannot build $class"),
        };
    }

    private function buildPdo(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $this->envString('MYSQL_HOST'),
            $this->envString('MYSQL_PORT'),
            $this->envString('MYSQL_DATABASE'),
        );

        return new PDO($dsn, $this->envString('MYSQL_USER'), $this->envString('MYSQL_PASSWORD'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    private function buildRedis(): Redis
    {
        $redis = new Redis();
        $redis->connect($this->envString('REDIS_HOST'), $this->envInt('REDIS_PORT'));

        return $redis;
    }

    private function buildTwig(): Environment
    {
        $loader = new FilesystemLoader(dirname(__DIR__) . '/templates');

        return new Environment($loader, ['cache' => false]);
    }

    private function envString(string $key): string
    {
        $value = $_ENV[$key] ?? null;

        if (!is_string($value)) {
            throw new \RuntimeException("Environment variable '{$key}' is missing or not a string.");
        }

        return $value;
    }

    private function envInt(string $key): int
    {
        $value = $_ENV[$key] ?? null;

        if (!is_numeric($value)) {
            throw new \RuntimeException("Environment variable '{$key}' is missing or not numeric.");
        }

        return (int) $value;
    }
}
