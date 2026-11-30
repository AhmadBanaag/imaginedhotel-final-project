@extends('layouts.admin')
@section('page-subtitle', 'Reservations Desk')
@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach([['Total bookings', $counts->sum(), 'text-slate-900'], ['Pending', $counts->get('pending', 0), 'text-amber-700'], ['Confirmed', $counts->get('confirmed', 0), 'text-blue-700'], ['Cancelled', $counts->get('cancelled', 0), 'text-rose-700']] as [$label, $value, $color])
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $label }}</p><p class="mt-1 text-xl font-semibold {{ $color }}">{{ $value }}</p></div>
        @endforeach
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="booking-filters">
        <h1 id="booking-filters" class="text-xl font-semibold text-slate-900">All Bookings</h1>
        <form method="GET" action="{{ route('admin.reservations.index') }}" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-[2fr_220px_auto]">
            <label class="sr-only" for="search">Search reservations</label>
            <input id="search" name="search" value="{{ request('search') }}" placeholder="Search code, guest, or room" class="rounded-xl border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
            <label class="sr-only" for="status">Filter by status</label>
            <select id="status" name="status" class="rounded-xl border-slate-300 text-sm capitalize focus:border-emerald-600 focus:ring-emerald-600">
                <option value="">All statuses</option>
                @foreach($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }} ({{ $counts->get($status, 0) }})</option>@endforeach
            </select>
            <div class="flex items-center gap-2">
                <button class="rounded-xl bg-[#EDC92C] px-3 py-2 text-sm font-semibold text-white transition duration-300 hover:bg-[#06923E] focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 active:scale-[0.98]">Apply filters</button>
                <a href="{{ route('admin.reservations.create') }}" class="rounded-xl bg-[#EDC92C] px-3 py-2 text-sm font-semibold text-white transition duration-300 hover:bg-[#06923E] focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 active:scale-[0.98]">Book a Room</a>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Saved reservations">
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-slate-600"><tr><th class="px-5 py-4">Code</th><th class="px-5 py-4">Guest</th><th class="px-5 py-4">Room</th><th class="px-5 py-4">Stay dates</th><th class="px-5 py-4">Payment</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($bookings as $booking)
                    @php $payment = $booking->payments->where('type', 'payment')->first(); @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-4 font-mono font-semibold text-emerald-700">{{ $booking->reservation_code }}</td>
                        <td class="px-5 py-4"><span class="font-medium text-slate-900">{{ $booking->guest->first_name }} {{ $booking->guest->last_name }}</span><span class="block text-xs text-slate-500">{{ $booking->guest->email }}</span></td>
                        <td class="px-5 py-4">{{ $booking->room->room_number }}<span class="block text-xs text-slate-500">{{ $booking->room->roomType->name }}</span></td>
                        <td class="px-5 py-4">{{ \Illuminate\Support\Carbon::parse($booking->check_in_date)->format('M j, Y') }}<span class="block text-xs text-slate-500">to {{ \Illuminate\Support\Carbon::parse($booking->check_out_date)->format('M j, Y') }}</span></td>
                        <td class="px-5 py-4">{{ $payment?->paymentMethod?->name ?? 'None' }}<span class="block text-xs capitalize text-slate-500">{{ $payment?->status ?? 'not recorded' }}</span></td>
                        <td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold capitalize">{{ str_replace('_', ' ', $booking->status) }}</span></td>
                        <td class="px-5 py-4 text-right"><a href="{{ route('admin.reservations.show', $booking) }}" class="rounded-lg bg-[#EDC92C] px-3 py-2 text-xs font-semibold text-slate-950 transition duration-300 hover:bg-[#06923E] hover:text-white focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">Manage</a></td>
                    </tr>
                @empty<tr><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">No saved reservations match these filters.</td></tr>@endforelse
            </tbody>
        </table></div>
        @if($bookings->hasPages())<div class="border-t border-slate-200 p-4">{{ $bookings->links() }}</div>@endif
    </section>
</div>
@endsection
