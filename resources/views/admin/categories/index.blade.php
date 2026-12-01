@extends('layouts.admin')

@section('page-subtitle', 'Room Categories & Rates')

@section('content')
@php
    $categoryStyles = [
        'single' => [
            'badgeClass'  => 'bg-slate-100 text-slate-700',
            'priceClass'  => 'text-[#06923E]',
            'buttonClass' => 'bg-slate-100 hover:bg-[#EDC92C] text-slate-800 hover:text-slate-950',
            'cardBorder'  => 'border-slate-200',
            'features'    => ['Single bed & Storage', 'Air-conditioned & Free WiFi', 'Flat Screen TV', 'Bathroom with Shower & Toiletries'],
        ],
        'double' => [
            'badgeClass'  => 'bg-slate-100 text-slate-700',
            'priceClass'  => 'text-[#06923E]',
            'buttonClass' => 'bg-slate-100 hover:bg-[#EDC92C] text-slate-800 hover:text-slate-950',
            'cardBorder'  => 'border-slate-200',
            'features'    => ['Double-bed & Ample Storage', 'Air-conditioned & Free WiFi', 'Flat Screen TV', 'Bathroom with Shower & Toiletries'],
        ],
        'family' => [
            'badgeClass'  => 'bg-emerald-50 text-[#06923E]',
            'priceClass'  => 'text-[#06923E]',
            'buttonClass' => 'bg-slate-100 hover:bg-[#EDC92C] text-slate-800 hover:text-slate-950',
            'cardBorder'  => 'border-slate-200',
            'features'    => ['2 Double-beds + 1 Single-large bed', 'Baby Crib included', 'Air-conditioned & Storage', 'Free WiFi & Flat Screen TV'],
        ],
        'deluxe' => [
            'badgeClass'  => 'bg-[#EDC92C]/30 text-amber-900',
            'priceClass'  => 'text-amber-600',
            'buttonClass' => 'bg-[#EDC92C] hover:bg-[#06923E] text-slate-950 hover:text-white',
            'cardBorder'  => 'border-2 border-[#EDC92C]',
            'features'    => ['2 Double-beds, 1 Double-large bed', 'Massage Chairs & Living Room', 'Balcony & Room Dividers', 'Fridge, Washer & Microwave'],
        ],
    ];
@endphp

