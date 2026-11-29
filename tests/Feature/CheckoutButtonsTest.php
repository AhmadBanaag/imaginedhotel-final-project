<?php

use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\ImaginedHotelInitialSeeder;

it('connects guest checkout to the form and returns a signed-in customer to their room', function () {
    $checkout = route('reservations.create', ['room_type' => 'double']);
    $login = route('login', ['checkout' => 1, 'room_type' => 'double']);

    $this->get($checkout)->assertOk()->assertSee('Pay as Guest')
        ->assertSee('form="reservation-form"', false)->assertSee($login);
    $this->get($login)->assertOk();
    $user = User::factory()->create();
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($checkout);
    $this->get($checkout)->assertOk()->assertSee('Confirm reservation')->assertDontSee('Pay as Guest')
        ->assertSee('form="reservation-form"', false);
});

it('uses live database room category rates on the customer checkout page', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);

    RoomType::where('name', 'Single-bed-room')->update(['PricePerNight' => 1450]);

    $this->get(route('reservations.create', ['room_type' => 'single']))
        ->assertOk()
        ->assertSee('1450');
});
