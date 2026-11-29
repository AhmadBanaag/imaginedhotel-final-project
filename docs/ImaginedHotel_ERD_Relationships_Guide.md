# ImaginedHotel — Beginner's Guide to the ERD & Table Relationships

This guide explains every table, symbol, and connecting line shown in [ImaginedHotel_ERD91.drawio](file:///c:/laragon/www/ImaginedHotel/docs/ImaginedHotel_ERD91.drawio) in plain, beginner-friendly English.

---

## 1. ERD Basics (How to Read the Diagram)

### What Is a Database Table?
Think of a table like a single sheet in Excel:
- **Table Name** (header box) = what kind of thing it stores (for example, `rooms` or `reservations`).
- **Columns** (rows inside the box) = each piece of information stored (for example, `room_number`, `status`).
- **Records / Rows** (in MySQL) = actual entries (for example, `Room 101`, `Room 102`).

### What Do the Badges (`PK`, `FK`, `UQ`, `IX`) Mean?

| Badge | Stands For | Plain-English Meaning |
| --- | --- | --- |
| **`PK`** | **Primary Key** | Every row's unique ID number (like a student ID). No two rows in the same table can share the same `PK`. Notice in the diagram `PK` is **bold and underlined**. |
| **`FK`** | **Foreign Key** | A column that points to the `PK` of **another table** to link two records together (for example, `reservations.room_id` points to `rooms.room_id`). |
| **`UQ`** | **Unique** | No two rows can have the same value in this column (for example, two users cannot share the same `email`, and two rooms cannot both be `Room 101`). |
| **`IX`** | **Index** | A database shortcut that speeds up searching and filtering (for example, filtering `audit_logs` by `action_type` or `created_at`). |

### What Do the Crow's Foot Lines Mean?
A line connecting two tables shows **how many** rows on one side can match the other side:

- **`||──<` (`1` to `0..*`, Mandatory Parent → Many Children):**
  - The **`||` side** means *"Must belong to **exactly 1** parent"* (cannot be empty/`null`).
  - The **`<` (crow's foot) side** means *"Can own **0, 1, or many** child rows."*
  - Example: One `room_types` category (`||`) can have many `rooms` (`<`), and every room must belong to 1 category.
- **`O|──<` (`0..1` to `0..*`, Optional Parent → Many Children):**
  - The **`O|` side** (circle + bar) means *"May link to **1 parent OR be empty (`null`)**."*
  - Example: A `guests` booking record may link to a `users` account (`user_id = 2`), OR stay `null` (`0`) for walk-in/unregistered guests.

### What Happens When a Parent Row Is Deleted?
Your migrations define three different safety behaviors:
1. **`cascade` (`rooms.room_type_id`):** Deleting a `RoomType` automatically deletes its `rooms`.
2. **`nullOnDelete` (`guests.user_id`, `payments.verified_by`, `audit_logs.user_id`):** Deleting a `User` does **not** erase hotel bookings, payment history, or audit logs—it simply sets that user reference to `null` so financial history stays intact.
3. **Strict Restrict (Laravel default on `reservations.guest_id`, `reservations.room_id`, `payments.reservation_id`, `payments.payment_method_id`):** MySQL refuses to delete a room, guest, or reservation that already has bookings/payments attached so past receipts never break.

---

## 2. Quick Map of All 11 Tables

| Table | Purpose in Plain English |
| --- | --- |
| **`user_roles`** | Stores the 3 role labels (`admin`, `guest`, `account_user`). |
| **`users`** | Stores registered login accounts (name, email, hashed password, active flag, role). |
| **`guests`** | Stores the guest contact slip (`first_name`, `last_name`, `email`, `phone_number`) for each booking. |
| **`room_types`** | Stores room categories (`Single-bed-room`, `Double-bed-room`, `Family-Room`, `Deluxe-Room`), nightly rate, and guest capacity. |
| **`rooms`** | Stores physical room units (`Room 101`, `Room 201`, etc.) and whether each unit is `available`, `booked`, or `unavailable`. |
| **`reservations`** | Stores bookings: who (`guest_id`), which unit (`room_id`), booking code, check-in/out dates, total cost, and status. |
| **`payment_methods`** | Stores payment channels (`OTC` with `50%` deposit, `E-Wallet` with `100%` upfront). |
| **`payments`** | Stores every payment and refund attached to a reservation (amount, pending/verified/void status, reference & receipt numbers). |
| **`audit_logs`** | Security & history log recording who changed what (with `old_values` and `new_values` JSON snapshots). |
| **`admin_notifications`** | Bell alert feed on the admin header (new booking, payment submitted, cancellation, customer login). |
| **`daily_page_views`** | Counts how many public website visits happened on each calendar date (`view_date`). |

---

## 3. Every Relationship Explained Step by Step (All 9 Arrows)

### Relationship 1: `user_roles` (`O|`) ─── (`0..*`) `users`
- **Link:** `users.role_id` (`FK`) → `user_roles.role_id` (`PK`)
- **In plain English:** One role (like `admin` or `account_user`) can be assigned to **many** users (`0..*`). Each user has **0 or 1** role (`role_id` is nullable and defaults to customer access if unassigned).
- **Example:** Both Staff A and Staff B can have `role_id = 1` (`admin`).

### Relationship 2: `users` (`O|`) ─── (`0..*`) `guests`
- **Link:** `guests.user_id` (`FK`, nullable) → `users.id` (`PK`)
- **In plain English:** A registered user can make **many** bookings (`0..*` rows in `guests`), while an unregistered or walk-in customer books **without an account** (`guests.user_id = null`).
- **Why not connect `guests` to `user_roles`?** Because `user_roles` only has 3 generic labels (`admin`, `guest`, `account_user`). Connecting `guests.user_id` to `users.id` lets the system know **exactly which logged-in person** owns a reservation so `/guest/reservations` only shows *their* bookings.
- **On delete:** `nullOnDelete` keeps the guest & reservation record if the user account is later deleted.

### Relationship 3: `room_types` (`||`) ─── (`0..*`) `rooms`
- **Link:** `rooms.room_type_id` (`FK`) → `room_types.room_type_id` (`PK`)
- **In plain English:** One category (e.g., `Single-bed-room`, ₱999/night) owns **many** physical rooms (`Room 101`, `Room 102`, `Room 103`, ...). Every physical room **must** belong to **1** category (`room_type_id` cannot be empty).
- **Why split `room_types` and `rooms`?** If you update the price of `Single-bed-room` once on `/admin/categories`, all 15 single rooms automatically inherit that new rate without editing 15 separate rows.

### Relationship 4: `guests` (`||`) ─── (`0..*`) `reservations`
- **Link:** `reservations.guest_id` (`FK`) → `guests.id` (`PK`)
- **In plain English:** Every reservation **must** belong to **1** `guests` record (`guest_id`), and one guest profile can be associated with reservations. Because `reservations` points to `guests` (not directly to `users`), both walk-ins (`user_id = null`) and registered accounts (`user_id = 2`) work identically when printing receipts, invoices, or searching bookings.

### Relationship 5: `rooms` (`||`) ─── (`0..*`) `reservations`
- **Link:** `reservations.room_id` (`FK`) → `rooms.room_id` (`PK`)
- **In plain English:** Every reservation is assigned **1** specific physical room unit (`Room 101`), and over different dates that same room can be booked many times (`0..*`).
- **Real constraint:** Before inserting a booking, `ReservationService` locks the room and ensures no existing non-cancelled reservation on that `room_id` has overlapping `check_in_date` / `check_out_date`. MySQL also blocks deleting a `rooms` row if reservations reference it.

### Relationship 6: `reservations` (`||`) ─── (`0..*`) `payments`
- **Link:** `payments.reservation_id` (`FK`) → `reservations.id` (`PK`)
- **In plain English:** Every payment row **must** belong to **1** reservation, and one reservation can have **multiple** payment/refund rows (`0..*`).
- **Why multiple rows per reservation?**
  1. Initial booking creates Row #1 (`type = 'payment'`, `status = 'pending'`, 50% OTC or 100% E-Wallet).
  2. If a verified booking is later cancelled, the system appends Row #2 (`type = 'refund'`, 80% of what was paid) on the **same** reservation.
- **Why does `Reservation` come before `Payment`?** You must first pick the room and dates (`Reservation`) so the system can calculate `total_amount` before creating a `Payment` against that bill—and `payments` already reaches the customer through `reservation → guest`, avoiding duplicate `guest_id` columns.

### Relationship 7: `payment_methods` (`||`) ─── (`0..*`) `payments`
- **Link:** `payments.payment_method_id` (`FK`) → `payment_methods.id` (`PK`)
- **In plain English:** One payment method (`OTC` or `E-Wallet`) is reused across **many** payment rows (`0..*`), while every payment row **must** reference **1** payment method.

### Relationship 8: `users` (`O|`) ─── (`0..*`) `payments`
- **Link:** `payments.verified_by` (`FK`, nullable) → `users.id` (`PK`)
- **In plain English:** This is **not** the customer paying—it tracks **which Admin staff user** approved the payment!
  - When a payment is first submitted, `verified_by` is `null` (`0`).
  - When an Admin clicks **Approve & Verify Payment**, `verified_by` is set to that Admin's `users.id` alongside `paid_at`.
  - **On delete:** `nullOnDelete` preserves payment history if an admin account is removed.

### Relationship 9: `users` (`O|`) ─── (`0..*`) `audit_logs`
- **Link:** `audit_logs.user_id` (`FK`, nullable) → `users.id` (`PK`)
- **In plain English:** Records which staff or logged-in user performed an action (`USER_CREATED`, `ROOM_STATUS_CHANGE`, `PAYMENT_VERIFIED`, `GUEST_CHECK_IN`, etc.).
- **Why nullable (`O|`)?** Actions triggered by unauthenticated guests or background processes fall back to `user_id = null` and `actor_name = 'System / Guest'`.
- **Bonus — Polymorphic columns (`auditable_type` + `auditable_id`):** Notice `audit_logs` does **not** draw rigid FK lines to `rooms`, `reservations`, `payments`, or `users` for what was edited. Instead, Laravel's `nullableMorphs('auditable')` stores the model class name (e.g., `App\Models\Room`) and its ID (`3`) so **one** `audit_logs` table can point to any record type in the whole system!

---

## 4. The 2 Standalone Tables (No Foreign Key Lines)

1. **`admin_notifications`:**
   - Stores short alert messages (`booking_created`, `payment_submitted`, `booking_cancelled`, `customer_login`) with no `user_id` FK. Model `booted()` hooks and `AuthenticatedSessionController` write into it, and `AppServiceProvider` loads the latest 10 for the admin bell icon.
2. **`daily_page_views`:**
   - Uses `view_date` directly as its **`PK`** (`date`) and `views` (`unsigned bigint`) to count daily traffic on public pages via `CountWebsiteViews` middleware. Because it is just an aggregate daily counter, it connects to no other table.

---

## 5. Story Walkthrough: Following One Booking Across the Tables

Suppose **Maria** registers an account, searches for a **Double Room** for 2 nights, pays via **E-Wallet**, gets verified by **Admin Ahmad**, and later checks in:

1. **Account & Role:** `users` gets Maria (`id = 2`, `role_id = 3` pointing to `user_roles` → `'account_user'`).
2. **Room Selection:** System looks at `room_types` (`Double-bed-room`, ₱1,999/night) → picks available `Room 201` (`room_id = 3`) in `rooms`.
3. **Booking Created (Transaction):**
   - Inserts `guests` (`id = 1`, `user_id = 2`, `"Maria Santos"`).
   - Inserts `reservations` (`id = 1`, `guest_id = 1`, `room_id = 3`, `total_amount = 3998.00`, `status = 'pending'`).
   - Inserts `payments` (`id = 1`, `reservation_id = 1`, `payment_method_id = 2` → `'E-Wallet'`, `amount = 3998.00`, `status = 'pending'`, `verified_by = null`).
   - Inserts alerts into `admin_notifications`.
4. **Admin Verification & Front Desk:**
   - Admin (`users.id = 1`, `role_id = 1` → `'admin'`) verifies `Payment #1` → sets `verified_by = 1`, `status = 'verified'`, `paid_at = now()`, and logs `PAYMENT_VERIFIED` into `audit_logs` (`user_id = 1`).
   - Admin confirms & checks Maria in → `reservations.status` becomes `'checked_in'`, `rooms.status` becomes `'booked'`, and `audit_logs` records `RESERVATION_CONFIRMED` and `GUEST_CHECK_IN`.
