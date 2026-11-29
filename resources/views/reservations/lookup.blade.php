@extends('layouts.hotel')

@section('lookup')
@include('components.navbar2')
<main class="mx-auto max-w-4xl px-4 pb-10 pt-40 sm:px-6 lg:px-8">
    <header class="mb-8 text-center">
        <h1 class="text-3xl font-semibold text-slate-900">Find your reservation</h1>
        <p class="mt-2 text-sm text-slate-600">Enter the reservation code and email address used during booking.</p>
    </header>

    <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="lookup-form-title">
        <h2 id="lookup-form-title" class="sr-only">Reservation lookup form</h2>
        <form action="{{ route('reservations.lookup.search') }}" method="POST" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="code" class="mb-2 block text-sm font-medium text-slate-700">Reservation code</label>
                    <input id="code" type="text" name="code" value="{{ old('code', request('code')) }}" placeholder="Example: IH-HGYVBV8YMU4A" required autocomplete="off" class="w-full rounded-xl border-slate-300 text-sm uppercase focus:border-emerald-600 focus:ring-emerald-600">
                    @error('code') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Booking email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', request('email')) }}" placeholder="you@example.com" required autocomplete="email" class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    @error('email') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>

            @error('lookup')
                <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ $message }}</p>
            @enderror

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#EDC92C] px-3 py-2 text-base font-semibold text-slate-950 transition duration-300 hover:bg-[#06923E] hover:text-white focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 active:scale-[0.98]">
                <i class="ri-search-line" aria-hidden="true"></i>
                Find booking
            </button>
        </form>
    </section>

    @isset($booking)
        @php
            $verifiedPayments = $booking->payments->where('type', 'payment')->where('status', 'verified');
            $totalPaid = $verifiedPayments->sum('amount');
            $remainingBalance = max(0, (float) $booking->total_amount - $totalPaid);
        @endphp
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="booking-title">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Reservation reference</p>
                    <h2 id="booking-title" class="mt-1 text-xl font-semibold text-slate-900">{{ $booking->reservation_code }}</h2>
                </div>
                <span class="w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold capitalize text-slate-700">{{ $booking->status }}</span>
            </div>

            <dl class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div><dt class="text-sm text-slate-500">Guest</dt><dd class="mt-1 text-base font-medium text-slate-900">{{ $booking->guest->first_name }} {{ $booking->guest->last_name }}</dd></div>
                <div><dt class="text-sm text-slate-500">Room</dt><dd class="mt-1 text-base font-medium text-slate-900">{{ $booking->room->room_number }} · {{ $booking->room->roomType->name }}</dd></div>
                <div><dt class="text-sm text-slate-500">Check in</dt><dd class="mt-1 text-base font-medium text-slate-900">{{ \Illuminate\Support\Carbon::parse($booking->check_in_date)->format('M j, Y') }}</dd></div>
                <div><dt class="text-sm text-slate-500">Check out</dt><dd class="mt-1 text-base font-medium text-slate-900">{{ \Illuminate\Support\Carbon::parse($booking->check_out_date)->format('M j, Y') }}</dd></div>
                <div><dt class="text-sm text-slate-500">Stay total</dt><dd class="mt-1 text-base font-medium text-slate-900">₱{{ number_format($booking->total_amount, 2) }}</dd></div>
                <div><dt class="text-sm text-slate-500">Remaining balance</dt><dd class="mt-1 text-base font-medium text-slate-900">₱{{ number_format($remainingBalance, 2) }}</dd></div>
            </dl>

            <div class="mt-8 rounded-xl bg-slate-50 p-4">
                <h3 class="text-base font-semibold text-slate-900">Payment records</h3>
                <div class="mt-3 space-y-3">
                    @forelse($booking->payments->where('type', 'payment') as $payment)
                        <div class="flex flex-col justify-between gap-1 text-sm sm:flex-row sm:items-center">
                            <span class="text-slate-700">{{ $payment->paymentMethod->name }} · ₱{{ number_format($payment->amount, 2) }}</span>
                            <span class="font-medium capitalize text-slate-700">{{ $payment->status }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-600">No payment has been recorded.</p>
                    @endforelse
                </div>
            </div>

            @if($verifiedPayments->isNotEmpty())
                <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-sm font-semibold text-emerald-900">Receipt available</p>
                    <p class="mt-1 text-sm text-emerald-800">Verified payment total: ₱{{ number_format($totalPaid, 2) }}</p>
                </div>
            @else
                <p class="mt-6 text-sm text-slate-600">A receipt will be available after the payment is verified by hotel staff.</p>
            @endif
        </section>
    @endisset
</main>
@endsection
