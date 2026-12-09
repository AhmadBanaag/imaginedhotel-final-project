<?php

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\ImaginedHotelInitialSeeder;
use Illuminate\Support\Facades\DB;

function adminUser(): User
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

it('updates room category rate and capacity in database and records audit log', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $admin = adminUser();
    $roomType = RoomType::where('name', 'Single-bed-room')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Single-bed-room')
        ->assertSee('Pricings');

    $this->actingAs($admin)
        ->patch(route('admin.categories.update', $roomType), [
            'PricePerNight' => 1299.50,
            'maxGuest' => 2,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $roomType->refresh();
    expect((float) $roomType->PricePerNight)->toBe(1299.5)
        ->and((int) $roomType->maxGuest)->toBe(2);

    $log = AuditLog::where('action_type', 'CATEGORY_RATE_UPDATED')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->old_values)->toBe(['PricePerNight' => 999, 'maxGuest' => 1])
        ->and($log->new_values)->toBe(['PricePerNight' => 1299.5, 'maxGuest' => 2]);
});

it('lets only an admin update OTC and E-Wallet deposit rates for new reservations', function () {
    $this->seed();
    $customer = User::where('email', 'guest@imaginedhotel.com')->sole();
    $url = route('admin.categories.deposit-rates.update');

    $this->actingAs($customer)->patch($url, [
        'otc_down_payment_percent' => 60,
        'ewallet_down_payment_percent' => 75,
    ])->assertForbidden();

    $this->actingAs(adminUser())->patch($url, [
        'otc_down_payment_percent' => 101,
        'ewallet_down_payment_percent' => 75,
    ])->assertSessionHasErrors('otc_down_payment_percent');

    $this->patch($url, [
        'otc_down_payment_percent' => 60,
        'ewallet_down_payment_percent' => 75,
    ])->assertRedirect(route('admin.categories.index'));

    $this->seed(ImaginedHotelInitialSeeder::class);
    $this->assertDatabaseHas('payment_methods', ['name' => 'OTC', 'down_payment_percent' => 60]);
    $this->assertDatabaseHas('payment_methods', ['name' => 'E-Wallet', 'down_payment_percent' => 75]);
    expect((float) Reservation::where('reservation_code', 'IH-DEMO-1002')->sole()->payments()->sole()->amount)
        ->toBe(1499.50)
        ->and((float) Reservation::where('reservation_code', 'IH-DEMO-1001')->sole()->payments()->sole()->amount)
        ->toBe(3998.0);
    $this->get(route('admin.categories.index'))->assertOk()
        ->assertSee('60% OTC Deposit')->assertSee('1,199.40')
        ->assertSee('75% E-Wallet')->assertSee('1,499.25');
    $this->get(route('admin.reservations.create'))->assertOk()
        ->assertSee('Collect 60% now.')
        ->assertSee('Collect 75% via transfer reference number.');
});

it('creates a walk-in booking without assigning admin as owner and logs it', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('admin.reservations.create'))
        ->assertOk()
        ->assertSee('Walk-in Guest Registration Form')
        ->assertSee('Single-bed-room');

    $response = $this->actingAs($admin)->post(route('admin.reservations.store'), [
        'first_name' => 'Walk',
        'last_name' => 'InGuest',
        'email' => 'walkinguest@example.com',
        'phone_number' => '09171234567',
        'room_type' => 'single',
        'check_in' => today()->toDateString(),
        'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'ewallet',
        'ref_number' => 'GCASH-99887766',
    ]);

    $booking = Reservation::with(['guest', 'payments'])->latest('id')->firstOrFail();

    $response->assertRedirect(route('admin.reservations.show', $booking));

    expect($booking->guest->user_id)->toBeNull()
        ->and((float) $booking->total_amount)->toBe(1998.0)
        ->and($booking->payments->first()->reference_number)->toBe('GCASH-99887766');

    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'WALKIN_BOOKING_CREATED',
        'auditable_id' => $booking->id,
    ]);
});

