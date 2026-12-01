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

    protected function guardPositiveTotal(int $totalInCentavos): void
    {
        if ($totalInCentavos <= 0) {
            throw new InvalidArgumentException('Reservation total must be positive.');
        }
    }
}
