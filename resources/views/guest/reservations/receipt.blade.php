@extends('layouts.hotel')
@section('content')
@php
    $firstPayment = $payments->first();
    $totalPaid = $payments->sum('amount');
    $balance = max(0, (float) $booking->total_amount - $totalPaid);
    $nights = max(1, \Illuminate\Support\Carbon::parse($booking->check_in_date)->diffInDays(\Illuminate\Support\Carbon::parse($booking->check_out_date)));
    $nightlyRate = (float) $booking->total_amount / $nights;
    $receiptNumber = $firstPayment->receipt_number ?: 'RCP-'.$firstPayment->created_at->format('Y').'-'.str_pad((string) $firstPayment->id, 6, '0', STR_PAD_LEFT);
@endphp
<style>
    @media print {
        @page { size: A4; margin: 14mm; }
        body { background: white !important; }
        body > footer, .receipt-actions { display: none !important; }
        .receipt-sheet { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
    }
</style>
<main class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="receipt-actions mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <a href="{{ route('guest.reservations.show', $booking) }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Back to reservation</a>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="downloadReceipt()" class="inline-flex items-center gap-2 rounded-xl bg-[#06923E] px-3 py-2 text-sm font-semibold text-white transition duration-300 hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 active:scale-[0.98]"><i class="ri-download-2-line" aria-hidden="true"></i> Download receipt</button>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition duration-300 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-600 focus:ring-offset-2 active:scale-[0.98]"><i class="ri-printer-line" aria-hidden="true"></i> Print receipt</button>
        </div>
    </div>

    <article class="receipt-sheet overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="receipt-number">
        <header class="flex flex-col justify-between gap-6 bg-slate-900 p-6 text-white sm:flex-row sm:items-start sm:p-8">
            <div class="flex items-center gap-3"><div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#EDC92C] text-2xl text-slate-950"><i class="ri-hotel-line" aria-hidden="true"></i></div><div><h1 class="text-xl font-semibold">ImaginedHotel</h1><p class="text-sm text-slate-300">Official payment receipt</p></div></div>
            <div class="sm:text-right"><p class="text-xs font-medium uppercase tracking-wider text-slate-400">Receipt number</p><p id="receipt-number" class="mt-1 font-mono text-lg font-semibold text-amber-400">{{ $receiptNumber }}</p><p class="mt-1 text-sm text-slate-300">{{ \Illuminate\Support\Carbon::parse($firstPayment->paid_at ?? $firstPayment->updated_at)->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</p></div>
        </header>

        <div class="space-y-8 p-6 sm:p-8">
            <section class="grid grid-cols-1 gap-6 sm:grid-cols-2" aria-label="Guest and reservation information">
                <div><h2 class="text-xs font-medium uppercase tracking-wider text-slate-500">Received from</h2><p class="mt-2 font-semibold text-slate-900">{{ $booking->guest->first_name }} {{ $booking->guest->last_name }}</p><p class="text-sm text-slate-600">{{ $booking->guest->email }}</p><p class="text-sm text-slate-600">{{ $booking->guest->phone_number }}</p></div>
                <div class="sm:text-right"><h2 class="text-xs font-medium uppercase tracking-wider text-slate-500">Reservation</h2><p class="mt-2 font-mono font-semibold text-slate-900">{{ $booking->reservation_code }}</p><p class="text-sm text-slate-600">{{ $booking->room->room_number }} · {{ $booking->room->roomType->name }}</p><p class="text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($booking->check_in_date)->format('M j, Y') }} to {{ \Illuminate\Support\Carbon::parse($booking->check_out_date)->format('M j, Y') }}</p></div>
            </section>

            <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="border-y border-slate-200 bg-slate-50 text-xs font-medium uppercase tracking-wider text-slate-600"><tr><th class="px-4 py-3">Description</th><th class="px-4 py-3 text-center">Nights</th><th class="px-4 py-3 text-right">Rate</th><th class="px-4 py-3 text-right">Amount</th></tr></thead><tbody><tr><td class="px-4 py-4 font-medium text-slate-900">{{ $booking->room->roomType->name }} accommodation</td><td class="px-4 py-4 text-center">{{ $nights }}</td><td class="px-4 py-4 text-right">₱{{ number_format($nightlyRate, 2) }}</td><td class="px-4 py-4 text-right font-semibold">₱{{ number_format($booking->total_amount, 2) }}</td></tr></tbody></table></div>

            <section class="ml-auto max-w-sm space-y-3 border-t border-slate-200 pt-6 text-sm" aria-label="Payment breakdown">
                @foreach($payments as $payment)
                    <div class="flex justify-between gap-4"><span class="text-slate-600">{{ $payment->paymentMethod->name }} payment #{{ $payment->id }}</span><strong>₱{{ number_format($payment->amount, 2) }}</strong></div>
                    @if($payment->reference_number)<div class="flex justify-between gap-4 text-xs"><span class="text-slate-500">Reference</span><span class="font-medium text-slate-700">{{ $payment->reference_number }}</span></div>@endif
                @endforeach
                <div class="flex justify-between gap-4"><span class="text-slate-600">Total paid</span><strong class="text-emerald-700">₱{{ number_format($totalPaid, 2) }}</strong></div>
                <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base"><span class="font-semibold text-slate-900">Remaining balance</span><strong>₱{{ number_format($balance, 2) }}</strong></div>
            </section>

            <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4"><i class="ri-verified-badge-line text-xl text-emerald-700" aria-hidden="true"></i><div><p class="text-sm font-semibold text-emerald-900">Payment verified</p><p class="mt-1 text-sm text-emerald-800">This receipt contains payments verified by ImaginedHotel staff.</p></div></div>
        </div>

        <footer class="flex flex-col justify-between gap-2 border-t border-slate-200 bg-slate-50 px-6 py-4 text-xs text-slate-500 sm:flex-row sm:px-8"><span>ImaginedHotel · USM, Kabacan, Cotabato</span><span>Keep this receipt for your records.</span></footer>
    </article>
</main>
<script>
    function downloadReceipt() {
        const originalTitle = document.title;
        document.title = @json($receiptNumber);
        window.print();
        window.setTimeout(() => { document.title = originalTitle; }, 1000);
    }
</script>
@endsection
