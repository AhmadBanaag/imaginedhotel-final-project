<?php

use App\Models\User;
use Database\Seeders\ImaginedHotelInitialSeeder;
use Illuminate\Support\Facades\DB;

function roleId(string $roleName): int
{
    return (int) DB::table('user_roles')->where('role_name', $roleName)->value('role_id');
}

it('redirects unauthenticated visitors away from all admin routes', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'admin dashboard' => 'admin.dashboard',
    'admin rooms' => 'admin.rooms.index',
    'admin categories' => 'admin.categories.index',
    'admin reservations' => 'admin.reservations.index',
    'admin payments' => 'admin.payments.index',
    'admin reports' => 'admin.reports.index',
    'admin audit trails' => 'admin.audit-trails.index',
    'admin users' => 'admin.users.index',
]);

it('forbids non-admin, unassigned, and deactivated admin users from accessing admin routes', function (?string $roleName, bool $isActive) {
    $this->seed(ImaginedHotelInitialSeeder::class);

    $user = User::factory()->create([
        'role_id' => $roleName ? roleId($roleName) : null,
        'is_active' => $isActive,
    ]);

    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.audit-trails.index'))->assertForbidden();
})->with([
    'unassigned role' => [null, true],
    'account_user role' => ['account_user', true],
    'deactivated admin' => ['admin', false],
]);

it('blocks deactivated accounts from logging in', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);

    $user = User::factory()->create([
        'role_id' => roleId('admin'),
        'is_active' => false,
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('routes dashboard cleanly by role for admin, account_user, and unassigned users', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);

    $admin = User::factory()->create(['role_id' => roleId('admin'), 'is_active' => true]);
    $accountUser = User::factory()->create(['role_id' => roleId('account_user'), 'is_active' => true]);
    $unassigned = User::factory()->create(['role_id' => null, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($accountUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('My Account Dashboard');

    $this->actingAs($unassigned)
        ->get(route('dashboard'))
        ->assertRedirect(route('guest.dashboard'));
});

it('shows a working logout button in the admin sidebar', function () {
    $this->seed(ImaginedHotelInitialSeeder::class);

    $admin = User::factory()->create(['role_id' => roleId('admin'), 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Log Out')
        ->assertSee(route('logout'), false);

    $this->actingAs($admin)
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});
