# Employee Management & Performance Tracker

A web app for managing a small company's employees: records, daily attendance, salary payments, and projects. It turns that data into a **performance leaderboard**.

This is a **CSE370 (Database Systems)** project at BRAC University. It is written in plain PHP and MySQL/MariaDB and runs on XAMPP.

---

## Features

| Module | What you can do |
|---|---|
| **Login** | Accounts with hashed passwords. Each user can have several e-mails and phone numbers. |
| **Dashboard** | Headcount, active projects, today's check-ins, recent payroll, top performers, upcoming deadlines. |
| **Employees** | Add, edit, delete, search. Each employee has a profile page showing their projects, salary history, attendance and points. |
| **Attendance** | Record daily check-ins (one per person per day). Late arrivals (after 09:00) are flagged, and the page lists who hasn't checked in. |
| **Salary** | Record payments (main salary plus bonus), filter by employee, see monthly totals. |
| **Projects** | Create projects, assign a team (many-to-many), record the submission date and a 1–5★ rating, and look up a project by its ID. |
| **Performance** | A leaderboard calculated live by a SQL **view** from project ratings, on-time submissions and punctuality. |

### How points are calculated

| Event | Points |
|---|---|
| Each submitted and rated project | rating × 10 |
| Project submitted on or before its due date | +10 |
| On-time check-in (≤ 09:00) | +2 |
| Late check-in | −1 |

Titles by total points: **200+** Principal Engineer · **150+** Lead Developer · **100+** Senior Developer · **50+** Developer · below 50 Junior Developer.

---

## Database design

```mermaid
erDiagram
    APP_USER ||--o{ USER_EMAIL : has
    APP_USER ||--o{ USER_PHONE : has
    EMPLOYEE ||--o{ SALARY : "is paid"
    EMPLOYEE ||--o{ ATTENDANCE : "checks in"
    EMPLOYEE ||--o{ WORKS_ON : ""
    PROJECT  ||--o{ WORKS_ON : ""

    APP_USER   { int user_id PK
                 string username UK
                 string first_name
                 string last_name
                 string password_hash }
    USER_EMAIL { int user_id PK,FK
                 string email PK }
    USER_PHONE { int user_id PK,FK
                 string phone_no PK }
    EMPLOYEE   { int employee_id PK
                 string name
                 string address
                 string degree
                 date joining_date
                 string bank_account }
    SALARY     { int salary_id PK
                 int employee_id FK
                 date pay_date
                 decimal main_salary
                 decimal bonus }
    ATTENDANCE { int attendance_id PK
                 int employee_id FK
                 date att_date
                 time check_in }
    PROJECT    { int project_id PK
                 string project_name
                 date due_date
                 date submission_date
                 int rating }
    WORKS_ON   { int employee_id PK,FK
                 int project_id PK,FK }
```

The **`performance_summary`** view adds up each employee's points from `works_on`, `project` and `attendance`. Nothing is stored twice, so the scores can never get out of date.

---

## Running it (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8.x), then start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy this folder into `C:\xampp\htdocs\`, so you have `C:\xampp\htdocs\cse370_employee_performance_tracker\`.
3. Open <http://localhost/phpmyadmin> → **Import**. Import `database/schema.sql` first, then `database/seed.sql`.
4. Open <http://localhost/cse370_employee_performance_tracker/>.
5. Log in with **`admin` / `admin123`**.

If your MySQL root user has a password, change `DB_PASS` in `config.php`.

Command-line alternative to step 3:

```bash
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
```

---

## Project structure

```
├── config.php            DB credentials, app name, late-arrival time
├── index.php             Entry point → dashboard or login
├── login.php / logout.php
├── dashboard.php         Overview page
├── employees.php         List / search / delete employees
├── employee_form.php     Add + edit employee
├── employee_view.php     Employee profile
├── attendance.php        Check-ins
├── salary.php            Payroll
├── projects.php          List / find / delete projects
├── project_form.php      Add + edit project and its team
├── project_view.php      Project overview card
├── performance.php       Leaderboard
├── account.php           Own name, password, e-mails, phones
├── includes/
│   ├── db.php            Connection + prepared-statement helpers
│   ├── auth.php          Sessions, login checks
│   ├── helpers.php       Escaping, CSRF, flash messages, formatting
│   ├── header.php        Page top + menu
│   └── footer.php
├── assets/css/style.css
├── database/
│   ├── schema.sql        Tables, constraints, view
│   └── seed.sql          Fictional sample data
└── docs/
    └── Project_Plan.docx     Project plan (scope, requirements, schedule, risks, tests)
```

## Security basics used

- **Prepared statements** for every query (no SQL injection)
- **`password_hash` / `password_verify`** (bcrypt) instead of plain-text passwords
- **`htmlspecialchars`** on all output (no XSS)
- **CSRF tokens** on every form that changes data, and deletes only through POST
- **New session ID on login** (no session fixation)

## Documentation

- [`docs/Project_Plan.docx`](docs/Project_Plan.docx): objectives, scope, requirements, database design, work breakdown, schedule, risks and test results (20 test cases, all passing)

---

*Background: the project began in September 2024 as a draft SQL schema and a single "Project Overview" lookup page. This repository is the completed version, built from that draft with its bugs fixed.*