it('transitions booking through verify, confirm, check-in, and check-out while syncing room status and audit logs', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $admin = adminUser();

    $this->actingAs($admin)->post(route('admin.reservations.store'), [
        'first_name' => 'Carlos',
        'last_name' => 'Mendoza',
        'email' => 'carlos@example.com',
        'phone_number' => '09181112233',
        'room_type' => 'double',
        'check_in' => today()->toDateString(),
        'check_out' => today()->addDay()->toDateString(),
        'payment_method' => 'otc',
    ])->assertRedirect();

    $booking = Reservation::with(['room', 'payments'])->latest('id')->firstOrFail();
    $payment = $booking->payments->firstOrFail();

    // Cannot check in before confirmed
    $this->actingAs($admin)
        ->patch(route('admin.reservations.check-in', $booking))
        ->assertSessionHasErrors('reservation');

    // Verify payment -> logs PAYMENT_VERIFIED
    $this->actingAs($admin)
        ->patch(route('admin.payments.verify', $payment))
        ->assertRedirect(route('admin.payments.index'));

    expect($payment->fresh()->status)->toBe('verified');
    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'PAYMENT_VERIFIED',
        'auditable_id' => $payment->id,
    ]);

    // Confirm booking -> logs RESERVATION_CONFIRMED & shows Check In Guest button
    $this->actingAs($admin)
        ->patch(route('admin.reservations.confirm', $booking), [
            'confirmation_remarks' => 'ID checked at desk',
        ])
        ->assertRedirect(route('admin.reservations.show', $booking));

    expect($booking->fresh()->status)->toBe('confirmed');
    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'RESERVATION_CONFIRMED',
        'auditable_id' => $booking->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reservations.show', $booking))
        ->assertOk()
        ->assertSee('Check In Guest');

    // Check In -> booking checked_in, room booked, logs GUEST_CHECK_IN
    $this->actingAs($admin)
        ->patch(route('admin.reservations.check-in', $booking))
        ->assertRedirect(route('admin.reservations.show', $booking));

    expect($booking->fresh()->status)->toBe('checked_in')
        ->and($booking->room->fresh()->status)->toBe('booked');
    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'GUEST_CHECK_IN',
        'auditable_id' => $booking->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reservations.show', $booking))
        ->assertOk()
        ->assertSee('Check Out Guest');

    // Check Out -> booking checked_out, room released to available, logs GUEST_CHECK_OUT
    $this->actingAs($admin)
        ->patch(route('admin.reservations.check-out', $booking))
        ->assertRedirect(route('admin.reservations.show', $booking));

    expect($booking->fresh()->status)->toBe('checked_out')
        ->and($booking->room->fresh()->status)->toBe('available');
    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'GUEST_CHECK_OUT',
        'auditable_id' => $booking->id,
    ]);
});

it('records audit logs when creating, updating, and deleting rooms', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $admin = adminUser();
    $roomTypeId = RoomType::value('room_type_id');

    $this->actingAs($admin)->post(route('admin.rooms.store'), [
        'room_number' => 'Room 501',
        'room_type_id' => $roomTypeId,
        'status' => 'available',
    ])->assertRedirect(route('admin.rooms.index'));

    $room = Room::where('room_number', 'Room 501')->firstOrFail();
    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'ROOM_CREATED',
        'auditable_id' => $room->room_id,
    ]);

    $this->actingAs($admin)->put(route('admin.rooms.update', $room->room_id), [
        'room_number' => 'Room 501',
        'room_type_id' => $roomTypeId,
        'status' => 'unavailable',
    ])->assertRedirect(route('admin.rooms.index'));

    $updateLog = AuditLog::where('action_type', 'ROOM_STATUS_CHANGE')
        ->where('auditable_id', $room->room_id)
        ->first();
    expect($updateLog)->not->toBeNull()
        ->and($updateLog->old_values['status'])->toBe('available')
        ->and($updateLog->new_values['status'])->toBe('unavailable');

    $this->actingAs($admin)
        ->delete(route('admin.rooms.destroy', $room->room_id))
        ->assertRedirect(route('admin.rooms.index'));

    $this->assertDatabaseMissing('rooms', ['room_id' => $room->room_id]);
    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'ROOM_DELETED',
        'auditable_id' => $room->room_id,
    ]);
});

it('records previous booking status when a guest cancels a verified reservation', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $owner = User::factory()->create(['is_active' => true]);

    $this->actingAs($owner)->post(route('reservations.store'), [
        'room_type' => 'double',
        'first_name' => 'Ana',
        'last_name' => 'Reyes',
        'email' => $owner->email,
        'phone_number' => '09171234567',
        'check_in' => today()->addDay()->toDateString(),
        'check_out' => today()->addDays(2)->toDateString(),
        'payment_method' => 'otc',
    ])->assertRedirect(route('reservations.confirmation'));

    $booking = Reservation::latest('id')->firstOrFail();
    $booking->status = 'confirmed';
    $booking->save();
    $booking->payments()->update(['status' => 'verified']);

    $this->actingAs($owner)->post(route('guest.reservations.cancel', $booking), [
        'refund_centavos' => 79960,
    ])->assertRedirect(route('guest.reservations.show', $booking));

    $cancelLog = AuditLog::where('action_type', 'CANCELLATION')
        ->where('auditable_id', $booking->id)
        ->first();

    expect($cancelLog)->not->toBeNull()
        ->and($cancelLog->old_values)->toBe(['status' => 'confirmed'])
        ->and($cancelLog->new_values)->toBe(['status' => 'cancelled']);
});

it('paginates admin user directory beyond 20 accounts', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $admin = adminUser();

    User::factory()->count(22)->create(['is_active' => true]);

    $response = $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('23 Accounts')
        ->assertSee('?page=2', false);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['page' => 2]))
        ->assertOk();
});

it('prevents deleting a room that has existing reservation records', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);
    $admin = adminUser();

    $this->actingAs($admin)->post(route('admin.reservations.store'), [
        'first_name' => 'Booked',
        'last_name' => 'Guest',
        'email' => 'booked@example.com',
        'phone_number' => '09171234567',
        'room_type' => 'single',
        'check_in' => today()->toDateString(),
        'check_out' => today()->addDay()->toDateString(),
        'payment_method' => 'otc',
    ])->assertRedirect();

    $booking = Reservation::with('room')->latest('id')->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('admin.rooms.destroy', $booking->room->room_id))
        ->assertRedirect(route('admin.rooms.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('rooms', ['room_id' => $booking->room->room_id]);
});
