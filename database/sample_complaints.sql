-- OPTIONAL demo data: 8 sample complaints for user@icars.test (status Submitted).
-- Useful for testing lists/details now and AI classification later. Run after seed.sql / the M3 migration.
USE icars;
SET @u = (SELECT id FROM users WHERE email = 'user@icars.test');
SET @s = (SELECT id FROM complaint_statuses WHERE name = 'Submitted');

INSERT INTO complaints (complaint_no, user_id, category_id, status_id, title, description, location) VALUES
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, (SELECT id FROM complaint_categories WHERE name='IT & Network'), @s,
 'Wi-Fi not working in Lab 3',
 'The Wi-Fi in Computer Lab 3 has been down since Monday morning. About 40 students cannot connect to the internet, so we cannot complete our online lab tasks. The access point light on the ceiling is red.',
 'Building B, Floor 3, Lab 3'),
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, (SELECT id FROM complaint_categories WHERE name='Facilities & Maintenance'), @s,
 'Air conditioner leaking water in Classroom 402',
 'The AC unit at the back of the classroom leaks water onto the floor and the desks near it get wet. The floor is slippery and dangerous. It has been like this for two weeks.',
 'Academic Building 1, Room 402'),
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, NULL, @s,
 'Wrong marks published for SE331 midterm',
 'My midterm result for SE331 shows 12 out of 30, but my answer script was marked 22 by the instructor when it was returned in class. Please correct the published result before the final exam registration closes.',
 'Department of Software Engineering'),
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, (SELECT id FROM complaint_categories WHERE name='Finance & Fees'), @s,
 'Semester fee charged twice',
 'I paid my semester tuition through bKash on 3 September and the amount was deducted twice from my account. The accounts portal shows only one payment. I have the transaction IDs for both payments.',
 'Accounts Office, Main Campus'),
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, (SELECT id FROM complaint_categories WHERE name='Library'), @s,
 'Library system rejects my student ID',
 'When I try to borrow books the library system says my student ID is invalid, although I borrowed books last ≈mester. I need reference books urgently for my project report.',
 'Central Library, Circulation Desk'),
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, NULL, @s,
 'Suspicious person near parking area at night',
 'Two people were checking car doors in the student parking area around 10 pm yesterday. There was no security guard at the gate and the lights near the back row are broken. This is urgent for student safety.',
 'Main Campus, Student Parking'),
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, NULL, @s,
 'Cafeteria hygiene problem',
 'The tables in the cafeteria are not cleaned properly and there are flies around the food counter. Several students felt sick after eating there last week.',
 'Cafeteria, Ground Floor'),
(CONCAT('TMP-', LEFT(REPLACE(UUID(), '-', ''), 16)), @u, (SELECT id FROM complaint_categories WHERE name='Academic'), @s,
 'Classes cancelled repeatedly without notice',
 'Our Database Systems class has been cancelled four times this month without any notice. We only find out after arriving on campus. Please arrange make-up classes and inform us in advance.',
 'Academic Building 2, Room 205');

UPDATE complaints SET complaint_no = CONCAT('ICARS-', YEAR(created_at), '-', LPAD(id, 6, '0')) WHERE complaint_no LIKE 'TMP-%';

INSERT INTO complaint_history (complaint_id, event_type, from_status_id, to_status_id, changed_by, visibility, note)
SELECT c.id, 'submitted', NULL, @s, @u, 'public', 'Complaint submitted' FROM complaints c
 WHERE NOT EXISTS (SELECT 1 FROM complaint_history h WHERE h.complaint_id = c.id);
