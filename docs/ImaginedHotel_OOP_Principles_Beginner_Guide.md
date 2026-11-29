# ImaginedHotel — Beginner's Guide to the Four OOP Principles

This guide explains **Encapsulation, Abstraction, Inheritance, and Polymorphism** in simple, beginner-friendly terms, using exact file paths, classes, and executed methods from your finalized **`ahmad`** branch of **ImaginedHotel**.

---

## 1. Before the 4 Pillars: Class vs. Object

This is the #1 warm-up question during CS06 final defense:

- **Class = The Blueprint (Recipe).** It describes what data something has and what actions it can perform. Writing a class does not book a room yet.
  - *Example in ImaginedHotel:* `StayQuote` (`app/Domain/Billing/StayQuote.php`) or `OtcPaymentChannel` (`app/Domain/Payments/OtcPaymentChannel.php`).
- **Object = A Real Instance Built From That Blueprint.** Every time a guest books a room, PHP uses `new` to create an actual object in memory with real numbers inside it.
  - *Example in ImaginedHotel:* `$quote = new StayQuote($checkIn, $checkOut, 199900);` — this specific object represents one guest's 3-night Double-bed Room quote (`599,700` centavos = `₱5,997.00`).

> **Beginner Rule of Thumb:** You write **1 class**, and your running app creates **many objects** from it—one per guest, booking, or payment!

---

## 2. The Four Pillars of OOP in ImaginedHotel

### Principle 1: Encapsulation — *"Lock Sensitive Data Inside and Guard the Door"*

#### Beginner Explanation
Think of an **ATM**: you cannot reach inside the machine and change your account balance variable directly to `999,999`. Instead, the cash inside is locked (`private`), and you must use controlled buttons (`public` methods) that check your PIN and balance rules first.

In code, **Encapsulation** means:
1. Marking internal variables as **`private`** or **`protected`** so outside code cannot alter them freely.
2. Checking rules (**invariants**) inside the constructor or public methods so an invalid object can **never exist**.

#### Where It Runs in ImaginedHotel
- **Primary Class:** `App\Domain\Billing\StayQuote` in `app/Domain/Billing/StayQuote.php`
- **Hidden State (`private` properties):**
  - `private CarbonImmutable $checkIn`
  - `private CarbonImmutable $checkOut`
  - `private int $nightlyRateInCentavos`

```php
if ($departure <= $arrival) {
    throw new InvalidArgumentException('Check-out must be after check-in.');
}

if ($nightlyRateInCentavos <= 0) {
    throw new InvalidArgumentException('Nightly rate must be greater than zero.');
}
```

- **Controlled Public Methods:** `nights()`, `totalInCentavos()`, `totalInPesos()`, and `calculate80PercentRefundInCentavos(int $paidInCentavos)` (which also rejects negative amounts).
- **Executed Where:**
  - `ReservationService::calculateStayTotalInCentavos()` (`app/Services/ReservationService.php`) creates `new StayQuote(...)` inside `ReservationService::book()` on every booking.
  - `PaymentService::calculateRefundInCentavos()` (`app/Services/PaymentService.php`) calls `StayQuote::calculate80PercentRefundInCentavos()` when a guest cancels.
- **Other Encapsulation Examples in the Project:**
  - `Reservation::canCancel()` (`app/Models/Reservation.php`) hides cancellation eligibility rules (`pending`/`confirmed` and `check_in_date >= today`).
  - `MonthlyReportService` (`app/Services/MonthlyReportService.php`) hides internal date-clipping math in `private function clippedNights()` and `private function formatTrend()`.

---

### Principle 2: Abstraction — *"Use a Simple Contract, Hide the Complex Wiring"*

#### Beginner Explanation
Think of a **car's dashboard and pedals**: every driver knows *what* pressing the gas pedal and turning the steering wheel do—without needing to see the spark plugs, battery chemistry, or fuel injectors under the hood.

In code, **Abstraction** means defining an **`interface`** or **`abstract class`** that says **what** operations must exist, hiding concrete channel details from the rest of the application.

#### Where It Runs in ImaginedHotel
- **Interface Contract:** `App\Domain\Payments\PaymentChannelInterface` (`app/Domain/Payments/PaymentChannelInterface.php`)

