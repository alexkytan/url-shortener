CREATE TABLE IF NOT EXISTS urls (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    short_code  VARCHAR(10)     NOT NULL,
    original_url TEXT           NOT NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at  DATETIME        NULL,
    click_count INT UNSIGNED    NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_short_code (short_code),
    KEY idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS url_clicks (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    url_id      INT UNSIGNED    NOT NULL,
    clicked_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_address  VARCHAR(45)     NULL,
    user_agent  VARCHAR(512)    NULL,
    PRIMARY KEY (id),
    KEY idx_url_id (url_id),
    KEY idx_clicked_at (clicked_at),
    CONSTRAINT fk_url_clicks_url FOREIGN KEY (url_id) REFERENCES urls (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
