# AIU Healthcare Appointment System (AS)

A web-based healthcare appointment booking and consultation management system for the Albukhary International University (AIU) clinic. This repository contains the working **PHP implementation**, designed to run on XAMPP.

> **Note:** The project's specification documents describe a Node/Express + React stack. This repository is the PHP/XAMPP implementation, not that stack.

## Features

- Role-based access control (RBAC) with six roles:
  - **Student / Staff:** browse slots, book, view appointments, view medical records, manage profile
  - **Doctor / Mental Health Provider:** dashboard, appointments, schedule, consultations
  - **Clinic Staff:** check-in queue, walk-in registration, appointment management
  - **Clinic Admin:** dashboard, user management, reports, audit logs
- Appointment lifecycle: pending, confirmed, checked in, completed, cancelled, no-show, rescheduled
- Role-specific navigation and dashboards
- Flash messages, modals, and a responsive light/dark UI

## Tech Stack

- PHP (runs on Apache via XAMPP)
- MySQL / MariaDB
- HTML, CSS, and vanilla JavaScript

## Requirements

- [XAMPP](https://www.apachefriends.org/) with Apache and MySQL/MariaDB
- A web browser
- Git (optional)

## Installation

1. **Clone the repository into XAMPP's web root**

   ```bash
   cd /path/to/xampp/htdocs
   git clone https://github.com/Abdulkarem-04/as-system.git
   ```

   On Windows this is usually `C:\xampp\htdocs`.

2. **Start Apache and MySQL** from the XAMPP Control Panel.

3. **Create and populate the database**

   - Open [phpMyAdmin](http://localhost/phpmyadmin).
   - Create a new database named `appointment_system_db`.
   - Import your SQL schema and base seed dump into `appointment_system_db` (the `.sql` schema file is not currently included in this repository).
   - Optional: once base user records exist, you can run the local helper scripts `tools/seed_providers.php` and `tools/seed_patient_profiles.php` to populate healthcare provider profiles, schedules, and missing patient profiles.

4. **Configure the application**

   - Review `config/db.php`. It is preconfigured for a default local XAMPP setup (`DB_HOST = 'localhost'`, `DB_USER = 'root'`, `DB_PASS = ''`, `DB_NAME = 'appointment_system_db'`). Update these values if your local MySQL credentials differ.
   - Check `BASE_URL` in `config/constants.php`. For a default XAMPP install it should be:

     ```
     http://localhost/as-system
     ```

5. **Open the app**

   ```
   http://localhost/as-system/
   ```

## Project Structure

```text
as-system/
├── admin/                Clinic Staff and Clinic Admin pages
├── patient/              Student and Staff pages
├── provider/             Doctor and Mental Health Provider pages
├── auth/                 Login, register, logout, password reset
├── includes/             Shared code (header, footer, functions, icons, session, RBAC, audit log)
├── config/               Constants and database connection (constants.php, db.php)
├── assets/               CSS, JavaScript, and images
├── tools/                Local development seed and password-reset helper scripts
├── index.php             Landing page
├── demo.php              UI component showcase page
├── test_components.php   Component test page
└── test_icons.php        Icon test page
```

## Roles and Default Landing Pages

| Role | Landing page |
|------|--------------|
| Student, Staff | `patient/dashboard.php` |
| Doctor, Mental Health Provider | `provider/dashboard.php` |
| Clinic Staff | `admin/staff_dashboard.php` |
| Clinic Admin | `admin/admin_dashboard.php` |

## Test Accounts

The login page (`auth/login.php`) lists the following local demo accounts (all using password `Password123!` once seeded in the database):

| Role | Email | Password |
|------|-------|----------|
| Student | `student001@aiu.edu.my` | `Password123!` |
| Staff | `staff.member1@aiu.edu.my` | `Password123!` |
| Doctor | `dr.ahmad@aiu.edu.my` | `Password123!` |
| Mental Health Provider | `counselor.fatima@aiu.edu.my` | `Password123!` |
| Clinic Staff | `staff1@aiu.edu.my` | `Password123!` |
| Clinic Admin | `admin@aiu.edu.my` | `Password123!` |

**Do not use these accounts or this data in production.**

## Testing Scenario: No-Show

1. Create or find a `CONFIRMED` appointment whose time has passed.
2. Do not check the patient in.
3. As Clinic Staff or Clinic Admin, mark the appointment as **No Show** in Appointment Management (`admin/appointment_management.php`).
4. Confirm that:
   - the status changes to `NO_SHOW`,
   - the change appears in `appointment_status_history` and audit logs (`admin/audit_logs.php`),
   - the no-show count updates in reports (`admin/reports.php`).

## Security Notes

- Never commit real database credentials, `.env` files, keys, or certificates.
- Change all default passwords before any real deployment.
- Remove or restrict local helper scripts in `tools/` (such as `tools/reset_any_user.php`) and disable the development password-reset token display in `auth/password_reset.php` before deploying beyond local development.
- Use only dummy data. The system handles health data covered by Malaysia's PDPA.

## License

All rights reserved.

## Author

Abdulkarem Abubakar Ajogal (Abzed) - [@Abdulkarem-04](https://github.com/Abdulkarem-04)
