<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function invoice(Payment $payment): View
    {
        Gate::authorize('verify-payments');
        abort_unless($payment->type === 'payment' && $payment->status === 'verified', 404);
        $payment->load(['paymentMethod', 'reservation.guest', 'reservation.room.roomType', 'reservation.payments']);

        return view('admin.payments.invoice', compact('payment'));
    }
}
