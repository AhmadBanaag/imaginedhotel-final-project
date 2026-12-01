<?php

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\ImaginedHotelInitialSeeder;
use Illuminate\Support\Facades\DB;

it('saves a guest stay and rejects a second overlapping booking', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $data = [
        'room_type' => 'single', 'first_name' => 'Test', 'last_name' => 'Guest',
        'email' => 'guest@example.test', 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(3)->toDateString(),
        'payment_method' => 'otc',
    ];
    $response = $this->post(route('reservations.store'), $data)
        ->assertRedirect(route('reservations.confirmation'))
        ->assertSessionHas('confirmed_booking_id');
    $this->assertDatabaseHas('reservations', ['room_id' => 1, 'total_amount' => 1998]);
    $booking = Reservation::sole();
    $this->get(route('reservations.confirmation'))
        ->assertOk()
        ->assertSee('Reservation recorded')
        ->assertSee('Room 101');
    $adminRoleId = (int) DB::table('user_roles')->where('role_name', 'admin')->value('role_id');
    $admin = User::factory()->create(['role_id' => $adminRoleId, 'is_active' => true]);
    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee($booking->reservation_code)
        ->assertSee('Test Guest')
        ->assertDontSee('Juan Dela Cruz');
    auth()->logout();
    $this->post(route('reservations.store'), $data)->assertSessionHasErrors('room_type');
    $this->assertDatabaseCount('reservations', 1);
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseHas('payments', ['amount' => 999, 'status' => 'pending', 'paid_at' => null]);
    $this->assertDatabaseCount('admin_notifications', 2);
});

it('quotes and records the configured OTC deposit after rejecting a stale quote', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    DB::table('payment_methods')->where('name', 'OTC')->update(['down_payment_percent' => 60]);
    $bookingForm = route('reservations.create', ['room_type' => 'double']);
    $data = [
        'room_type' => 'double', 'first_name' => 'Test', 'last_name' => 'Guest',
        'email' => 'guest@example.test', 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'otc',
    ];

    $this->get($bookingForm)->assertOk()->assertSee('Pay 60%')->assertSee('remaining 40%');
    $this->from($bookingForm)->post(route('reservations.store'), $data + ['quoted_otc_percent' => '50'])
        ->assertRedirect($bookingForm)
        ->assertSessionHasErrors('payment_method');
    $this->assertDatabaseCount('reservations', 0);
    $this->assertDatabaseCount('payments', 0);

    $this->post(route('reservations.store'), $data + ['quoted_otc_percent' => '60'])
        ->assertRedirect(route('reservations.confirmation'));
    $this->assertDatabaseHas('payments', ['amount' => 1199.40, 'status' => 'pending']);
    $this->get(route('reservations.confirmation'))->assertOk()->assertSee('1,199.40');
});

it('quotes and records the configured E-Wallet deposit after rejecting a stale quote', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    DB::table('payment_methods')->where('name', 'E-Wallet')->update(['down_payment_percent' => 75]);
    $bookingForm = route('reservations.create', ['room_type' => 'double']);
    $data = [
        'room_type' => 'double', 'first_name' => 'Test', 'last_name' => 'Guest',
        'email' => 'guest@example.test', 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'ewallet', 'ref_number' => 'GCASH-7500',
    ];

    $this->get($bookingForm)->assertOk()->assertSee('Pay 75%');
    $this->from($bookingForm)->post(route('reservations.store'), $data + ['quoted_ewallet_percent' => '100'])
        ->assertRedirect($bookingForm)
        ->assertSessionHasErrors('payment_method');
    $this->assertDatabaseCount('reservations', 0);

    $this->post(route('reservations.store'), $data + ['quoted_ewallet_percent' => '75'])
        ->assertRedirect(route('reservations.confirmation'));
    $this->assertDatabaseHas('payments', ['amount' => 1499.25, 'status' => 'pending', 'reference_number' => 'GCASH-7500']);
});

