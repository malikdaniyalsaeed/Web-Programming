# E-Challan Management System — FIXED v2
### PHP + MySQL | University Semester Project

> This is the fixed version of the original project. Every bug found in the
> review is fixed and marked with a `FIX:` comment in the code, so the
> teacher can see what changed and why.

---

## What is new in v2

| # | Feature / Fix |
|---|---------------|
| 1 | **First interface = Login / Sign Up** — `index.php` opens with Login and Sign Up buttons. Guests never see the admin form. |
| 2 | **User Sign Up** — `signup.php`: user registers with full name + **vehicle number** + category + password. Details are saved in the new `users` table (password hashed with `password_hash()`). One vehicle number = one account. |
| 3 | **Multiple admins** — the default admin is `admin`, but **new admins can also sign up from the main page** (`signup_admin.php`), just like users. Each new admin has **separate credentials from a user**: full name, username (login ID), **batch no.**, email and password — no vehicle number. All admins can add challans, view records and print. |
| 3a | **Admin fields in the database** — `users` table now also has `batch_no` and `email` columns for admins. If you already created the database with the old SQL, run `add_admin_fields.sql` once in phpMyAdmin before using Admin Sign Up. |
| 4 | **User dashboard** — `user_dashboard.php`: user enters his vehicle number, sees **only his own** challans (or "no challan" message), with totals and a **Print** button per challan. Checking another vehicle is blocked. |
| 5 | **Printable challan** — `print_challan.php?id=…`: proper receipt with Challan No., date, vehicle number, category, city/province, violation, fine, enforcement method, payment status and amount collected. Admin gets a **Print Challan** button right after adding a challan; users can print from their dashboard. |
| 6 | Duplicate `session_start()` removed from `index.php` / `vehicle_report.php` — now in `auth.php` only. |
| 7 | `insert.php` now requires admin login (before, anyone could POST to it without logging in). All queries use **prepared statements**. |
| 8 | Login password is no longer printed on the login page, and no longer hardcoded — admin + users are in the `users` table with hashed passwords. |
| 9 | **Amount logic fixed** — Paid = full fine amount, Pending / Warning = 0. The server re-checks this; the form value is not trusted. The form auto-fills the amount from the violation fine. |
| 10 | **Vehicle category bug fixed** — `vehicles.vehicle_number` is now UNIQUE. If the number already exists, the stored vehicle (and its category) is reused instead of creating a duplicate with a different category. |
| 11 | Sample data fixed — `Waived` and `Speed Radar` / `CCTV Camera` removed (the form never offered them). Only Paid / Pending / Warning and Traffic Warden / Mobile Patrol / Checkpoint remain. |
| 12 | `display.php`: "Showing 1 – 0 of 0" fixed → now "Showing 0 – 0 of 0". Newest challans first (was oldest first). Added **vehicle-number search** and a **Print** column. Filters are whitelist-validated. |
| 13 | `vehicle_report.php`: TOTAL row showed 1 when there was no data — fixed to 0. |
| 14 | **Logout link** added to the navigation on every page. `logout.php` now clears the session properly. |
| 15 | `db.php` now sets `utf8mb4` charset and no longer prints the raw MySQL error to the user. |
| 16 | README updated — all files listed, including the new ones. |

---

## Project Structure

```
echallan/
├── db.php              → Database connection (charset utf8mb4)
├── auth.php            → NEW: session + login/admin/user helpers (single session_start)
├── index.php           → Home / landing (Login & Sign Up) + Admin Add Challan form
├── login.php           → Login for admin (username) and users (vehicle number)
├── signup.php          → NEW: User registration (vehicle number + password)
├── signup_admin.php    → NEW: Admin registration (name, username, batch no., email, password)
├── add_admin_fields.sql → Migration: adds batch_no + email to users (only if DB was made with old SQL)
├── logout.php          → Logout (session fully cleared)
├── insert.php          → Add challan handler (admin only, prepared statements)
├── display.php         → View all records — admin only (JOIN, filters, search, print)
├── vehicle_report.php  → Vehicle-wise report — admin only (GROUP BY)
├── user_dashboard.php  → NEW: User — check challan by vehicle number + print
├── print_challan.php   → NEW: Printable challan receipt (admin + own vehicle only)
├── echallan_db.sql     → Full database setup (5 tables incl. users, fixed sample data)
└── FINAL_fix.sql       → Optional: replaces vehicles/challans with 1000 + 1000 test rows
```

---

## Accounts (after running `echallan_db.sql`)

