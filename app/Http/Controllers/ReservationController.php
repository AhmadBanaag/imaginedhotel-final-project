<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Services\PaymentService;
use App\Services\ReservationService;
use App\Services\RoomSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function create(RoomSearchService $search, PaymentService $payments): View
    {
        $rates = [
            'single' => 999.0,
            'double' => 1999.0,
            'family' => 2999.0,
            'deluxe' => 4999.0,
        ];

        RoomType::all()->each(function (RoomType $type) use (&$rates, $search) {
            $rates[$search->resolveSlug($type->name)] = (float) $type->PricePerNight;
        });

        return view('reservations.create', [
            'rates' => $rates,
            'otcPercent' => $payments->otcDownPaymentPercent(),
            'ewalletPercent' => $payments->ewalletDownPaymentPercent(),
        ]);
    }

    public function confirmation(Request $request): View
    {
        $bookingId = $request->session()->get('confirmed_booking_id');
        abort_unless($bookingId, 404);

        $booking = Reservation::with(['guest', 'room.roomType', 'payments.paymentMethod'])
            ->findOrFail($bookingId);

        return view('reservations.confirmation', compact('booking'));
    }

    public function lookup(): View
    {
        return view('reservations.lookup');
    }

    public function search(Request $request): View
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $booking = Reservation::query()
            ->with(['guest', 'room.roomType', 'payments.paymentMethod'])
            ->where('reservation_code', strtoupper(trim($validated['code'])))
            ->whereHas('guest', function ($query) use ($validated) {
                $query->whereRaw('LOWER(email) = ?', [strtolower(trim($validated['email']))]);
            })
            ->first();

        if (! $booking) {
            return view('reservations.lookup')->withErrors([
                'lookup' => 'No reservation matched that code and email address. Check both details and try again.',
            ]);
        }

        return view('reservations.lookup', compact('booking'));
    }

    public function store(StoreReservationRequest $request, ReservationService $service): RedirectResponse
    {
        $booking = $service->book($request->validated(), $request->user()?->id);

        return redirect()->route('reservations.confirmation')
            ->with('confirmed_booking_id', $booking->id);
    }
}
