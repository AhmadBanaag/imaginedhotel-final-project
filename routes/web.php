<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoomController as PublicRoomController;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\AuditLogService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

// Public Hotel Landing Page (Accessible by all guests without login)
Route::get('/', function () {
    return view('landing');
})->name('landing');

// Dedicated Hotel Sign-In Page (Leaves default auth/login.blade.php untouched for Laravel backend)
Route::get('/signin', function () {
    return view('signin');
})->name('signin');

// Rooms Catalog & Search (Open to all guests)
Route::get('/rooms', [PublicRoomController::class, 'index'])
    ->name('rooms.index');

// Reservation Booking Flow
Route::post('/reservations', [ReservationController::class, 'store'])
    ->name('reservations.store');

Route::get('/reservations/book', [ReservationController::class, 'create'])
    ->name('reservations.create');

Route::get('/reservations/confirmed', [ReservationController::class, 'confirmation'])
    ->name('reservations.confirmation');

Route::get('/reservations/lookup', [ReservationController::class, 'lookup'])
    ->name('reservations.lookup');

Route::post('/reservations/lookup', [ReservationController::class, 'search'])
    ->name('reservations.lookup.search');

/*
|--------------------------------------------------------------------------
| Authenticated User & Guest Routes
|--------------------------------------------------------------------------
*/

