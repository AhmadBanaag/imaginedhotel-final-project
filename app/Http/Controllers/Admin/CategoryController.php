<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Payments\OtcPaymentChannel;
use App\Domain\Payments\EwalletPaymentChannel;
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
        $ewalletChannel = $payments->resolveChannel('ewallet');

        return view('admin.categories.index', compact('roomTypes', 'otcChannel', 'ewalletChannel'));
    }

    public function updateDepositRates(Request $request): RedirectResponse
    {
        $rateRules = ['required', 'numeric', 'decimal:0,2', 'between:0.01,100'];
        $validated = $request->validate([
            'otc_down_payment_percent' => $rateRules,
            'ewallet_down_payment_percent' => $rateRules,
        ]);

        foreach ([
            OtcPaymentChannel::METHOD_NAME => $validated['otc_down_payment_percent'],
            EwalletPaymentChannel::METHOD_NAME => $validated['ewallet_down_payment_percent'],
        ] as $methodName => $percent) {
            PaymentMethod::updateOrCreate(['name' => $methodName], ['down_payment_percent' => $percent]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Deposit rates updated.');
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