it('allows only staff to verify a pending deposit and records who confirmed it', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $this->post(route('reservations.store'), [
        'room_type' => 'double', 'first_name' => 'Test', 'last_name' => 'Guest',
        'email' => 'guest@example.test', 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'otc',
    ])->assertSessionHasNoErrors();
    $payment = Payment::sole();
    $url = route('admin.payments.verify', $payment);
    $customerRoleId = (int) DB::table('user_roles')->where('role_name', 'account_user')->value('role_id');
    $adminRoleId = (int) DB::table('user_roles')->where('role_name', 'admin')->value('role_id');
    $customer = User::factory()->create(['role_id' => $customerRoleId]);
    $this->actingAs($customer)->patch($url)->assertForbidden();
    $staff = User::factory()->create(['role_id' => $adminRoleId, 'is_active' => true]);
    $this->actingAs($staff)->get(route('admin.payments.index'))->assertOk()->assertSee('999.50');
    $this->patch($url)->assertRedirect(route('admin.payments.index'));
    $this->patch($url)->assertSessionHas('status', 'This payment is no longer pending.');
    expect($payment->refresh()->status)->toBe('verified');
    expect($payment->verified_by)->toBe($staff->id);
    expect($payment->paid_at)->not->toBeNull();
    $this->get(route('admin.payments.invoice', $payment))
        ->assertOk()
        ->assertSee('Official Invoice')
        ->assertSee('Test Guest')
        ->assertSee($payment->reservation->reservation_code);
});

it('limits cancellation to the owner, refunds once and releases the booked dates', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $data = [
        'room_type' => 'double', 'first_name' => 'Test', 'last_name' => 'Guest',
        'email' => $owner->email, 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'otc',
    ];
    $this->actingAs($owner)->post(route('reservations.store'), $data)->assertSessionHasNoErrors();
    $booking = Reservation::sole();
    $booking->payments()->update(['status' => 'verified']);
    $url = route('guest.reservations.cancel', $booking);
    $this->actingAs($other)->post($url, ['refund_centavos' => 79960])->assertNotFound();
    $this->actingAs($owner)->get(route('guest.reservations.show', $booking))->assertSee('799.60');
    $this->get(route('guest.reservations.receipt', $booking))
        ->assertOk()
        ->assertSee('Official payment receipt')
        ->assertSee('Download receipt')
        ->assertSee($booking->reservation_code);
    $this->post($url, ['refund_centavos' => 79960])->assertRedirect();
    $this->post($url, ['refund_centavos' => 79960])->assertRedirect();
    expect($booking->refresh()->status)->toBe('cancelled');
    expect($booking->payments()->where('type', 'refund')->sole()->amount == 799.60)->toBeTrue();
    expect(DB::table('admin_notifications')->where('event_type', 'booking_cancelled')->count())->toBe(1);
    $this->post(route('reservations.store'), $data)->assertSessionHasNoErrors();
    $this->assertDatabaseCount('reservations', 2);
});

it('finds a reservation only when its code and guest email match', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $data = [
        'room_type' => 'single', 'first_name' => 'Lookup', 'last_name' => 'Guest',
        'email' => 'lookup@example.test', 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'otc',
    ];
    $this->post(route('reservations.store'), $data)->assertSessionHasNoErrors();
    $booking = Reservation::sole();

    $this->get(route('reservations.lookup'))->assertOk()->assertDontSee($booking->reservation_code);
    $this->post(route('reservations.lookup.search'), [
        'code' => strtolower($booking->reservation_code),
        'email' => 'LOOKUP@example.test',
    ])->assertOk()->assertSee($booking->reservation_code)->assertSee('Lookup Guest')->assertSee('pending');
    $this->post(route('reservations.lookup.search'), [
        'code' => $booking->reservation_code,
        'email' => 'wrong@example.test',
    ])->assertOk()->assertSee('No reservation matched');
});

it('allows only active admin staff to confirm a paid pending reservation', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $this->post(route('reservations.store'), [
        'room_type' => 'single', 'first_name' => 'Confirm', 'last_name' => 'Guest',
        'email' => 'confirm@example.test', 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'ewallet', 'ref_number' => 'CONFIRM-TEST-1',
    ])->assertSessionHasNoErrors();
    $booking = Reservation::sole();
    $booking->payments()->update(['status' => 'verified']);
    $url = route('admin.reservations.confirm', $booking);
    $customerRoleId = (int) DB::table('user_roles')->where('role_name', 'account_user')->value('role_id');
    $customer = User::factory()->create(['role_id' => $customerRoleId, 'is_active' => true]);
    $this->actingAs($customer)->patch($url)->assertForbidden();
    $adminRoleId = (int) DB::table('user_roles')->where('role_name', 'admin')->value('role_id');
    $admin = User::factory()->create(['role_id' => $adminRoleId, 'is_active' => true]);
    $this->actingAs($admin)->patch($url, ['confirmation_remarks' => 'Payment checked.'])
        ->assertRedirect(route('admin.reservations.show', $booking));
    expect($booking->refresh()->status)->toBe('confirmed');
    expect($booking->confirmation_remarks)->toBe('Payment checked.');
});
