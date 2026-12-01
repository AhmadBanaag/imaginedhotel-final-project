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
            'ewallet', 'e-wallet' => new EwalletPaymentChannel($this->ewalletDownPaymentPercent()),
            default => throw new InvalidArgumentException("Unsupported payment method [{$method}]."),
        };
    }

    public function otcDownPaymentPercent(): float
    {
        return $this->configuredDownPaymentPercent(
            OtcPaymentChannel::METHOD_NAME,
            OtcPaymentChannel::DEFAULT_DOWN_PAYMENT_PERCENT
        );
    }

    public function ewalletDownPaymentPercent(): float
    {
        return $this->configuredDownPaymentPercent(
            EwalletPaymentChannel::METHOD_NAME,
            EwalletPaymentChannel::DEFAULT_DOWN_PAYMENT_PERCENT
        );
    }

    private function configuredDownPaymentPercent(string $methodName, float $default): float
    {
        $percent = PaymentMethod::where('name', $methodName)->value('down_payment_percent');

        return (float) ($percent ?? $default);
    }

    public function recordPending(
        Reservation $reservation,
        string $method,
        ?string $reference,
        ?float $quotedOtcPercent = null,
        ?float $quotedEwalletPercent = null,
    ): void {
        $channel = $this->resolveChannel($method);

        $quotedPercent = match (true) {
            $channel instanceof OtcPaymentChannel => $quotedOtcPercent,
            $channel instanceof EwalletPaymentChannel => $quotedEwalletPercent,
            default => null,
        };

        if ($quotedPercent !== null && $quotedPercent !== $channel->downPaymentPercent()) {
            throw ValidationException::withMessages([
                'payment_method' => "The {$channel->methodName()} down payment changed. Review the updated amount and submit again.",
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