<div class="space-y-6" x-data="{
    editingCategory: null,
    editRate: 0,
    editMaxGuest: 1,
    openEditor(cat) {
        this.editingCategory = cat;
        this.editRate = cat.rate;
        this.editMaxGuest = cat.maxGuest;
    }
}">
    @if (session('success'))
        <div role="status" class="bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-2xl p-4 text-xs flex items-center gap-2">
            <i class="ri-checkbox-circle-line text-lg text-[#06923E]"></i>
            <span class="font-semibold">{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Category Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        @forelse ($roomTypes as $type)
            @php
                $lower = strtolower($type->name);
                $slug = str_contains($lower, 'double') ? 'double'
                    : (str_contains($lower, 'family') ? 'family'
                    : (str_contains($lower, 'deluxe') || str_contains($lower, 'superior') || str_contains($lower, 'suite') ? 'deluxe' : 'single'));
                $style = $categoryStyles[$slug];
                $unitLabel = $slug === 'deluxe'
                    ? $type->rooms_count . ' VIP ' . Str::plural('Unit', $type->rooms_count)
                    : $type->rooms_count . ' ' . Str::plural('Unit', $type->rooms_count);
            @endphp
            <div class="{{ $style['cardBorder'] }} bg-white rounded-2xl border p-5 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="font-bold text-slate-900 text-base">{{ $type->name }}</h3>
                        <span class="{{ $style['badgeClass'] }} px-2 py-0.5 rounded-sm text-[10px] font-bold">
                            {{ $unitLabel }}
                        </span>
                    </div>
                    <div class="{{ $style['priceClass'] }} text-2xl font-extrabold mb-1">
                        ₱{{ number_format((float) $type->PricePerNight, 2) }}<span class="text-xs font-normal text-slate-400">/night</span>
                    </div>
                    <p class="text-[11px] font-semibold text-slate-500 mb-3">
                        Max Capacity: {{ $type->maxGuest }} {{ Str::plural('Guest', $type->maxGuest) }}
                    </p>
                    <ul class="text-xs space-y-1.5 text-slate-600 mb-5">
                        @foreach ($style['features'] as $feat)
                            <li class="flex items-start gap-1.5">
                                <i class="ri-check-line text-[#06923E] mt-0.5"></i>
                                <span>{{ $feat }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <button type="button"
                        @click="openEditor({
                            id: {{ $type->room_type_id }},
                            name: @js($type->name),
                            rate: {{ (float) $type->PricePerNight }},
                            maxGuest: {{ (int) $type->maxGuest }},
                            actionUrl: @js(route('admin.categories.update', $type))
                        })"
                        class="{{ $style['buttonClass'] }} w-full py-2.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    Edit Rate / Capacity
                </button>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-400">
                No room categories found.
            </div>
        @endforelse
    </div>

    <!-- Deposit & Cancellation Policy Breakdown Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-wrap items-end justify-between gap-4">
            <h3 class="font-bold text-slate-900 text-3xl pb-3 pl-4">Pricings</h3>
            <div class="flex flex-wrap items-end gap-4">
                <form method="POST" action="{{ route('admin.categories.deposit-rates.update') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PATCH')
                    <div class="grid gap-1">
                        <label for="otc_down_payment_percent" class="text-xs font-medium text-slate-700">OTC down payment (%)</label>
                        <input id="otc_down_payment_percent" name="otc_down_payment_percent" type="number" min="0.01" max="100" step="0.01" required
                            value="{{ old('otc_down_payment_percent', $otcChannel->downPaymentPercent()) }}"
                            class="w-28 rounded-xl border-slate-200 text-sm focus:border-[#06923E] focus:ring-[#06923E]">
                    </div>
                    <div class="grid gap-1">
                        <label for="ewallet_down_payment_percent" class="text-xs font-medium text-slate-700">E-Wallet down payment (%)</label>
                        <input id="ewallet_down_payment_percent" name="ewallet_down_payment_percent" type="number" min="0.01" max="100" step="0.01" required
                            value="{{ old('ewallet_down_payment_percent', $ewalletChannel->downPaymentPercent()) }}"
                            class="w-28 rounded-xl border-slate-200 text-sm focus:border-[#06923E] focus:ring-[#06923E]">
                    </div>
                    <button type="submit" class="rounded-xl bg-[#EDC92C] px-4 py-2 text-sm font-semibold text-white hover:bg-[#06923E] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#06923E] cursor-pointer">
                        Save Rates
                    </button>
                </form>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="py-3.5 px-5">Category</th>
                        <th class="py-3.5 px-5">Inventory</th>
                        <th class="py-3.5 px-5">Nightly Rate</th>
                        <th class="py-3.5 px-5">Max Guests</th>
                        <th class="py-3.5 px-5">{{ $otcChannel->downPaymentPercent() }}% OTC Deposit</th>
                        <th class="py-3.5 px-5">{{ $ewalletChannel->downPaymentPercent() }}% E-Wallet</th>
                        <th class="py-3.5 px-5">20% Cancel Fee</th>
                        <th class="py-3.5 px-5">80% Guest Refund</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($roomTypes as $type)
                        @php
                            $rate = (float) $type->PricePerNight;
                            $rateInCentavos = (int) round($rate * 100);
                            $otcDeposit = $otcChannel->calculateInitialChargeInCentavos($rateInCentavos) / 100;
                            $ewalletDeposit = $ewalletChannel->calculateInitialChargeInCentavos($rateInCentavos) / 100;
                            $cancelFee = round($otcDeposit * 0.2, 2);
                            $guestRefund = $otcDeposit - $cancelFee;
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3.5 px-5 font-bold text-slate-900">{{ $type->name }}</td>
                            <td class="py-3.5 px-5">{{ $type->rooms_count }} {{ Str::plural('Unit', $type->rooms_count) }}</td>
                            <td class="py-3.5 px-5 font-semibold">₱{{ number_format($rate, 2) }}</td>
                            <td class="py-3.5 px-5 font-bold text-slate-900">{{ $type->maxGuest }} {{ Str::plural('Guest', $type->maxGuest) }}</td>
                            <td class="py-3.5 px-5 text-[#06923E] font-semibold">₱{{ number_format($otcDeposit, 2) }}</td>
                            <td class="py-3.5 px-5 text-[#06923E] font-semibold">₱{{ number_format($ewalletDeposit, 2) }}</td>
                            <td class="py-3.5 px-5 text-rose-600">-₱{{ number_format($cancelFee, 2) }}</td>
                            <td class="py-3.5 px-5 font-bold text-slate-900">₱{{ number_format($guestRefund, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400">No room categories recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div x-show="editingCategory !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="editingCategory = null" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-900">Edit <span x-text="editingCategory?.name"></span></h3>
                <button type="button" @click="editingCategory = null" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="ri-close-line text-xl"></i></button>
            </div>
            <form :action="'{{ url('/admin/categories') }}/' + editingCategory?.id" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label for="PricePerNight" class="block text-xs font-semibold text-slate-700 mb-1">Nightly Rate (₱)</label>
                    <input id="PricePerNight" type="number" step="0.01" min="100" max="999999" name="PricePerNight" x-model="editRate" required
                           class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                </div>
                <div>
                    <label for="maxGuest" class="block text-xs font-semibold text-slate-700 mb-1">Max Guests</label>
                    <input id="maxGuest" type="number" min="1" max="20" name="maxGuest" x-model="editMaxGuest" required
                           class="w-full text-sm rounded-xl border-slate-200 focus:ring-[#EDC92C] focus:border-[#EDC92C]">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="editingCategory = null" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 cursor-pointer">Cancel</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-xl bg-[#06923E] hover:bg-[#057a34] text-white text-xs font-bold cursor-pointer">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
