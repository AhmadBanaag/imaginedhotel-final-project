@extends('layouts.admin')
@section('page-subtitle', 'Reservation Details')
@section('content')
@php
    $payment = $booking->payments->where('type', 'payment')->first();
    $verifiedTotal = $booking->payments->where('type', 'payment')->where('status', 'verified')->sum('amount');
    $balance = max(0, (float) $booking->total_amount - $verifiedTotal);
    $canConfirm = $booking->status === 'pending' && $verifiedTotal > 0;
@endphp
<div class="space-y-6">
    <a href="{{ route('admin.reservations.index') }}" class="inline-flex text-sm font-semibold text-emerald-700 hover:underline">← Back to Reservations Desk</a>
    @if(session('status'))<p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">{{ session('status') }}</p>@endif
    @error('reservation')<p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">{{ $message }}</p>@enderror
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <section class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-8" aria-labelledby="reservation-code">
            <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start"><div><p class="text-sm text-slate-500">Reservation</p><h1 id="reservation-code" class="mt-1 font-mono text-xl font-semibold text-slate-900">{{ $booking->reservation_code }}</h1></div><span class="w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold capitalize text-slate-700">{{ str_replace('_', ' ', $booking->status) }}</span></header>
            <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div><dt class="text-sm text-slate-500">Guest</dt><dd class="mt-1 font-medium text-slate-900">{{ $booking->guest->first_name }} {{ $booking->guest->last_name }}</dd><dd class="text-sm text-slate-600">{{ $booking->guest->email }} · {{ $booking->guest->phone_number }}</dd></div>
                <div><dt class="text-sm text-slate-500">Room</dt><dd class="mt-1 font-medium text-slate-900">{{ $booking->room->room_number }} · {{ $booking->room->roomType->name }}</dd></div>
                <div><dt class="text-sm text-slate-500">Check in</dt><dd class="mt-1 font-medium text-slate-900">{{ \Illuminate\Support\Carbon::parse($booking->check_in_date)->format('M j, Y') }}</dd></div>
                <div><dt class="text-sm text-slate-500">Check out</dt><dd class="mt-1 font-medium text-slate-900">{{ \Illuminate\Support\Carbon::parse($booking->check_out_date)->format('M j, Y') }}</dd></div>
            </dl>
            <div class="rounded-xl bg-slate-50 p-4 text-sm">
                <div class="flex justify-between gap-4"><span class="text-slate-600">Stay total</span><strong>₱{{ number_format($booking->total_amount, 2) }}</strong></div>
                <div class="mt-3 flex justify-between gap-4"><span class="text-slate-600">Payment</span><strong>{{ $payment?->paymentMethod?->name ?? 'None' }} · ₱{{ number_format($payment?->amount ?? 0, 2) }} · <span class="capitalize">{{ $payment?->status ?? 'not recorded' }}</span></strong></div>
                <div class="mt-3 flex justify-between gap-4"><span class="text-slate-600">Verified total</span><strong>₱{{ number_format($verifiedTotal, 2) }}</strong></div>
                <div class="mt-3 flex justify-between gap-4"><span class="text-slate-600">Remaining balance</span><strong>₱{{ number_format($balance, 2) }}</strong></div>
            </div>
            @if($booking->confirmation_remarks)<div><h2 class="text-sm font-semibold text-slate-900">Confirmation remarks</h2><p class="mt-1 text-sm text-slate-600">{{ $booking->confirmation_remarks }}</p></div>@endif
        </section>
        <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-4" aria-labelledby="desk-actions">
            <h2 id="desk-actions" class="text-base font-semibold text-slate-900">Front Desk Status Actions</h2>
            @if($booking->status === 'pending')
                <form method="POST" action="{{ route('admin.reservations.confirm', $booking) }}" class="mt-4 space-y-4">@csrf @method('PATCH')
                    <div><label for="confirmation_remarks" class="mb-2 block text-sm font-medium text-slate-700">Confirmation remarks</label><textarea id="confirmation_remarks" name="confirmation_remarks" rows="3" class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600" placeholder="Optional note for this confirmation">{{ old('confirmation_remarks') }}</textarea></div>
                    <button @disabled(!$canConfirm) class="w-full rounded-xl px-3 py-2 text-sm font-semibold transition duration-300 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 active:scale-[0.98] {{ $canConfirm ? 'bg-[#06923E] text-white hover:bg-emerald-800' : 'cursor-not-allowed bg-slate-200 text-slate-500' }}">Confirm reservation</button>
                </form>
                @unless($canConfirm)<p class="mt-3 text-sm text-amber-800">Verify the payment first, then return here to confirm the reservation.</p>@endunless
                        @elseif($booking->status === 'confirmed')
                <form method="POST" action="{{ route('admin.reservations.check-in', $booking) }}" class="mt-4">
                    @csrf @method('PATCH')
                    <button class="w-full rounded-xl bg-purple-700 px-3 py-2 text-sm font-semibold text-white hover:bg-purple-800 transition cursor-pointer">
                        Check In Guest
                    </button>
                </form>
            @elseif($booking->status === 'checked_in')
                <form method="POST" action="{{ route('admin.reservations.check-out', $booking) }}" class="mt-4">
                    @csrf @method('PATCH')
                    <button class="w-full rounded-xl bg-amber-500 px-3 py-2 text-sm font-semibold text-slate-950 hover:bg-amber-600 transition cursor-pointer">
                        Check Out Guest
                    </button>
                </form>
            @else
                <p class="mt-4 text-sm text-slate-600">This reservation is already <strong class="capitalize">{{ str_replace('_', ' ', $booking->status) }}</strong>.</p>
            @endif
        </aside>
    </div>
</div>
@endsection
