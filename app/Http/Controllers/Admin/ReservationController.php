<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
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
        }, 3);

        return redirect()->route('admin.reservations.show', $reservation)->with('status', 'Reservation confirmed.');
    }
}