```php
interface PaymentChannelInterface
{
    public function code(): string;
    public function methodName(): string;
    public function downPaymentPercent(): int;
    public function calculateInitialChargeInCentavos(int $totalInCentavos): int;
    public function resolveReference(?string $reference): ?string;
}
```

- **Abstract Base Class:** `App\Domain\Payments\AbstractPaymentChannel` (`app/Domain/Payments/AbstractPaymentChannel.php`)
  - Declared `abstract class AbstractPaymentChannel implements PaymentChannelInterface` (you cannot do `new AbstractPaymentChannel()` directly because it is incomplete—only concrete child channels can be instantiated!).
  - Implements shared getters (`methodName()`, `downPaymentPercent()`) and shared safety check `protected guardPositiveTotal(int $totalInCentavos)`.
- **Executed Where:** `PaymentService::resolveChannel(string $method): PaymentChannelInterface` (`app/Services/PaymentService.php`) promises to return a `PaymentChannelInterface`. Because `PaymentService::recordPending()` only talks to that interface contract, it never has to know OTC math vs. E-Wallet validation rules.

---

### Principle 3: Inheritance — *"Share Common Traits From Parent to Child Without Copy-Pasting"*

#### Beginner Explanation
Think of a **Parent "Vehicle"** passing down wheels, brakes, and a horn to its children **"Car"** and **"Motorcycle"**. Neither child has to reinvent brakes from scratch; each child inherits what they share and adds only what makes it different.

> **Important CS06 Rule:** Laravel models (`extends Model`) and controllers (`extends Controller`) already use framework inheritance, so your rubric explicitly requires **student-authored inheritance in your own business logic**.

#### Where It Runs in ImaginedHotel
- **Parent Base Class:** `AbstractPaymentChannel` (`app/Domain/Payments/AbstractPaymentChannel.php`)
  - Holds `protected string $methodName`, `protected int $downPaymentPercent`, concrete getters, and `# guardPositiveTotal(int $totalInCentavos)`.
- **Child Class 1:** `OtcPaymentChannel extends AbstractPaymentChannel` (`app/Domain/Payments/OtcPaymentChannel.php`)
  - Inherits getters and `guardPositiveTotal()`.
  - Sets `# $methodName = 'OTC'`, `# $downPaymentPercent = 50`.
  - Charges `50%` rounded up (`intdiv($totalInCentavos + 1, 2)`) and returns `null` for `resolveReference()`.
- **Child Class 2:** `EwalletPaymentChannel extends AbstractPaymentChannel` (`app/Domain/Payments/EwalletPaymentChannel.php`)
  - Inherits the exact same parent getters and `guardPositiveTotal()`.
  - Sets `# $methodName = 'E-Wallet'`, `# $downPaymentPercent = 100`.
  - Charges `100%` upfront and throws `InvalidArgumentException` if the submitted reference number is blank.
- **Executed Where:** `PaymentService::resolveChannel()` instantiates `new OtcPaymentChannel` or `new EwalletPaymentChannel`, and `PaymentService::calculateOtcDepositInCentavos()` calls `OtcPaymentChannel`.

---

### Principle 4: Polymorphism — *"Same Method Call, Different Smart Behavior"*

#### Beginner Explanation
*"Poly"* means **many**, *"morph"* means **forms**. Imagine telling two trained animals **"Speak!"**: the Dog barks, and the Cat meows. You gave the **exact same command**, and each object automatically responded in its own way!

Without Polymorphism, developers write long, repetitive `if ($method === 'otc') { ... } else { ... }` checks everywhere. With Polymorphism, you simply call the same method on the interface and let the object decide what to do.

#### Where It Runs in ImaginedHotel
Look inside `PaymentService::recordPending()` (`app/Services/PaymentService.php`):

```php
$channel = $this->resolveChannel($method);

$paymentMethod = PaymentMethod::firstOrCreate(
    ['name' => $channel->methodName()],
    ['down_payment_percent' => $channel->downPaymentPercent()]
);

$total = (int) round($reservation->total_amount * 100);

$payment = new Payment;
$payment->paymentMethod()->associate($paymentMethod);
$payment->amount = $channel->calculateInitialChargeInCentavos($total) / 100;
$payment->reference_number = $channel->resolveReference($reference);
$reservation->payments()->save($payment);
```

