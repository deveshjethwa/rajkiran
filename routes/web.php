<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Public;
use App\Http\Controllers\Staff;
use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::get('/', [Public\HomeController::class, 'index'])->name('home');
Route::get('/about-us', [Public\PageController::class, 'about'])->name('about');
Route::get('/privacy-policy', [Public\PageController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [Public\PageController::class, 'terms'])->name('terms');
Route::get('/services', [Public\ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [Public\ServiceController::class, 'show'])->name('services.show');
Route::get('/design-gallery', [Public\GalleryController::class, 'index'])->name('gallery.index');
Route::get('/designs/{category:slug}', [Public\GalleryController::class, 'category'])->name('gallery.category');
Route::get('/design/{design:slug}', [Public\GalleryController::class, 'show'])->name('gallery.show');
Route::post('/design/{design:slug}/enquire', [Public\EnquiryController::class, 'design'])->middleware('throttle:public-forms')->name('gallery.enquire');
Route::get('/contact-us', [Public\ContactController::class, 'show'])->name('contact');
Route::post('/contact-us', [Public\ContactController::class, 'store'])->middleware('throttle:public-forms')->name('contact.store');
Route::get('/book-appointment', [Public\AppointmentController::class, 'create'])->name('appointments.create');
Route::post('/book-appointment', [Public\AppointmentController::class, 'store'])->middleware('throttle:public-forms')->name('appointments.store');
Route::get('/appointment-slots', [Public\AppointmentController::class, 'slots'])->middleware('throttle:60,1')->name('appointments.slots');
Route::get('/appointment-booked/{reference}', [Public\AppointmentController::class, 'thanks'])->name('appointments.thanks');

Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])->middleware('throttle:120,1')->name('webhooks.whatsapp');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:public-forms');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:public-forms')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:public-forms')->name('password.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/dashboard', fn () => redirect(auth()->user()->homeRoute()))->middleware('auth')->name('dashboard');

/*
|--------------------------------------------------------------------------
| Customer portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:customer'])->prefix('my-account')->name('customer.')->group(function () {
    Route::get('/', [Customer\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [Customer\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Customer\OrderController::class, 'show'])->name('orders.show');
    Route::get('/measurements', [Customer\MeasurementController::class, 'index'])->name('measurements.index');
    Route::get('/measurements/{measurement}', [Customer\MeasurementController::class, 'show'])->name('measurements.show');
    Route::get('/appointments', [Customer\AppointmentController::class, 'index'])->name('appointments.index');
    Route::patch('/appointments/{appointment}/cancel', [Customer\AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::get('/invoices', [Customer\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}/pdf', [Customer\InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/payments', [Customer\PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}/receipt', [Customer\PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::get('/enquiries', [Customer\EnquiryController::class, 'index'])->name('enquiries.index');
    Route::get('/profile', [Customer\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Customer\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [Customer\ProfileController::class, 'password'])->name('profile.password');
});

/*
|--------------------------------------------------------------------------
| Staff / tailor portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [Staff\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [Staff\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Staff\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [Staff\OrderController::class, 'status'])->name('orders.status');
    Route::post('/orders/{order}/notes', [Staff\OrderController::class, 'note'])->name('orders.notes');
    Route::get('/measurements/{measurement}/pdf', [Staff\OrderController::class, 'measurementPdf'])->name('measurements.pdf');
    Route::get('/profile', [Staff\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Staff\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [Staff\ProfileController::class, 'password'])->name('profile.password');
});

/*
|--------------------------------------------------------------------------
| Admin / back office
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:backoffice'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [Admin\SearchController::class, 'index'])->name('search');
    Route::post('/notifications/read', [Admin\NotificationController::class, 'markAllRead'])->name('notifications.read');
    Route::get('/notifications/{id}', [Admin\NotificationController::class, 'open'])->name('notifications.open');
    Route::patch('/toggle/{type}/{id}', Admin\ToggleController::class)->name('toggle');

    Route::middleware('permission:customers')->group(function () {
        Route::resource('customers', Admin\CustomerController::class);
        Route::get('/customers-lookup', [Admin\CustomerController::class, 'lookup'])->name('customers.lookup');
        Route::post('/customers/{customer}/portal-access', [Admin\CustomerController::class, 'portalAccess'])->name('customers.portal');
    });

    Route::middleware('permission:measurements')->group(function () {
        Route::get('/measurements', [Admin\MeasurementController::class, 'index'])->name('measurements.index');
        Route::get('/customers/{customer}/measurements/create', [Admin\MeasurementController::class, 'create'])->name('measurements.create');
        Route::post('/customers/{customer}/measurements', [Admin\MeasurementController::class, 'store'])->name('measurements.store');
        Route::get('/measurements/{measurement}', [Admin\MeasurementController::class, 'show'])->name('measurements.show');
        Route::get('/measurements/{measurement}/pdf', [Admin\MeasurementController::class, 'pdf'])->name('measurements.pdf');
        Route::delete('/measurements/{measurement}', [Admin\MeasurementController::class, 'destroy'])->name('measurements.destroy');
        Route::get('/measurement-templates/{template}/fields', [Admin\MeasurementTemplateController::class, 'fields'])->name('measurement-templates.fields');
    });

    Route::middleware('permission:orders')->group(function () {
        Route::resource('orders', Admin\OrderController::class);
        Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'status'])->name('orders.status');
        Route::patch('/orders/{order}/assign', [Admin\OrderController::class, 'assign'])->name('orders.assign');
        Route::post('/orders/{order}/notes', [Admin\OrderController::class, 'note'])->name('orders.notes');
        Route::delete('/orders/{order}/images/{image}', [Admin\OrderController::class, 'destroyImage'])->name('orders.images.destroy');
        Route::get('/orders/{order}/receipt', [Admin\OrderController::class, 'receipt'])->name('orders.receipt');
        Route::get('/customers/{customer}/order-data', [Admin\OrderController::class, 'customerData'])->name('orders.customer-data');
    });

    Route::middleware('permission:payments')->group(function () {
        Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('/orders/{order}/payments', [Admin\PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}/receipt', [Admin\PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::delete('/payments/{payment}', [Admin\PaymentController::class, 'destroy'])->name('payments.destroy');
        Route::post('/orders/{order}/payment-reminder', [Admin\PaymentController::class, 'reminder'])->name('payments.reminder');
        Route::get('/invoices', [Admin\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [Admin\InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/pdf', [Admin\InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });

    Route::middleware('permission:appointments')->group(function () {
        Route::get('/appointments/calendar', [Admin\AppointmentController::class, 'calendar'])->name('appointments.calendar');
        Route::resource('appointments', Admin\AppointmentController::class)->except(['edit', 'destroy']);
        Route::patch('/appointments/{appointment}/status', [Admin\AppointmentController::class, 'status'])->name('appointments.status');
        Route::patch('/appointments/{appointment}/reschedule', [Admin\AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    });

    Route::middleware('permission:catalog')->group(function () {
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('services', Admin\ServiceController::class)->except('show');
        Route::resource('designs', Admin\DesignController::class)->except('show');
        Route::delete('/design-images/{image}', [Admin\DesignController::class, 'destroyImage'])->name('designs.images.destroy');
    });

    Route::middleware('permission:enquiries')->group(function () {
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
    });

    Route::middleware('permission:inventory')->group(function () {
        Route::resource('inventory', Admin\InventoryController::class)->parameters(['inventory' => 'item']);
        Route::post('/inventory/{item}/movements', [Admin\InventoryController::class, 'movement'])->name('inventory.movements');
        Route::get('/stock-history', [Admin\InventoryController::class, 'history'])->name('inventory.history');
        Route::resource('suppliers', Admin\SupplierController::class)->except('show');
    });

    Route::middleware('permission:reports')->group(function () {
        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{type}/export/{format}', [Admin\ReportController::class, 'export'])->whereIn('format', ['pdf', 'xlsx'])->name('reports.export');
    });

    Route::middleware('permission:content')->group(function () {
        Route::resource('banners', Admin\BannerController::class)->except('show');
        Route::resource('testimonials', Admin\TestimonialController::class)->except('show');
        Route::resource('offers', Admin\OfferController::class)->except('show');
        Route::get('/pages', [Admin\PageController::class, 'index'])->name('pages.index');
        Route::get('/pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
        Route::put('/pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');
    });

    Route::middleware('permission:whatsapp')->group(function () {
        Route::get('/whatsapp', [Admin\WhatsAppController::class, 'index'])->name('whatsapp.index');
        Route::post('/whatsapp/{message}/retry', [Admin\WhatsAppController::class, 'retry'])->name('whatsapp.retry');
        Route::post('/whatsapp/send', [Admin\WhatsAppController::class, 'send'])->name('whatsapp.send');
    });

    Route::middleware('can:admin')->group(function () {
        Route::resource('measurement-templates', Admin\MeasurementTemplateController::class)->parameters(['measurement-templates' => 'template'])->except('show');
        Route::resource('staff', Admin\StaffController::class)->parameters(['staff' => 'user'])->except('show');
        Route::get('/settings/{tab?}', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings/{tab}', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::get('/whatsapp-templates', [Admin\WhatsAppController::class, 'templates'])->name('whatsapp.templates');
        Route::put('/whatsapp-templates', [Admin\WhatsAppController::class, 'updateTemplates'])->name('whatsapp.templates.update');
    });

    Route::get('/profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');
});
