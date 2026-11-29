<?php

namespace App\Domain\Payments;

class OtcPaymentChannel extends AbstractPaymentChannel
{
    protected string $methodName = 'OTC';

    protected int $downPaymentPercent = 50;

    public function code(): string
    {
        return 'otc';
    }

    public function calculateInitialChargeInCentavos(int $totalInCentavos): int
    {
        $this->guardPositiveTotal($totalInCentavos);

        return intdiv($totalInCentavos + 1, 2);
    }

    public function resolveReference(?string $reference): ?string
    {
        return null;
    }
}
