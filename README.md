# InternLink: Internship Application Management System

A web platform that connects university students with companies offering internships. Students browse and apply with a CV, companies review applications and make decisions, and an admin manages accounts.

The project's main focus is **N-tier architecture**. The Presentation, Business and Data Access layers are kept strictly separate. The layers talk to each other through an API secured with an API key, and the database runs on a separate server and is reached only through stored procedures.

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB%20%2F%20MySQL-Stored%20Procedures-003545?logo=mariadb&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Client%20validation-F7DF1E?logo=javascript&logoColor=black)

> Built for **IT1331 – Integrated Systems Architecture**, Imam Mohammad Ibn Saud Islamic University.

![Student dashboard](docs/screenshots/student-dashboard.png)

---

## Highlights

- **3-tier / N-tier design.** There is one folder per tier, and each layer may call only the layer next to it.
- **RPC-style HTTP/JSON web service.** The Presentation tier never touches business classes or the database. It calls `API/business_api.php` with cURL, authenticated by an `X-API-Key` header that is compared with `hash_equals`.
- **All data access goes through 24 stored procedures.** The DAL never builds SQL strings; every call is a prepared `CALL sp_...(?, ?)`.
- **Least-privilege database account.** The application connects as `remote_user`, which has `EXECUTE` permission only. It can run the procedures but cannot read or change any table directly.
- **8 business rules enforced on the server** (BR1–BR8), with transactions where it matters. For example, the 3-open-applications limit is checked again inside the same transaction as the insert.
- **Physical separation.** The app server and the database server run as separate containers. The database sits on an internal network with no port exposed.
- **Security basics are covered:** password hashing, session regeneration on login, role-based page access, output escaping, and PDF checks on CVs by both extension and MIME type. In addition, `.htaccess` rules block direct access to `BL/`, `DAL/`, `config/`, `storage/` and `logs/`.

## Architecture

![Physical architecture: client, application server, database server](docs/architecture-physical.png)

| Tier | Folder | Responsibility |
|---|---|---|
| **Presentation** | `internlink/PL` | PHP pages for each role, HTML/CSS, client-side validation (`validation.js`), session-based access control. Talks to the Business tier only through `PL\Api\ApiClient`. |
| **Business: API** | `internlink_business/API` | `business_api.php` is the single network entry point. It is POST-only, checks the API key, routes on `action`, and returns JSON. |
| **Business: Logic** | `internlink_business/BL` | `UserService`, `OpportunityService`, `ApplicationService`, `Validator`, `ExceptionHandler` (with logging). |
| **Data Access** | `internlink_business/DAL` | `Database` (PDO + `callProcedure()` + `transaction()`) and `UserDAO`, `OpportunityDAO`, `ApplicationDAO`. |
| **Data** | `database/` | 4 tables (`users`, `students`, `opportunities`, `applications`) and 24 stored procedures. |

`Entities/` (User, Student, Opportunity, Application) are plain data objects shared by the tiers. They are not a layer of their own.

<details>
<summary>Layer and component diagram</summary>

![Layers and components](docs/architecture-layers.png)

</details>

### Request flow

```
Browser ──HTTP──▶ PL page ──cURL POST + X-API-Key──▶ business_api.php
        ──▶ Service + Validator (business rules) ──▶ DAO
        ──▶ Database::callProcedure() ──CALL sp_...(?)──▶ MariaDB/MySQL
        ◀── JSON (data, or validation / business errors) ◀──
```

## Features

**Student**
- Register, log in, and browse open internships
- Apply in 3 steps: details, CV upload (PDF), then review and submit
- Track the status of each application: Submitted → Under Review → Accepted / Rejected, along with the company's note

**Company**
- Create, edit and delete internship opportunities (full CRUD)
- Review applications and view the applicant's CV. Opening an application moves it to *Under Review*
- Accept or reject an application, with an optional note

**Admin**
- View all students and companies
- Add student or company accounts, and delete accounts (with a confirmation step)

