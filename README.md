# URL Shortener

A PHP 8.3 URL shortener with TTL support and click statistics, built with Symfony components, Twig, MySQL, and Redis.

## Stack

| Layer       | Technology                        |
|-------------|-----------------------------------|
| Runtime     | PHP 8.3-fpm                       |
| Web server  | Nginx 1.27                        |
| Database    | MySQL 8.4                         |
| Cache       | Redis 7.4                         |
| Framework   | Symfony HttpFoundation, Routing, Validator |
| Templates   | Twig 3                            |
| Containers  | Docker Compose                    |

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) 24+
- [Docker Compose](https://docs.docker.com/compose/) v2 (ships with Docker Desktop)

No PHP, Composer, or any other tool needs to be installed locally — everything runs inside containers.

## Setup

```bash
# 1. Clone the repository
git clone <repo-url>
cd url-shortener

# 2. Create the environment file (values are safe for local development)
cp .env.example .env

# 3. Build images and start all four services
#    (nginx, php-fpm, mysql, redis)
docker compose up --build -d
```

MySQL runs an initialisation script on first start. Wait until it reports healthy:

```bash
docker compose ps        # STATUS column should show "(healthy)" for mysql
```

Then open **http://localhost:8080** in your browser.

## Day-to-day commands

```bash
# Stop all containers (data is preserved in Docker volumes)
docker compose down

# Stop and wipe all data (fresh start)
docker compose down -v

# View live logs from all services
docker compose logs -f

# View logs from a single service
docker compose logs -f php

# Run Composer commands (PHP is only inside Docker)
docker compose exec php composer require some/package
```

## Cleaning up expired URLs

Expired links return 404 automatically, but their rows stay in MySQL until explicitly removed.
Run `bin/cleanup-expired.php` via whatever scheduler your environment provides:

```bash
# Local / Docker
docker compose exec php php bin/cleanup-expired.php

# Kubernetes CronJob (runs nightly at 02:00)
# schedule: "0 2 * * *"
# command: ["php", "bin/cleanup-expired.php"]

# AWS ECS Scheduled Task — wire the same command via EventBridge

# Plain VM — add to crontab:
# 0 2 * * * docker compose -f /srv/url-shortener/docker-compose.yml exec -T php php bin/cleanup-expired.php
```

The script prints a timestamped summary and exits with code `0` on success.

## Features

- **Shorten any URL** — generates a 7-character alphanumeric code
- **TTL options** — never / 1 hour / 24 hours / 7 days / 30 days
- **Redis cache** — hot links are served from Redis, skipping MySQL on every redirect
- **Click statistics** — total click count + last 20 clicks with timestamp, IP, and User-Agent

## Routes

| Method | Path              | Description                        |
|--------|-------------------|------------------------------------|
| GET    | `/`               | Homepage — shorten a URL           |
| POST   | `/shorten`        | Create a short link                |
| GET    | `/{code}`         | Redirect to the original URL       |
| GET    | `/stats/{code}`   | View statistics for a short link   |

## Project structure

```
├── docker-compose.yml
├── Dockerfile
├── nginx/nginx.conf
├── migrations/001_schema.sql
├── public/index.php          # front controller
├── src/
│   ├── Container.php         # simple DI container
│   ├── Router.php            # Symfony Routing-based router
│   ├── Controller/
│   │   ├── HomeController.php
│   │   ├── RedirectController.php
│   │   └── StatsController.php
│   ├── Service/
│   │   ├── UrlShortenerService.php
│   │   └── CacheService.php
│   └── Repository/
│       └── UrlRepository.php
└── templates/
    ├── base.html.twig
    ├── home.html.twig
    └── stats.html.twig
```
