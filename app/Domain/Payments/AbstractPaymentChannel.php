<?php

namespace App\Domain\Payments;

use InvalidArgumentException;

abstract class AbstractPaymentChannel implements PaymentChannelInterface
{
    protected string $methodName;

    protected float $downPaymentPercent;

    public function methodName(): string
    {
        return $this->methodName;
    }

    public function downPaymentPercent(): float
    {
        return $this->downPaymentPercent;
    }

    protected function guardDownPaymentPercent(float $downPaymentPercent, string $channelLabel): void
    {
        if (! is_finite($downPaymentPercent) || $downPaymentPercent < 0.01 || $downPaymentPercent > 100) {
            throw new InvalidArgumentException("The {$channelLabel} down payment must be between 0.01% and 100%.");
        }
    }

    protected function calculatePercentageChargeInCentavos(int $totalInCentavos): int
    {
        $this->guardPositiveTotal($totalInCentavos);

        $hundredthsOfPercent = (int) round($this->downPaymentPercent * 100);

        return intdiv($totalInCentavos * $hundredthsOfPercent + 5000, 10000);
    }

    protected function guardPositiveTotal(int $totalInCentavos): void
    {
        if ($totalInCentavos <= 0) {
            throw new InvalidArgumentException('Reservation total must be positive.');
        }
    }
}
