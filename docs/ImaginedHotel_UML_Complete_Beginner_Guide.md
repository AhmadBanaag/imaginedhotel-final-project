# ImaginedHotel — Complete UML Class Diagram Guide (Beginner + Analogies)

> **Purpose:** A plain-English, analogy-driven guide explaining **every single one of the 35 boxes (classes, interfaces, controllers, services, middleware, and models)** and **all 33 relationship arrows** inside your finalized `ImaginedHotel_UML_Class_Diagram.drawio` diagram.

---

## How to Read Your UML Diagram (Quick Legend)

### 1. Three Rules Inside Every Class Box
Each rectangle has up to **3 stacked sections**:
1. **Top Header (`«stereotype»` + Class Name):** Tells you the class's job in the hotel.
2. **Middle (Attributes / Data):** Variables stored inside the object (`- checkIn`, `# methodName`, `+ status`).
3. **Bottom (Operations / Methods):** Actions the class can perform (`+ book(...)`, `+ nights()`).

| Symbol | UML Meaning | Plain-English Hotel Analogy |
|---|---|---|
| `+` | **Public** | Open to anyone (like the hotel lobby menu or front desk window) |
| `#` | **Protected** | Staff-only inside the family (parent + child classes can share it) |
| `-` | **Private** | Locked inside one class's vault (no outside class can touch it directly) |
| `{static}` | **Static** | Called on the class itself (`StayQuote::calculate80PercentRefundInCentavos()`, `AuditLogService::record()`) without making `new ...` |
| `{const}` | **Constant** | Fixed rule list that never changes (`BLOCKING_STATUSES`, `ACTIVE_STATUSES`) |
| `[0..1]` | **Optional / Nullable** | Can be empty (`null`), like `ref_number` on an OTC cash booking |

### 2. Five Arrow Types in Plain English

