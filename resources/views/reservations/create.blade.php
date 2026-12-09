@extends('layouts.hotel')

@section('reservation-create')
@include('components.navbar2')

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-25 pb-15" x-data="{
    roomType: @js(old('room_type', request('room_type', 'single'))),
    checkIn: @js(old('check_in', request('check_in', date('Y-m-d')))),
    checkOut: @js(old('check_out', request('check_out', date('Y-m-d', strtotime('+1 day'))))),
    paymentMethod: @js(old('payment_method', 'otc')),
    otcPercent: @js($otcPercent ?? 50),
    ewalletPercent: @js($ewalletPercent ?? 100),
    rates: @js($rates ?? ['single' => 999, 'double' => 1999, 'family' => 2999, 'deluxe' => 4999]),
    get price() {
        return this.rates[this.roomType] || 999;
    },
    get nights() {
        const start = new Date(this.checkIn);
        const end = new Date(this.checkOut);
        const diffTime = end - start;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        return diffDays > 0 ? diffDays : 1;
    },
    get totalCost() {
        return this.price * this.nights;
    },
    depositFor(percent) {
        const totalInCentavos = Math.round(this.totalCost * 100);
        const hundredthsOfPercent = Math.round(percent * 100);
        return Math.round(totalInCentavos * hundredthsOfPercent / 10000) / 100;
    },
    get otcDeposit() {
        return this.depositFor(this.otcPercent);
    },
    get otcRemaining() {
        return (Math.round(this.totalCost * 100) - Math.round(this.otcDeposit * 100)) / 100;
    },
    get ewalletDeposit() {
        return this.depositFor(this.ewalletPercent);
    },
    get ewalletRemaining() {
        return (Math.round(this.totalCost * 100) - Math.round(this.ewalletDeposit * 100)) / 100;
    }
}">
    <!-- Header -->
    <div class="mb-8">
        <a href="{{ route('rooms.index') }}" class="text-xs font-semibold text-[#EDC92C] hover:underline inline-flex items-center gap-1 mb-2">
            &larr; Back to Rooms
        </a>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mb-2">Complete Reservation!</h1>
        <p class="text-base text-slate-500 tracking-tight">Just fill in the (*) required info, and you're all set!</p>
    </div>

    <!-- Booking Form Wrapping Both Columns -->
    <form id="reservation-form" action="{{ route('reservations.store') }}" method="POST">
        @csrf
        <input type="hidden" name="quoted_otc_percent" value="{{ $otcPercent ?? 50 }}">
        <input type="hidden" name="quoted_ewallet_percent" value="{{ $ewalletPercent ?? 100 }}">
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        @if (session('booking_status'))
            <p role="status">{{ session('booking_status') }}</p>
        @endif
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Form Column (8 cols) -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Step 1: Guest Information -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs mb-3">
                    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-[#EDC92C] text-white font-bold text-xs flex items-center justify-center">1</span>
                        <h3 class="text-lg font-bold text-slate-900">Guest Information</h3>
                        <span class="text-xs text-slate-400 ml-auto">*Fill up all (*) required details</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
                            <input type="text" name="first_name" required value="{{ old('first_name', auth()->user()?->first_name) }}" class="w-full text-sm rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
                            <input type="text" name="last_name" required value="{{ old('last_name', auth()->user()?->last_name) }}" class="w-full text-sm rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address (For E-Receipt) *</label>
                            <input type="email" name="email" required value="{{ old('email', auth()->user()?->email) }}" class="w-full text-sm rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number *</label>
                            <input type="tel" name="phone_number" required value="{{ old('phone_number', auth()->user()?->phone) }}" placeholder="e.g. 09171234567" class="w-full text-sm rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                </div>

                <!-- Step 2: Stay Dates & Room Selection -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs mb-3">
                    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-[#EDC92C] text-white font-bold text-xs flex items-center justify-center">2</span>
                        <h3 class="text-lg font-bold text-slate-900">Stay Dates</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Check-in Date *</label>
                            <input type="date" name="check_in" min="{{ date('Y-m-d') }}" x-model="checkIn" required class="w-full text-sm rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Check-out Date *</label>
                            <input type="date" name="check_out" :min="checkIn" x-model="checkOut" required class="w-full text-sm rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                    <!-- Hidden field to pass room type -->
                    <input type="hidden" name="room_type" :value="roomType">
                </div>

                <!-- Step 3: Payment Method Selection -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs mb-3">
                    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 rounded-full bg-[#EDC92C] text-white font-bold text-xs flex items-center justify-center">3</span>
                        <h3 class="text-lg font-bold text-slate-900">Payment Option</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                        <!-- OTC Option -->
                        <label :class="paymentMethod === 'otc' ? 'border-[#EDC92C] bg-[#EDC92C]/10' : 'border-slate-200'" class="p-4 rounded-xl border-2 cursor-pointer flex items-start gap-3 transition">
                            <input type="radio" name="payment_method" value="otc" x-model="paymentMethod" class="mt-1 text-[#EDC92C] focus:ring-[#EDC92C]">
                            <div>
                                <span class="block text-sm font-bold text-black">Over The Counter (OTC)</span>
                                <span class="block text-xs text-[#06923E] font-semibold mt-0.5">Pay {{ $otcPercent }}% (₱<span x-text="otcDeposit.toFixed(2)"></span>) at the counter.</span>
                                <p class="text-xs text-slate-500 mt-1">The remaining {{ round(100 - $otcPercent, 2) }}% (₱<span x-text="otcRemaining.toFixed(2)"></span>) is due at check-in.</p>
                            </div>
                        </label>

                        <!-- E-Wallet Option -->
                        <label :class="paymentMethod === 'ewallet' ? 'border-[#EDC92C] bg-[#EDC92C]/10' : 'border-slate-200'" class="p-4 rounded-xl border-2 cursor-pointer flex items-start gap-3 transition">
                            <input type="radio" name="payment_method" value="ewallet" x-model="paymentMethod" class="mt-1 text-[#EDC92C] focus:ring-[#EDC92C]">
                            <div>
                                <span class="block text-sm font-bold text-black">E-Wallet (GCash / Maya QR)</span>
                                <span class="block text-xs text-[#06923E] font-semibold mt-0.5">Pay {{ $ewalletPercent ?? 100 }}% (₱<span x-text="ewalletDeposit.toFixed(2)"></span>) via online wallet QR.</span>
                                @if (($ewalletPercent ?? 100) < 100)
                                    <p class="text-xs text-slate-500 mt-1">The remaining {{ round(100 - ($ewalletPercent ?? 100), 2) }}% (₱<span x-text="ewalletRemaining.toFixed(2)"></span>) is due at check-in.</p>
                                @else
                                    <p class="text-xs text-slate-500 mt-1">Submit your reference for verification.</p>
                                @endif
                            </div>
                        </label>
                    </div>

                    <!-- E-Wallet QR Display Section -->
                    <div x-show="paymentMethod === 'ewallet'" class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row items-center gap-6">
                        <div class="w-36 h-36 bg-white p-2 rounded-xl border border-slate-200 flex flex-col items-center justify-center shrink-0 shadow-2xs">
                            <img 
                                src="{{ asset('images/imagined-hotel-qr.jpg')}}"
                                alt="ImaginedHotel QR"
                                class="w-full h-full object-contain"
                            />
                        </div>
                        <div class="space-y-2">
                            <h4 class="text-sm font-bold text-slate-900">Scan QR via GCash or Maya App</h4>
                            <p class="text-xs text-slate-500">Account Name: <strong>ImaginedHotel</strong></p>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Enter Payment Reference Number</label>
                                <input type="text" name="ref_number" placeholder="e.g. 10023491823" class="w-full text-sm rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Terms & Cancellation Policy Notice -->
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs mb-6 flex items-start gap-3">
                    <i class="ri-alert-line text-amber-600 text-lg shrink-0 mt-0.5"></i>
                    <div>
                        <strong class="font-semibold block mb-0.5">Hotel Cancellation Policy Notice:</strong>
                        If you choose to cancel this reservation later, <strong>20% of the paid deposit will be deducted</strong> as an administrative processing fee, returning 80% to you.
                    </div>
                </div>
            </div>

            <!-- Sticky Booking Summary Sidebar (4 cols) -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs top-24 sticky">
                    <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-100 mb-4">Reservation Summary</h3>

                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Selected Room</span>
                            <span class="font-semibold text-slate-900 uppercase" x-text="roomType + ' Room'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nightly Rate</span>
                            <span class="font-semibold text-slate-900">₱<span x-text="price"></span></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Duration</span>
                            <span class="font-semibold text-slate-900"><span x-text="nights"></span> Night(s)</span>
                        </div>

                        <div x-show="paymentMethod === 'otc' || ewalletPercent < 100" class="space-y-1.5 pt-2 border-t border-slate-100">
                            <div class="flex justify-between text-xs text-emerald-700 font-semibold">
                                <span x-text="(paymentMethod === 'ewallet' ? ewalletPercent : otcPercent) + '% Down payment'"></span>
                                <span>₱<span x-text="(paymentMethod === 'ewallet' ? ewalletDeposit : otcDeposit).toFixed(2)"></span></span>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Balance Due at Check-in</span>
                                <span>₱<span x-text="(paymentMethod === 'ewallet' ? ewalletRemaining : otcRemaining).toFixed(2)"></span></span>
                            </div>
                        </div>

                        <hr class="border-slate-100 my-2">
                        <div class="flex justify-between text-sm font-bold text-slate-900">
                            <span>Total Stay Cost</span>
                            <span class="text-[#EDC92C] font-bold">₱<span x-text="totalCost"></span></span>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 w-full pt-6">
                        <button type="submit" form="reservation-form" class="flex-1 h-11 rounded-xl bg-[#EDC92C] hover:bg-[#06923E] text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="ri-check-line"></i> {{ auth()->check() ? 'Confirm reservation' : 'Pay as Guest' }}
                        </button>

                        @guest
                        <a href="{{ route('login', ['checkout' => 1, 'room_type' => request('room_type', 'single')]) }}" class="flex-1 h-11 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm transition flex items-center justify-center gap-1.5">
                            <i class="ri-user-line"></i> Sign In
                        </a>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
