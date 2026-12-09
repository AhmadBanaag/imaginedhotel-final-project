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
        $this->guardDownPaymentPercent($downPaymentPercent, self::METHOD_NAME);
    }

    public function code(): string
    {
        return 'otc';
    }

    public function calculateInitialChargeInCentavos(int $totalInCentavos): int
    {
        return $this->calculatePercentageChargeInCentavos($totalInCentavos);
    }

    public function resolveReference(?string $reference): ?string
    {
        return null;
    }
}
