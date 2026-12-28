<?php

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, BaseDataSeeder::class]);
    Storage::fake('public');

    $this->admin = User::factory()->create(['branch_id' => Branch::first()->id]);
    $this->admin->assignRole('admin');
    $this->actingAs($this->admin);

    $this->payload = [
        'name' => 'Balata', 'sku' => 'BAL-1', 'unit_id' => Unit::first()->id,
        'cost' => '30', 'price' => '40', 'tax_rate' => '0.16', 'active' => '1',
    ];

    $this->photos = fn (int $count) => collect(range(1, $count))
        ->map(fn (int $i) => UploadedFile::fake()->image("foto{$i}.jpg", 50, 50))->all();

    $this->createProduct = function (int $photos): Product {
        $this->post(route('products.store'), [...$this->payload, 'images' => ($this->photos)($photos)])
            ->assertSessionHasNoErrors();

        return Product::where('sku', 'BAL-1')->firstOrFail();
    };
});

it('registra un producto con fotos y la principal elegida va primero', function () {
    $this->post(route('products.store'), [
        ...$this->payload, 'images' => ($this->photos)(3), 'main_image' => 'new-2',
    ])->assertSessionHasNoErrors();

    $images = Product::where('sku', 'BAL-1')->firstOrFail()->images;

    expect($images)->toHaveCount(3)
        ->and($images->pluck('position')->all())->toBe([0, 1, 2])
        ->and($images->first()->id)->toBe(ProductImage::max('id'));

    $images->each(fn ($image) => Storage::disk('public')->assertExists($image->path));
});

it('al editar agrega y quita fotos, y borra el archivo quitado', function () {
    $product = ($this->createProduct)(2);
    [$first, $second] = $product->images->all();

    $this->put(route('products.update', $product), [
        ...$this->payload,
        'images' => ($this->photos)(1),
        'remove_images' => [$first->id],
        'main_image' => 'new-0',
    ])->assertSessionHasNoErrors();

    $images = $product->images()->get();

    expect($images)->toHaveCount(2)
        ->and($images->last()->id)->toBe($second->id);
    Storage::disk('public')->assertMissing($first->path);
    Storage::disk('public')->assertExists($second->path);
});

it('editar sin tocar las fotos las conserva', function () {
    $product = ($this->createProduct)(2);

    $this->put(route('products.update', $product), $this->payload)->assertSessionHasNoErrors();

    expect($product->images()->count())->toBe(2);
});

it('no quita fotos de otro producto', function () {
    $image = ($this->createProduct)(1)->images->first();
    $other = Product::create(['name' => 'Otro', 'unit_id' => Unit::first()->id, 'price' => 10]);

    $this->put(route('products.update', $other), [
        ...$this->payload, 'sku' => 'OTRO', 'remove_images' => [$image->id],
    ])->assertSessionHasNoErrors();

    expect($image->fresh())->not->toBeNull();
    Storage::disk('public')->assertExists($image->path);
});

it('limita a 6 fotos contando las guardadas', function () {
    $product = ($this->createProduct)(5);

    $this->put(route('products.update', $product), [...$this->payload, 'images' => ($this->photos)(2)])
        ->assertSessionHasErrors('images');

    $this->put(route('products.update', $product), [
        ...$this->payload, 'images' => ($this->photos)(2), 'remove_images' => [$product->images->first()->id],
    ])->assertSessionHasNoErrors();

    expect($product->images()->count())->toBe(6);
});

it('rechaza archivos que no son imagen', function () {
    $this->post(route('products.store'), [
        ...$this->payload, 'images' => [UploadedFile::fake()->create('virus.php', 10, 'text/x-php')],
    ])->assertSessionHasErrors('images.0');

    expect(Product::count())->toBe(0);
});

it('muestra las fotos en el grid, al editar y en la búsqueda de venta', function () {
    $product = ($this->createProduct)(2);
    $url = $product->images->first()->url;

    $this->get(route('products.index'))
        ->assertInertia(fn ($page) => $page->has('products.data.0.images', 2)->where('products.data.0.images.0.url', $url));
    $this->get(route('products.edit', $product))
        ->assertInertia(fn ($page) => $page->has('product.images', 2));
    $this->getJson(route('pos.search', ['q' => 'BAL-1']))->assertJsonPath('0.image_url', $url);
});
