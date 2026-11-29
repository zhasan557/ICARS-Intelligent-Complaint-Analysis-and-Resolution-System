-- Milestone 4 upgrade (complaint tracking & admin management). Run AFTER 003. Safe to re-run.
USE icars;

-- 1) Priority / severity scale (shared lookup)
CREATE TABLE IF NOT EXISTS complaint_levels (
    id         TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(20) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_levels_name (name)
) ENGINE=InnoDB;
INSERT IGNORE INTO complaint_levels (name, sort_order) VALUES ('Low', 1), ('Medium', 2), ('High', 3), ('Critical', 4);

-- 2) Which lifecycle statuses are in use. AI Analyzed / User Verification stay disabled until their milestones.
SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE complaint_statuses ADD COLUMN is_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER sort_order', 'DO 0')
    FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'complaint_statuses' AND column_name = 'is_enabled');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
UPDATE complaint_statuses SET is_enabled = 0 WHERE name IN ('AI Analyzed', 'User Verification');

-- 3) Management columns on complaints
SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE complaints
        ADD COLUMN department_id SMALLINT UNSIGNED NULL AFTER category_id,
        ADD COLUMN assigned_to   INT UNSIGNED NULL AFTER department_id,
        ADD COLUMN priority_id   TINYINT UNSIGNED NULL AFTER status_id,
        ADD COLUMN severity_id   TINYINT UNSIGNED NULL AFTER priority_id,
        ADD COLUMN resolved_at   DATETIME NULL AFTER location,
        ADD COLUMN closed_at     DATETIME NULL AFTER resolved_at,
        ADD KEY idx_complaints_department (department_id),
        ADD KEY idx_complaints_assignee (assigned_to),
        ADD KEY idx_complaints_priority (priority_id),
        ADD CONSTRAINT fk_complaints_department FOREIGN KEY (department_id) REFERENCES departments(id)      ON DELETE SET NULL,
        ADD CONSTRAINT fk_complaints_assignee   FOREIGN KEY (assigned_to)   REFERENCES users(id)             ON DELETE SET NULL,
        ADD CONSTRAINT fk_complaints_priority   FOREIGN KEY (priority_id)   REFERENCES complaint_levels(id)  ON DELETE SET NULL,
        ADD CONSTRAINT fk_complaints_severity   FOREIGN KEY (severity_id)   REFERENCES complaint_levels(id)  ON DELETE SET NULL',
    'DO 0')
    FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'complaints' AND column_name = 'department_id');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 4) complaint_history: every important event (status change, assignment, classification correction)
CREATE TABLE IF NOT EXISTS complaint_history (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id   INT UNSIGNED NOT NULL,
    event_type     VARCHAR(30)  NOT NULL,              -- submitted | status_changed | assigned | classification_updated
    from_status_id TINYINT UNSIGNED NULL,
    to_status_id   TINYINT UNSIGNED NULL,
    changed_by     INT UNSIGNED NULL,
    visibility     ENUM('public','internal') NOT NULL DEFAULT 'public',   -- internal = admins only
    note           VARCHAR(500) NULL,
    old_values     JSON NULL,
    new_values     JSON NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_complaint (complaint_id, created_at),
    KEY idx_history_event (event_type),
    CONSTRAINT fk_chist_complaint FOREIGN KEY (complaint_id)   REFERENCES complaints(id)         ON DELETE CASCADE,
    CONSTRAINT fk_chist_from      FOREIGN KEY (from_status_id) REFERENCES complaint_statuses(id) ON DELETE RESTRICT,
    CONSTRAINT fk_chist_to        FOREIGN KEY (to_status_id)   REFERENCES complaint_statuses(id) ON DELETE RESTRICT,
    CONSTRAINT fk_chist_user      FOREIGN KEY (changed_by)     REFERENCES users(id)              ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5) Carry over the Milestone 3 history, then retire the old table
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'complaint_status_history') > 0
    AND (SELECT COUNT(*) FROM complaint_history) = 0,
    'INSERT INTO complaint_history (complaint_id, event_type, from_status_id, to_status_id, changed_by, visibility, note, created_at)
     SELECT complaint_id, IF(from_status_id IS NULL, ''submitted'', ''status_changed''), from_status_id, to_status_id, changed_by, ''public'', note, created_at
       FROM complaint_status_history ORDER BY id',
    'DO 0'));
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
DROP TABLE IF EXISTS complaint_status_history;
