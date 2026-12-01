<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminRoleId = DB::table('user_roles')->where('role_name', 'admin')->value('role_id');
        $customerRoleId = DB::table('user_roles')->where('role_name', 'account_user')->value('role_id');

        $admin = User::firstOrCreate(
            ['email' => 'admin@imaginedhotel.com'],
            [
                'name' => 'ImaginedHotel Admin',
                'first_name' => 'ImaginedHotel',
                'last_name' => 'Admin',
                'phone' => '09170000001',
                'role_id' => $adminRoleId,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        // another admin
        $admin2 = User::firstOrCreate(
            ['email' => 'admin2@imaginedhotel.com'],
            [
                'name' => 'ImaginedHotel Admin',
                'first_name' => 'ImaginedHotel',
                'last_name' => 'Admin',
                'phone' => '09170000002',
                'role_id' => $adminRoleId,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $customer = User::firstOrCreate(
            ['email' => 'guest@imaginedhotel.com'],
            [
                'name' => 'Maria Santos',
                'first_name' => 'Maria',
                'last_name' => 'Santos',
                'phone' => '09171234567',
                'role_id' => $customerRoleId,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $otc = PaymentMethod::where('name', 'OTC')->firstOrFail();
        $ewallet = PaymentMethod::where('name', 'E-Wallet')->firstOrFail();

        $doubleRoom = Room::where('room_number', 'Room 201')->firstOrFail();
        $familyRoom = Room::where('room_number', 'Room 302')->firstOrFail();
        $deluxeRoom = Room::where('room_number', 'Room 401')->firstOrFail();
        $familyStayTotal = 2999.00;
        $familyDeposit = app(PaymentService::class)->calculateOtcDepositInCentavos((int) round($familyStayTotal * 100)) / 100;

        $samples = [
            [
                'guest' => ['user_id' => $customer->id, 'first_name' => 'Maria', 'last_name' => 'Santos', 'email' => 'guest@imaginedhotel.com', 'phone_number' => '09171234567'],
                'reservation' => ['room_id' => $doubleRoom->room_id, 'reservation_code' => 'IH-DEMO-1001', 'check_in_date' => now()->addDays(2)->toDateString(), 'check_out_date' => now()->addDays(4)->toDateString(), 'total_amount' => 3998.00, 'status' => 'pending'],
                'payment' => ['payment_method_id' => $ewallet->id, 'amount' => 3998.00, 'status' => 'pending', 'reference_number' => 'GCASH-84920144', 'receipt_number' => null, 'verified_by' => null, 'paid_at' => null],
            ],
            [
                'guest' => ['user_id' => null, 'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'email' => 'juan@example.com', 'phone_number' => '09182345678'],
                'reservation' => ['room_id' => $familyRoom->room_id, 'reservation_code' => 'IH-DEMO-1002', 'check_in_date' => now()->addDays(5)->toDateString(), 'check_out_date' => now()->addDays(6)->toDateString(), 'total_amount' => $familyStayTotal, 'status' => 'pending'],
                'payment' => ['payment_method_id' => $otc->id, 'amount' => $familyDeposit, 'status' => 'pending', 'reference_number' => null, 'receipt_number' => null, 'verified_by' => null, 'paid_at' => null],
            ],
            [
                'guest' => ['user_id' => $customer->id, 'first_name' => 'Carlo', 'last_name' => 'Reyes', 'email' => 'carlo@example.com', 'phone_number' => '09193456789'],
                'reservation' => ['room_id' => $deluxeRoom->room_id, 'reservation_code' => 'IH-DEMO-1003', 'check_in_date' => now()->addDay()->toDateString(), 'check_out_date' => now()->addDays(2)->toDateString(), 'total_amount' => 4999.00, 'status' => 'confirmed'],
                'payment' => ['payment_method_id' => $ewallet->id, 'amount' => 4999.00, 'status' => 'verified', 'reference_number' => 'MAYA-55201933', 'receipt_number' => 'RCP-2026-0001', 'verified_by' => $admin->id, 'paid_at' => now()->subHours(2)],
            ],
        ];

        foreach ($samples as $row) {
            if (Reservation::where('reservation_code', $row['reservation']['reservation_code'])->exists()) {
                continue;
            }

            $guest = new Guest;
            foreach ($row['guest'] as $k => $v) {
                $guest->{$k} = $v;
            }
            $guest->save();

            $reservation = new Reservation;
            $reservation->guest_id = $guest->id;
            foreach ($row['reservation'] as $k => $v) {
                $reservation->{$k} = $v;
            }
            $reservation->save();

            $payment = new Payment;
            $payment->reservation_id = $reservation->id;
            $payment->type = 'payment';
            foreach ($row['payment'] as $k => $v) {
                $payment->{$k} = $v;
            }
            $payment->save();
        }

        AuditLogService::record(
            actionType: 'PAYMENT_VERIFIED',
            details: 'Seeded verified E-Wallet payment RCP-2026-0001 for IH-DEMO-1003',
            actor: $admin,
        );
    }
}
