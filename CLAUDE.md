# CLAUDE.md

## Project overview

PHP 8.3 URL shortener with TTL support and click statistics. Stack: Symfony components, Twig, MySQL 8.4, Redis 7.4, all running in Docker.

## Key constraint: PHP runs only inside Docker

There is no PHP on the host machine. Every PHP command must be run inside the container:

```bash
docker compose exec php <command>
```

Start the environment before working:

```bash
cp .env.example .env   # first time only
docker compose up -d
```

## QA commands

Always run inside the container:

```bash
# Static analysis (level 10)
docker compose exec php php -d memory_limit=512M vendor/bin/phpstan analyse

# Code style check
docker compose exec php vendor/bin/php-cs-fixer check

# Auto-fix code style
docker compose exec php vendor/bin/php-cs-fixer fix

# Unit tests
docker compose exec php vendor/bin/phpunit

# Run all three at once
docker compose exec php php -d memory_limit=512M composer qa
```

## Pre-commit hook

`.githooks/pre-commit` runs PHPStan + PHP CS Fixer + PHPUnit automatically before every commit. It requires the PHP container to be running. Activated automatically by `composer install` via `post-install-cmd`.

## Composer scripts

| Script          | Command                            |
|-----------------|------------------------------------|
| `analyse`       | PHPStan                            |
| `cs-check`      | PHP CS Fixer check                 |
| `cs-fix`        | PHP CS Fixer fix                   |
| `test`          | PHPUnit                            |
| `qa`            | All three checks in sequence       |
| `setup-hooks`   | Registers `.githooks/` with Git    |

## Commit convention

Conventional commits are required. Examples:

```
feat(service): add URL deduplication
fix(cache): eliminate DB hit on cache hit
refactor(controller): extract UrlGenerator service
chore(qa): raise PHPStan to level 10
test: add unit tests for UrlShortenerService
docs: expand README with prerequisites
```

## Code style preferences

- `declare(strict_types=1)` in every file
- Typed class constants (`const string FOO = 'bar'`, `const int BAR = 1`)
- No comments unless the WHY is non-obvious — never explain WHAT the code does
- No magic strings or numbers — name them as constants
- PSR-12 enforced by PHP CS Fixer; do not fight the fixer

## Architecture

```
public/index.php          → front controller
src/Container.php         → manual DI container (singleton per class)
src/Router.php            → Symfony Routing-based dispatcher
src/Controller/           → AbstractController (renderable) + RedirectController
src/Service/              → UrlShortenerService, CacheService, UrlGenerator
src/Service/CodeGenerator/→ CodeGeneratorInterface + RandomBase64CodeGenerator (Strategy)
src/Repository/           → UrlRepository (urls + url_clicks aggregate)
templates/                → Twig templates
migrations/               → SQL schema (auto-run by MySQL on first start)
bin/cleanup-expired.php   → CLI script for removing expired URLs
```

## Design decisions already made

- `UrlRepository` manages both `urls` and `url_clicks` — they form one DDD aggregate; do not split
- Code generation uses the Strategy pattern — swap by changing one line in `Container`
- Redis stores `{id, original_url}` as JSON, not just the URL string, to avoid a DB hit on every redirect
- URL deduplication: same URL always returns the same short code (Option A — TTL of first submission wins)
- `AbstractController::getTemplate()` uses `static::TEMPLATE` (late static binding) — PHPStan warning is suppressed intentionally
- `ControllerInterface` was removed as a constant-only interface anti-pattern

## PHPStan suppressed errors

Documented in `phpstan.neon`:
- `static::TEMPLATE` in `AbstractController` — safe by design (late static binding)
- `Container::make/build()` generics — inherent limitation of match-based DI containers
