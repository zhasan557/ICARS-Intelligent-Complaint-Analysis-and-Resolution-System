-- Seed data. DEMO ACCOUNTS ARE FOR DEVELOPMENT ONLY - delete before any real deployment.
USE icars;

INSERT INTO roles (name, description) VALUES
('user',  'Complainant: submits and tracks own complaints'),
('staff', 'Staff: reviews, resolves and communicates on complaints'),
('admin', 'Administrator: full management of users and complaints');

INSERT INTO departments (name, description) VALUES
('IT Support',              'Network, hardware, software and account issues'),
('Facilities & Maintenance','Buildings, classrooms, electricity, water, cleaning'),
('Academic Affairs',        'Courses, exams, results and faculty matters'),
('Student Affairs',         'Student welfare, activities and discipline'),
('Finance & Accounts',      'Fees, payments, scholarships and refunds'),
('Library',                 'Library services and resources'),
('Security',                'Campus safety and security incidents'),
('General Administration',  'Anything not covered by another department');

INSERT INTO users (role_id, full_name, email, password_hash, phone, is_active, password_changed_at) VALUES
((SELECT id FROM roles WHERE name='admin'), 'System Admin',  'admin@icars.test',    '$2y$10$M.1R4p/zZVzquwLJ9q5ATe8xahgwLnArZVaukrGNho/ESHikFM9Dy',  '01700000001', 1, NOW()),
((SELECT id FROM roles WHERE name='staff'), 'Demo Staff',    'staff@icars.test',    '$2y$10$5cVXHrHquvHrvcGDCUmEhODu48okvlZHmbnM3uIm6EYOK9PSB9Jb6',  '01700000002', 1, NOW()),
((SELECT id FROM roles WHERE name='staff'), 'Facilities Staff','staff2@icars.test', '$2y$10$aYmtAvrM44I/uoxWF9DVju1pJKR49sEAxF52czf8JxCntiO/.lqCy', '01700000003', 1, NOW()),
((SELECT id FROM roles WHERE name='user'),  'Demo User',     'user@icars.test',     '$2y$10$O0WHyrBdY9qmax61Wyc69.kqdQdPLIO.tRlgzA2kRw/rFw9TJHkz6',   '01700000004', 1, NOW()),
((SELECT id FROM roles WHERE name='user'),  'Inactive User', 'inactive@icars.test', '$2y$10$IXfFrpsXnLFf0L5KG5tguen7nvj3yOqQS1aK6OdLMMlOc4ulYyGkC',  NULL,          0, NOW());

INSERT INTO staff_profiles (user_id, department_id, job_title) VALUES
((SELECT id FROM users WHERE email='staff@icars.test'),  (SELECT id FROM departments WHERE name='IT Support'),               'Network Technician'),
((SELECT id FROM users WHERE email='staff2@icars.test'), (SELECT id FROM departments WHERE name='Facilities & Maintenance'), 'Maintenance Officer');

-- Milestone 3 lookup data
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

-- Milestone 4 lookup data
INSERT IGNORE INTO complaint_levels (name, sort_order) VALUES ('Low', 1), ('Medium', 2), ('High', 3), ('Critical', 4);
-- Statuses reserved for later milestones (AI analysis, user verification) are not selectable yet
UPDATE complaint_statuses SET is_enabled = 0 WHERE name IN ('AI Analyzed', 'User Verification');