Notice there is **not a single `if ($method === 'otc')` check inside `recordPending()`**:
- When `$channel` is **`OtcPaymentChannel`**: `calculateInitialChargeInCentavos(99900)` returns `49950` (`₱499.50`, 50% deposit) and `resolveReference('ABC')` returns `null`.
- When `$channel` is **`EwalletPaymentChannel`**: `calculateInitialChargeInCentavos(99900)` returns `99900` (`₱999.00`, 100% full payment) and `resolveReference('  GCASH-555  ')` trims and returns `'GCASH-555'` (or rejects blank input).

If you add a third channel later (for example `BankTransferChannel`), `recordPending()` keeps working without changing a single line!

---

## 3. Master Reference Table (For Submission Checklist #3)

| Principle | Exact File Path | Class / Interface | Key Members & Protected Invariant | Executed At |
| --- | --- | --- | --- | --- |
| **Encapsulation** | `app/Domain/Billing/StayQuote.php` | `StayQuote` | `- $checkIn`, `- $checkOut`, `- $nightlyRateInCentavos`, `__construct()`, `nights()`, `totalInCentavos()`, `calculate80PercentRefundInCentavos()` (rejects `checkOut <= checkIn`, rate `<= 0`, negative paid amount) | `ReservationService::book()` & `PaymentService::calculateRefundInCentavos()` |
| **Abstraction** | `app/Domain/Payments/PaymentChannelInterface.php`<br>`app/Domain/Payments/AbstractPaymentChannel.php` | `PaymentChannelInterface`<br>`AbstractPaymentChannel` | `code()`, `methodName()`, `downPaymentPercent()`, `calculateInitialChargeInCentavos()`, `resolveReference()`, `# guardPositiveTotal()` | Type-hinted return of `PaymentService::resolveChannel()` |
| **Inheritance** | `app/Domain/Payments/OtcPaymentChannel.php`<br>`app/Domain/Payments/EwalletPaymentChannel.php` | `OtcPaymentChannel`<br>`EwalletPaymentChannel` | Both `extends AbstractPaymentChannel`, reusing protected state, getters, and `# guardPositiveTotal()` | `PaymentService::resolveChannel()` & `calculateOtcDepositInCentavos()` |
| **Polymorphism** | `app/Services/PaymentService.php` | `PaymentService` | `recordPending()` calls `methodName()`, `downPaymentPercent()`, `calculateInitialChargeInCentavos()`, `resolveReference()` uniformly via `PaymentChannelInterface` | Every booking checkout (`POST /reservations` & walk-in `POST /admin/reservations`) |

**Automated Verification:** Tested directly by unit assertions in `tests/Unit/PaymentChannelAndQuoteTest.php`.

---

## 4. CS06 Final Defense Cue Cards (Ready-to-Say Answers)

1. **"Differentiate a class and an object."**
   > *"A class like `StayQuote` is the code blueprint defining properties and rules; an object like `new StayQuote($checkIn, $checkOut, 199900)` is a live instance in memory for one guest's specific reservation."*
2. **"Show your Encapsulation and explain the protected invariant."**
   > *"In `app/Domain/Billing/StayQuote.php`, `$checkIn`, `$checkOut`, and `$nightlyRateInCentavos` are `private`. The constructor enforces that check-out is strictly after check-in and the rate is positive, so no code can create a zero-night or negative-price quote."*
3. **"Show your Inheritance hierarchy and justify it."**
   > *"Beyond Laravel's base classes, `OtcPaymentChannel` and `EwalletPaymentChannel` extend `AbstractPaymentChannel` (`app/Domain/Payments/`). They inherit `# $methodName`, `# $downPaymentPercent`, their getters, and `# guardPositiveTotal()`, eliminating duplicate guard code."*
4. **"Demonstrate Polymorphism using a real workflow."**
   > *"During booking, `PaymentService::recordPending()` calls `resolveChannel($method)` and runs `calculateInitialChargeInCentavos()` and `resolveReference()` on `PaymentChannelInterface`. OTC returns 50% and `null`; E-Wallet returns 100% and requires a non-empty reference—with zero `if/else` branching inside `recordPending()`."*
5. **"Explain your Interface or Abstract class."**
   > *"`PaymentChannelInterface` defines the contract every payment channel must obey, while `AbstractPaymentChannel` cannot be instantiated directly and supplies the shared properties and `guardPositiveTotal()` invariant for its subclasses."*
