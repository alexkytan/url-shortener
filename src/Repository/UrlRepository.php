<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

class UrlRepository
{
    private const int MAX_USER_AGENT_LENGTH      = 512;

    public const  int DEFAULT_CLICK_HISTORY_LIMIT = 20;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function save(string $shortCode, string $originalUrl, ?\DateTimeImmutable $expiresAt): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO urls (short_code, original_url, expires_at) VALUES (:code, :url, :expires_at)',
        );
        $stmt->execute([
            'code'       => $shortCode,
            'url'        => $originalUrl,
            'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array{id: string, short_code: string, original_url: string, created_at: string, expires_at: string|null, click_count: string}|null
     */
    public function findActiveByUrl(string $originalUrl): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM urls
              WHERE original_url = :url
                AND (expires_at IS NULL OR expires_at > NOW())
              LIMIT 1',
        );
        $stmt->execute(['url' => $originalUrl]);

        return $this->fetchRow($stmt);
    }

    /**
     * @return array{id: string, short_code: string, original_url: string, created_at: string, expires_at: string|null, click_count: string}|null
     */
    public function findByCode(string $shortCode): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM urls WHERE short_code = :code LIMIT 1');
        $stmt->execute(['code' => $shortCode]);

        return $this->fetchRow($stmt);
    }

    public function incrementClickCount(int $urlId, string $ipAddress, string $userAgent): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE urls SET click_count = click_count + 1 WHERE id = :id')
                ->execute(['id' => $urlId]);

            $this->pdo->prepare(
                'INSERT INTO url_clicks (url_id, ip_address, user_agent) VALUES (:url_id, :ip, :ua)',
            )->execute([
                'url_id' => $urlId,
                'ip'     => $ipAddress,
                'ua'     => mb_substr($userAgent, 0, self::MAX_USER_AGENT_LENGTH),
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();

            throw $e;
        }
    }

    /**
     * @return list<array{clicked_at: string, ip_address: string|null, user_agent: string|null}>
     */
    public function getClickHistory(int $urlId, int $limit = self::DEFAULT_CLICK_HISTORY_LIMIT): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT clicked_at, ip_address, user_agent
               FROM url_clicks
              WHERE url_id = :url_id
              ORDER BY clicked_at DESC
              LIMIT :limit',
        );
        $stmt->bindValue('url_id', $urlId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<array{clicked_at: string, ip_address: string|null, user_agent: string|null}> $rows */
        $rows = $stmt->fetchAll();

        return $rows;
    }

    /**
     * @return array{id: string, short_code: string, original_url: string, created_at: string, expires_at: string|null, click_count: string}|null
     */
    private function fetchRow(\PDOStatement $stmt): ?array
    {
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        /** @var array{id: string, short_code: string, original_url: string, created_at: string, expires_at: string|null, click_count: string} $row */
        return $row;
    }
}
