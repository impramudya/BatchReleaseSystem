# Batch Release System

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat&logo=php)](https://php.net)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16%2B-336791?style=flat&logo=postgresql)](https://www.postgresql.org/)
[![Compliance](https://img.shields.io/badge/Compliance-21_CFR_Part_11_Ready-23522C?style=flat)](https://www.fda.gov)

A modern, computerized **Batch Release System** designed for pharmaceutical quality assurance and controlled manufacturing environments. The system streamlines batch record review, electronic checklist evaluations, multi-tier approval workflows, and final release certification with strict adherence to Data Integrity (ALCOA+) and 21 CFR Part 11 principles.

---

## Key Features

- **Role-Based Access Control (RBAC):**
  - **System Administrator:** System configuration, audit trail oversight, user administration.
  - **Admin:** Master data management, checklist configurations, form initiation.
  - **Supervisor (SPV):** In-process review, deviation & change control verification, revision adjustments.
  - **Manager:** Final quality release authorization, rejection, and batch reopening governance.

- **Electronic Signature & Attestation (21 CFR Part 11):**
  - Re-authentication with password verification for critical workflow actions (Approve, Return, Reject).
  - Cryptographic / immutable stamping of signer identity, timestamp, role, and action meaning.

- **Multi-Line Checklist Evaluation:**
  - Dynamic evaluation forms tailored by production line (`Inhouse Stripping`, `Inhouse Bottling`, `Toll Out`).
  - Standard Operating Procedure (SOP) versioning snapshot per batch.
  - Parent-child checklist hierarchy with sub-detail guidelines.

- **Controlled Batch Lifecycle & Revision:**
  - Status pipeline: `Draft` &rarr; `Submitted` &rarr; `Approved (Supervisor)` &rarr; `Released (Manager)` / `Rejected`.
  - Reopen mechanism for post-release revisions with reason capture and mandatory re-review.
  - Complete versioning and historical change tracking.

- **Comprehensive Audit Trail & Reporting:**
  - Append-only activity logging capturing user, action, IP address, timestamp, and metadata diffs.
  - Official Batch Release Certificate generation in PDF format.
  - Audit trail export support (PDF and Excel).

- **Performance & UI:**
  - Responsive light/dark theme.
  - Seamless PJAX-based asynchronous navigator for desktop and tablet operations.

---

## Technology Stack

- **Backend Framework:** [Laravel 12](https://laravel.com)
- **Programming Language:** PHP 8.3+
- **Database Engine:** [PostgreSQL](https://www.postgresql.org/) (with explicit schemas, check constraints, foreign key indexes, and identity sequences)
- **Frontend / UI:** Blade Templates, CSS3 (Modern Flex/Grid with Dark Mode variables), Vanilla JavaScript
- **Document & Export Utilities:** DomPDF, Laravel Excel (`maatwebsite/excel`)
- **Testing Suite:** PHPUnit / Pest Feature & Unit Tests

---

## System Requirements

Ensure the server or development workstation satisfies the following prerequisites:

- **PHP:** `^8.2` or `^8.3`
  - Required Extensions: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `gd`, `bcmath`, `ctype`, `xml`, `zip`, `curl`
- **PostgreSQL:** `>= 15.0`
- **Composer:** `>= 2.2`
- **Node.js & NPM:** Node.js `>= 18.x`, NPM `>= 9.x`
- **Web Server:** Nginx, Apache, or Laravel built-in development server

---

## Installation & Setup

### 1. Clone the Repository

```bash
git clone https://github.com/impramudya/BatchReleaseSystem.git
cd BatchReleaseSystem
```

### 2. Install PHP Dependencies

```bash
composer install --optimize-autoloader --no-dev
# For local development including testing tools:
# composer install
```

### 3. Install and Build Frontend Assets

```bash
npm install
npm run build
```

### 4. Configure Environment

Copy the example environment file:

```bash
cp .env.example .env
```

Generate an application encryption key:

```bash
php artisan key:generate
```

Configure your PostgreSQL database connection in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=batch_release_system
DB_USERNAME=your_postgres_user
DB_PASSWORD=your_secure_password
```

### 5. Run Database Migrations and Seeders

Run the database migrations along with the default seeders:

```bash
php artisan migrate --seed
```

> **Note:** Seeders populate initial production lines (`inhouse_stripping`, `inhouse_bottling`, `toll_out`), default checklist categories, SOP references, and initial role-based demonstration accounts.

### 6. Create Storage Symlink

```bash
php artisan storage:link
```

### 7. Run the Application

Start the local development server:

```bash
php artisan serve
```

Access the application in your browser at `http://127.0.0.1:8000`.

---

## Default Seeded Accounts (Development / Demo)

| Role | Email | Default Password | Scope of Access |
|---|---|---|---|
| **System Administrator** | `pram@batchrelease.local` | `password123` | Full system administration, audit trail |
| **Admin** | `admin@batchrelease.local` | `password123` | Checklist configuration, master data, form creation |
| **Supervisor** | `spv@batchrelease.local` | `password123` | In-process review, revision updates, approvals |
| **Manager** | `mgr@batchrelease.local` | `password123` | Final batch release authorization, batch reopen |

> **Important:** In production environments, immediately change all default passwords and enforce mandatory password rotation policies through the system's security settings.

---

## Testing & Quality Assurance

Run the automated test suite to verify application integrity, database constraints, authentication, and workflow logic:

```bash
php artisan test
```

To run individual regression and compliance suites:

```bash
php artisan test --filter=PostgreSqlMigrationRegressionTest
```

---

## Directory Structure Overview

```text
├── app/
│   ├── Exports/            # Excel export classes (Audit Trail, Batch Repository)
│   ├── Http/
│   │   ├── Controllers/    # Application controllers (Batch, Approval, Checklist, etc.)
│   │   └── Middleware/     # Role-based access control, security headers, password expiration
│   ├── Models/             # Eloquent models & business logic
│   └── Providers/          # Service providers
├── config/                 # Application and package configuration
├── database/
│   ├── migrations/         # PostgreSQL database migrations
│   └── seeders/            # Initial demo accounts and master data seeders
├── public/                 # Web root, compiled CSS, JS, and static assets
├── resources/
│   ├── css/ & js/          # Source stylesheets and JavaScript
│   └── views/              # Blade templates (Dashboard, Forms, Approvals, Modals)
├── routes/
│   └── web.php             # Authenticated and role-protected web routes
└── tests/                  # Automated Unit and Feature test suites
```

---

## License & Compliance Disclaimer

This project is developed for quality control and batch release operations. Implementation in regulated pharmaceutical manufacturing environments must follow applicable Computerized System Validation (CSV), GAMP 5 guidelines, and relevant regulatory requirements (BPOM / FDA / PIC/S).
