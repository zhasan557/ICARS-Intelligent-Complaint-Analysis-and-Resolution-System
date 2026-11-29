-- Milestone 5 upgrade: AI request logging. Run AFTER 004. Safe to re-run.
USE icars;

CREATE TABLE IF NOT EXISTS ai_request_logs (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    task             VARCHAR(40)  NOT NULL,              -- analyze_complaint | classify_complaint | analyze_priority | recommend_department | recommend_resolution | ping
    provider         VARCHAR(30)  NOT NULL,
    model            VARCHAR(100) NOT NULL,
    status           ENUM('success','error') NOT NULL,
    error_code       VARCHAR(40)  NULL,                  -- timeout | auth_failed | rate_limited | invalid_json | schema_invalid ...
    http_status      SMALLINT UNSIGNED NULL,
    attempts         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    latency_ms       INT UNSIGNED NOT NULL DEFAULT 0,
    prompt_chars     INT UNSIGNED NOT NULL DEFAULT 0,
    response_chars   INT UNSIGNED NOT NULL DEFAULT 0,
    input_tokens     INT UNSIGNED NULL,
    output_tokens    INT UNSIGNED NULL,
    complaint_id     INT UNSIGNED NULL,
    user_id          INT UNSIGNED NULL,
    error_detail     VARCHAR(500) NULL,                  -- scrubbed of secrets
    attempt_log      JSON NULL,                          -- per-attempt outcome and timing
    request_excerpt  TEXT NULL,                          -- only filled when ai.log_payloads = true
    response_excerpt TEXT NULL,                          -- only filled when ai.log_payloads = true
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ailog_created (created_at),
    KEY idx_ailog_status (status, created_at),
    KEY idx_ailog_complaint (complaint_id),
    CONSTRAINT fk_ailog_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE SET NULL,
    CONSTRAINT fk_ailog_user      FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;
