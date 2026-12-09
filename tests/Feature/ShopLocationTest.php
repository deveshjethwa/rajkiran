<?php

use App\Models\User;
use App\Support\GoogleMapsLink;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;

const PLACE_URL = 'https://www.google.com/maps/place/Rajkiran+tailor/@19.1877112,72.8512611,19z/data=!3m1!4m6!3m5!1s0x3be7b71d6110a8ad:0xb88be3d29d465516!8m2!3d19.1877148!4d72.8517608!16s%2Fg%2F11c55vy8mx';

test('share links are expanded and pinned to the place, not the camera centre', function () {
    Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => PLACE_URL])]);

    $location = GoogleMapsLink::resolve('https://maps.app.goo.gl/n8dijpCMLsgcTebM9');

    expect($location['lat'])->toBe(19.1877148)
        ->and($location['lng'])->toBe(72.8517608)
        ->and($location['name'])->toBe('Rajkiran tailor')
        ->and($location['embed'])->toContain('output=embed')
        ->and($location['directions'])->toContain('destination=19.1877148,72.8517608');
});

test('embed URLs with longitude first are read correctly', function () {
    $location = GoogleMapsLink::resolve('https://www.google.com/maps/embed?pb=!1m18!1m12!2d72.8517608!3d19.1877148!2m3');

    expect($location['lat'])->toBe(19.1877148)->and($location['lng'])->toBe(72.8517608);
});

test('links without a location are rejected', function () {
    expect(GoogleMapsLink::resolve('https://www.google.com/maps'))->toBeNull()
        ->and(GoogleMapsLink::isGoogleMapsUrl('https://example.com/maps'))->toBeFalse()
        ->and(GoogleMapsLink::isGoogleMapsUrl('https://maps.app.goo.gl/abc'))->toBeTrue();
});

test('admins can set the shop location by pasting a share link', function () {
    Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => PLACE_URL])]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.settings.update', 'contact'), [
        'shop_map_link' => 'https://maps.app.goo.gl/n8dijpCMLsgcTebM9',
    ])->assertSessionHasNoErrors();

    $settings = app(Settings::class);
    $settings->flush();
    expect((float) $settings->get('shop_map_lat'))->toBe(19.1877148)
        ->and($settings->get('shop_map_embed'))->toContain('19.1877148,72.8517608');

    $this->get(route('contact'))->assertOk()
        ->assertSee(e($settings->get('shop_map_embed')), false)
        ->assertSee('Get directions');
});

test('a non-Google link is refused with a helpful message', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.settings.update', 'contact'), [
        'shop_map_link' => 'https://example.com/where',
    ])->assertSessionHasErrors('shop_map_link');
});
