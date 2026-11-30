# ImaginedHotel

> A database-driven system built with PHP, Laravel, MySQL, Tailwind CSS, and Alpine.js that manages reservations for a hotel.

---

## ⚙️ Installation & Configuration Guide

### Prerequisites
Before setting up the project, ensure the following are installed on your machine:

| Software | Version | Download |
|----------|---------|---------|
| PHP | 8.3+ | Via Laragon or php.new |
| Composer | Latest | https://getcomposer.org |
| Node.js + NPM | 18+ | https://nodejs.org |
| MySQL | 8.0+ | Via Laragon |
| Laragon | Latest | https://laragon.org |
| Git | Latest | https://git-scm.com |

---

### Step 1: Clone the Repository

```bash
git clone https://github.com/AhmadBanaag/imaginedhotel-final-project.git
cd imaginedhotel-final-project
git checkout develop
```

---

### Step 2: Install PHP Dependencies

```bash
composer install
```

---

### Step 3: Install Node.js Dependencies

```bash
npm install
```

---

### Step 4: Configure the Environment File

Copy the example environment file and configure it:

```bash
cp .env.example .env
```

Open `.env` and update the following values:

```env
APP_NAME=ImaginedHotel
APP_ENV=local
APP_KEY=                     # Will be generated in Step 5
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ImagineHotelDB   # Create this database in MySQL/phpMyAdmin first
DB_USERNAME=root
DB_PASSWORD=                 # Leave blank for Laragon default
```

---

### Step 5: Generate Application Key

```bash
php artisan key:generate
```

---

### Step 6: Create the Database

1. Open **phpMyAdmin** via Laragon: `http://localhost/phpmyadmin`
2. Click **"New"** and create a database named: `ImagineHotelDB`
3. Set collation to: `utf8mb4_unicode_ci`

---

### Step 7: Run Database Migrations

```bash
php artisan migrate
```

