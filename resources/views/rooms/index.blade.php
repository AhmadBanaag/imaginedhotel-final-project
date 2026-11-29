@extends('layouts.hotel')

@section('rooms')
@include('components.navbar2')
<section class="pt-34">
    @include('components.search-widget')
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-9 pb-1">
    <section class="pb-10 pt-1 max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
        <!-- Header & Reset Link -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Available Rooms</h1>
                <p class="text-slate-500 text-sm mt-1">
                    @if ($hasActiveFilters && !$searchError)
                        Showing {{ $categories->sum('available_units') }} available {{ Str::plural('unit', $categories->sum('available_units')) }}
                        for {{ $nights }} {{ Str::plural('night', $nights) }}
                        ({{ \Carbon\CarbonImmutable::parse($filters['check_in'])->format('M d') }} – {{ \Carbon\CarbonImmutable::parse($filters['check_out'])->format('M d, Y') }}).
                    @else
                        Select from our best rooms in ImaginedHotel.
                    @endif
                </p>
            </div>

            @if ($hasActiveFilters)
                <a href="{{ route('rooms.index') }}" class="text-xs font-semibold text-[#06923E] hover:underline">
                    Clear search filters &times;
                </a>
            @endif
        </div>

        @if ($searchError)
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
                {{ $searchError }}
            </div>
        @endif

        <!-- Room Results Grid -->
               <!-- Room Results Grid (Dashboard Card Layout) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse ($categories as $category)
                @php
                    $roomImages = [
                        'single' => 'single-bed-room.jpg',
                        'double' => 'double-bed-room.jpg',
                        'family' => 'family-room.jpg',
                        'deluxe' => 'deluxe-room-1.webp',
                    ];
                    $imageName = $roomImages[$category['slug']] ?? 'single-bed-room.jpg';
                @endphp

                <div class="bg-white rounded-2xl {{ $category['is_vip'] ? 'border-2 border-amber-300 shadow-xs' : 'border border-slate-200 shadow-xs' }} hover:shadow-xl transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between overflow-hidden group">

                    <!-- 1. Image Header with Floating Badges -->
                    <div class="h-48 bg-slate-200 relative overflow-hidden">
                        <img src="{{ Vite::asset('resources/assets/images/rooms/' . $imageName) }}"
                             alt="{{ $category['name'] }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">

                        @if ($category['is_vip'])
                            <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#EDC92C] text-slate-950 shadow-sm uppercase">
                                VIP Suite
                            </span>
                        @endif

                        <!-- Price Badge (Top Right) -->
                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-xs font-bold {{ $category['is_vip'] ? 'bg-[#EDC92C] text-slate-950' : 'bg-[#06923E] text-white' }} shadow-sm">
                            ₱{{ number_format($category['rate'], 0) }}<span class="text-[10px] font-normal">/night</span>
                        </span>
                    </div>

                    <!-- 2. Room Details -->
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <h3 class="text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
                                {{ $category['name'] }}
                            </h3>

                            <span class="shrink-0 text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                {{ $category['available_units'] }} {{ Str::plural('Unit', $category['available_units']) }} Available
                            </span>
                        </div>

                        <p class="text-xs text-slate-500 mb-3">{{ $category['description'] }}</p>

                        <p class="text-xs text-slate-500 mb-3 flex items-center gap-1.5">
                            <i class="ri-user-line text-slate-400"></i>
                            Max Guests: {{ $category['max_guest'] }}
                        </p>

                        <div class="flex flex-wrap gap-1.5 mt-auto text-[11px]">
                            @foreach ($category['amenities'] as $amenity)
                                <span class="px-2 py-0.5 {{ $category['is_vip'] && $loop->first ? 'bg-amber-50 text-amber-700 font-medium' : 'bg-slate-100 text-slate-600' }} rounded-sm">
                                    {{ $amenity }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- 3. Card Footer & Action Button -->
                    <div class="p-4 bg-slate-50/75 border-t border-slate-100">
                        <a href="{{ route('reservations.create', ['room_type' => $category['slug'], 'check_in' => $filters['check_in'], 'check_out' => $filters['check_out']]) }}"
                           class="block w-full text-center px-3 py-2 rounded-lg text-xs font-semibold {{ $category['is_vip'] ? 'bg-[#EDC92C] hover:bg-[#e0bc24] text-slate-950 font-bold' : 'bg-[#06923E] hover:bg-[#057a34] text-white' }} transition">
                            Reserve for ₱{{ number_format($category['rate'], 0) }} &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white p-10 rounded-2xl border border-slate-200 text-center text-slate-500">
                    <i class="ri-hotel-line text-4xl text-slate-300 mb-2 block"></i>
                    <p class="text-sm font-semibold">No room available</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection