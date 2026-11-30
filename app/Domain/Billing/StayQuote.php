<?php

namespace App\Domain\Billing;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class StayQuote
{
    private CarbonImmutable $checkIn;

    private CarbonImmutable $checkOut;

    private int $nightlyRateInCentavos;

    public function __construct(
        CarbonImmutable $checkIn,
        CarbonImmutable $checkOut,
        int $nightlyRateInCentavos
    ) {
        $arrival = $checkIn->startOfDay();
        $departure = $checkOut->startOfDay();

        if ($departure <= $arrival) {
            throw new InvalidArgumentException('Check-out must be after check-in.');
        }

        if ($nightlyRateInCentavos <= 0) {
            throw new InvalidArgumentException('Nightly rate must be greater than zero.');
        }

        $this->checkIn = $arrival;
        $this->checkOut = $departure;
        $this->nightlyRateInCentavos = $nightlyRateInCentavos;
    }

    public function nights(): int
    {
        return (int) $this->checkIn->diffInDays($this->checkOut);
    }

    public function totalInCentavos(): int
    {
        return $this->nights() * $this->nightlyRateInCentavos;
    }

    public function totalInPesos(): float
    {
        return $this->totalInCentavos() / 100;
    }

    public static function calculate80PercentRefundInCentavos(int $paidInCentavos): int
    {
        if ($paidInCentavos < 0) {
            throw new InvalidArgumentException('Paid amount cannot be negative.');
        }

        return intdiv($paidInCentavos * 80 + 50, 100);
    }
}