// Default Breeze Dashboard route (Satisfies Breeze auth redirects & tests)
Route::get('/dashboard', function () {
    $user = Auth::user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->hasRole('account_user')) {
        $roomTypes = RoomType::withCount(['rooms as available_rooms_count' => function ($query) {
            $query->where('status', 'available');
        }])->get();

        $totalAvailableRooms = Room::where('status', 'available')->count();

        return view('dashboard', compact('roomTypes', 'totalAvailableRooms'));
    }

    // Default / unregistered guest portal fallback
    return redirect()->route('guest.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Breeze Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Guest Portal
    Route::prefix('guest')->name('guest.')->group(function () {
        $ownBookings = fn () => Reservation::with(['room.roomType', 'guest'])
            ->whereHas('guest', fn ($query) => $query->where('user_id', auth()->id()));

        Route::get('/dashboard', function () use ($ownBookings) {
            return view('guest.dashboard', ['latest' => $ownBookings()->latest('id')->first()]);
        })->name('dashboard');

        Route::get('/reservations', function () use ($ownBookings) {
            return view('guest.reservations.index', ['bookings' => $ownBookings()->latest('id')->get()]);
        })->name('reservations.index');

        Route::get('/reservations/{id}/receipt', function ($id) use ($ownBookings) {
            $booking = $ownBookings()->findOrFail($id);
            $payments = $booking->payments()->with('paymentMethod')
                ->where('type', 'payment')->where('status', 'verified')->orderBy('id')->get();
            abort_if($payments->isEmpty(), 404);

            return view('guest.reservations.receipt', compact('booking', 'payments'));
        })->name('reservations.receipt');

        Route::post('/reservations/{id}/cancel', function ($id) use ($ownBookings) {
            DB::transaction(function () use ($id, $ownBookings) {
                $booking = $ownBookings()->lockForUpdate()->findOrFail($id);
                if ($booking->status === 'cancelled') {
                    return;
                }
                abort_unless($booking->canCancel(), 409);
                $payments = $booking->payments()->where('type', 'payment')->lockForUpdate()->get();
                $refunds = app(PaymentService::class)->refundAmounts($payments);
                if ((string) request('refund_centavos') !== (string) array_sum($refunds)) {
                    throw ValidationException::withMessages([
                        'refund_centavos' => 'The refund amount changed. Review it and confirm again.',
                    ]);
                }
                foreach ($payments as $payment) {
                    if ($payment->status === 'pending') {
                        $payment->status = 'void';
                        $payment->save();
                    }
                    if (($refunds[$payment->id] ?? 0) > 0) {
                        $refund = new Payment;
                        $refund->payment_method_id = $payment->payment_method_id;
                        $refund->type = 'refund';
                        $refund->status = 'pending';
                        $refund->amount = $refunds[$payment->id] / 100;
                        $booking->payments()->save($refund);
                    }
                }
                $previousStatus = $booking->status;
                $booking->status = 'cancelled';
                $booking->save();

                AuditLogService::record(
                    actionType: 'CANCELLATION',
                    details: "Guest cancelled booking {$booking->reservation_code}",
                    auditable: $booking,
                    oldValues: ['status' => $previousStatus],
                    newValues: ['status' => 'cancelled'],
                );
            }, 3);

            return redirect()->route('guest.reservations.show', $id);
        })->name('reservations.cancel');

        Route::get('/reservations/{id}', function ($id) use ($ownBookings) {
            return view('guest.reservations.show', ['booking' => $ownBookings()->findOrFail($id)]);
        })->name('reservations.show');
    });
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:access-admin'])->group(function () {
    // Dashboard & Metrics
    Route::get('/dashboard', function () {
        $today = now('Asia/Manila')->toImmutable()->startOfDay();
        $ranges = [7 => 'Last 7 days', 21 => 'Last 3 weeks', 30 => 'Last month', 90 => 'Last 3 months'];
        $days = request()->integer('days', 7);
        if (! isset($ranges[$days])) {
            $days = 7;
        }
        $firstDay = $today->subDays($days - 1);
        $counts = DB::table('daily_page_views')
            ->whereBetween('view_date', [$firstDay->toDateString(), $today->toDateString()])
            ->pluck('views', 'view_date');
        $bucketDays = match ($days) {
            7 => 1,
            90 => 30,
            default => 7,
        };
        $viewTotals = [];
        for ($end = $today; $end >= $firstDay; $end = $start->subDay()) {
            $start = $end->subDays($bucketDays - 1)->max($firstDay);
            $label = $start->format('M j');
            if ($start < $end) {
                $label .= ' – '.$end->format('M j');
            }
            $viewTotals[$label] = 0;
            for ($day = $start; $day <= $end; $day = $day->addDay()) {
                $viewTotals[$label] += (int) $counts->get($day->toDateString(), 0);
            }
        }

        $rooms = Room::with('roomType')->get();
        $reservations = Reservation::with(['guest', 'room.roomType', 'payments.paymentMethod'])
            ->latest('id')->take(10)->get();

        return view('admin.dashboard', compact('rooms', 'reservations', 'viewTotals', 'ranges', 'days'));
    })->name('dashboard');

    // Room Inventory
    Route::resource('rooms', RoomController::class);

    // Categories & Rates
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');
    Route::patch('/categories/otc-deposit', [CategoryController::class, 'updateOtcDeposit'])
        ->name('categories.otc-deposit.update');
    Route::patch('/categories/{roomType}', [CategoryController::class, 'update'])
        ->name('categories.update');

    // Front Desk Reservations
    Route::get('/reservations', [AdminReservationController::class, 'index'])
        ->name('reservations.index');
    Route::get('/reservations/create', [AdminReservationController::class, 'create'])
        ->name('reservations.create');
    Route::post('/reservations', [AdminReservationController::class, 'store'])
        ->name('reservations.store');
    Route::get('/reservations/{reservation}', [AdminReservationController::class, 'show'])
        ->name('reservations.show');
    Route::patch('/reservations/{reservation}/confirm', [AdminReservationController::class, 'confirm'])
        ->name('reservations.confirm');
    Route::patch('/reservations/{reservation}/check-in', [AdminReservationController::class, 'checkIn'])
        ->name('reservations.check-in');
    Route::patch('/reservations/{reservation}/check-out', [AdminReservationController::class, 'checkOut'])
        ->name('reservations.check-out');

    // Payments & Invoice
    Route::middleware(['auth', 'can:verify-payments'])->group(function () {
        Route::get('/payments', function () {
            $payments = Payment::with(['reservation.guest', 'paymentMethod'])
                ->where('type', 'payment')->latest('id')->paginate(25);
            $verifiedTotal = Payment::where('type', 'payment')->where('status', 'verified')->sum('amount');
            $pendingCount = Payment::where('type', 'payment')->where('status', 'pending')->count();
            $refundedTotal = Payment::where('type', 'refund')->sum('amount');

            return view('admin.payments.index', compact('payments', 'verifiedTotal', 'pendingCount', 'refundedTotal'));
        })->name('payments.index');

        Route::patch('/payments/{payment}/verify', function (Payment $payment) {
            $updated = Payment::whereKey($payment->id)
                ->where('type', 'payment')->where('status', 'pending')
                ->update(['status' => 'verified', 'verified_by' => auth()->id(), 'paid_at' => now()]);

            if ($updated) {
                AuditLogService::record(
                    actionType: 'PAYMENT_VERIFIED',
                    details: "Verified payment #{$payment->id} (₱".number_format((float) $payment->amount, 2).") for reservation #{$payment->reservation_id}",
                    auditable: $payment,
                    oldValues: ['status' => 'pending'],
                    newValues: ['status' => 'verified'],
                );
            }

            return redirect()->route('admin.payments.index')->with('status',
                $updated ? 'Payment verified.' : 'This payment is no longer pending.');
        })->name('payments.verify');
    });

    Route::get('/payments/{payment}/invoice', [AdminPaymentController::class, 'invoice'])
        ->middleware(['auth', 'can:verify-payments'])
        ->name('payments.invoice');

    // Monthly Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Audit Trails
    Route::get('/audit-trails', [AuditLogController::class, 'index'])->name('audit-trails.index');

    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.update-role');
    Route::patch('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

});

require __DIR__.'/auth.php';
