<?php

use App\Domain\Billing\StayQuote;
use App\Domain\Payments\AbstractPaymentChannel;
use App\Domain\Payments\EwalletPaymentChannel;
use App\Domain\Payments\OtcPaymentChannel;
use App\Domain\Payments\PaymentChannelInterface;
use Carbon\CarbonImmutable;

it('implements PaymentChannelInterface polymorphically through AbstractPaymentChannel', function () {
    $otc = new OtcPaymentChannel;
    $ewallet = new EwalletPaymentChannel;

    expect($otc)->toBeInstanceOf(PaymentChannelInterface::class)
        ->and($otc)->toBeInstanceOf(AbstractPaymentChannel::class)
        ->and($ewallet)->toBeInstanceOf(PaymentChannelInterface::class)
        ->and($ewallet)->toBeInstanceOf(AbstractPaymentChannel::class);

    // Same interface call, different behavior: 50% rounded up vs 100%
    expect($otc->calculateInitialChargeInCentavos(99900))->toBe(49950)
        ->and($otc->resolveReference('IGNORED-123'))->toBeNull()
        ->and($ewallet->calculateInitialChargeInCentavos(99900))->toBe(99900)
        ->and($ewallet->resolveReference('  GCASH-555  '))->toBe('GCASH-555');
});

it('enforces channel invariants against non-positive totals and blank e-wallet references', function () {
    expect(fn () => (new OtcPaymentChannel)->calculateInitialChargeInCentavos(0))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => (new EwalletPaymentChannel)->resolveReference('   '))
        ->toThrow(InvalidArgumentException::class);
});

it('rounds a configured fractional deposit to the nearest centavo for both OTC and E-Wallet', function () {
    $otc = new OtcPaymentChannel(62.5);
    $ewallet = new EwalletPaymentChannel(62.5);

    expect($otc->calculateInitialChargeInCentavos(99900))->toBe(62438)
        ->and($ewallet->calculateInitialChargeInCentavos(99900))->toBe(62438);

    expect(fn () => new EwalletPaymentChannel(0))->toThrow(InvalidArgumentException::class);
    expect(fn () => new EwalletPaymentChannel(101))->toThrow(InvalidArgumentException::class);
});

it('encapsulates stay dates and nightly rate invariants inside StayQuote', function () {
    $quote = new StayQuote(
        CarbonImmutable::parse('2026-12-01'),
        CarbonImmutable::parse('2026-12-04'),
        199900,
    );

    expect($quote->nights())->toBe(3)
        ->and($quote->totalInCentavos())->toBe(599700)
        ->and($quote->totalInPesos())->toBe(5997.0)
        ->and(StayQuote::calculate80PercentRefundInCentavos(100000))->toBe(80000);

    expect(fn () => new StayQuote(
        CarbonImmutable::parse('2026-12-04'),
        CarbonImmutable::parse('2026-12-04'),
        199900,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => new StayQuote(
        CarbonImmutable::parse('2026-12-01'),
        CarbonImmutable::parse('2026-12-02'),
        0,
    ))->toThrow(InvalidArgumentException::class);
});
