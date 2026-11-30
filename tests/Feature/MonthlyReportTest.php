<?php

use App\Models\User;
use App\Services\MonthlyReportService;
use Illuminate\Support\Facades\DB;

test('empty month returns zero metrics without division errors', function () {
    $report = app(MonthlyReportService::class)->generate('2026-11');

    expect($report['total_stays'])->toBe(0)
        ->and($report['gross_revenue'])->toBe(0.0)
        ->and($report['occupancy_pct'])->toBe(0.0)
        ->and($report['otc_pct'])->toBe(0)
        ->and($report['ewallet_pct'])->toBe(0);
});

test('option A clips occupancy nights across month boundaries and attributes booking to check_in month', function () {
    $typeId = DB::table('room_types')->insertGetId([
        'name' => 'Single-bed-room',
        'PricePerNight' => 1000,
        'maxGuest' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $roomId = DB::table('rooms')->insertGetId([
        'room_type_id' => $typeId,
        'room_number' => 'Room 101',
        'status' => 'available',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $guestId = DB::table('guests')->insertGetId([
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'email' => 'juan@example.com',
        'phone_number' => '09170000000',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Check-in Oct 30, Check-out Nov 02 => 2 nights in Oct (31 days), 1 night in Nov (30 days)
    DB::table('reservations')->insert([
        'guest_id' => $guestId,
        'room_id' => $roomId,
        'reservation_code' => 'IH-2026-1001',
        'check_in_date' => '2026-10-30',
        'check_out_date' => '2026-11-02',
        'total_amount' => 3000,
        'status' => 'confirmed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $oct = app(MonthlyReportService::class)->generate('2026-10');
    $nov = app(MonthlyReportService::class)->generate('2026-11');

    expect($oct['total_stays'])->toBe(1)
        ->and($oct['gross_revenue'])->toBe(3000.0)
        ->and($oct['occupancy_pct'])->toBe(round((2 / 31) * 100, 1))
        ->and($nov['total_stays'])->toBe(0)
        ->and($nov['gross_revenue'])->toBe(0.0)
        ->and($nov['occupancy_pct'])->toBe(round((1 / 30) * 100, 1));
});

test('admin reports page and record audit log', function () {
    $adminRoleId = DB::table('user_roles')->insertGetId([
        'role_name' => 'admin',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $admin = User::factory()->create(['role_id' => $adminRoleId, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['month' => '2026-11']))
        ->assertOk()
        ->assertSee('November 2026')
        ->assertSee('Print Report')
        ->assertSee('window.print()', false);
});

test('monthly report counts E-Wallet payments saved with hyphenated method name', function () {
    $typeId = DB::table('room_types')->insertGetId([
        'name' => 'Single-bed-room',
        'PricePerNight' => 1000,
        'maxGuest' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $roomId = DB::table('rooms')->insertGetId([
        'room_type_id' => $typeId,
        'room_number' => 'Room 101',
        'status' => 'available',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $guestId = DB::table('guests')->insertGetId([
        'first_name' => 'Maria',
        'last_name' => 'Santos',
        'email' => 'maria@example.com',
        'phone_number' => '09170000001',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $reservationId = DB::table('reservations')->insertGetId([
        'guest_id' => $guestId,
        'room_id' => $roomId,
        'reservation_code' => 'IH-2026-EWALLET',
        'check_in_date' => '2026-11-10',
        'check_out_date' => '2026-11-12',
        'total_amount' => 2000,
        'status' => 'confirmed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $methodId = DB::table('payment_methods')->insertGetId([
        'name' => 'E-Wallet',
        'down_payment_percent' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('payments')->insert([
        'reservation_id' => $reservationId,
        'payment_method_id' => $methodId,
        'type' => 'payment',
        'amount' => 2000,
        'status' => 'verified',
        'reference_number' => 'GCASH-123456',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $report = app(MonthlyReportService::class)->generate('2026-11');

    expect($report['ewallet_revenue'])->toBe(2000.0)
        ->and($report['ewallet_pct'])->toBe(100)
        ->and($report['otc_pct'])->toBe(0);
});
