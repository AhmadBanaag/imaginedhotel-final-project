@extends('layouts.admin')

@section('page-subtitle', 'Walk-in Booking')

@section('content')
@php
    $defaultSlug = old('room_type', $categories->firstWhere('available_units', '>', 0)['slug'] ?? ($categories->first()['slug'] ?? 'single'));
@endphp

<div class="max-w-5xl mx-auto space-y-6" x-data="{
    categories: @js($categories->values()),
    selectedSlug: @js($defaultSlug),
    checkIn: @js(old('check_in', date('Y-m-d'))),
    checkOut: @js(old('check_out', date('Y-m-d', strtotime('+1 day')))),
    paymentMethod: @js(old('payment_method', 'otc')),
    otcPercent: @js($otcPercent),
    get selectedCategory() {
        return this.categories.find(c => c.slug === this.selectedSlug)
            || this.categories[0]
            || { slug: 'single', name: 'Room Category', rate: 0, available_units: 0 };
    },
    get nights() {
        const start = new Date(this.checkIn);
        const end = new Date(this.checkOut);
        if (isNaN(start) || isNaN(end)) return 1;
        const diff = Math.round((end - start) / 86400000);
        return diff > 0 ? diff : 1;
    },
    get totalCost() {
        return Number(this.selectedCategory.rate) * this.nights;
    },
    get amountPaidNow() {
        const totalInCentavos = Math.round(this.totalCost * 100);
        const hundredthsOfPercent = Math.round(this.otcPercent * 100);
        return this.paymentMethod === 'ewallet'
            ? this.totalCost
            : Math.round(totalInCentavos * hundredthsOfPercent / 10000) / 100;
    },
    get balanceDue() {
        return this.totalCost - this.amountPaidNow;
    },
    formatPeso(val) {
        return '₱' + Number(val).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.reservations.index') }}" class="text-xs font-semibold text-[#06923E] hover:underline inline-flex items-center gap-1">
            &larr; Back to Reservations Desk
        </a>
        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#EDC92C]/20 text-slate-800">
            Direct Reception Booking Flow
        </span>
    </div>

    @if ($errors->any())
        <div role="alert" class="bg-rose-50 border border-rose-200 text-rose-900 rounded-2xl p-4 text-xs space-y-1">
            <p class="font-bold">Please fix the following before submitting:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Form Column -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs p-6 sm:p-8 space-y-6">
            <h2 class="text-lg font-bold text-slate-900 pb-3 border-b border-slate-100">Walk-in Guest Registration Form</h2>

            <form id="walkInForm" method="POST" action="{{ route('admin.reservations.store') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="quoted_otc_percent" value="{{ $otcPercent }}">

                <!-- 1. Guest Information -->
                <div class="rounded-2xl border border-slate-200 p-5 space-y-4">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-[#EDC92C] text-slate-950 font-bold text-xs flex items-center justify-center">1</span>
                        <h3 class="text-sm font-bold text-slate-900">Guest Information</h3>
                        <span class="text-xs text-slate-400 ml-auto">*All fields required</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="first_name" class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
                            <input id="first_name" type="text" name="first_name" required value="{{ old('first_name') }}" placeholder="e.g. Juan"
                                   class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                        </div>
                        <div>
                            <label for="last_name" class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
                            <input id="last_name" type="text" name="last_name" required value="{{ old('last_name') }}" placeholder="e.g. Dela Cruz"
                                   class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                        </div>
                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address (For Receipt) *</label>
                            <input id="email" type="email" name="email" required value="{{ old('email') }}" placeholder="guest@example.com"
                                   class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                        </div>
                        <div>
                            <label for="phone_number" class="block text-xs font-semibold text-slate-700 mb-1">Phone Number *</label>
                            <input id="phone_number" type="tel" name="phone_number" required value="{{ old('phone_number') }}" placeholder="e.g. 09171234567"
                                   class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                        </div>
                    </div>
                </div>

                <!-- 2. Room Category & Stay Dates -->
                <div class="rounded-2xl border border-slate-200 p-5 space-y-4">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-[#EDC92C] text-slate-950 font-bold text-xs flex items-center justify-center">2</span>
                        <h3 class="text-sm font-bold text-slate-900">Room Category &amp; Stay Dates</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="room_type" class="block text-xs font-semibold text-slate-700 mb-1">Room Category *</label>
                            <select id="room_type" name="room_type" x-model="selectedSlug" required
                                    class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                                @forelse ($categories as $cat)
                                    <option value="{{ $cat['slug'] }}" @selected($defaultSlug === $cat['slug'])>
                                        {{ $cat['name'] }} (₱{{ number_format($cat['rate'], 0) }} · {{ $cat['available_units'] }} avail.)
                                    </option>
                                @empty
                                    <option value="single">Single-bed-room</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label for="check_in" class="block text-xs font-semibold text-slate-700 mb-1">Check-in Date *</label>
                            <input id="check_in" type="date" name="check_in" x-model="checkIn" min="{{ date('Y-m-d') }}" required
                                   class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                        </div>
                        <div>
                            <label for="check_out" class="block text-xs font-semibold text-slate-700 mb-1">Check-out Date *</label>
                            <input id="check_out" type="date" name="check_out" x-model="checkOut" min="{{ date('Y-m-d', strtotime('+1 day')) }}" required
                                   class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                        </div>
                    </div>
                </div>

                <!-- 3. Payment Method -->
                <div class="rounded-2xl border border-slate-200 p-5 space-y-4">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-[#EDC92C] text-slate-950 font-bold text-xs flex items-center justify-center">3</span>
                        <h3 class="text-sm font-bold text-slate-900">Payment Channel</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                               :class="paymentMethod === 'otc' ? 'border-[#06923E] bg-emerald-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="payment_method" value="otc" x-model="paymentMethod" class="mt-0.5 text-[#06923E] focus:ring-[#06923E]">
                            <div>
                                <span class="font-bold text-slate-900 block">Over-the-Counter (OTC)</span>
                                <span class="text-slate-500">Collect {{ $otcPercent }}% now. The remaining {{ round(100 - $otcPercent, 2) }}% is due at check-in.</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                               :class="paymentMethod === 'ewallet' ? 'border-[#06923E] bg-emerald-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="payment_method" value="ewallet" x-model="paymentMethod" class="mt-0.5 text-[#06923E] focus:ring-[#06923E]">
                            <div>
                                <span class="font-bold text-slate-900 block">E-Wallet (GCash / Maya)</span>
                                <span class="text-slate-500">100% full stay payment via transfer reference number.</span>
                            </div>
                        </label>
                    </div>

                    <div x-show="paymentMethod === 'ewallet'" x-cloak>
                        <label for="ref_number" class="block text-xs font-semibold text-slate-700 mb-1">E-Wallet Reference Number *</label>
                        <input id="ref_number" type="text" name="ref_number" value="{{ old('ref_number') }}"
                               :required="paymentMethod === 'ewallet'" :disabled="paymentMethod !== 'ewallet'"
                               placeholder="e.g. GCASH-84920144"
                               class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                    </div>
                </div>
            </form>
        </div>

        <!-- Live Billing Summary -->
        <div class="lg:col-span-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-6 space-y-4 sticky top-24">
                <h3 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100">Walk-in Billing Summary</h3>

                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Category</span>
                        <span class="font-bold text-slate-900" x-text="selectedCategory.name"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Available Units</span>
                        <span class="font-semibold text-slate-800" x-text="selectedCategory.available_units + ' available'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Nightly Rate</span>
                        <span class="font-semibold text-slate-900" x-text="formatPeso(selectedCategory.rate)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Duration</span>
                        <span class="font-semibold text-slate-900" x-text="nights + (nights === 1 ? ' Night' : ' Nights')"></span>
                    </div>
                    <hr class="border-slate-100 my-1">
                    <div class="flex justify-between text-sm font-bold text-slate-900">
                        <span>Total Stay Cost</span>
                        <span class="text-[#06923E]" x-text="formatPeso(totalCost)"></span>
                    </div>
                    <div class="flex justify-between text-emerald-700 font-semibold pt-1">
                        <span x-text="paymentMethod === 'ewallet' ? 'Due Now (100% E-Wallet)' : 'Deposit Due Now ({{ $otcPercent }}% OTC)'"></span>
                        <span x-text="formatPeso(amountPaidNow)"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Remaining Balance</span>
                        <span class="font-semibold" x-text="formatPeso(balanceDue)"></span>
                    </div>
                    <div class="pt-4 border-t border-slate-100 flex gap-3">
                        <button type="submit" form="walkInForm" class="flex-1 py-3 rounded-xl bg-[#06923E] hover:bg-[#057a34] text-white font-bold text-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="ri-key-2-line"></i> Record Walk-in Booking
                        </button>
                        <a href="{{ route('admin.reservations.index') }}" class="py-3 px-4 rounded-xl border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                            Cancel
                        </a>
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                    <strong>Policy Reminder:</strong> Walk-in bookings create a pending payment record to verify in <em>Payments Verification</em> before confirming and checking the guest in.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
