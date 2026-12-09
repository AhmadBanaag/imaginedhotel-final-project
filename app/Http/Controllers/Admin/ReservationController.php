<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Services\AuditLogService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use App\Services\RoomSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $statuses = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show'];
        $validated = $request->validate([
            'status' => ['nullable', Rule::in($statuses)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $query = Reservation::with(['guest', 'room.roomType', 'payments.paymentMethod'])->latest('id');
        if ($status = $validated['status'] ?? null) {
            $query->where('status', $status);
        }
        if ($search = trim($validated['search'] ?? '')) {
            $query->where(function ($builder) use ($search) {
                $builder->where('reservation_code', 'like', "%{$search}%")
                    ->orWhereHas('guest', fn ($guest) => $guest->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('room', fn ($room) => $room->where('room_number', 'like', "%{$search}%"));
            });
        }
        $bookings = $query->paginate(25)->withQueryString();
        $counts = Reservation::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.reservations.index', compact('bookings', 'counts', 'statuses'));
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load(['guest', 'room.roomType', 'payments.paymentMethod']);

        return view('admin.reservations.show', ['booking' => $reservation]);
    }

    public function confirm(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('verify-payments');
        $validated = $request->validate(['confirmation_remarks' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($reservation, $validated) {
            $booking = Reservation::lockForUpdate()->findOrFail($reservation->id);
            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages(['reservation' => 'Only a pending reservation can be confirmed.']);
            }
            if (! $booking->payments()->where('type', 'payment')->where('status', 'verified')->exists()) {
                throw ValidationException::withMessages(['reservation' => 'Verify the submitted payment before confirming this reservation.']);
            }
            $booking->status = 'confirmed';
            $booking->confirmation_remarks = $validated['confirmation_remarks'] ?? null;
            $booking->save();
            AuditLogService::record(
                actionType: 'RESERVATION_CONFIRMED',
                details: "Confirmed reservation {$booking->reservation_code}",
                auditable: $booking,
                oldValues: ['status' => 'pending'],
                newValues: ['status' => 'confirmed'],
            );
        }, 3);

        return redirect()->route('admin.reservations.show', $reservation)->with('status', 'Reservation confirmed.');
    }

    public function create(RoomSearchService $search, PaymentService $payments): View
    {
        $categories = RoomType::withCount([
            'rooms as available_rooms_count' => fn ($q) => $q->where('status', 'available'),
        ])->orderBy('PricePerNight')->get()->map(fn (RoomType $type) => [
            'slug' => $search->resolveSlug($type->name),
            'name' => $type->name,
            'rate' => (float) $type->PricePerNight,
            'available_units' => (int) $type->available_rooms_count,
        ]);

        return view('admin.reservations.create', [
            'categories' => $categories,
            'otcPercent' => $payments->otcDownPaymentPercent(),
            'ewalletPercent' => $payments->ewalletDownPaymentPercent(),
        ]);
    }

    public function store(StoreReservationRequest $request, ReservationService $service): RedirectResponse
    {
        // Walk-in bookings are not owned by the signed-in admin's personal account.
        $booking = $service->book($request->validated(), null);
        $booking->load('room');

        AuditLogService::record(
            actionType: 'WALKIN_BOOKING_CREATED',
            details: "Registered walk-in booking {$booking->reservation_code} in {$booking->room->room_number}",
            auditable: $booking,
            newValues: ['status' => $booking->status, 'total_amount' => (float) $booking->total_amount],
        );

        return redirect()->route('admin.reservations.show', $booking)
            ->with('status', "Walk-in reservation {$booking->reservation_code} created. Verify payment before confirming or checking in.");
    }

    public function checkIn(Reservation $reservation): RedirectResponse
    {
        DB::transaction(function () use ($reservation) {
            $booking = Reservation::with('room')->lockForUpdate()->findOrFail($reservation->id);
            if ($booking->status !== 'confirmed') {
                throw ValidationException::withMessages(['reservation' => 'Only a confirmed reservation can be checked in.']);
            }

            $booking->status = 'checked_in';
            $booking->save();

            $booking->room()->update(['status' => 'booked']);

            AuditLogService::record(
                actionType: 'GUEST_CHECK_IN',
                details: "Checked in {$booking->reservation_code} ({$booking->room->room_number})",
                auditable: $booking,
                oldValues: ['status' => 'confirmed'],
                newValues: ['status' => 'checked_in'],
            );
        }, 3);

        return redirect()->route('admin.reservations.show', $reservation)->with('status', 'Guest checked in and room marked booked.');
    }

    public function checkOut(Reservation $reservation): RedirectResponse
    {
        DB::transaction(function () use ($reservation) {
            $booking = Reservation::with('room')->lockForUpdate()->findOrFail($reservation->id);
            if ($booking->status !== 'checked_in') {
                throw ValidationException::withMessages(['reservation' => 'Only a checked-in reservation can be checked out.']);
            }

            $booking->status = 'checked_out';
            $booking->save();

            $booking->room()->update(['status' => 'available']);

            AuditLogService::record(
                actionType: 'GUEST_CHECK_OUT',
                details: "Checked out {$booking->reservation_code} ({$booking->room->room_number})",
                auditable: $booking,
                oldValues: ['status' => 'checked_in'],
                newValues: ['status' => 'checked_out'],
            );
        }, 3);

        return redirect()->route('admin.reservations.show', $reservation)->with('status', 'Guest checked out and room released to available.');
    }
}
