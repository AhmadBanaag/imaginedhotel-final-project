<?php

namespace App\Services;

use App\Domain\Billing\StayQuote;
use App\Domain\Payments\EwalletPaymentChannel;
use App\Domain\Payments\OtcPaymentChannel;
use App\Domain\Payments\PaymentChannelInterface;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PaymentService
{
    public function resolveChannel(string $method): PaymentChannelInterface
    {
        return match (strtolower(trim($method))) {
            'otc' => new OtcPaymentChannel($this->otcDownPaymentPercent()),
            'ewallet', 'e-wallet' => new EwalletPaymentChannel,
            default => throw new InvalidArgumentException("Unsupported payment method [{$method}]."),
        };
    }

    public function otcDownPaymentPercent(): float
    {
        $percent = PaymentMethod::where('name', OtcPaymentChannel::METHOD_NAME)->value('down_payment_percent');

        return (float) ($percent ?? OtcPaymentChannel::DEFAULT_DOWN_PAYMENT_PERCENT);
    }

    public function recordPending(Reservation $reservation, string $method, ?string $reference, ?float $quotedOtcPercent = null): void
    {
        $channel = $this->resolveChannel($method);

        if ($channel instanceof OtcPaymentChannel && $quotedOtcPercent !== null && $quotedOtcPercent !== $channel->downPaymentPercent()) {
            throw ValidationException::withMessages([
                'payment_method' => 'The OTC down payment changed. Review the updated amount and submit again.',
            ]);
        }

        $paymentMethod = PaymentMethod::firstOrCreate(
            ['name' => $channel->methodName()],
            ['down_payment_percent' => $channel->downPaymentPercent()]
        );

        $total = (int) round($reservation->total_amount * 100);

        $payment = new Payment;
        $payment->paymentMethod()->associate($paymentMethod);
        $payment->amount = $channel->calculateInitialChargeInCentavos($total) / 100;
        $payment->reference_number = $channel->resolveReference($reference);
        $reservation->payments()->save($payment);
    }

    public function calculateOtcDepositInCentavos(int $totalInCentavos): int
    {
        return $this->resolveChannel('otc')->calculateInitialChargeInCentavos($totalInCentavos);
    }

    public function refundAmounts(iterable $payments): array
    {
        $amounts = [];
        $paid = 0;
        $allocated = 0;
        foreach ($payments as $payment) {
            if ($payment->type === 'payment' && $payment->status === 'verified') {
                $paid += (int) round($payment->amount * 100);
                $total = $this->calculateRefundInCentavos($paid);
                $amounts[$payment->id] = $total - $allocated;
                $allocated = $total;
            }
        }

        return $amounts;
    }

    public function calculateRefundInCentavos(int $paidInCentavos): int
    {
        return StayQuote::calculate80PercentRefundInCentavos($paidInCentavos);
    }
}