| Arrow Shape in Draw.io | UML Relationship | Everyday Analogy |
|---|---|---|
| **Dashed line + hollow triangle (`--▷`)** | **Realization (`implements`)** | *"Signs the contract / rulebook"* (`AbstractPaymentChannel` promises to obey `PaymentChannelInterface`) |
| **Solid line + hollow triangle (`—▷`)** | **Inheritance (`extends`)** | *"Child inherits from Parent"* (`OtcPaymentChannel` inherits shared code from `AbstractPaymentChannel`; `User` extends Laravel's `User`) |
| **Solid line + hollow diamond (`◇—`)** | **Aggregation** | *"Menu category owns physical units"* (`RoomType` categorizes `Room` units, yet a category still exists conceptually even if rooms change) |
| **Solid line with `1` / `0..*` (`—`)** | **Association** | *"Permanent database link"* (`Guest` `1` books `0..*` `Reservation`s; `Reservation` `1` records `0..*` `Payment`s) |
| **Dashed line + open arrow (`--›`)** | **Dependency** | *"Temporarily calls or uses"* (`ReservationController` delegates to `ReservationService`; `AuditLogService` writes `AuditLog`) |

---

## Layer 1: Domain OOP Core (5 Classes) — *"The Rulebook & Calculators"*

These 5 purple/cream domain classes hold your **pure business & OOP logic**, completely independent of HTML or routes.

| Class (`«stereotype»`) | Analogy | Role, Key Attributes & Key Methods |
|---|---|---|
| **`PaymentChannelInterface`** (`«interface»`) | **Universal Payment Contract** | Lists the **5 rules** any payment channel must obey: `code()`, `methodName()`, `downPaymentPercent()`, `calculateInitialChargeInCentavos()`, and `resolveReference()`. Contains zero implementation code. |
| **`AbstractPaymentChannel`** (`«abstract»`) | **Shared Payment Template** | Implements `PaymentChannelInterface`. Stores shared protected `#methodName` & `#downPaymentPercent`, provides `methodName()` & `downPaymentPercent()`, and enforces `#guardPositiveTotal()` so ₱0/negative totals fail fast. Cannot be instantiated directly. |
| **`OtcPaymentChannel`** (`«domain»`) | **Cashier Desk Calculator** | Extends `AbstractPaymentChannel` (`methodName = 'OTC'`, `downPaymentPercent = 50`). Returns `'otc'`, charges **50% rounded up** (`intdiv($total + 1, 2)`), and returns `null` for `resolveReference()` (no online ref needed). |
| **`EwalletPaymentChannel`** (`«domain»`) | **GCash / Maya Terminal** | Extends `AbstractPaymentChannel` (`methodName = 'E-Wallet'`, `downPaymentPercent = 100`). Returns `'ewallet'`, charges **100%**, and requires a trimmed non-empty reference in `resolveReference()`. |
| **`StayQuote`** (`«domain value object»`) | **Tamper-Proof Price Slip** | Locks `-checkIn`, `-checkOut` (`CarbonImmutable`), and `-nightlyRateInCentavos` (`private`, no setters!). Enforces `checkOut > checkIn` and `rate > 0` in `__construct()`, exposes `nights()`, `totalInCentavos()`, `totalInPesos()`, and static `calculate80PercentRefundInCentavos()`. |

---

## Layer 2: Service Layer (5 Classes) — *"The Backoffice Specialists"*

Controllers never run complex transactions or math themselves — they hand the work to these **5 services**:

| Service (`«service»`) | Analogy | Exact Role & Important Methods |
|---|---|---|
| **`ReservationService`** | **Lead Booking Coordinator** | `book(details, userId)` runs an atomic DB transaction with `lockForUpdate()`, skips date-overlapping rooms, computes total via `StayQuote` (`calculateStayTotalInCentavos()`), saves `Guest` + `Reservation`, and calls `PaymentService::recordPending()`. |
| **`PaymentService`** | **Billing & Refund Cashier** | `resolveChannel($method)` picks `OtcPaymentChannel` or `EwalletPaymentChannel` via `PaymentChannelInterface`; `recordPending()` calls the channel polymorphically; `refundAmounts()` & `calculateRefundInCentavos()` use `StayQuote` for **80% cancellation refunds**. |
| **`RoomSearchService`** | **Availability Board Keeper** | Holds `{const} BLOCKING_STATUSES`. `searchAvailableCategories()` filters by budget, excludes overlapping blocking bookings (`whereDoesntHave`), hides full categories, and maps slugs (`resolveSlug()`) & nights (`calculateNights()`). |
| **`MonthlyReportService`** | **End-of-Month Accountant** | Holds `{const} ACTIVE_STATUSES`. `generate($month)` calculates stays, revenue, trend (`formatTrend()`), Option A cross-month occupancy (`clippedNights()`), retained 20% cancellation fees, OTC vs E-Wallet split, and category performance. |
| **`AuditLogService`** | **Hotel Black-Box Recorder** | Static `record(actionType, details, ?auditable, ?old, ?new, ?actor)` captures the signed-in user (or `'System / Guest'`), polymorphic target (`getMorphClass()` + `getKey()`), and JSON before/after values into `audit_logs`. |

---

## Layer 3: Public Entry, Validation & Auth (6 Boxes) — *"The Front Door & Lobby Desk"*

| Box (`«stereotype»`) | Analogy | Role & Methods |
|---|---|---|
| **`StoreReservationRequest`** (`«request»`) | **Form Inspector / Bouncer** | Validates booking inputs (`first_name`, `last_name`, `email`, `phone_number`, `room_type`, `check_in`, `check_out > check_in`, `payment_method`, `ref_number required_if ewallet`) **before** the controller runs. |
| **`ReservationController`** (`«controller»`) | **Public Booking Counter** | Shows live-rate booking form (`create()`), saves booking (`store()` -> `ReservationService`), renders receipt slip (`confirmation()`), and lets guests check booking status (`lookup()`, `search()`). |
| **`RoomController`** (`«controller»`) | **Lobby Catalog Greeter** | `index()` validates search query filters (`check_in`, `check_out`, `type`, `budget`) and asks `RoomSearchService` which rooms are free for those nights. |
| **`AuthenticatedSessionController`** (`«controller»`) | **Security Gatekeeper** | Handles sign-in page (`create()`), login authentication (`store(LoginRequest)` which blocks `is_active = false`), and logout (`destroy()`). Triggers `AdminNotification` on customer login. |
| **`CountWebsiteViews -> daily_page_views`** (`«middleware · query builder»`) | **Lobby Door Turnstile Counter** | Middleware `handle()` increments daily visitor counts in the `daily_page_views` table for the admin analytics chart. |
| **`routes/web.php & AppServiceProvider`** (`«artifact»`) | **Building Floor Plan & Keycard Rules** | Defines `access-admin` & `verify-payments` Gates, `/admin/*` closure routes (`dashboard`, `payments.index`, `payments.verify`), and `/guest/*` owner-only closures (`dashboard`, `receipt`, `reservations.cancel`). |

---

## Layer 4: Admin Backoffice Controllers (7 Classes) — *"The Management Desks"*

All 7 controllers sit behind `middleware(['auth', 'can:access-admin'])`:

| Controller (`«controller»`) | Analogy | Exact Role & Key Methods |
|---|---|---|
| **`Admin\ReservationController`** | **Front Desk Operations Manager** | Lists/searches bookings (`index()`), inspects details (`show()`), registers walk-in bookings (`create()`, `store()`), confirms paid stays (`confirm()`), checks guests in (`checkIn()` -> marks room `booked`), and checks guests out (`checkOut()` -> frees room to `available`). |
| **`Admin\PaymentController`** | **Official Invoice Desk** | Authorizes `verify-payments` gate and renders printable official invoices (`invoice(Payment)`) for verified payments. |
| **`Admin\RoomController`** | **Room Inventory Supervisor** | Full CRUD (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) on physical `Room` units with duplicate checks, audit logging, and foreign-key delete protection if reservations exist. |
| **`Admin\CategoryController`** | **Pricing & Rate Manager** | Lists categories with room counts (`index()`) and updates `PricePerNight` & `maxGuest` on `RoomType` (`update()`), writing `CATEGORY_RATE_UPDATED` audit logs. |
| **`Admin\UserController`** | **HR & Account Administrator** | Paginates/filters users (`index()`), creates staff/user accounts (`store()`), updates roles (`updateRole()`), and toggles `is_active` (`toggleStatus()`). |
| **`Admin\ReportController`** (`extends Controller`) | **Reports Desk Coordinator** | Validates `?month=Y-m` (`resolveMonth()`), builds available historical months (`buildMonthOptions()`), and passes `MonthlyReportService::generate()` data to the printable report view (`index()`). |
| **`Admin\AuditLogController`** | **Compliance Viewer** | Filters `AuditLog` by `action_type` and search `q` (`index()`) with 20-per-page pagination. |

---

## Layer 5: Auth Base & All 10 Eloquent Models (12 Boxes) — *"The Filing Cabinets"*

### Auth Parent Classes (Laravel Framework Foundation)
1. **`Authenticatable`** (`«interface · Laravel»`) — Laravel's login contract that any sign-in-capable model must satisfy.
2. **`Foundation\Auth\User`** (`«Laravel base class»`) — Laravel's built-in parent class that implements `Authenticatable` (password hashing, sessions, notifications). Your `User` model inherits from this.

### Hotel Database Models (`«Eloquent model»`)
| Model | Database Table (PK) | Analogy | Key Data & Relationships |
|---|---|---|---|
| **`UserRole`** | `user_roles` (`role_id`) | **Staff/Guest Badge Tier** | Holds `role_name` (`admin`, `guest`, `account_user`). `users(): HasMany` links to accounts. |
| **`User`** | `users` (`id`) | **Registered Login Account** | Stores `name`, `first_name`, `last_name`, `email`, `phone`, `role_id`, `is_active`. Methods: `role()`, `hasRole()`, `isAdmin()`, `scopeFilter()`. |
| **`Guest`** | `guests` (`id`) | **Hotel Guest Card** | Holds guest contact info (`first_name`, `last_name`, `email`, `phone_number`) + optional `user_id [0..1]` so both walk-ins and registered users can book. |
| **`RoomType`** | `room_types` (`room_type_id`) | **Room Tier / Menu Card** | Holds category `name` (`Single-bed-room`, `Double-bed-room`, `Family-Room`, `Deluxe-Room`), `PricePerNight`, `maxGuest`. `rooms(): HasMany`. |
| **`Room`** | `rooms` (`room_id`) | **Physical Hotel Key** | Holds `room_number` (`Room 101`) & `status` (`available`, `booked`, `unavailable`). Links to `roomType(): BelongsTo` & `reservations(): HasMany`. |
| **`Reservation`** | `reservations` (`id`) | **Booking Contract Folder** | Links `guest_id` + `room_id`, dates, `reservation_code`, `total_amount`, `status`, `confirmation_remarks`. Enforces `canCancel()`, fires `booted()` notifications, links `guest()`, `room()`, `payments()`. |
| **`Payment`** | `payments` (`id`) | **Cashier Ledger Line** | Records `payment_method_id`, `type` (`payment` / `refund`), `amount`, `status`, `reference_number`, `receipt_number`, `verified_by`, `paid_at`. Fires `booted()` alert on pending payments. |
| **`PaymentMethod`** | `payment_methods` (`id`) | **Accepted Payment Type** | Lookup table holding `'OTC'` (`50.00%`) and `'E-Wallet'` (`100.00%`). |
| **`AuditLog`** | `audit_logs` (`audit_logs_id`) | **Security Log Entry** | Stores `user_id`, `actor_name`, `action_type`, polymorphic `auditable_type`/`auditable_id`, `details`, JSON `old_values`/`new_values`. Links `user()`, `auditable(): MorphTo`, `scopeFilter()`. |
| **`AdminNotification`** | `admin_notifications` (`id`) | **Front-Desk Bell / Alert** | Simple notification log written via static `record($type, $message)` when bookings, cancellations, payments, or customer logins occur. |

---

## Complete Relationship Map (All 33 Arrows Explained Simply)

### 1. Inheritance & Interface Realization (5 Arrows)
- `AbstractPaymentChannel` **implements (`--▷`)** `PaymentChannelInterface`
- `OtcPaymentChannel` **extends (`—▷`)** `AbstractPaymentChannel`
- `EwalletPaymentChannel` **extends (`—▷`)** `AbstractPaymentChannel`
- `Foundation\Auth\User` **implements (`--▷`)** `Authenticatable`
- `User` **extends (`—▷`)** `Foundation\Auth\User`

### 2. Model Associations & Multiplicity (9 Solid Lines)
| Relationship | Multiplicity | Plain-English Meaning |
|---|---|---|
| `RoomType` ◇— `Room` (`categorizes`) | `1` to `0..*` | **Aggregation:** One category groups zero or more physical rooms |
| `UserRole` — `User` (`has`) | `1` to `0..*` | One role can belong to many user accounts |
| `User` — `Guest` (`account link`) | `0..1` to `0..*` | One registered user account can link to multiple guest bookings; walk-ins have `0` (`null`) |
| `Guest` — `Reservation` (`books`) | `1` to `0..*` | One guest record books one or more reservations |
| `Room` — `Reservation` (`assigned to`) | `1` to `0..*` | One physical room can host many reservations over different dates |
| `Reservation` — `Payment` (`records`) | `1` to `0..*` | One reservation can have multiple payment/refund entries |
| `PaymentMethod` — `Payment` (`method`) | `1` to `0..*` | Each payment method (`OTC`, `E-Wallet`) applies to many payments |
| `User` — `Payment` (`verifies`) | `0..1` to `0..*` | One admin (`verified_by`) can verify many payments (`0` while still pending) |
| `User` — `AuditLog` (`actor`) | `0..1` to `0..*` | One user performs many logged actions (`0` if `'System / Guest'`) |

### 3. Controller, Service & Alert Dependencies (19 Dashed `--›` Arrows)
- **Booking & Payments Pipeline:** `ReservationController --› StoreReservationRequest` (`validates`), `ReservationController --› ReservationService` (`delegates`), `ReservationController --› RoomSearchService` (`resolves slugs`), `ReservationService --› StayQuote` (`uses StayQuote`), `ReservationService --› PaymentService` (`recordPending`), `PaymentService --› PaymentChannelInterface` (`resolves`), `PaymentService --› StayQuote` (`refund calc`).
- **Search, Reports & Audit Pipeline:** `RoomController --› RoomSearchService` (`searches`), `Admin\ReportController --› MonthlyReportService` (`generates`), `Admin\AuditLogController --› AuditLog` (`queries`), `AuditLogService --› AuditLog` (`writes`).
- **Admin CRUD & Operations:** `Admin\ReservationController --› Reservation` (`confirm / check-in / check-out`), `Admin\PaymentController --› Payment` (`invoice`), `Admin\CategoryController --› RoomType` (`updates rate`), `Admin\RoomController --› Room` (`manages`), `Admin\UserController --› User` (`manages`).
- **Real-Time Bell Notifications:** `Reservation --› AdminNotification` (`created / cancelled`), `Payment --› AdminNotification` (`payment submitted`), `AuthenticatedSessionController --› AdminNotification` (`customer login`).
