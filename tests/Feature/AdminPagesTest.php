<?php

use App\Models\Guest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\ImaginedHotelInitialSeeder;
use Illuminate\Support\Facades\DB;

function createActiveAdmin(): User
{
    $adminRoleId = DB::table('user_roles')->where('role_name', 'admin')->value('role_id')
        ?? DB::table('user_roles')->insertGetId([
            'role_name' => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

    return User::factory()->create([
        'role_id' => $adminRoleId,
        'is_active' => true,
    ]);
}

it('renders the main admin dashboard', function () {
    $admin = createActiveAdmin();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Total Rooms')
        ->assertSee('Scheduled Arrivals')
        ->assertSee('Daily website views')
        ->assertSee('No notifications yet.');

    DB::table('admin_notifications')->insert([
        'event_type' => 'customer_login',
        'message' => 'A customer signed in.',
        'created_at' => now(),
    ]);
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('A customer signed in.');
});

it('renders every admin sidebar page with expected content', function (string $routeName, array $params, string $expectedText) {
    $this->actingAs(createActiveAdmin())
        ->get(route($routeName, $params))
        ->assertOk()
        ->assertSee($expectedText);
})->with([
    'reservations desk' => ['admin.reservations.index', [], 'All Bookings'],
    'walk-in booking' => ['admin.reservations.create', [], 'Walk-in Guest Registration Form'],
    'rooms inventory' => ['admin.rooms.index', [], 'Add New Room Unit'],
    'create room' => ['admin.rooms.create', [], 'Room Configuration Details'],
    'room categories' => ['admin.categories.index', [], 'Pricings'],
    'monthly reports' => ['admin.reports.index', [], 'Revenue: Over-the-Counter vs. E-Wallet'],
    'audit trails' => ['admin.audit-trails.index', [], 'Audit Trails Log'],
    'users and roles' => ['admin.users.index', [], 'System User Directory'],
]);

it('renders dynamic reservation details, payments ledger, and invoice for active admin staff', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $adminRoleId = DB::table('user_roles')->where('role_name', 'admin')->value('role_id');
    $admin = User::factory()->create(['role_id' => $adminRoleId, 'is_active' => true]);

    $roomId = DB::table('rooms')->where('room_number', 'Room 101')->value('room_id');
    $guest = Guest::create([
        'first_name' => 'Test',
        'last_name' => 'Guest',
        'email' => 'guest@example.test',
        'phone_number' => '09170000000',
    ]);
    $reservation = new Reservation;
    $reservation->guest_id = $guest->id;
    $reservation->room_id = $roomId;
    $reservation->reservation_code = 'IH-TEST-1001';
    $reservation->check_in_date = today()->addDay();
    $reservation->check_out_date = today()->addDays(2);
    $reservation->total_amount = 999;
    $reservation->save();

    $methodId = DB::table('payment_methods')->insertGetId(['name' => 'otc', 'down_payment_percent' => 50]);
    $payment = new Payment;
    $payment->reservation_id = $reservation->id;
    $payment->payment_method_id = $methodId;
    $payment->amount = 499.50;
    $payment->status = 'verified';
    $payment->save();

    $this->actingAs($admin)
        ->get(route('admin.reservations.show', $reservation))
        ->assertOk()
        ->assertSee('Front Desk Status Actions');

    $this->actingAs($admin)
        ->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSee('Payment verification');

    $this->actingAs($admin)
        ->get(route('admin.payments.invoice', $payment))
        ->assertOk()
        ->assertSee('Official Invoice');
});

it('does not expose any receptionist role across admin and auth pages', function (string $routeName) {
    $request = str_starts_with($routeName, 'admin.') ? $this->actingAs(createActiveAdmin()) : $this;
    $response = $request->get(route($routeName))->assertOk();

    expect(strtolower($response->getContent()))->not->toContain('receptionist');
})->with([
    'admin dashboard' => 'admin.dashboard',
    'admin users' => 'admin.users.index',
    'admin audit trails' => 'admin.audit-trails.index',
    'signin page' => 'signin',
    'public booking' => 'reservations.create',
]);
