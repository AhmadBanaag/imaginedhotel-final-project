@extends('layouts.hotel')

@section('confirmation-receipt')
@include('components.navbar2')
@php
    $payment = $booking->payments->where('type', 'payment')->first();
    $verifiedTotal = $booking->payments->where('type', 'payment')->where('status', 'verified')->sum('amount');
    $balance = max(0, (float) $booking->total_amount - $verifiedTotal);
@endphp
<main class="mx-auto max-w-4xl px-4 pb-20 pt-24 sm:px-6 lg:px-8">
    <header class="mb-8 text-center">
        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-3xl text-emerald-700">
            <i class="ri-checkbox-circle-line" aria-hidden="true"></i>
        </div>
        <h1 class="text-3xl font-semibold text-slate-900">Reservation recorded</h1>
        <p class="mt-2 text-sm text-slate-600">
            Save your reservation code. You will need it with your booking email to find this reservation later.
        </p>
    </header>

    <section class="mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" id="printableConfirmation" aria-labelledby="confirmation-code">
        <div class="flex flex-col items-start justify-between gap-4 bg-slate-900 p-6 text-white sm:flex-row sm:items-center sm:p-8">
            <div>
                <div class="flex items-center gap-2">
                    <i class="ri-hotel-line text-3xl text-[#EDC92C]" aria-hidden="true"></i>
                    <span class="text-xl font-semibold">ImaginedHotel</span>
                </div>
                <p class="mt-1 text-xs text-slate-400">Booking confirmation</p>
            </div>
            <div class="text-left sm:text-right">
                <span class="block text-xs font-medium uppercase tracking-wider text-slate-400">Reservation code</span>
                <span id="confirmation-code" class="mt-1 block font-mono text-xl font-semibold tracking-wider text-amber-400">{{ $booking->reservation_code }}</span>
            </div>
        </div>

        <div class="space-y-8 p-6 sm:p-8">
            <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-slate-500">Guest</dt>
                    <dd class="mt-1 text-base font-medium text-slate-900">{{ $booking->guest->first_name }} {{ $booking->guest->last_name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Booking email</dt>
                    <dd class="mt-1 text-base font-medium text-slate-900">{{ $booking->guest->email }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Stay dates</dt>
                    <dd class="mt-1 text-base font-medium text-slate-900">{{ \Illuminate\Support\Carbon::parse($booking->check_in_date)->format('M j, Y') }} → {{ \Illuminate\Support\Carbon::parse($booking->check_out_date)->format('M j, Y') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Assigned room</dt>
                    <dd class="mt-1 text-base font-medium text-slate-900">{{ $booking->room->room_number }} · {{ $booking->room->roomType->name }}</dd>
                </div>
            </dl>

            <div class="rounded-xl bg-slate-50 p-4">
                <h2 class="text-base font-semibold text-slate-900">Payment summary</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Stay total</dt>
                        <dd class="font-medium text-slate-900">₱{{ number_format($booking->total_amount, 2) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Payment method</dt>
                        <dd class="font-medium text-slate-900">{{ $payment?->paymentMethod?->name ?? 'Not recorded' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Submitted amount</dt>
                        <dd class="font-medium text-slate-900">₱{{ number_format($payment?->amount ?? 0, 2) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Verification status</dt>
                        <dd class="font-medium capitalize text-slate-900">{{ $payment?->status ?? 'not recorded' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Remaining balance</dt>
                        <dd class="font-medium text-slate-900">₱{{ number_format($balance, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                <p><strong>Check in:</strong> 2:00 PM · <strong>Check out:</strong> 12:00 PM</p>
                <p class="mt-1">Cancellation refunds deduct 20% from verified payments.</p>
            </div>
        </div>

        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:px-8">
            <span class="text-xs text-slate-500">Recorded {{ $booking->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</span>
            <div class="flex gap-2">
                <button onclick="window.print()" class="flex items-center gap-2 rounded-xl bg-slate-900 px-3 py-2 text-sm font-semibold text-white transition duration-300 hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 active:scale-[0.98]">
                    <i class="ri-printer-line" aria-hidden="true"></i> Print confirmation
                </button>
                <a href="{{ route('reservations.lookup') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition duration-300 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-600 focus:ring-offset-2 active:scale-[0.98]">
                    Find booking
                </a>
            </div>
        </footer>
    </section>
</main>
@endsection
