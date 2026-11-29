@extends('layouts.admin')

@section('page-subtitle', 'Payment verification')

@section('content')
@php
    $verifiedAmount = $verifiedTotal ?? $payments->where('status', 'verified')->sum('amount');
    $pendingTotal = $pendingCount ?? $payments->where('status', 'pending')->count();
    $refundedAmount = $refundedTotal ?? 0;
@endphp

<div class="space-y-6" x-data="{
    activeFilter: 'all',
    searchQuery: '',
    selectedTx: null,
    matchesRow(status, text) {
        const q = this.searchQuery.trim().toLowerCase();
        const matchFilter = this.activeFilter === 'all' || status === this.activeFilter;
        const matchSearch = !q || text.toLowerCase().includes(q);
        return matchFilter && matchSearch;
    }
}">
    <!-- Top Summary Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Verified Collected</span>
            <div class="text-2xl font-bold text-[#06923E] mt-1">₱{{ number_format($verifiedAmount, 2) }}</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Pending Approvals</span>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ $pendingTotal }}</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Refunds Recorded (80%)</span>
            <div class="text-2xl font-bold text-rose-600 mt-1">₱{{ number_format($refundedAmount, 2) }}</div>
        </div>
    </div>

    @if (session('status'))
        <div role="status" class="bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-2xl p-4 text-xs flex items-center gap-2">
            <i class="ri-checkbox-circle-line text-lg text-[#06923E]"></i>
            <span class="font-semibold">{{ session('status') }}</span>
        </div>
    @endif

    <!-- Filter & Search Bar -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <h1 class="font-bold text-slate-900 text-sm mr-2">Payment verification</h1>
            <button type="button" @click="activeFilter = 'all'" :class="activeFilter === 'all' ? 'bg-slate-900 text-white font-bold' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">All Ledger</button>
            <button type="button" @click="activeFilter = 'pending'" :class="activeFilter === 'pending' ? 'bg-[#EDC92C] text-slate-950 font-bold' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Pending</button>
            <button type="button" @click="activeFilter = 'verified'" :class="activeFilter === 'verified' ? 'bg-[#06923E] text-white font-bold' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Verified</button>
        </div>
        <div class="relative w-full md:w-72">
            <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" x-model="searchQuery" placeholder="Search ref, booking code, or guest..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
        </div>
    </div>

    <!-- Payments Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="py-3.5 px-5">Receipt / Ref</th>
                        <th class="py-3.5 px-5">Guest / Booking</th>
                        <th class="py-3.5 px-5">Method</th>
                        <th class="py-3.5 px-5">Type</th>
                        <th class="py-3.5 px-5">Amount</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($payments as $payment)
                        @php
                            $guestName = trim(($payment->reservation?->guest?->first_name ?? '') . ' ' . ($payment->reservation?->guest?->last_name ?? '')) ?: 'Guest';
                            $bookingCode = $payment->reservation?->reservation_code ?? '—';
                            $methodName = $payment->paymentMethod?->name ?? '—';
                            $refLabel = $payment->reference_number ?: ('PAY-' . $payment->id);
                            $searchBlob = "{$refLabel} {$guestName} {$bookingCode} {$methodName}";
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $payment->status === 'pending' ? 'bg-amber-50/25' : '' }}"
                            x-show="matchesRow(@js($payment->status), @js($searchBlob))">
                            <td class="py-3.5 px-5 font-mono font-bold text-[#06923E]">
                                <span>{{ $refLabel }}</span>
                                <span class="block font-sans font-normal text-[10px] text-slate-400">
                                    {{ $payment->created_at?->timezone('Asia/Manila')->format('M d, Y h:i A') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="font-semibold text-slate-900 block">{{ $guestName }}</span>
                                <span class="font-mono text-[10px] text-slate-400">{{ $bookingCode }}</span>
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="inline-flex items-center gap-1 font-semibold text-slate-800 uppercase">
                                    <i class="{{ str_replace(['-', ' '], '', strtolower($methodName)) === 'ewallet' ? 'ri-qr-code-line' : 'ri-wallet-3-line' }} text-[#06923E]"></i>
                                    <span>{{ $methodName }}</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-5 capitalize">{{ $payment->type }}</td>
                            <td class="py-3.5 px-5 font-bold text-slate-900">₱{{ number_format($payment->amount, 2) }}</td>
                            <td class="py-3.5 px-5">
                                @if ($payment->status === 'pending')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending Approval</span>
                                @elseif ($payment->status === 'verified')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Verified</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700 capitalize">{{ $payment->status }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                @if ($payment->status === 'pending')
                                    <button type="button"
                                            @click="selectedTx = {
                                                verifyUrl: '{{ route('admin.payments.verify', $payment) }}',
                                                ref: @js($refLabel),
                                                guest: @js($guestName),
                                                booking: @js($bookingCode),
                                                method: @js(strtoupper($methodName)),
                                                amount: '₱{{ number_format($payment->amount, 2) }}'
                                            }"
                                            class="px-3 py-1.5 bg-[#06923E] hover:bg-[#057a34] text-white font-semibold rounded-lg text-xs transition cursor-pointer">
                                        Verify Payment
                                    </button>
                                @elseif ($payment->status === 'verified')
                                    <a href="{{ route('admin.payments.invoice', $payment) }}" class="text-[#06923E] hover:underline font-semibold">
                                        View Invoice &rarr;
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">No payments recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $payments->links() }}
            </div>
        @endif
    </div>

    <!-- Verification Confirmation Modal -->
    <div x-show="selectedTx !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="selectedTx = null" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-900">Verify Payment</h3>
                <button type="button" @click="selectedTx = null" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="ri-close-line text-xl"></i></button>
            </div>
            <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 text-xs space-y-2">
                <div class="flex justify-between"><span class="text-slate-500">Reference No:</span> <strong class="font-mono text-slate-900" x-text="selectedTx?.ref"></strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Guest:</span> <strong class="text-slate-900" x-text="selectedTx?.guest"></strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Booking Code:</span> <strong class="font-mono text-slate-900" x-text="selectedTx?.booking"></strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Channel:</span> <strong class="text-slate-900" x-text="selectedTx?.method"></strong></div>
                <div class="flex justify-between text-sm pt-1 border-t border-slate-200"><span class="font-semibold text-slate-700">Amount Submitted:</span> <strong class="text-[#06923E]" x-text="selectedTx?.amount"></strong></div>
            </div>
            <p class="text-[11px] text-slate-500">Confirm that the payment reference and amount match your cash or e-wallet settlement ledger before approving.</p>
            <div class="flex gap-2 pt-1">
                <button type="button" @click="selectedTx = null" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 cursor-pointer">Cancel</button>
                <form :action="selectedTx?.verifyUrl" method="POST" class="flex-1">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[#06923E] hover:bg-[#057a34] text-white text-xs font-bold cursor-pointer">
                        Approve &amp; Verify Payment
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection