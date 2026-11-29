<?php

namespace App\Domain\Payments;

interface PaymentChannelInterface
{
    public function code(): string;

    public function methodName(): string;

    public function downPaymentPercent(): int;

    public function calculateInitialChargeInCentavos(int $totalInCentavos): int;

    public function resolveReference(?string $reference): ?string;
}
