# Soma

Soma is a school assessment management system for the Kenyan Competency-Based Education (CBE) model. It provides separate administration areas for system operators and individual schools, along with tools for curriculum setup, student enrollment, teacher allocations, formative and summative assessments, scoring, performance levels, promotions, and summative reports.

## Features

### System administration

- Create, update, and deactivate schools
- Create and manage school administrator accounts
- View platform-wide users and schools from the admin dashboard

### Academic setup

- Academic years and terms
- Classes/streams
- Subjects
- Subject strands and substrands
- Teacher accounts
- Teacher-subject and class allocations
- Assessment periods and performance levels

### Student management

- Student registration and profile management
- Student profile photos
- Admission number, UPI, guardian, phone, date of birth, and date of admission
- Active, graduated, and transferred statuses
- CSV student import
- CSV import template download
- Enrollment, promotion, and demotion workflows

### Assessment and reporting

- Formative and summative assessments
- Formative scoring by strand, substrand, and SLO
- Percentage and performance-level calculation
- Class, subject, assessment, and academic-year score views
- Summative subject/student report matrix

## User roles

| Role | Access |
| --- | --- |
| `admin` | Manage schools and school administrators |
| `school` | Manage the assigned school's academic structure, users, assessments, scores, and reports |
| `teacher` | Stored user role for staff records and teacher allocations |
| `student` | Stored user role for enrolled student records |

Authentication is session-based. POST actions and JSON score updates are protected with CSRF tokens.

## Technology

- PHP 8.1 or newer
- MySQL 8.x or MariaDB 10.5+
- PDO MySQL
- Composer
- Custom MVC-style router and base controller
- `vlucas/phpdotenv` for environment configuration
- Server-rendered PHP views
- Plain CSS and JavaScript

## Project structure

```text
app/
  Controllers/       HTTP controllers, grouped by admin and school features
  Core/              Router, database, model, controller, and migration base classes
  Models/            Database access and domain queries
  Views/             PHP templates and layout
public/
  assets/css/        Application styles
  assets/scripts/    Page-specific JavaScript
  index.php          Front controller
routes/
  web.php            Browser routes
  api.php            JSON API routes
```

## Requirements

Install the following before setup:

- PHP 8.1+
- PHP extensions:
  - `pdo_mysql`
  - `mbstring`
  - `json`
  - `session`
  - `fileinfo`
- Composer
- MySQL or MariaDB
- A local web server, or PHP's built-in development server

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/robertmutua-creator/soma.git
cd soma
```

### 2. Install PHP dependencies

```bash
composer install
```

For an optimized production dependency install:

```bash
composer install --no-dev --optimize-autoloader
```

### 3. Create the database

Using the MySQL or MariaDB client:

```sql
CREATE DATABASE soma
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Replace `soma` if a different database name is configured.

### 4. Configure environment variables

Create a `.env` file in the project root:

```dotenv
APP_ENV=development
APP_DEBUG=true

HOST=localhost
DATABASE=soma
USER=database_user
PASSWORD=database_password
```

| Variable | Purpose |
| --- | --- |
| `APP_ENV` | Application environment label |
| `APP_DEBUG` | Application debug setting |
| `HOST` | MySQL/MariaDB host |
| `DATABASE` | Database name |
| `USER` | Database username |
| `PASSWORD` | Database password |

Do not commit `.env`. Use environment-specific credentials and keep `APP_DEBUG=false` outside local development.

### 5. Create the upload directories

```bash
mkdir -p public/uploads/schools public/uploads/teachers public/uploads/students
chmod -R 775 public/uploads
```

The application can create these directories when it receives uploads, but creating them during installation ensures the web process has an immediate writable location.

### 6. Run migrations

Start the application, then open:

```text
http://localhost:8000/migrate
```

or send a GET request to `/migrate`. A successful migration returns:

```text
Migrations completed successfully.
```

The migration creates the schools, users, classes, subjects, years, terms, allocations, enrollments, strands, substrands, assessments, performance levels, and scores tables.

> Migrations are exposed as a web route. Restrict or remove `/migrate` in a deployed environment after the schema has been created.

### 7. Start the development server

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Open `http://127.0.0.1:8000/login`.

## Initial administrator setup

No default administrator credentials are included in the repository. Create the first `admin` user directly in the database after migrations.

Generate a PHP password hash:

```bash
php -r 'echo password_hash("replace-with-a-strong-password", PASSWORD_DEFAULT), PHP_EOL;'
```

Copy the generated hash and insert the administrator:

```sql
INSERT INTO users (name, username, password, role)
VALUES (
  'System Administrator',
  'admin',
  'PASTE_THE_GENERATED_PASSWORD_HASH_HERE',
  'admin'
);
```

Use a strong password and remove or restrict the setup route after provisioning the account.

## Student CSV import

The student import template has these columns:

| Column | Required | Format |
| --- | --- | --- |
| `adm` | Yes | Unique admission number |
| `name` | Yes | Student name |
| `upi` | No | Unique pupil index number |
| `dob` | Yes | `YYYY-MM-DD` |
| `doa` | Yes | `YYYY-MM-DD` |
| `guardian` | Yes | Guardian name |
| `phone` | Yes | Phone number |
| `status` | No | `active`, `graduated`, or `transferred` |

Download the template from `/school/students/template`, fill it, and upload it from the student management page.

For a new student, Soma derives the login username as:

```text
ADMISSION_NUMBER@SCHOOL_CODE
```

