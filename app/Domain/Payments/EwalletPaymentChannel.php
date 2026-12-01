<?php

namespace App\Domain\Payments;

use InvalidArgumentException;

class EwalletPaymentChannel extends AbstractPaymentChannel
{
    protected string $methodName = 'E-Wallet';

    protected float $downPaymentPercent = 100;

    public function code(): string
    {
        return 'ewallet';
    }

    public function calculateInitialChargeInCentavos(int $totalInCentavos): int
    {
        $this->guardPositiveTotal($totalInCentavos);

        return $totalInCentavos;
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
