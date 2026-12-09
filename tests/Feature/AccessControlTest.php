<?php

use App\Enums\Permission;
use App\Models\User;

test('guests are redirected to login from protected areas', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/admin', '/my-account', '/staff']);

test('users are sent to their home area after login', function (string $state, string $route) {
    $user = User::factory()->{$state}()->create(['password' => 'secret-pass-123']);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123'])
        ->assertRedirect(route($route));
})->with([
    ['superAdmin', 'admin.dashboard'],
    ['admin', 'admin.dashboard'],
    ['staff', 'staff.dashboard'],
    ['customer', 'customer.dashboard'],
]);

test('inactive accounts cannot sign in', function () {
    $user = User::factory()->admin()->create(['password' => 'secret-pass-123', 'is_active' => false]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123']);

    $this->assertGuest();
});

test('customers cannot reach the back office or staff portal', function () {
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)->get('/admin')->assertForbidden();
    $this->actingAs($customer)->get('/staff')->assertForbidden();
});

test('staff only reach admin modules they are permitted to manage', function () {
    $staff = User::factory()->staff([Permission::Customers->value])->create();

    $this->actingAs($staff)->get(route('admin.customers.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.payments.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.settings.edit', 'general'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.staff.index'))->assertForbidden();
});

test('staff without permissions cannot open the admin panel', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
});

test('registering creates a customer account and profile', function () {
    $this->post(route('register'), [
        'name' => 'Priya Sharma',
        'email' => 'priya@example.com',
        'phone' => '9876543210',
        'password' => 'Str0ng-Passw0rd!',
        'password_confirmation' => 'Str0ng-Passw0rd!',
    ])->assertRedirect(route('customer.dashboard'));

    $user = User::query()->where('email', 'priya@example.com')->firstOrFail();
    expect($user->isCustomer())->toBeTrue()
        ->and($user->customer)->not->toBeNull()
        ->and($user->customer->phone)->toBe('9876543210');
});
