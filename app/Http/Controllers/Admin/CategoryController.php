<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Payments\OtcPaymentChannel;
use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\RoomType;
use App\Services\AuditLogService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(PaymentService $payments): View
    {
        $roomTypes = RoomType::withCount('rooms')
            ->orderBy('PricePerNight')
            ->get();

        $otcChannel = $payments->resolveChannel('otc');

        return view('admin.categories.index', compact('roomTypes', 'otcChannel'));
    }

    public function updateOtcDeposit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'down_payment_percent' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,100'],
        ]);

        PaymentMethod::updateOrCreate(['name' => OtcPaymentChannel::METHOD_NAME], $validated);

        return redirect()->route('admin.categories.index')->with('success', 'OTC down payment updated.');
    }

    public function update(Request $request, RoomType $roomType): RedirectResponse
    {
        $validated = $request->validate([
            'PricePerNight' => ['required', 'numeric', 'min:100', 'max:999999'],
            'maxGuest' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $oldValues = [
            'PricePerNight' => (float) $roomType->PricePerNight,
            'maxGuest' => (int) $roomType->maxGuest,
        ];

        $roomType->update($validated);

        AuditLogService::record(
            actionType: 'CATEGORY_RATE_UPDATED',
            details: "Updated {$roomType->name} rate to ₱".number_format((float) $roomType->PricePerNight, 2)." (max {$roomType->maxGuest} guests)",
            auditable: $roomType,
            oldValues: $oldValues,
            newValues: [
                'PricePerNight' => (float) $roomType->PricePerNight,
                'maxGuest' => (int) $roomType->maxGuest,
            ],
        );

        return redirect()->route('admin.categories.index')
            ->with('success', "{$roomType->name} rate and capacity updated.");
    }
}
