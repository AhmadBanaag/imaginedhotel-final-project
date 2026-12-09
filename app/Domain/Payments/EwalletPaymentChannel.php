<?php

namespace App\Domain\Payments;

use InvalidArgumentException;

class EwalletPaymentChannel extends AbstractPaymentChannel
{
    public const METHOD_NAME = 'E-Wallet';

    public const DEFAULT_DOWN_PAYMENT_PERCENT = 100;

    protected string $methodName = self::METHOD_NAME;

    public function __construct(protected float $downPaymentPercent = self::DEFAULT_DOWN_PAYMENT_PERCENT)
    {
        $this->guardDownPaymentPercent($downPaymentPercent, self::METHOD_NAME);
    }

    public function code(): string
    {
        return 'ewallet';
    }

    public function calculateInitialChargeInCentavos(int $totalInCentavos): int
    {
        return $this->calculatePercentageChargeInCentavos($totalInCentavos);
    }

    public function resolveReference(?string $reference): ?string
    {
        $trimmed = trim((string) $reference);

        if ($trimmed === '') {
            throw new InvalidArgumentException('E-Wallet bookings require a non-empty reference number.');
        }

        return $trimmed;
    }
}
