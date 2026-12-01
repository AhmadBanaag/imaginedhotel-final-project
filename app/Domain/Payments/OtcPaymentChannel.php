<?php

namespace App\Domain\Payments;

use InvalidArgumentException;

class OtcPaymentChannel extends AbstractPaymentChannel
{
    public const METHOD_NAME = 'OTC';

    public const DEFAULT_DOWN_PAYMENT_PERCENT = 50;

    protected string $methodName = self::METHOD_NAME;

    public function __construct(protected float $downPaymentPercent = self::DEFAULT_DOWN_PAYMENT_PERCENT)
    {
        if (! is_finite($downPaymentPercent) || $downPaymentPercent < 0.01 || $downPaymentPercent > 100) {
            throw new InvalidArgumentException('The OTC down payment must be between 0.01% and 100%.');
        }
    }

    public function code(): string
    {
        return 'otc';
    }

    public function calculateInitialChargeInCentavos(int $totalInCentavos): int
    {
        $this->guardPositiveTotal($totalInCentavos);

        $hundredthsOfPercent = (int) round($this->downPaymentPercent * 100);

        return intdiv($totalInCentavos * $hundredthsOfPercent + 5000, 10000);
    }

    public function resolveReference(?string $reference): ?string
    {
        return null;
    }
}
