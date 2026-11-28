<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Models\Room;
use App\Models\RoomType;

// Public Hotel Landing Page (Accessible by all guests without login)
Route::get('/', function () {
    return view('landing');
})->name('landing');

// Dedicated Hotel Sign-In Page (Leaves default auth/login.blade.php untouched for Laravel backend)
Route::get('/signin', function () {
    return view('signin');
})->name('signin');

// Rooms Catalog & Detail (Open to all guests)
Route::get('/rooms', function () {
    return view('rooms.index');
})->name('rooms.index');

Route::get('/rooms/{id}', function ($id) {
    return view('rooms.show', ['type' => $id]);
})->name('rooms.show');

// Reservation Booking Flow
Route::post('/reservations', [ReservationController::class, 'store'])
    ->name('reservations.store');

Route::get('/reservations/book', function () {
    return view('reservations.create');
})->name('reservations.create');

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
    $role = Auth::user()->role_id;
    // if admin
    if ($role == 1) {
        return redirect()->route('admin.dashboard');

    }
    //if account user

    if ($role == 3) {
        $roomTypes = RoomType::withCount(['rooms as available_rooms_count' => function ($query) {
            $query->where('status', 'available');
        }])->get();

        $totalAvailableRooms = Room::where('status', 'available')->count();

        return view('dashboard', compact('roomTypes', 'totalAvailableRooms'));
    }
    //if  guest
    return redirect()->route('guest.dashboard');
    })->middleware(['auth', 'verified'])->name('dashboard');    
    

Route::middleware('auth')->group(function () {
    // Breeze Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/myprofile', [ProfileController::class, 'myProfile'])->name('profile.myProfile');

    // Guest Portal
    Route::prefix('guest')->name('guest.')->group(function () {
        $ownBookings = fn () => \App\Models\Reservation::with(['room.roomType', 'guest'])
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
                $refunds = app(\App\Services\PaymentService::class)->refundAmounts($payments);
                if ((string) request('refund_centavos') !== (string) array_sum($refunds)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'refund_centavos' => 'The refund amount changed. Review it and confirm again.',
                    ]);
                }
                foreach ($payments as $payment) {
                    if ($payment->status === 'pending') {
                        $payment->status = 'void';
                        $payment->save();
                    }
                    if (($refunds[$payment->id] ?? 0) > 0) {
                        $refund = new \App\Models\Payment;
                        $refund->payment_method_id = $payment->payment_method_id;
                        $refund->type = 'refund';
                        $refund->status = 'pending';
                        $refund->amount = $refunds[$payment->id] / 100;
                        $booking->payments()->save($refund);
                    }
                }
                $booking->status = 'cancelled';
                $booking->save();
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
| Admin & Receptionist Backoffice Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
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
        $reservations = \App\Models\Reservation::with(['guest', 'room.roomType', 'payments.paymentMethod'])
            ->latest('id')->take(10)->get();

        return view('admin.dashboard', compact('rooms', 'reservations', 'viewTotals', 'ranges', 'days'));
    })->name('dashboard');
    // Room Inventory
    // dummy routes
    // Route::get('/rooms', function () {
    //     return view('admin.rooms.index');
    // })->name('rooms.index');
    
    // this is redundant and can cause issue since they are first before below i created
    // Route::get('/rooms', function () {
    //     return view('admin.rooms.index');
    // })->name('rooms.index');

    // Route::get('/rooms/create', function () {
    //     return view('admin.rooms.create');
    // })->name('rooms.create');

    Route::resource('rooms', App\Http\Controllers\Admin\RoomController::class);  // to link to the admin room controller


    // Categories & Rates
    Route::get('/categories', function () {
        return view('admin.categories.index');
    })->name('categories.index');

    // Front Desk Reservations
    Route::get('/reservations', [App\Http\Controllers\Admin\ReservationController::class, 'index'])
        ->name('reservations.index');

    Route::get('/reservations/create', function () {
        return view('reservations.create');
    })->name('reservations.create');

    Route::get('/reservations/{reservation}', [App\Http\Controllers\Admin\ReservationController::class, 'show'])
        ->name('reservations.show');
    Route::patch('/reservations/{reservation}/confirm', [App\Http\Controllers\Admin\ReservationController::class, 'confirm'])
        ->middleware(['auth', 'can:verify-payments'])
        ->name('reservations.confirm');

    // Payments & Invoice
    Route::middleware(['auth', 'can:verify-payments'])->group(function () {
        Route::get('/payments', function () {
            $payments = \App\Models\Payment::with(['reservation', 'paymentMethod'])
                ->where('type', 'payment')->latest('id')->paginate(25);

            return view('admin.payments.index', compact('payments'));
        })->name('payments.index');

        Route::patch('/payments/{payment}/verify', function (\App\Models\Payment $payment) {
            $updated = \App\Models\Payment::whereKey($payment->id)
                ->where('type', 'payment')->where('status', 'pending')
                ->update(['status' => 'verified', 'verified_by' => auth()->id(), 'paid_at' => now()]);

            return redirect()->route('admin.payments.index')->with('status',
                $updated ? 'Payment verified.' : 'This payment is no longer pending.');
        })->name('payments.verify');
    });

    Route::get('/payments/{payment}/invoice', [App\Http\Controllers\Admin\PaymentController::class, 'invoice'])
        ->middleware(['auth', 'can:verify-payments'])
        ->name('payments.invoice');

    // Monthly Reports
    Route::get('/reports', function () {
        return view('admin.reports.index');
    })->name('reports.index');

    // Audit Trails
    Route::get('/audit-trails', function () {
        return view('admin.audit-trails.index');
    })->name('audit-trails.index');
    //goneeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee
    // // User Management
    // Route::get('/users', function () {
    //     return view('admin.users.index');
    // })->name('users.index');
    //this is the new one: to link to the admin user controller
    Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
    //is it connected properly??????????????????
    Route::patch('/users/{id}/toggle-status', [App\Http\Controllers\Admin\UserController::class, 'toggleStatus'])->name('users.toggle-status');
    

});


require __DIR__ . '/auth.php';
