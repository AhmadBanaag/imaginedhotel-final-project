@extends('layouts.admin')
@section('page-subtitle', 'Payment Invoice')
@section('content')
@php
    $booking = $payment->reservation;
    $nights = max(1, \Illuminate\Support\Carbon::parse($booking->check_in_date)->diffInDays(\Illuminate\Support\Carbon::parse($booking->check_out_date)));
    $nightlyRate = (float) $booking->total_amount / $nights;
    $verifiedTotal = $booking->payments->where('type', 'payment')->where('status', 'verified')->sum('amount');
    $balance = max(0, (float) $booking->total_amount - $verifiedTotal);
    $invoiceNumber = 'INV-'.$payment->created_at->format('Y').'-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
@endphp
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between gap-4 print:hidden">
        <a href="{{ route('admin.payments.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Back to payment verification</a>
        <button type="button" onclick="window.print()" class="rounded-xl bg-slate-900 px-3 py-2 text-sm font-semibold text-white transition duration-300 hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 active:scale-[0.98]"><i class="ri-printer-line" aria-hidden="true"></i> Print invoice</button>
    </div>

    <article class="space-y-8 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-12" aria-labelledby="invoice-number">
        <header class="flex flex-col justify-between gap-6 border-b border-slate-200 pb-6 sm:flex-row sm:items-start">
            <div class="flex items-center gap-3"><div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-2xl text-[#EDC92C]"><i class="ri-hotel-line" aria-hidden="true"></i></div><div><h1 class="text-xl font-semibold text-slate-900">ImaginedHotel</h1><p class="text-sm text-slate-500">USM, Kabacan, Cotabato</p></div></div>
            <div class="sm:text-right"><p class="text-xs font-medium uppercase tracking-wider text-slate-500">Official Invoice</p><p id="invoice-number" class="mt-1 font-mono text-lg font-semibold text-slate-900">{{ $invoiceNumber }}</p><p class="mt-1 text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($payment->paid_at ?? $payment->updated_at)->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</p></div>
        </header>

        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2" aria-label="Guest and stay information">
            <div><h2 class="text-xs font-medium uppercase tracking-wider text-slate-500">Billed to</h2><p class="mt-2 font-semibold text-slate-900">{{ $booking->guest->first_name }} {{ $booking->guest->last_name }}</p><p class="text-sm text-slate-600">{{ $booking->guest->phone_number }}</p><p class="text-sm text-slate-600">{{ $booking->guest->email }}</p></div>
            <div class="sm:text-right"><h2 class="text-xs font-medium uppercase tracking-wider text-slate-500">Stay details</h2><p class="mt-2 font-semibold text-slate-900">{{ $booking->room->room_number }} · {{ $booking->room->roomType->name }}</p><p class="text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($booking->check_in_date)->format('M j, Y') }} to {{ \Illuminate\Support\Carbon::parse($booking->check_out_date)->format('M j, Y') }}</p><p class="text-sm text-slate-600">Reservation {{ $booking->reservation_code }}</p></div>
        </section>

        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="border-y border-slate-200 bg-slate-50 text-xs font-medium uppercase tracking-wider text-slate-600"><tr><th class="px-4 py-3">Description</th><th class="px-4 py-3 text-center">Nights</th><th class="px-4 py-3 text-right">Rate</th><th class="px-4 py-3 text-right">Stay total</th></tr></thead><tbody><tr><td class="px-4 py-4 font-medium text-slate-900">{{ $booking->room->roomType->name }} accommodation</td><td class="px-4 py-4 text-center">{{ $nights }}</td><td class="px-4 py-4 text-right">₱{{ number_format($nightlyRate, 2) }}</td><td class="px-4 py-4 text-right font-semibold">₱{{ number_format($booking->total_amount, 2) }}</td></tr></tbody></table></div>

        <section class="ml-auto max-w-sm space-y-3 border-t border-slate-200 pt-6 text-sm" aria-label="Payment totals">
            <div class="flex justify-between gap-4"><span class="text-slate-600">This payment · {{ $payment->paymentMethod->name }}</span><strong>₱{{ number_format($payment->amount, 2) }}</strong></div>
            @if($payment->reference_number)<div class="flex justify-between gap-4"><span class="text-slate-600">Reference</span><strong>{{ $payment->reference_number }}</strong></div>@endif
            <div class="flex justify-between gap-4"><span class="text-slate-600">Total verified payments</span><strong class="text-emerald-700">₱{{ number_format($verifiedTotal, 2) }}</strong></div>
            <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base"><span class="font-semibold text-slate-900">Balance due</span><strong class="text-slate-900">₱{{ number_format($balance, 2) }}</strong></div>
        </section>

        <footer class="grid grid-cols-1 gap-8 border-t border-slate-200 pt-12 text-sm sm:grid-cols-2"><div><div class="mb-2 w-48 border-b border-slate-400"></div><span class="text-slate-500">Guest signature</span></div><div class="sm:text-right"><div class="mb-2 ml-auto w-48 border-b border-slate-400"></div><span class="text-slate-500">Authorized front desk officer</span></div></footer>
    </article>
</div>
@endsection