| Role | Login ID | Password |
|------|----------|----------|
| **Default Admin** | `admin` | `admin123` |
| New admins | their own username (chosen on Admin Sign Up) | their own password |
| Demo user | `LEB-123` | `user123` |

> **Note for the teacher:** Admin Sign Up is public in this semester project,
> exactly as requested — anyone on the main page can create an admin, just
> like a user. In a real production system, only an existing admin should
> be allowed to create new admins.

> Users do **not** need a given account — they create their own on the
> Sign Up page with their vehicle number. Delete the demo user row from
> `echallan_db.sql` if you don't want it.

---

## Setup Instructions (XAMPP)

### Step 1 — Start XAMPP
1. Open **XAMPP Control Panel**
2. Start **Apache** and **MySQL**

### Step 2 — Set Up the Database
1. Open your browser → go to `http://localhost/phpmyadmin`
2. Click **New** in the left sidebar
3. Create a database named: `echallan_db`
4. Select the `echallan_db` database
5. Click the **SQL** tab
6. Open the file `echallan_db.sql` in VS Code
7. Copy ALL the SQL code and paste it into the SQL tab
8. Click **Go** to execute

Optional — 1000 test records: after Step 2, run `FINAL_fix.sql` the same
way. It deletes the 12 sample challans and inserts 1000 vehicles +
1000 challans. It does **not** touch the `users` table.

### Step 3 — Copy Project Files
1. Open your XAMPP installation folder (usually `C:\xampp\htdocs\`)
2. Create a folder named `echallan`
3. Copy all project PHP files into that folder

### Step 4 — Run the Project
Open your browser and go to:
```
http://localhost/echallan/index.php
```

---

## How to use

**As Admin**
1. Click **Login** → username `admin`, password `admin123` — **or** create a new admin first: click **Admin Sign Up** on the main page → name, username, batch no., email, password → you are logged in as that admin
2. Add a challan → on success click **🖨️ Print Challan**
3. **View Records** — filter by status / category, search by vehicle number, print any challan
4. **Vehicle Report** — challans grouped by vehicle category

**As User**
1. Click **Sign Up** → name, vehicle number, category, password → account is created and you are logged in
2. Enter your vehicle number → **Check Challan**
3. If a challan exists it is listed with fine, status and a **Print** button; if not, you see "no challan is issued on your vehicle"
4. Login next time with your **vehicle number** as the login ID

---

## Pages

| URL | Who | Description |
|-----|-----|-------------|
| `index.php` | Everyone / Admin | Home with Login & Sign Up; admin sees Add Challan form |
| `login.php` | Everyone | Login (admin by username, user by vehicle number) |
| `signup.php` | Everyone | User registration |
| `signup_admin.php` | Everyone | Admin registration (name, username, batch no., email) |
| `user_dashboard.php` | User | Check own challans by vehicle number + print |
| `display.php` | Admin | View all challans with filters + vehicle search |
| `vehicle_report.php` | Admin | Vehicle-wise challan statistics |
| `print_challan.php?id=…` | Admin / owner | Printable challan receipt |

---

## Database Tables

| Table | Purpose |
|-------|---------|
| `cities` | City & province data |
| `violations` | Violation types & fine amounts |
| `vehicles` | Vehicle categories & numbers (`vehicle_number` UNIQUE) |
| `challans` | Main challan records (with Foreign Keys) |
| `users` | **NEW** — default admin + extra admins + users (many), hashed passwords, roles, admin batch_no + email |

---

## Technologies Used

- **Frontend**: HTML5, CSS3
- **Backend**: PHP 8.x
- **Database**: MySQL
- **Tools**: XAMPP, VS Code, phpMyAdmin

---

## Key SQL Concepts Demonstrated

- Primary Keys & Foreign Keys
- Relational Database Design (5 tables)
- JOIN queries (combining 4 tables)
- GROUP BY queries (vehicle reports)
- COUNT() and SUM() aggregate functions
- INSERT with **prepared statements** (not just escaping)
- UNIQUE constraints, ENUM roles, password hashing

---

## Tested

All PHP files pass `php -l`. Tested live with MariaDB + PHP 8.3 built-in server:
admin login (right + wrong password), user sign up, duplicate vehicle number
blocked, demo user login, user sees only his 2 challans, user blocked from
other vehicles / admin pages / other users' print pages, guest POST to
`insert.php` blocked, admin add challan with amount auto-corrected
(typed 9999 → saved 2000 = fine), print page, display search, empty
"Showing 0 – 0 of 0", and `FINAL_fix.sql` (1000 vehicles + 1000 challans,
users preserved).

---

*Semester Project — Web Programming / Database Systems Course*
