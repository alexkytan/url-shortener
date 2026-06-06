# URL Shortener

A PHP 8.3 URL shortener with TTL support and click statistics, built with Symfony components, Twig, MySQL, and Redis.

## Stack

| Layer          | Technology                                          |
|----------------|-----------------------------------------------------|
| Runtime        | PHP 8.3-fpm                                         |
| Web server     | Nginx 1.27                                          |
| Database       | MySQL 8.4                                           |
| Cache          | Redis 7.4                                           |
| Framework      | Symfony HttpFoundation, Routing, Validator          |
| Templates      | Twig 3                                              |
| Containers     | Docker Compose                                      |
| Static analysis| PHPStan level 10                                    |
| Code style     | PHP CS Fixer (PSR-12)                               |
| Tests          | PHPUnit 11                                          |

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) 24+
- [Docker Compose](https://docs.docker.com/compose/) v2 (ships with Docker Desktop)

No PHP, Composer, or any other tool needs to be installed locally — everything runs inside containers.

## Setup

```bash
# 1. Clone the repository
git clone <repo-url>
cd url-shortener

# 2. Create the environment file
cp .env.example .env

# 3. Build images and start all four services (nginx, php-fpm, mysql, redis)
docker compose up --build -d

# 4. Install dependencies and activate the pre-commit hook
docker compose exec php composer install
```

MySQL runs an initialisation script on first start. Wait until it reports healthy:

```bash
docker compose ps   # STATUS column should show "(healthy)" for mysql
```

Then open **http://localhost:8080** in your browser.

## Features

- **Shorten any URL** — generates a unique 7-character alphanumeric code
- **Deduplication** — submitting the same URL twice returns the same short code
- **TTL options** — never / 1 hour / 24 hours / 7 days / 30 days
- **Redis cache** — hot links are served from Redis, skipping MySQL on every redirect
- **Click statistics** — total click count + last 20 clicks with timestamp, IP, and User-Agent
- **Copy button** — one-click copy of the shortened URL to clipboard

## Routes

| Method | Path            | Description                      |
|--------|-----------------|----------------------------------|
| GET    | `/`             | Homepage — shorten a URL         |
| POST   | `/shorten`      | Create a short link              |
| GET    | `/{code}`       | Redirect to the original URL     |
| GET    | `/stats/{code}` | View statistics for a short link |

## Quality assurance

All checks run inside the PHP container:

```bash
# Static analysis
docker compose exec php php -d memory_limit=512M vendor/bin/phpstan analyse

# Code style check / auto-fix
docker compose exec php vendor/bin/php-cs-fixer check
docker compose exec php vendor/bin/php-cs-fixer fix

# Unit tests
docker compose exec php vendor/bin/phpunit

# Run all three at once
docker compose exec php php -d memory_limit=512M composer qa
```

The pre-commit hook runs all three checks automatically before every `git commit`. It is activated by `composer install` and requires the PHP container to be running.

## Day-to-day commands

```bash
# Stop all containers (data is preserved in Docker volumes)
docker compose down

# Stop and wipe all data (fresh start)
docker compose down -v

# View live logs from all services
docker compose logs -f

# Run Composer commands
docker compose exec php composer require some/package
```

## Cleaning up expired URLs

Expired links return 404 automatically, but their rows stay in MySQL until explicitly removed.
Run `bin/cleanup-expired.php` via whatever scheduler your environment provides:

```bash
# Local / Docker
docker compose exec php php bin/cleanup-expired.php

# Kubernetes CronJob (nightly at 02:00)
# schedule: "0 2 * * *"
# command: ["php", "bin/cleanup-expired.php"]

# Plain VM — crontab entry:
# 0 2 * * * docker compose -f /srv/url-shortener/docker-compose.yml exec -T php php bin/cleanup-expired.php
```

## Project structure

```
├── .github/workflows/ci.yml        # GitHub Actions CI
├── .githooks/pre-commit            # pre-commit hook (PHPStan + CS Fixer + PHPUnit)
├── .php-cs-fixer.php               # PHP CS Fixer config (PSR-12)
├── phpstan.neon                    # PHPStan config (level 10)
├── phpunit.xml.dist                # PHPUnit config
├── docker-compose.yml
├── Dockerfile
├── nginx/nginx.conf
├── migrations/001_schema.sql
├── bin/cleanup-expired.php         # CLI — delete expired URL rows
├── public/index.php                # front controller
├── src/                            # application source
├── templates/
│   ├── base.html.twig
│   ├── home.html.twig
│   └── stats.html.twig
└── tests/
    └── Unit/
        └── Service/
            ├── CodeGenerator/
            │   └── RandomBase64CodeGeneratorTest.php
            ├── CacheServiceTest.php
            ├── UrlGeneratorTest.php
            └── UrlShortenerServiceTest.php
```
