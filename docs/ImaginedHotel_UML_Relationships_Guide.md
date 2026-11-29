# ImaginedHotel — Beginner's Guide to the UML Class Diagram & Relationships

This guide explains how to read every box, symbol, and connecting arrow in your finalized **ImaginedHotel UML Class Diagram** (`ahmad` branch) in plain, beginner-friendly English, while mapping every connection back to the real PHP files for CS06 final defense.

---

## 1. UML Basics (How to Read Any Class Box & Arrow)

### What Is a Class Box?
Each rectangle represents one PHP class or interface divided into **3 compartments** from top to bottom:

1. **Header (Top):** Shows the **stereotype** (its role in brackets like `«interface»`, `«abstract»`, `«service»`, `«controller»`, `«Eloquent model»`) above the **Class Name**.
2. **Attributes (Middle):** The variables/properties stored inside the class (for example, `status: string = 'pending'`).
3. **Operations / Methods (Bottom):** The functions the class can run (for example, `+ canCancel(): bool`).

### Visibility Symbols & Special Markers

| Symbol | Name | Beginner Meaning |
| --- | --- | --- |
| **`+`** | **Public** | Any other class can read this property or call this method (e.g., `+ book(...)`). |
| **`#`** | **Protected** | Hidden from outsiders, **except** child classes (`extends`) can inherit and use it (e.g., `# guardPositiveTotal(...)`). |
| **`-`** | **Private** | Strictly locked inside that single class so outsiders cannot bypass validation rules (e.g., `StayQuote`'s `- checkIn`, `- checkOut`, `- nightlyRateInCentavos`). |
| **`{static}`** | **Static** | Called directly on the class name (`AuditLogService::record(...)`) without needing `new`. |

### Numbers on Lines (Multiplicities)
- **`1`**: Connects to **exactly 1** object.
- **`0..1`**: Optional—connects to **0 (none / `null`) or 1** object.
- **`0..*`**: Connects to **zero, one, or many** objects.

### The 5 Arrow Types on Your UML Diagram

| Arrow Look | UML Relationship | Plain-English Meaning |
| --- | --- | --- |
| **Dashed line + hollow triangle (`- -▷`)** | **Realization (`implements`)** | *"I sign this interface contract and promise to implement all its methods."* |
| **Solid line + hollow triangle (`──▷`)** | **Inheritance / Generalization (`extends`)** | *"I am a child subclass of that parent class and inherit its code."* |
| **Dashed line + open arrow (`- - ->`)** | **Dependency** | *"I temporarily call or use that class inside one of my methods."* |
| **Solid plain line (`───`)** | **Association** | *"Our stored model records link together long-term via database keys."* |
| **Solid line + hollow diamond (`◇──`)** | **Aggregation** | *"I am the parent category grouping child items that can still be reassigned."* |

---

## 2. Quick Map of All Diagram Layers (35 Elements)

| Layer | Classes / Interfaces on Diagram | Main Responsibility |
| --- | --- | --- |
| **Domain OOP (`app/Domain/`)** | `PaymentChannelInterface`, `AbstractPaymentChannel`, `OtcPaymentChannel`, `EwalletPaymentChannel`, `StayQuote` | Student-authored Abstraction, Inheritance, Polymorphism, and Encapsulation rules for payment channels, stay totals, and refunds. |
| **Services (`app/Services/`)** | `ReservationService`, `PaymentService`, `RoomSearchService`, `MonthlyReportService`, `AuditLogService` | Heavy business logic (transactional booking, payment recording, room search, monthly analytics, audit logging). |
| **Public HTTP & Request** | `StoreReservationRequest`, `ReservationController`, `RoomController` | Validates booking input, handles public room catalog search, checkout, lookup, and confirmation. |
| **Eloquent Models & Auth** | `Authenticatable`, `Foundation\Auth\User`, `User`, `UserRole`, `Guest`, `Reservation`, `Payment`, `PaymentMethod`, `RoomType`, `Room`, `AuditLog`, `AdminNotification` | Object representations of database tables plus model relationships, scopes, and lifecycle `booted()` hooks. |
| **Admin, Routes & Middleware** | `Admin\ReservationController`, `Admin\PaymentController`, `Admin\RoomController`, `Admin\CategoryController`, `Admin\UserController`, `Admin\ReportController`, `Admin\AuditLogController`, `AuthenticatedSessionController`, `routes/web.php & AppServiceProvider`, `CountWebsiteViews -> daily_page_views` | Staff backoffice operations, RBAC authorization gates, login tracking, and daily page-view counting. |

---

## 3. All 33 UML Relationships Explained Step by Step

### Group A — Mandatory OOP Domain Layer (Green Arrows)

1. **`AbstractPaymentChannel - -▷ PaymentChannelInterface` (`implements`)**
   - **Type:** Realization (Abstraction).
   - **Plain English:** `PaymentChannelInterface` defines the shared contract (`code()`, `methodName()`, `downPaymentPercent()`, `calculateInitialChargeInCentavos()`, `resolveReference()`). `AbstractPaymentChannel` partially implements it with common getters (`methodName()`, `downPaymentPercent()`) and a shared `# guardPositiveTotal()` check.
2. **`OtcPaymentChannel ──▷ AbstractPaymentChannel` (`extends`)**
   - **Type:** Inheritance.
   - **Plain English:** Inherits `# methodName = 'OTC'` and `# downPaymentPercent = 50` validation behavior, calculates a `50%` rounded-up deposit, and returns `null` for `resolveReference()`.
3. **`EwalletPaymentChannel ──▷ AbstractPaymentChannel` (`extends`)**
   - **Type:** Inheritance.
   - **Plain English:** Inherits from the exact same parent base class, charges `100%` upfront, and throws `InvalidArgumentException` if the GCash/Maya reference number is blank.
4. **`PaymentService - - -> PaymentChannelInterface` (`resolves`)**
   - **Type:** Dependency (**Polymorphism** in action).
   - **Plain English:** `PaymentService::resolveChannel()` returns either `OtcPaymentChannel` or `EwalletPaymentChannel` behind the `PaymentChannelInterface` type. `recordPending()` calls `calculateInitialChargeInCentavos()` and `resolveReference()` without needing `if/else` channel branching.
5. **`PaymentService - - -> StayQuote` (`refund calc`)**
   - **Type:** Dependency.
   - **Plain English:** Calls `StayQuote::calculate80PercentRefundInCentavos()` when processing cancellation refunds.
6. **`ReservationService - - -> StayQuote` (`uses StayQuote`)**
   - **Type:** Dependency (**Encapsulation** in action).
   - **Plain English:** `ReservationService` constructs `new StayQuote($checkIn, $checkOut, $rate)` which protects `- checkIn`, `- checkOut`, and `- nightlyRateInCentavos` as `private` and guarantees check-out > check-in and rate > 0.
7. **`ReservationService - - -> PaymentService` (`recordPending`)**
   - **Type:** Dependency.
   - **Plain English:** Inside the booking transaction, after saving the reservation, `ReservationService` asks `PaymentService::recordPending()` to create the initial pending payment row.

---

### Group B — Public Booking & Room Search Flow

8. **`ReservationController - - -> StoreReservationRequest` (`validates`)**
   - **Type:** Dependency.
   - **Plain English:** Laravel automatically validates incoming POST form data (`first_name`, `email`, `check_in`, `check_out`, `room_type`, `payment_method`, `ref_number`) through `StoreReservationRequest` before `store()` executes.
9. **`ReservationController - - -> ReservationService` (`delegates`)**
   - **Type:** Dependency.
   - **Plain English:** `store()` delegates actual booking creation and locking to `ReservationService::book()` so the controller stays thin.
10. **`ReservationController - - -> RoomSearchService` (`resolves slugs`)**
    - **Type:** Dependency.
    - **Plain English:** `create()` uses `RoomSearchService::resolveSlug()` to convert database category names (like `Single-bed-room`) into checkout keys (`single`) with live rates.
11. **`RoomController - - -> RoomSearchService` (`searches`)**
    - **Type:** Dependency.
    - **Plain English:** Public `/rooms` filtering passes `check_in`, `check_out`, `type`, and `budget` to `RoomSearchService::searchAvailableCategories()`.

---

### Group C — Auth Hierarchy & Model Associations

12. **`Foundation\Auth\User - -▷ Authenticatable`**
    - **Type:** Realization (Laravel built-in).
    - **Plain English:** Laravel's base auth class implements the `Authenticatable` contract for sessions and passwords.
13. **`User ──▷ Foundation\Auth\User`**
    - **Type:** Inheritance (Laravel built-in).
    - **Plain English:** ImaginedHotel's `User` model inherits login/auth methods, then adds `role()`, `hasRole()`, `isAdmin()`, and `scopeFilter()`.
14. **`UserRole` (`1`) ─── (`0..*`) `User` (`has`)**
    - **Type:** Association.
    - **Plain English:** One role (`admin`, `guest`, `account_user`) can belong to many users; each user links to a role via `role_id` (`0..1`).
15. **`User` (`0..1`) ─── (`0..*`) `Guest` (`account link`)**
    - **Type:** Association.
    - **Plain English:** A registered customer (`User`) can have many booking guest slips (`guests.user_id`), while unregistered walk-ins leave `user_id` as `null` (`0`).
16. **`Guest` (`1`) ─── (`0..*`) `Reservation` (`books`)**
    - **Type:** Association.
    - **Plain English:** Every reservation belongs to 1 `Guest` contact record, and one guest record is linked to its bookings.
17. **`RoomType` (`1`) ◇── (`0..*`) `Room` (`categorizes`)**
    - **Type:** Aggregation (hollow diamond).
    - **Plain English:** A `RoomType` (`Single-bed-room`, `Deluxe-Room`, etc.) groups physical `Room` units and holds their shared `PricePerNight` and `maxGuest`. Rooms can be reassigned between categories.
18. **`Room` (`1`) ─── (`0..*`) `Reservation` (`assigned to`)**
    - **Type:** Association.
    - **Plain English:** Each reservation is assigned 1 specific physical room (`Room 101`), and a physical room can host many reservations on non-overlapping dates.
19. **`Reservation` (`1`) ─── (`0..*`) `Payment` (`records`)**
    - **Type:** Association.
    - **Plain English:** One reservation owns its initial payment row plus any cancellation refund row (`0..*`).
20. **`PaymentMethod` (`1`) ─── (`0..*`) `Payment` (`method`)**
    - **Type:** Association.
    - **Plain English:** Each payment references 1 `PaymentMethod` (`OTC` or `E-Wallet`), and each method is shared across many payments.
21. **`User` (`0..1`) ─── (`0..*`) `Payment` (`verifies`)**
    - **Type:** Association.
    - **Plain English:** Tracks which **Admin** `User` approved the payment (`verified_by`). Starts as `null` (`0`) until verified.
22. **`User` (`0..1`) ─── (`0..*`) `AuditLog` (`actor`)**
    - **Type:** Association.
    - **Plain English:** Records which signed-in user triggered the audit log (`0` / `null` when triggered by an unauthenticated guest or system fallback).

---

### Group D — Event Notifications & Audit Logging

23. **`Reservation - - -> AdminNotification` (`created / cancelled`)**
    - **Type:** Dependency.
    - **Plain English:** `Reservation::booted()` automatically calls `AdminNotification::record()` whenever a booking is created or cancelled.
24. **`Payment - - -> AdminNotification` (`payment submitted`)**
    - **Type:** Dependency.
    - **Plain English:** `Payment::booted()` calls `AdminNotification::record()` whenever a pending payment is created.
25. **`AuthenticatedSessionController - - -> AdminNotification` (`customer login`)**
    - **Type:** Dependency.
    - **Plain English:** Records an admin bell notification when a non-admin customer signs in via `/login`.
26. **`AuditLogService - - -> AuditLog` (`writes`)**
    - **Type:** Dependency.
    - **Plain English:** `AuditLogService::record()` writes structured entries (with actor, action type, polymorphic `auditable` target, and `old_values`/`new_values` JSON) into `AuditLog`.

---

### Group E — Admin Backoffice & Standalone Components

27. **`Admin\ReservationController - - -> Reservation` (`confirm / check-in / check-out`)**
    - **Type:** Dependency.
    - **Plain English:** Manages the bookings ledger, walk-in form (`create`/`store`), confirmation (only after payment verification), Check-In, and Check-Out transitions.
28. **`Admin\PaymentController - - -> Payment` (`invoice`)**
    - **Type:** Dependency.
    - **Plain English:** Loads a verified `Payment` with its reservation, guest, and room details to render the printable Official Invoice.
29. **`Admin\CategoryController - - -> RoomType` (`updates rate`)**
    - **Type:** Dependency.
    - **Plain English:** Updates `PricePerNight` and `maxGuest` on `RoomType` categories from `/admin/categories`.
30. **`Admin\RoomController - - -> Room` (`manages`)**
    - **Type:** Dependency.
    - **Plain English:** Performs physical room CRUD and blocks deletion when reservations exist.
31. **`Admin\UserController - - -> User` (`manages`)**
    - **Type:** Dependency.
    - **Plain English:** Creates user accounts, updates roles, searches/paginates, and activates/deactivates accounts.
32. **`Admin\ReportController - - -> MonthlyReportService` (`generates`)**
    - **Type:** Dependency.
    - **Plain English:** Validates the selected month and delegates KPI, occupancy, cancellation, and channel split calculations to `MonthlyReportService::generate()`.
33. **`Admin\AuditLogController - - -> AuditLog` (`queries`)**
    - **Type:** Dependency.
    - **Plain English:** Filters and paginates `AuditLog` entries by `action_type` and search query.

**Two Standalone Components on the Diagram:**
- **`routes/web.php & AppServiceProvider`:** Defines the `access-admin` / `verify-payments` Gates and closure routes for `/admin/dashboard`, `/admin/payments*`, and `/guest/reservations/*` (receipt & cancellation).
- **`CountWebsiteViews -> daily_page_views`:** Middleware that increments the daily traffic row in `daily_page_views` on public web requests.

---

## 4. CS06 OOP Mapping & 60-Second Defense Trace

| OOP Principle | Class / Interface & File Path | Key Methods & Invariant |
| --- | --- | --- |
| **Abstraction** | `App\Domain\Payments\PaymentChannelInterface`, `AbstractPaymentChannel` | Hides channel-specific deposit and reference rules behind a single contract (`calculateInitialChargeInCentavos()`, `resolveReference()`). |
| **Inheritance** | `OtcPaymentChannel`, `EwalletPaymentChannel` extend `AbstractPaymentChannel` | Subclasses reuse `protected` properties and `# guardPositiveTotal()` validation instead of duplicating base checks. |
| **Polymorphism** | `PaymentService::resolveChannel()` & `recordPending()` | Invokes `PaymentChannelInterface` methods on whichever channel subclass was resolved—no `if/else` branching inside `recordPending()`. |
| **Encapsulation** | `App\Domain\Billing\StayQuote` | Protects `private` `$checkIn`, `$checkOut`, and `$nightlyRateInCentavos`; rejects check-out `<=` check-in and rates `<= 0` inside `__construct()`. |

### Tracing `POST /reservations` Across the UML
1. **`StoreReservationRequest`** validates guest inputs, dates, room type, and E-Wallet reference rules.
2. **`ReservationController::store()`** delegates to **`ReservationService::book()`**.
3. **`ReservationService`** locks available **`Room`** units (`RoomType`), creates **`Guest`** + **`Reservation`**, and uses **`StayQuote`** to compute stay cost.
4. **`ReservationService`** calls **`PaymentService::recordPending()`**, which resolves **`OtcPaymentChannel`** or **`EwalletPaymentChannel`** (via **`PaymentChannelInterface`**) and saves **`Payment`** (`PaymentMethod`).
5. **`Reservation`** & **`Payment`** `booted()` hooks notify **`AdminNotification`**, while later admin actions log via **`AuditLogService`** into **`AuditLog`**.