This will create all 11 application tables (alongside Laravel's `cache` and `jobs` tables):
- `user_roles`, `users`, `room_types`, `rooms`
- `guests`, `reservations`, `payment_methods`, `payments`
- `daily_page_views`, `admin_notifications`, `audit_logs`

---

### Step 8: Seed Initial & Demo Data

```bash
php artisan db:seed
```

This runs `ImaginedHotelInitialSeeder` and `DemoDataSeeder`, seeding:
- **User Roles**: `admin`, `account_user`
- **Room Types**: `Single-bed-room` (₱999), `Double-bed-room` (₱1,999), `Family-Room` (₱2,999), `Deluxe-Room` (₱4,999)
- **Sample Rooms**: `Room 101`, `Room 102`, `Room 201`, `Room 301`, `Room 302`, `Room 401`
- **Payment Methods**: `OTC` (50%), `E-Wallet` (100%)
- **Demo Accounts**: `admin@imaginedhotel.com`, `admin2@imaginedhotel.com`, and `guest@imaginedhotel.com` (password: `password`)

---

### Step 9: Build Frontend Assets

```bash
npm run build
```

For development with hot reload:

```bash
npm run dev
```

---

### Step 10: Start the Development Server & Run Tests

```bash
php artisan serve
```

Or run Laravel, queue worker, and Vite dev server together:

```bash
composer run dev
```

Run the automated Pest test suite:

```bash
php artisan test
```

The application will be available at: **http://127.0.0.1:8000**

---

### Quick Access URLs

| Page | URL | Access |
|------|-----|--------|
| Hotel Landing Page | `http://127.0.0.1:8000/` | Public |
| Room Catalog & Search | `http://127.0.0.1:8000/rooms` | Public |
| Guest Booking Form | `http://127.0.0.1:8000/reservations/book` | Public |
| Booking Lookup | `http://127.0.0.1:8000/reservations/lookup` | Public |
| Guest Registration | `http://127.0.0.1:8000/register` | Public |
| Customer Dashboard | `http://127.0.0.1:8000/dashboard` | Auth (Account User) |
| Admin Dashboard | `http://127.0.0.1:8000/admin/dashboard` | Auth (Admin) |
| Reservations Desk | `http://127.0.0.1:8000/admin/reservations` | Auth (Admin) |
| Room Inventory | `http://127.0.0.1:8000/admin/rooms` | Auth (Admin) |
| Room Categories & Rates | `http://127.0.0.1:8000/admin/categories` | Auth (Admin) |
| Payment Verification Queue | `http://127.0.0.1:8000/admin/payments` | Auth (Admin) |
| Monthly Reports (Printable) | `http://127.0.0.1:8000/admin/reports` | Auth (Admin) |
| Audit Trails Log | `http://127.0.0.1:8000/admin/audit-trails` | Auth (Admin) |
| User Management | `http://127.0.0.1:8000/admin/users` | Auth (Admin) |

---

### Default Login Credentials

| Role | Email | Password |
|------|-------|---------|
| Admin | `admin@imaginedhotel.com` / `admin2@imaginedhotel.com` | `password` |
| Account User (Demo) | `guest@imaginedhotel.com` | `password` |

Also, you can add your own account!

---

## 📦 Third-Party Acknowledgements

This project was built using the following open-source packages and services. We gratefully acknowledge their authors and communities.

### PHP / Backend Packages

| Package | Version | License | Purpose |
|---------|---------|---------|---------|
| **Laravel Framework** | ^13.17 | MIT | Core PHP web application framework |
| **Laravel Breeze** | ^2.4 | MIT | Authentication scaffolding (login, register, password reset) |
| **Pest PHP** | ^4.7 | MIT | Automated unit and feature test suite |
| **Laravel Boost** | dev | MIT | Agent-assist setup guidelines during development |

### JavaScript / Frontend Packages

| Package | Version | License | Purpose |
|---------|---------|---------|---------|
| **Tailwind CSS** | v4.3 | MIT | Utility-first CSS framework for all styling |
| **Alpine.js** | ^3.4 | MIT | Lightweight JavaScript for interactive UI components (dropdowns, filters) |
| **Vite** | ^8.0 | MIT | Fast frontend build tool and hot module replacement |

### Icon & Font Libraries (CDN)

| Library | Purpose |
|---------|---------|
| **Remix Icon** (remixicon.com) | All UI icons (`ri-hotel-line`, `ri-calendar-check-line`, etc.) |
| **Google Fonts** — DM Sans, Montserrat | Typography throughout the application |

### Development Tools

| Tool | Purpose |
|------|---------|
| **Laragon** | Local development environment (Apache + MySQL + PHP) |
| **phpMyAdmin** | Database administration and inspection |
| **Git + GitHub** | Version control and team collaboration |
| **Visual Studio Code** | Primary code editor |

---

## ImaginedHotel - Modules and Contributions Log

**Project Members:**
| Name | Module |
|------|--------------|
| Ahmad Banaag | Audit Logs, Admin Reports & Analytics, Search Logic |
| Carl James Ayag | Room Management, User Management, Customer Dashboard |
| Kzyube Napoles | Payment Processing, Guest Reservation System, Booking Lookup, Confirmation |

## Carl's Module

This module implements the **Room Inventory Management** (CRUD operations, category pricing, and availability states) and **User Account Management** (role assignment and activation/deactivation controls) based on the project's Entity-Relationship Diagram (ERD).

---

## 🛠️ Features Completed

### 1. Room Management (`/admin/rooms`)
- **Add Rooms**: Create physical room units with custom identifiers (`Room 101`, `Room 201`, etc.) linked to designated Room Categories.
- **Dynamic Categories & Pricing**: Seeded and synchronized with the ERD:
  - *Single-bed room* (₱999.00 / night, 1 Guest)
  - *Double-bed room* (₱1,999.00 / night, 2 Guests)
  - *Family Room* (₱2,999.00 / night, 4 Guests)
  - *Deluxe-Room* (₱4,999.00 / night, 6 Guests)
- **Room Status Management**: Track physical room readiness with availability states:
  - `available` (Open for guest reservations)
  - `booked` (Occupied by a guest)
  - `unavailable` (Under maintenance / cleaning hold by admin)
- **Edit & Update Rooms**: Modify room number, category assignment, or availability status with duplicate validation protection.
- **Delete Rooms**: Remove room units from inventory with a single click.
- **Dynamic Category Filtering**: Live client-side Alpine.js filtering (`All`, `Single`, `Double`, `Family`, `Deluxe`).

### 2. User & Access Management (`/admin/users`)
- **User Roles Synchronization**:
  - `admin` — System Administrator
  - `account_user` — Registered customer with credentials *(unregistered walk-in guests book without needing a `users` row)*
- **Automatic Role Assignment**: When a new user registers through `/register`, they are automatically assigned the `account_user` role.
- **Account Activation / Deactivation**:
  - Admins can toggle any user account between **Active** and **Deactivated** directly from the backoffice table.
  - Deactivated accounts are restricted from logging into the portal.


---

## 📂 Files Created & Modified

### Database Migrations & Seeders
- `database/migrations/..._create_user_roles_table.php` (Creates `user_roles` with `role_id` PK)
- `database/migrations/..._add_role_and_status_to_users_table.php` (Adds `role_id`, `first_name`, `last_name`, `phone`, `is_active` to `users`)
- `database/migrations/..._create_room_types_table.php` (Creates `room_types` with `PricePerNight`, `maxGuest`)
- `database/migrations/..._create_rooms_table.php` (Creates `rooms` with FK `room_type_id`, `room_number`, `status`)
- `database/seeders/ImaginedHotelInitialSeeder.php` (Initial seed data for roles, room types, and sample rooms)
  

### Models
- `app/Models/User.php` (Updated fillable attributes and casts)
- `app/Models/Room.php` (Custom PK `room_id`, `belongsTo(RoomType::class)`)
- `app/Models/RoomType.php` (Custom PK `room_type_id`, `hasMany(Room::class)`)

### Controllers
- `app/Http/Controllers/Admin/RoomController.php` (Full CRUD operations for rooms)
- `app/Http/Controllers/Admin/UserController.php` (Directory listing & account activation toggle)
- `app/Http/Controllers/Auth/RegisteredUserController.php` (Auto-assigns `account_user` role to new signups)

### Views & Routes
- `resources/views/admin/rooms/index.blade.php` (Room inventory dashboard)
- `resources/views/admin/rooms/create.blade.php` (Add room unit form)
- `resources/views/admin/rooms/edit.blade.php` (Edit room unit form)
- `resources/views/admin/users/index.blade.php` (User management directory & activation toggle)
- `resources/views/reservations/create.blade.php` (Updated guest booking summary & cost calculation)
- `routes/web.php` (Connected resource routes for rooms and users)

---

## Kzyube Module

- **Reservations and checkout.** Added the guest, reservation, and payment records and their relationships. Connected checkout for guests and signed-in customers, validated contact details and stay dates, and added room assignment with an overlapping-booking check (`72bf2473`, `679df484`).
- **Booking lookup and front desk.** Added booking lookup by reservation code and email, connected the confirmation page and customer reservation history to saved bookings, and updated the admin Reservations Desk to use real records and support booking confirmation (`b2a8e031`, `3f8923be`, `e32454bc`).
- **Payments and refunds.** Added the 50% over-the-counter deposit calculation and staff verification, customer receipts with PDF saving through the browser, and admin invoices from verified payments. Implemented reservation cancellation and recording of the 80% refund on verified payments (`679df484`, `4fee26fd`, `cd67653e`, `a3f16b20`).
- **Admin dashboard.** Added notifications for customer sign-ins, new bookings, payments awaiting verification, and cancellations. Added daily website view tracking with date filters and replaced sample dashboard inventory counts and reservation rows with database data (`23821c29`, `96d5277b`, `b49ca606`, `2fb6bb18`, `1cc3c5b7`).
- **QA and UML.** Prepared the manual test plan and recorded results for reservation and payment workflows. Created the initial editable UML class diagram for the team's review (`e6e2cb25`, `f88a3b41`).

## Ahmad's Module

Implemented the public hotel UI foundation, room availability search, analytics reporting, audit logging, role-based security, OOP domain layer, and cross-branch integration:

- **Room Search & Public UI (`/`, `/rooms`, `/signin`):** Real-time availability search by dates, room category, and budget (`RoomSearchService`, `RoomController`), plus shared customer/admin layouts and navigation components.
- **Monthly Reports (`/admin/reports`):** Automated monthly KPIs, Option A date-clipped occupancy rate, category revenue breakdown, cancellations, and OTC vs. E-Wallet channel split (`MonthlyReportService`, `Admin\ReportController`).
- **Audit Trails (`/admin/audit-trails`):** Polymorphic `audit_logs` tracking (`AuditLog`, `AuditLogService`, `Admin\AuditLogController`) with action/search filtering and live hooks across room, category, booking, payment, cancellation, and user actions.
- **Role-Based Access & User Directory (`/admin/users`, `/dashboard`):** Admin Gates (`access-admin`, `verify-payments`), deactivated-user login blocking, role-based redirects, User CRUD/role assignment/pagination (`Admin\UserController`, `UserRole`), and registration phone/name capture.
- **Domain OOP & Module Wiring:** Executed OOP hierarchy (`PaymentChannelInterface`, `AbstractPaymentChannel`, `OtcPaymentChannel`, `EwalletPaymentChannel`, `StayQuote`), live database wiring for `/admin/categories` and walk-in `/admin/reservations/create`, Check-In/Check-Out transitions, `DemoDataSeeder`, and automated Pest tests.

| Period | Summary of Contributions |
| --- | --- |
| **Nov 22 – Nov 27, 2026** | Initial hotel UI foundation, Tailwind v4 upgrade, public landing/catalog/admin Blade layouts (`hotel.blade.php`, `admin.blade.php`), navbars, registration modal, and cleanup of unused template assets. |
| **Nov 27 – Nov 28, 2026** | Implemented Room Search backend (`RoomSearchService`), Monthly Reports (`MonthlyReportService`), and Audit Trails (`AuditLogService`); merged `carl` & `kzyube` branches and standardized `Deluxe-Room`. |
| **Nov 29, 2026** | Restored User Management (`UserRole`, filtering, audit hooks), resolved payment verification merge conflicts, locked `/admin/*` behind RBAC Gates, wired Categories CRUD, Walk-in booking, Check-In/Check-Out, built `app/Domain/` OOP classes (`PaymentChannelInterface` hierarchy & `StayQuote`), and updated seeders (`DemoDataSeeder`, `ImaginedHotelInitialSeeder`). |
| **Nov 30, 2026** | Added admin sidebar logout button, phone number & first/last name capture on registration, printable `/admin/reports` view, removed unused `guest` role, finalized unit/feature test coverage, and prepared ERD/UML/OOP/defense documentation. |

## 🤖 AI Disclosure

In the development of this project, Artificial Intelligence (AI) tools were used to assist with specific tasks. We disclose this transparently in accordance with academic integrity standards.

### AI Tools Used

| Tool | Provider | Usage |
|------|---------|-------|
| **Gemini** | Google | AI assistant |
| **GitHub Copilot** | GitHub / Microsoft | Inline code suggestions in VS Code |
| **GitHub** | GitHub | Repository hosting, branches & pull requests |
| **ChatGPT** | OpenAI | Research & Documentation |
| **Antigravity** | Google | Development and Debugging assistant |

### Specific AI-Assisted Tasks

1. **Code Guidance & Debugging**: AI was used to identify syntax errors, resolve Laravel migration issues (e.g., foreign key constraint errors, duplicate column bugs), and explain PHP/Blade concepts during learning.

2. **UI Code Suggestions**: Tailwind CSS class combinations for dashboard cards, status badges, and responsive grid layouts were guided by AI suggestions which were manually reviewed and adapted to fit our hotel's brand colors (`#06923E` green, `#EDC92C` gold).

3. **Git Workflow Support**: AI guided merge conflict resolution strategies when integrating team branches.

4. **Documentation Assistance**: Feature test tables and ERD documentation structure were drafted with AI assistance and reviewed for accuracy by the development team.

### Academic Integrity Statement

> All AI-generated code and content was reviewed, understood, and customized by the respective team member before inclusion in the project. No AI-generated content was submitted without human review and modification. The core logic, database design (ERD), UML design, UI/UX design, system architecture decisions, and final implementation remain the intellectual work of the project team.

---

*© 2026 ImaginedHotel Final Project — 2 BSCS A, University of Southern Mindanao*
