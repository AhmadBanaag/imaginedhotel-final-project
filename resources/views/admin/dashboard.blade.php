@extends('layouts.admin')

@section('page-subtitle', 'Dashboard')

@section('dashboard')
<div class="space-y-6">
    <!-- Top KPI Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Card 1: Total Rooms -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Rooms</span>
                <span class="text-2xl font-bold text-slate-900 mt-1 block">{{ $rooms->count() }} Rooms</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gray-400/10 text-black flex items-center justify-center text-2xl shrink-0">
                <i class="ri-hotel-bed-line"></i>
            </div>
        </div>

        <!-- Card 2: Available Rooms -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Available Rooms</span>
                <span class="text-2xl font-bold text-emerald-600 mt-1 block">{{ $rooms->where('status', 'available')->count() }} Rooms</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl shrink-0">
                <i class="ri-checkbox-circle-line"></i>
            </div>
        </div>

        <!-- Card 3: Booked / Occupied -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Booked Rooms</span>
                <span class="text-2xl font-bold text-blue-600 mt-1 block">{{ $rooms->where('status', 'booked')->count() }} Rooms</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-600/10 text-blue-600 flex items-center justify-center text-2xl shrink-0">
                <i class="ri-user-shared-line"></i>
            </div>
        </div>

        <!-- Card 4: Maintenance / Unavailable -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Unavailable Rooms</span>
                <span class="text-2xl font-bold text-red-500 mt-1 block">{{ $rooms->where('status', 'unavailable')->count() }} Rooms</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-red-50 text-red-500 flex items-center justify-center text-2xl shrink-0">
                <i class="ri-tools-line"></i>
            </div>
        </div>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">

        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Scheduled Arrivals &amp; Stay Status</h3>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                            <th class="py-3.5 px-5">Code</th>
                            <th class="py-3.5 px-5">Guest Name</th>
                            <th class="py-3.5 px-5">Room Category &amp; No.</th>
                            <th class="py-3.5 px-5">Check-in Date</th>
                            <th class="py-3.5 px-5">Check-out Date</th>
                            <th class="py-3.5 px-5">Payment / Balance</th>
                            <th class="py-3.5 px-5">Stay Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($reservations as $booking)
                            @php
                                $payment = $booking->payments->where('type', 'payment')->first();
                                $verifiedTotal = $booking->payments->where('type', 'payment')->where('status', 'verified')->sum('amount');
                                $balance = max(0, (float) $booking->total_amount - $verifiedTotal);
                            @endphp
                            <tr class="transition hover:bg-slate-50">
                                <td class="px-5 py-4"><a href="{{ route('admin.reservations.show', $booking) }}" class="font-mono font-semibold text-emerald-700 hover:underline">{{ $booking->reservation_code }}</a></td>
                                <td class="px-5 py-4 font-medium text-slate-900">{{ $booking->guest->first_name }} {{ $booking->guest->last_name }}</td>
                                <td class="px-5 py-4">{{ $booking->room->roomType->name }}<span class="block text-xs text-slate-500">{{ $booking->room->room_number }}</span></td>
                                <td class="px-5 py-4">{{ \Illuminate\Support\Carbon::parse($booking->check_in_date)->format('M j, Y') }}</td>
                                <td class="px-5 py-4">{{ \Illuminate\Support\Carbon::parse($booking->check_out_date)->format('M j, Y') }}</td>
                                <td class="px-5 py-4"><span class="font-medium text-slate-900">{{ $payment?->paymentMethod?->name ?? 'No payment' }} · <span class="capitalize">{{ $payment?->status ?? 'not recorded' }}</span></span><span class="block text-xs text-slate-500">Verified ₱{{ number_format($verifiedTotal, 2) }} · Balance ₱{{ number_format($balance, 2) }}</span></td>
                                <td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold capitalize text-slate-700">{{ str_replace('_', ' ', $booking->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">No reservations have been recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <figure id="daily-views" class="scroll-mt-24 min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <figcaption class="text-sm font-bold text-slate-900">{{ $days === 7 ? 'Daily website views' : 'Website views' }}</figcaption>
            <form action="{{ route('admin.dashboard') }}#daily-views" method="get" class="mt-2 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs text-slate-500">Philippine time</span>
                <select aria-label="Website views date range" name="days" onchange="this.form.requestSubmit()"
                    class="rounded-lg border-slate-300 py-1 pl-2 pr-8 text-xs text-slate-700">
                    @foreach ($ranges as $length => $label)
                        <option value="{{ $length }}" @selected($days === $length)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit">Apply</button></noscript>
            </form>
            @php($peak = max(1, max($viewTotals)))
            <ol class="mt-5 space-y-2">
                @foreach ($viewTotals as $date => $views)
                    <li class="flex items-center gap-3 text-xs tabular-nums">
                        <span class="shrink-0 text-slate-600 {{ $days === 7 ? 'w-12' : 'w-28' }}">{{ $date }}</span>
                        <span aria-hidden="true" class="h-2 grow overflow-hidden rounded-full bg-slate-100">
                            <span class="block h-full rounded-full bg-[#06923E]" style="width: {{ 100 * $views / $peak }}%"></span>
                        </span>
                        <span class="font-semibold text-slate-900">{{ number_format($views) }}</span>
                    </li>
                @endforeach
            </ol>
        </figure>
    </div>
</div>
@endsection
