-- =====================================================================
--  Employee Management & Performance Tracker — database schema
--  Target: MariaDB 10.4+ (XAMPP) or MySQL 8.0+
--  Import order: schema.sql  ->  seed.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS employee_tracker
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE employee_tracker;

-- Drop in reverse dependency order so the script can be re-run safely.
DROP VIEW  IF EXISTS performance_summary;
DROP TABLE IF EXISTS works_on;
DROP TABLE IF EXISTS project;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS salary;
DROP TABLE IF EXISTS employee;
DROP TABLE IF EXISTS user_phone;
DROP TABLE IF EXISTS user_email;
DROP TABLE IF EXISTS app_user;

-- ---------------------------------------------------------------------
--  Login accounts (the people who use the system, e.g. HR / managers)
-- ---------------------------------------------------------------------
CREATE TABLE app_user (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,          -- bcrypt hash, never plain text
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Multivalued attribute: one user can have many e-mails.
CREATE TABLE user_email (
    user_id INT          NOT NULL,
    email   VARCHAR(100) NOT NULL,
    PRIMARY KEY (user_id, email),
    FOREIGN KEY (user_id) REFERENCES app_user(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Multivalued attribute: one user can have many phone numbers.
CREATE TABLE user_phone (
    user_id  INT         NOT NULL,
    phone_no VARCHAR(20) NOT NULL,
    PRIMARY KEY (user_id, phone_no),
    FOREIGN KEY (user_id) REFERENCES app_user(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Employees (the people being managed and tracked)
-- ---------------------------------------------------------------------
CREATE TABLE employee (
    employee_id  INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(50)  NOT NULL,
    address      VARCHAR(100) NOT NULL,
    degree       VARCHAR(30)  NOT NULL,
    joining_date DATE         NOT NULL,
    bank_account VARCHAR(30)  NOT NULL
) ENGINE=InnoDB AUTO_INCREMENT=101;              -- IDs start at 101, like the original draft

-- One row per salary payment (an employee has many payments over time).
CREATE TABLE salary (
    salary_id   INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT           NOT NULL,
    pay_date    DATE          NOT NULL,
    main_salary DECIMAL(10,2) NOT NULL,
    bonus       DECIMAL(10,2) NOT NULL DEFAULT 0,
    CONSTRAINT chk_salary_main  CHECK (main_salary >= 0),
    CONSTRAINT chk_salary_bonus CHECK (bonus >= 0),
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- One row per employee per day; the UNIQUE key blocks double check-ins.
CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id   INT  NOT NULL,
    att_date      DATE NOT NULL,
    check_in      TIME NOT NULL,
    UNIQUE KEY uq_attendance_day (employee_id, att_date),
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Projects and who works on them (many-to-many)
-- ---------------------------------------------------------------------
CREATE TABLE project (
    project_id      INT AUTO_INCREMENT PRIMARY KEY,
    project_name    VARCHAR(50) NOT NULL,
    due_date        DATE        NOT NULL,
    submission_date DATE        NULL,            -- NULL = still in progress
    rating          TINYINT     NULL,            -- 1..5 stars, given after submission
    CONSTRAINT chk_project_rating CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)
) ENGINE=InnoDB AUTO_INCREMENT=1001;

CREATE TABLE works_on (
    employee_id INT NOT NULL,
    project_id  INT NOT NULL,
    PRIMARY KEY (employee_id, project_id),
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id)  REFERENCES project(project_id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Performance view (replaces the old hand-typed "Stat" table)
--
--  Points are calculated live from real data, so they never go stale:
--    * every submitted + rated project ........ rating x 10
--    * project submitted on or before due date  +10
--    * on-time check-in (<= 09:00) ............ +2
--    * late check-in (after 09:00) ............ -1
--  Title thresholds: 200 Principal Engineer, 150 Lead Developer,
--                    100 Senior Developer, 50 Developer, else Junior Developer
-- ---------------------------------------------------------------------
CREATE VIEW performance_summary AS
SELECT t.*,
       CASE
           WHEN t.total_points >= 200 THEN 'Principal Engineer'
           WHEN t.total_points >= 150 THEN 'Lead Developer'
           WHEN t.total_points >= 100 THEN 'Senior Developer'
           WHEN t.total_points >= 50  THEN 'Developer'
           ELSE 'Junior Developer'
       END AS rank_title
FROM (
    SELECT e.employee_id,
           e.name,
           COALESCE(p.projects_done, 0)     AS projects_done,
           p.avg_rating,
           COALESCE(a.days_present, 0)      AS days_present,
           COALESCE(a.late_days, 0)         AS late_days,
           COALESCE(p.project_points, 0)    AS project_points,
           COALESCE(a.attendance_points, 0) AS attendance_points,
           COALESCE(p.project_points, 0) + COALESCE(a.attendance_points, 0) AS total_points
    FROM employee e
    LEFT JOIN (
        SELECT w.employee_id,
               COUNT(*)                AS projects_done,
               ROUND(AVG(pr.rating), 2) AS avg_rating,
               SUM(pr.rating * 10
                   + CASE WHEN pr.submission_date <= pr.due_date THEN 10 ELSE 0 END) AS project_points
        FROM works_on w
        JOIN project pr ON pr.project_id = w.project_id
        WHERE pr.submission_date IS NOT NULL AND pr.rating IS NOT NULL
        GROUP BY w.employee_id
    ) p ON p.employee_id = e.employee_id
    LEFT JOIN (
        SELECT employee_id,
               COUNT(*)                                        AS days_present,
               SUM(check_in > '09:00:00')                      AS late_days,
               SUM(CASE WHEN check_in <= '09:00:00' THEN 2 ELSE -1 END) AS attendance_points
        FROM attendance
        GROUP BY employee_id
    ) a ON a.employee_id = e.employee_id
) t;
