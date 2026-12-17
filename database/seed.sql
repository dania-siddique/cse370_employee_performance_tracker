-- =====================================================================
--  Sample data. Import AFTER schema.sql.
--  All people, accounts and bank numbers here are fictional.
--  Dates are relative to CURDATE() so the demo always looks "current".
-- =====================================================================
USE employee_tracker;

-- Login: username "admin", password "admin123" (bcrypt hash below).
INSERT INTO app_user (username, first_name, last_name, password_hash) VALUES
('admin', 'System', 'Admin', '$2y$10$o7KJj7EK9qloVOZLkezo3uAzr24Fjk6J7CIBRWXGVUkDAeyoBsk6a');

INSERT INTO user_email (user_id, email) VALUES
(1, 'admin@tracker.local'),
(1, 'hr@tracker.local');

INSERT INTO user_phone (user_id, phone_no) VALUES
(1, '+8801700000000');

-- Employees get IDs 101, 102, ... automatically (AUTO_INCREMENT=101).
INSERT INTO employee (name, address, degree, joining_date, bank_account) VALUES
('Ayman Karim',      'Chattogram', 'BSc CSE', '2019-05-01', '100200300401'),
('Nusrat Jahan',     'Dhaka',      'BSc CSE', '2020-09-01', '100200300402'),
('Rafiq Islam',      'Dhaka',      'BSc EEE', '2020-04-01', '100200300403'),
('Sadia Ahmed',      'Sylhet',     'BSc CSE', '2021-08-04', '100200300404'),
('Tahmid Chowdhury', 'Dhaka',      'MSc CS',  '2020-02-02', '100200300405'),
('Farzana Akter',    'Khulna',     'BBA',     '2023-01-15', '100200300406');

-- Two monthly payments per employee (end of the last two months).
INSERT INTO salary (employee_id, pay_date, main_salary, bonus) VALUES
(101, LAST_DAY(CURDATE() - INTERVAL 2 MONTH), 45000, 2000),
(101, LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 45000, 3500),
(102, LAST_DAY(CURDATE() - INTERVAL 2 MONTH), 52000, 1500),
(102, LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 52000, 4000),
(103, LAST_DAY(CURDATE() - INTERVAL 2 MONTH), 48000, 0),
(103, LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 48000, 2500),
(104, LAST_DAY(CURDATE() - INTERVAL 2 MONTH), 60000, 5000),
(104, LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 60000, 6000),
(105, LAST_DAY(CURDATE() - INTERVAL 2 MONTH), 55000, 1000),
(105, LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 55000, 3000),
(106, LAST_DAY(CURDATE() - INTERVAL 1 MONTH), 35000, 0);

-- Attendance for the last few days (some people arrive after 09:00 = late).
INSERT INTO attendance (employee_id, att_date, check_in) VALUES
(101, CURDATE() - INTERVAL 4 DAY, '08:55'), (101, CURDATE() - INTERVAL 3 DAY, '09:00'),
(101, CURDATE() - INTERVAL 2 DAY, '08:50'), (101, CURDATE() - INTERVAL 1 DAY, '08:58'),
(101, CURDATE(),                  '08:57'),
(102, CURDATE() - INTERVAL 4 DAY, '08:45'), (102, CURDATE() - INTERVAL 3 DAY, '08:50'),
(102, CURDATE() - INTERVAL 2 DAY, '08:52'), (102, CURDATE() - INTERVAL 1 DAY, '08:49'),
(102, CURDATE(),                  '08:51'),
(103, CURDATE() - INTERVAL 4 DAY, '09:15'), (103, CURDATE() - INTERVAL 3 DAY, '08:59'),
(103, CURDATE() - INTERVAL 2 DAY, '09:20'), (103, CURDATE() - INTERVAL 1 DAY, '09:05'),
(104, CURDATE() - INTERVAL 4 DAY, '08:40'), (104, CURDATE() - INTERVAL 3 DAY, '08:42'),
(104, CURDATE() - INTERVAL 2 DAY, '08:41'), (104, CURDATE() - INTERVAL 1 DAY, '08:44'),
(104, CURDATE(),                  '09:10'),
(105, CURDATE() - INTERVAL 3 DAY, '08:53'), (105, CURDATE() - INTERVAL 2 DAY, '09:02'),
(105, CURDATE() - INTERVAL 1 DAY, '08:56'),
(106, CURDATE() - INTERVAL 2 DAY, '09:30'), (106, CURDATE() - INTERVAL 1 DAY, '08:58');

-- Projects get IDs 1001, 1002, ... (AUTO_INCREMENT=1001).
-- submission_date NULL = still in progress; rating is given after submission.
INSERT INTO project (project_name, due_date, submission_date, rating) VALUES
('SiteOptimize',     CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 41 DAY, 5),
('SpeedBoost',       CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 30 DAY, 4),
('CyberFortify',     CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 22 DAY, 5),
('AccessControl',    CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 12 DAY, 3),
('NewsFlashOnline',  CURDATE() - INTERVAL 5 DAY,  CURDATE() - INTERVAL 6 DAY,  4),
('PayrollSync',      CURDATE() + INTERVAL 10 DAY, NULL, NULL),
('HR Portal Revamp', CURDATE() + INTERVAL 3 DAY,  NULL, NULL),
('DataBackup Audit', CURDATE() - INTERVAL 2 DAY,  NULL, NULL);

INSERT INTO works_on (employee_id, project_id) VALUES
(101, 1001), (101, 1002),
(102, 1002), (102, 1004), (102, 1006),
(103, 1003), (103, 1008),
(104, 1003), (104, 1004), (104, 1005), (104, 1007),
(105, 1005), (105, 1006),
(106, 1007);
