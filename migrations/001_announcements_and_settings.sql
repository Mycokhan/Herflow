USE herflow_db;

CREATE TABLE IF NOT EXISTS announcements (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_by INT NULL,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_announcements_status_date (status, published_at),
    CONSTRAINT fk_announcements_created_by
        FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT NULL,
    updated_by INT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key),
    CONSTRAINT fk_system_settings_updated_by
        FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_key CHAR(64) NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    blocked_until DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (attempt_key),
    KEY idx_login_attempts_blocked_until (blocked_until),
    KEY idx_login_attempts_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @herflow_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'herflow_db' AND TABLE_NAME = 'periods' AND INDEX_NAME = 'idx_periods_user_start'
);
SET @herflow_index_sql = IF(
    @herflow_index_exists = 0,
    'CREATE INDEX idx_periods_user_start ON periods (user_id, start_date)',
    'SELECT 1'
);
PREPARE herflow_index_statement FROM @herflow_index_sql;
EXECUTE herflow_index_statement;
DEALLOCATE PREPARE herflow_index_statement;

SET @herflow_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'herflow_db' AND TABLE_NAME = 'system_logs' AND INDEX_NAME = 'idx_system_logs_created'
);
SET @herflow_index_sql = IF(
    @herflow_index_exists = 0,
    'CREATE INDEX idx_system_logs_created ON system_logs (created_at)',
    'SELECT 1'
);
PREPARE herflow_index_statement FROM @herflow_index_sql;
EXECUTE herflow_index_statement;
DEALLOCATE PREPARE herflow_index_statement;

SET @herflow_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'herflow_db' AND TABLE_NAME = 'health_articles' AND INDEX_NAME = 'idx_articles_review_created'
);
SET @herflow_index_sql = IF(
    @herflow_index_exists = 0,
    'CREATE INDEX idx_articles_review_created ON health_articles (review_status, created_at)',
    'SELECT 1'
);
PREPARE herflow_index_statement FROM @herflow_index_sql;
EXECUTE herflow_index_statement;
DEALLOCATE PREPARE herflow_index_statement;

SET @herflow_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'herflow_db' AND TABLE_NAME = 'symptoms' AND INDEX_NAME = 'idx_symptoms_user_date'
);
SET @herflow_index_sql = IF(
    @herflow_index_exists = 0,
    'CREATE INDEX idx_symptoms_user_date ON symptoms (user_id, symptom_date)',
    'SELECT 1'
);
PREPARE herflow_index_statement FROM @herflow_index_sql;
EXECUTE herflow_index_statement;
DEALLOCATE PREPARE herflow_index_statement;

SET @herflow_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'herflow_db' AND TABLE_NAME = 'predictions' AND INDEX_NAME = 'idx_predictions_user_start'
);
SET @herflow_index_sql = IF(
    @herflow_index_exists = 0,
    'CREATE INDEX idx_predictions_user_start ON predictions (user_id, predicted_period_start)',
    'SELECT 1'
);
PREPARE herflow_index_statement FROM @herflow_index_sql;
EXECUTE herflow_index_statement;
DEALLOCATE PREPARE herflow_index_statement;

SET @herflow_index_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'herflow_db' AND TABLE_NAME = 'notifications' AND INDEX_NAME = 'idx_notifications_user_created'
);
SET @herflow_index_sql = IF(
    @herflow_index_exists = 0,
    'CREATE INDEX idx_notifications_user_created ON notifications (user_id, created_at)',
    'SELECT 1'
);
PREPARE herflow_index_statement FROM @herflow_index_sql;
EXECUTE herflow_index_statement;
DEALLOCATE PREPARE herflow_index_statement;
