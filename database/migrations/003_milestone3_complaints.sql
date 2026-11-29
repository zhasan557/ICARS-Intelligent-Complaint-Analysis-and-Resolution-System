-- Milestone 3 upgrade for an existing Milestone 2 database (safe to re-run).
USE icars;

-- ---------------------------------------------------------------------------
-- Milestone 3: complaints
-- ---------------------------------------------------------------------------

-- Lookup: complaint categories (manual choice now; AI classification uses the same list later)
CREATE TABLE IF NOT EXISTS complaint_categories (
    id          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

-- Lookup: the full complaint lifecycle (only "Submitted" is used in this milestone)
CREATE TABLE IF NOT EXISTS complaint_statuses (
    id         TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(40) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_statuses_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS complaints (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_no VARCHAR(30)  NOT NULL,                 -- public reference, e.g. ICARS-2026-000042
    user_id      INT UNSIGNED NOT NULL,
    category_id  SMALLINT UNSIGNED NULL,                -- NULL = not chosen by the user
    status_id    TINYINT UNSIGNED NOT NULL,
    title        VARCHAR(150) NOT NULL,
    description  TEXT         NOT NULL,
    location     VARCHAR(150) NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_complaints_no (complaint_no),
    KEY idx_complaints_user (user_id, created_at),
    KEY idx_complaints_status (status_id),
    KEY idx_complaints_category (category_id),
    CONSTRAINT fk_complaints_user     FOREIGN KEY (user_id)     REFERENCES users(id)                ON DELETE RESTRICT,
    CONSTRAINT fk_complaints_category FOREIGN KEY (category_id) REFERENCES complaint_categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_complaints_status   FOREIGN KEY (status_id)   REFERENCES complaint_statuses(id)   ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Files live in storage/uploads (outside the web root) under a random name; only metadata is stored here.
CREATE TABLE IF NOT EXISTS complaint_attachments (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id   INT UNSIGNED NOT NULL,
    uploaded_by    INT UNSIGNED NULL,
    original_name  VARCHAR(255) NOT NULL,               -- sanitised, for display/download only
    stored_path    VARCHAR(255) NOT NULL,               -- relative to storage/uploads, e.g. 2026/09/3fa9...pdf
    mime_type      VARCHAR(100) NOT NULL,               -- detected server-side, never client-supplied
    file_size      INT UNSIGNED NOT NULL,
    sha256         CHAR(64)     NOT NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attachment_path (stored_path),
    KEY idx_attachments_complaint (complaint_id),
    CONSTRAINT fk_attach_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    CONSTRAINT fk_attach_user      FOREIGN KEY (uploaded_by)  REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

-- Every status change of a complaint (FR-03 "complete history"). First row is written at submission.
CREATE TABLE IF NOT EXISTS complaint_status_history (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id   INT UNSIGNED NOT NULL,
    from_status_id TINYINT UNSIGNED NULL,
    to_status_id   TINYINT UNSIGNED NOT NULL,
    changed_by     INT UNSIGNED NULL,
    note           VARCHAR(255) NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_complaint (complaint_id, created_at),
    CONSTRAINT fk_history_complaint FOREIGN KEY (complaint_id)   REFERENCES complaints(id)         ON DELETE CASCADE,
    CONSTRAINT fk_history_from      FOREIGN KEY (from_status_id) REFERENCES complaint_statuses(id) ON DELETE RESTRICT,
    CONSTRAINT fk_history_to        FOREIGN KEY (to_status_id)   REFERENCES complaint_statuses(id) ON DELETE RESTRICT,
    CONSTRAINT fk_history_user      FOREIGN KEY (changed_by)     REFERENCES users(id)              ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lookup data
INSERT IGNORE INTO complaint_categories (name, description) VALUES
('IT & Network',            'Wi-Fi, internet, computers, software, accounts'),
('Facilities & Maintenance','Buildings, classrooms, electricity, water, cleanliness'),
('Academic',                'Courses, exams, results, class schedules, faculty matters'),
('Finance & Fees',          'Tuition, payments, scholarships, refunds'),
('Library',                 'Books, borrowing, study spaces, digital resources'),
('Security & Safety',       'Safety hazards, theft, suspicious activity'),
('Student Services',        'Welfare, activities, transport, cafeteria, hostels'),
('Administrative',          'Documents, certificates, admissions, office services'),
('Other',                   'Anything that does not fit the categories above');

INSERT IGNORE INTO complaint_statuses (name, sort_order) VALUES
('Submitted', 1), ('AI Analyzed', 2), ('Under Review', 3), ('Assigned', 4),
('In Progress', 5), ('Resolved', 6), ('User Verification', 7), ('Closed', 8), ('Reopened', 9);
