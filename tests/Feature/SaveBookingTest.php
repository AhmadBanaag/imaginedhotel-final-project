<?php

use Database\Seeders\ImaginedHotelInitialSeeder;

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
    $booking = \App\Models\Reservation::sole();
    $this->get(route('reservations.confirmation'))
        ->assertOk()
        ->assertSee('Reservation recorded')
        ->assertSee('Room 101');
    $admin = \App\Models\User::factory()->create(['role_id' => 1, 'is_active' => true]);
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

it('allows only staff to verify a pending deposit and records who confirmed it', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $this->post(route('reservations.store'), [
        'room_type' => 'double', 'first_name' => 'Test', 'last_name' => 'Guest',
        'email' => 'guest@example.test', 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'otc',
    ])->assertSessionHasNoErrors();
    $payment = \App\Models\Payment::sole();
    $url = route('admin.payments.verify', $payment);
    $customer = \App\Models\User::factory()->create(['role_id' => 3]);
    $this->actingAs($customer)->patch($url)->assertForbidden();
    $staff = \App\Models\User::factory()->create(['role_id' => 1, 'is_active' => true]);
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
    $owner = \App\Models\User::factory()->create();
    $other = \App\Models\User::factory()->create();
    $data = [
        'room_type' => 'double', 'first_name' => 'Test', 'last_name' => 'Guest',
        'email' => $owner->email, 'phone_number' => '09170000000',
        'check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'otc',
    ];
    $this->actingAs($owner)->post(route('reservations.store'), $data)->assertSessionHasNoErrors();
    $booking = \App\Models\Reservation::sole();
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
    expect(\Illuminate\Support\Facades\DB::table('admin_notifications')->where('event_type','booking_cancelled')->count())->toBe(1);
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
    $booking = \App\Models\Reservation::sole();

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
    $booking = \App\Models\Reservation::sole();
    $booking->payments()->update(['status' => 'verified']);
    $url = route('admin.reservations.confirm', $booking);
    $customer = \App\Models\User::factory()->create(['role_id' => 3, 'is_active' => true]);
    $this->actingAs($customer)->patch($url)->assertForbidden();
    $admin = \App\Models\User::factory()->create(['role_id' => 1, 'is_active' => true]);
    $this->actingAs($admin)->patch($url, ['confirmation_remarks' => 'Payment checked.'])
        ->assertRedirect(route('admin.reservations.show', $booking));
    expect($booking->refresh()->status)->toBe('confirmed');
    expect($booking->confirmation_remarks)->toBe('Payment checked.');
});
