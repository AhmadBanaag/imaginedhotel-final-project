<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $roomTypes = RoomType::withCount('rooms')
            ->orderBy('PricePerNight')
            ->get();

        return view('admin.categories.index', compact('roomTypes'));
    }

    public function update(Request $request, RoomType $roomType): RedirectResponse
    {
        $validated = $request->validate([
            'PricePerNight' => ['required', 'numeric', 'min:100', 'max:999999'],
            'maxGuest'      => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $oldValues = [
            'PricePerNight' => (float) $roomType->PricePerNight,
            'maxGuest'      => (int) $roomType->maxGuest,
        ];

        $roomType->update($validated);

        AuditLogService::record(
            actionType: 'CATEGORY_RATE_UPDATED',
            details: "Updated {$roomType->name} rate to ₱" . number_format((float) $roomType->PricePerNight, 2) . " (max {$roomType->maxGuest} guests)",
            auditable: $roomType,
            oldValues: $oldValues,
            newValues: [
                'PricePerNight' => (float) $roomType->PricePerNight,
                'maxGuest'      => (int) $roomType->maxGuest,
            ],
        );

        return redirect()->route('admin.categories.index')
            ->with('success', "{$roomType->name} rate and capacity updated.");
    }
}