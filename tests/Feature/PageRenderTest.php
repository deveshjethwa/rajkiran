<?php

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Http\Controllers\Admin\SettingController;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\User;
use App\Services\InvoiceService;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('public pages render', function (string $route, array $params = []) {
    $this->get(route($route, $params))->assertOk();
})->with([
    ['home'], ['about'], ['services.index'], ['gallery.index'], ['contact'], ['appointments.create'], ['privacy'], ['terms'], ['login'], ['register'],
]);

test('every admin screen renders for a super admin', function () {
    $admin = User::query()->where('role', 'super_admin')->firstOrFail();
    $customer = Customer::factory()->create();
    $order = Order::factory()->for($customer)->create(['assigned_to' => User::factory()->staff()->create()->id]);
    $order->items()->create(['garment_name' => 'Blouse', 'quantity' => 1, 'stitching_charge' => 800, 'line_total' => 800]);
    $invoice = app(InvoiceService::class)->syncFromOrder($order);
    $measurement = Measurement::factory()->for($customer)->create();
    Design::factory()->create();

    $urls = [
        route('admin.dashboard'), route('admin.customers.index'), route('admin.customers.create'), route('admin.customers.show', $customer),
        route('admin.customers.edit', $customer), route('admin.measurements.index'), route('admin.measurements.create', $customer),
        route('admin.measurements.show', $measurement), route('admin.measurement-templates.index'), route('admin.orders.index'),
        route('admin.orders.create'), route('admin.orders.show', $order), route('admin.orders.edit', $order), route('admin.payments.index'),
        route('admin.invoices.index'), route('admin.invoices.show', $invoice), route('admin.appointments.index'), route('admin.appointments.calendar'),
        route('admin.appointments.create'), route('admin.categories.index'), route('admin.categories.create'), route('admin.services.index'),
        route('admin.services.create'), route('admin.designs.index'), route('admin.designs.create'), route('admin.enquiries.index'),
        route('admin.inventory.index'), route('admin.inventory.create'), route('admin.inventory.history'), route('admin.suppliers.index'),
        route('admin.reports.index'), route('admin.reports.index', ['type' => 'monthly-sales']), route('admin.reports.index', ['type' => 'outstanding']),
        route('admin.banners.index'), route('admin.banners.create'), route('admin.testimonials.index'), route('admin.offers.index'),
        route('admin.pages.index'), route('admin.whatsapp.index'), route('admin.whatsapp.templates'), route('admin.staff.index'),
        route('admin.staff.create'), route('admin.profile.edit'), route('admin.search', ['q' => $customer->name]),
    ];

    foreach (array_keys(SettingController::TABS) as $tab) {
        $urls[] = route('admin.settings.edit', $tab);
    }

    foreach ($urls as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
});

test('customer portal screens render', function () {
    $user = User::factory()->customer()->create();
    $customer = Customer::factory()->create(['user_id' => $user->id]);
    $order = Order::factory()->for($customer)->create();
    $measurement = Measurement::factory()->for($customer)->create();

    foreach ([
        route('customer.dashboard'), route('customer.orders.index'), route('customer.orders.show', $order), route('customer.measurements.index'),
        route('customer.measurements.show', $measurement), route('customer.appointments.index'), route('customer.invoices.index'),
        route('customer.payments.index'), route('customer.enquiries.index'), route('customer.profile.edit'),
    ] as $url) {
        $this->actingAs($user)->get($url)->assertOk();
    }
});

test('staff portal screens render', function () {
    $staff = User::factory()->staff([Permission::Orders->value])->create();
    $order = Order::factory()->create(['assigned_to' => $staff->id]);
    $order->items()->create(['garment_name' => 'Gown', 'quantity' => 1, 'stitching_charge' => 3000, 'line_total' => 3000, 'measurement_id' => Measurement::factory()->for($order->customer)->create()->id]);

    foreach ([route('staff.dashboard'), route('staff.orders.index'), route('staff.orders.show', $order), route('staff.profile.edit')] as $url) {
        $this->actingAs($staff)->get($url)->assertOk();
    }
});

test('staff can move their order forward', function () {
    $staff = User::factory()->staff()->create();
    $order = Order::factory()->status(OrderStatus::Confirmed)->create(['assigned_to' => $staff->id]);

    $this->actingAs($staff)->patch(route('staff.orders.status', $order), ['status' => 'stitching'])->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Stitching);
});

test('the home page ships the 3D silk hero and motion layer', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-silk', false)
        ->assertSee('data-experience', false)
        ->assertSee('data-carousel3d', false);
});

test('the back office does not load the public motion layer', function () {
    $admin = User::query()->where('role', 'super_admin')->firstOrFail();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('data-experience', false);
});

test('the home hero uses the light silk theme', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-silk="light"', false)
        ->assertSee('hero-light', false);
});

test('the phone action dock only offers actions the shop has set up', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('mobile-dock', false)
        ->assertSee(route('appointments.create'), false)
        ->assertDontSee('href="tel:', false);

    app(Settings::class)->set(['shop_phone' => '9876543210']);

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('href="tel:9876543210"', false);
});
