<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, BaseDataSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->actingAs($this->admin);

    $this->category = Category::create(['name' => 'Frenos']);

    $make = fn (string $sku, string $cost, string $price, array $extra = []) => Product::create([
        'name' => "Producto {$sku}", 'sku' => $sku, 'unit_id' => Unit::first()->id, 'cost' => $cost, 'price' => $price, ...$extra,
    ]);

    $this->a = $make('A1', '18.37', '20', ['category_id' => $this->category->id]);
    $this->b = $make('B1', '100', '110');
    $this->free = $make('C1', '0', '50');
    $this->wholesale = $make('D1', '10', '20', ['wholesale_price' => '15', 'wholesale_min_quantity' => '6']);
});

it('actualiza solo los seleccionados', function () {
    $this->post(route('products.margin.update'), ['percent' => '30', 'scope' => 'selected', 'ids' => [$this->a->id]])
        ->assertSessionHasNoErrors();

    expect((string) $this->a->fresh()->price)->toBe('23.88') // 18.37 × 1.30 = 23.881
        ->and((string) $this->b->fresh()->price)->toBe('110.00');
});

it('actualiza todos los del filtro por categoría o búsqueda', function () {
    $this->post(route('products.margin.update'), ['percent' => '50', 'scope' => 'filtered', 'category_id' => $this->category->id])
        ->assertSessionHasNoErrors();
    expect((string) $this->a->fresh()->price)->toBe('27.56') // 27.555
        ->and((string) $this->b->fresh()->price)->toBe('110.00');

    $this->post(route('products.margin.update'), ['percent' => '25.5', 'scope' => 'filtered', 'search' => 'B1'])
        ->assertSessionHasNoErrors();
    expect((string) $this->b->fresh()->price)->toBe('125.50')
        ->and((string) $this->a->fresh()->price)->toBe('27.56');
});

it('sin filtro actualiza todos, omite los que no tienen costo y no toca mayoreo ni eliminados', function () {
    $this->b->delete();

    $this->post(route('products.margin.update'), ['percent' => '40', 'scope' => 'filtered'])->assertSessionHasNoErrors();

    expect((string) $this->a->fresh()->price)->toBe('25.72')
        ->and((string) $this->free->fresh()->price)->toBe('50.00')
        ->and((string) $this->wholesale->fresh()->price)->toBe('14.00')
        ->and((string) $this->wholesale->fresh()->wholesale_price)->toBe('15.00')
        ->and((string) $this->b->fresh()->price)->toBe('110.00');
});

it('la vista previa cuenta y no guarda', function () {
    $this->postJson(route('products.margin.preview'), ['percent' => '10', 'scope' => 'filtered'])
        ->assertOk()
        ->assertJson(['updates' => 2, 'unchanged' => 1, 'without_cost' => 1, 'below_wholesale' => 1])
        ->assertJsonPath('sample.0.new_price', '20.21');

    expect((string) $this->a->fresh()->price)->toBe('20.00');
});

it('valida el porcentaje y la selección', function (array $data, string $error) {
    $this->post(route('products.margin.update'), $data)->assertSessionHasErrors($error);

    expect((string) $this->b->fresh()->price)->toBe('110.00');
})->with([
    'sin porcentaje' => [['percent' => '', 'scope' => 'filtered'], 'percent'],
    'negativo' => [['percent' => '-5', 'scope' => 'filtered'], 'percent'],
    'excesivo' => [['percent' => '1001', 'scope' => 'filtered'], 'percent'],
    'nada seleccionado' => [['percent' => '10', 'scope' => 'selected', 'ids' => []], 'ids'],
    'sin alcance' => [['percent' => '10'], 'scope'],
]);

it('el cajero no puede cambiar márgenes', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole('cajero');

    $data = ['percent' => '10', 'scope' => 'filtered'];
    $this->actingAs($cashier)->post(route('products.margin.update'), $data)->assertForbidden();
    $this->postJson(route('products.margin.preview'), $data)->assertForbidden();
});
