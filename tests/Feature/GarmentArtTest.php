<?php

use App\Models\Category;
use App\Models\Design;
use App\Models\DesignImage;
use App\Support\GarmentArt;
use Database\Seeders\DatabaseSeeder;

test('garment names resolve to the matching illustration', function (array $hints, string $expected) {
    expect(GarmentArt::name(...$hints))->toBe($expected);
})->with([
    'blouse' => [['Designer Blouse'], 'blouse'],
    'bridal wins over lehenga' => [['Bridal Lehenga'], 'bridal'],
    'lehenga' => [['Lehenga Stitching'], 'lehenga'],
    'anarkali is a gown' => [['Anarkali'], 'gown'],
    'salwar suit' => [['Salwar Suit Stitching'], 'salwar-suit'],
    'kurti' => [['Kurti'], 'kurti'],
    'party wear' => [['Party Wear'], 'party'],
    'alteration shows fabric' => [['Alteration'], 'fabric'],
    'first matching hint wins' => [[null, '', 'Gown', 'Blouse'], 'gown'],
    'unknown falls back to the atelier' => [['Something else'], 'atelier'],
]);

test('every illustration the resolver can return exists on disk', function () {
    foreach (['bridal', 'lehenga', 'gown', 'blouse', 'salwar-suit', 'kurti', 'party', 'fabric', 'atelier'] as $name) {
        expect(public_path("images/art/{$name}.webp"))->toBeFile();
    }
});

test('designs without photos show their category illustration, uploaded photos win', function () {
    $category = Category::factory()->create(['name' => 'Lehenga']);
    $withoutPhoto = Design::factory()->for($category)->create(['title' => 'Mirror work set']);
    $withPhoto = Design::factory()->for($category)->create(['title' => 'Bridal red']);
    DesignImage::query()->create(['design_id' => $withPhoto->id, 'path' => 'designs/bridal-red.jpg']);

    $this->get(route('gallery.show', $withoutPhoto))->assertOk()->assertSee('images/art/lehenga.webp', false);
    $this->get(route('gallery.index'))->assertOk()->assertSee('designs/bridal-red.jpg', false);
});

test('an empty gallery shows the illustrated styles instead of a dead end', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertSee('explore the styles we stitch', false)
        ->assertSee('images/art/blouse.webp', false)
        ->assertSee('images/art/bridal.webp', false);

    $this->get(route('gallery.category', Category::query()->where('slug', 'gown')->firstOrFail()))
        ->assertOk()
        ->assertSee('Book a consultation')
        ->assertSee('images/art/gown.webp', false);

    $this->get(route('gallery.index', ['q' => 'nothing-matches']))
        ->assertOk()
        ->assertSee('No designs found');
});

test('the home page ships the tailoring scene, cut lines and swatch book', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-atelier', false)
        ->assertSee('data-cutline', false)
        ->assertSee('data-swatch-fan', false)
        ->assertSee('intro-curtain', false)
        ->assertSee('images/art/bridal.webp', false);
});