## Business rules

| Rule | Description |
|---|---|
| BR1 | Users access only their own data and the pages of their role. A company can change only its own opportunities. |
| BR2 | The student's GPA must meet the opportunity's minimum GPA. |
| BR3 | A student cannot apply twice to the same opportunity. |
| BR4 | Students can apply only before the deadline, and a new opportunity cannot have a past deadline. |
| BR5 | A student can have at most 3 open applications. |
| BR6 | The CV must be a PDF of up to 5 MB. |
| BR7 | A deadline can only be extended, and an opportunity that has applications cannot be deleted. |
| BR8 | A decision is allowed only after review (*Under Review*), and it is final. |

## Screenshots

| Company dashboard | Review application |
|---|---|
| ![Company dashboard](docs/screenshots/company-dashboard.png) | ![Review](docs/screenshots/review.png) |

| Apply (3 steps) | Admin |
|---|---|
| ![Apply](docs/screenshots/apply.png) | ![Admin](docs/screenshots/admin.png) |

<p align="center"><img src="docs/screenshots/mobile.png" width="260" alt="Mobile view"></p>

## Run it

### Option 1: Docker (recommended)

```bash
git clone https://github.com/waadaldh/internlink.git
cd internlink
cp .env.example .env        # change the passwords and the API key
docker compose up --build
```

Then open **http://localhost:8080**.

On the first start, the database server imports `database/internlink.sql` (tables, procedures and sample data) and creates `remote_user` with the password from `.env`.

### Option 2: XAMPP (one computer)

1. Copy `internlink/` and `internlink_business/` to `htdocs/`.
2. In phpMyAdmin, import `database/internlink.sql`.
3. Start Apache and MySQL, then open `http://localhost/internlink/`.

The default settings work as they are for a single machine. To put the database on a separate server, run `database/remote_user.sql` on that server, then set these environment variables on the application server:

```
DB_HOST, DB_USER, DB_PASS, API_KEY
```

### Configuration

All settings are read from environment variables, so there are no hard-coded hosts or secrets. See `.env.example`.

| Variable | Used by | Purpose |
|---|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME` | Business tier | Database server |
| `DB_USER`, `DB_PASS` | Business tier | Database account (`remote_user`) |
| `API_KEY` | Both tiers | Shared key for the Business API |
| `BUSINESS_API_URL` | Presentation tier | Address of `business_api.php` |

### Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@internlink.sa` | `Admin1234` |
| Company | `hr@techsolutions.sa` | `Company123` |
| Student | `sara@sm.imamu.edu.sa` | `Student123` |

Staff (admin and company) log in at `/internlink/PL/staff-login.php`.

## Testing

[![QA](https://github.com/waadaldh/internlink/actions/workflows/qa.yml/badge.svg)](https://github.com/waadaldh/internlink/actions/workflows/qa.yml)

27 test cases cover the user interface (Selenium), the Business API (Postman) and all 8 business rules. 22 passed, and the 5 failures are documented as defects. See the **[QA report](qa/README.md)**.

## Project structure

```
internlink/                 Presentation tier (public site)
├── PL/                     pages, css/, js/, includes/, Helpers/ (Auth)
│   └── Api/                ApiClient (cURL) + service proxies
├── Entities/               shared data objects
└── config/                 pl_config.php (env-based)
internlink_business/        Business tier
├── API/business_api.php    the only public endpoint
├── BL/                     services, Validator, exceptions, ExceptionHandler
├── DAL/                    Database + DAOs (stored procedures only)
├── Entities/               shared data objects
└── config/                 config.php (env-based)
database/                   internlink.sql (schema + 24 procedures + seed), remote_user.sql
qa/                         QA report, Selenium tests, Postman collection
docker/                     Dockerfile (app server) + DB init script
```

## Team

- **Waad Aldhaban**: [@waadaldh](https://github.com/waadaldh)
- **Haifa Alenezi**
