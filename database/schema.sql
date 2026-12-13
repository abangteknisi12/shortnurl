-- Schema awal untuk aplikasi URL shortener.
-- Jalankan dengan: mysql -u shortnurl -p shortnurl < database/schema.sql

CREATE TABLE IF NOT EXISTS urls (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(16) NOT NULL,
    long_url TEXT NOT NULL,
    clicks BIGINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_urls_code (code),
    KEY idx_urls_expires_at (expires_at)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS url_clicks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    url_id BIGINT UNSIGNED NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(512) NULL,
    referer VARCHAR(2048) NULL,
    clicked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_url_clicks_url_id (url_id),
    KEY idx_url_clicks_clicked_at (clicked_at),
    CONSTRAINT fk_url_clicks_url
        FOREIGN KEY (url_id) REFERENCES urls (id)
        ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