The initial password is the uppercase admission number.

## Main application routes

### Authentication

| Method | Route | Description |
| --- | --- | --- |
| `GET` | `/login` | Login form |
| `POST` | `/login` | Authenticate |
| `POST` | `/logout` | End session |
| `GET` | `/dashboard` | Role-specific dashboard |

### System administration

| Method | Route | Description |
| --- | --- | --- |
| `GET` | `/admin/schools` | School management |
| `POST` | `/admin/schools/save` | Create/update a school |
| `POST` | `/admin/schools/delete` | Delete a school |
| `GET` | `/admin/admins` | School administrator management |
| `POST` | `/admin/admins/save` | Create/update a school administrator |
| `POST` | `/admin/admins/delete` | Delete a school administrator |

### School management

| Method | Route | Description |
| --- | --- | --- |
| `GET` | `/school/years` | Academic years |
| `GET` | `/school/terms` | Terms |
| `GET` | `/school/classes` | Classes/streams |
| `GET` | `/school/subjects` | Subjects |
| `GET` | `/school/strands` | Subject strands |
| `GET` | `/school/substrands` | Substrands |
| `GET` | `/school/teachers` | Teachers |
| `GET` | `/school/allocations` | Teacher/subject allocations |
| `GET` | `/school/students` | Students |
| `GET` | `/school/enrollments` | Student enrollments |
| `GET` | `/school/promotions` | Promotions |
| `GET` | `/school/demotions` | Demotions |
| `GET` | `/school/assessments` | Assessment periods |
| `GET` | `/school/performance-levels` | Performance levels |
| `GET` | `/school/scores` | Score entry |
| `GET` | `/school/reports` | Summative report matrix |

Most management resources also expose `/save` and `/delete` POST routes.

### JSON endpoints

| Method | Route | Description |
| --- | --- | --- |
| `GET` | `/api/strands?subject_id=ID` | Strands for a subject |
| `GET` | `/api/substrands?strand_id=ID` | Substrands for a strand |
| `GET` | `/api/scores` | Existing scores for a score grid |
| `POST` | `/api/scores/save` | Save or update score records |
| `GET` | `/api/school/reports/summative` | Summative report matrix |

The JSON score endpoint requires a valid session and CSRF token supplied in the request body or `X-CSRF-Token` header.

## Assessment workflow

1. Create an academic year and active term.
2. Create classes/streams and subjects.
3. Add subject strands and substrands.
4. Create teachers and allocate each subject to a class and teacher.
5. Register or import students.
6. Enroll students in the appropriate class for the academic year.
7. Create performance levels with percentage ranges.
8. Create formative or summative assessments.
9. Enter scores.
10. Open the summative report matrix for a class and assessment.

The score entry workflow calculates:

```text
percentage = (raw score / maximum score) * 100
```

Soma then matches the percentage against the school's configured performance-level ranges.

## Production deployment

1. Deploy the repository outside the public web root if possible.
2. Configure the web server document root as the repository's `public/` directory.
3. Ensure `public/uploads/` is writable by the web server account.
4. Set production database credentials in `.env`.
5. Set `APP_ENV=production` and `APP_DEBUG=false`.
6. Run `composer install --no-dev --optimize-autoloader`.
7. Run `/migrate`.
8. Configure HTTPS and secure session cookies at the PHP/web-server level.
9. Restrict access to `/migrate` after deployment.
10. Configure database and application backups.
11. Redirect all server requests to `public/index.php` so the custom router receives the route.

Example Apache configuration should point `DocumentRoot` to:

```text
/path/to/soma/public
```

Enable URL rewriting and route unmatched paths to `index.php`. Example `.htaccess`:

```apache
DirectoryIndex index.php

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]
    RewriteRule ^ index.php [L]
</IfModule>
```

Keep an application log writable by PHP and review `errors.log` in the project root.

## Development checks

Check PHP syntax for application and route files:

```bash
find app public routes -name '*.php' -print0 \
  | xargs -0 -n1 php -l
```

Validate the Composer configuration:

```bash
composer validate
```

No automated test suite or frontend build pipeline is currently included.

## Troubleshooting

### Database connection failed

- Confirm `HOST`, `DATABASE`, `USER`, and `PASSWORD` in `.env`.
- Confirm the PHP `pdo_mysql` extension is enabled.
- Confirm the database user can connect to the host and database.
- Check `errors.log` for the underlying PDO error.

### Login does not work

- Confirm the user exists in `users`.
- Confirm the password was generated with `password_hash()`.
- Confirm the account role is valid.
- Confirm session cookies are enabled in the browser.

### Uploads fail

- Confirm `public/uploads/schools`, `public/uploads/teachers`, and `public/uploads/students` exist and are writable.
- Confirm PHP upload limits permit the intended file size.
- Confirm profile uploads are valid images.

### A route returns 404

- Confirm the web server document root is `public/`.
- Confirm unmatched routes are forwarded to `public/index.php`.
- Confirm the route exists in `routes/web.php` or `routes/api.php`.

## Security notes

- Replace every generated setup and database password.
- Do not expose `/migrate` publicly after setup.
- Do not commit `.env`, uploads, or log files.
- Restrict database, shell, and web-server permissions to the minimum required.
- Make regular database and upload backups.
- Keep PHP, Composer dependencies, MySQL/MariaDB, and the operating system updated.

## License

MIT License, as declared in `composer.json`.
