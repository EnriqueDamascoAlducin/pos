<?php

use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, BaseDataSeeder::class]);

    $this->main = Branch::firstOrFail();
    $this->izc = Branch::create(['name' => 'IZC']);

    $this->admin = User::factory()->create(['branch_id' => $this->main->id]);
    $this->admin->assignRole('admin');

    $this->manager = User::factory()->create(['branch_id' => $this->main->id]);
    $this->manager->assignRole('encargado');

    $this->bothBranches = [
        ['branch_id' => $this->main->id, 'quantity' => '100'],
        ['branch_id' => $this->izc->id, 'quantity' => '3'],
    ];
});

function branchProductPayload(array $stocks): array
{
    return [
        'name' => 'Producto 123',
        'sku' => '123',
        'unit_id' => Unit::first()->id,
        'cost' => '30',
        'price' => '40',
        'tax_rate' => '0.16',
        'price_includes_tax' => '1',
        'tracks_inventory' => '1',
        'active' => '1',
        'initial_stocks' => $stocks,
    ];
}

function stockIn(Branch $branch): float
{
    return (float) Stock::query()
        ->where('product_id', Product::where('sku', '123')->value('id'))
        ->where('branch_id', $branch->id)
        ->value('quantity');
}

it('un mismo SKU arranca con existencia distinta en cada sucursal', function () {
    $this->actingAs($this->admin)
        ->post(route('products.store'), branchProductPayload($this->bothBranches))
        ->assertRedirect(route('products.index'));

    expect(stockIn($this->main))->toBe(100.0)
        ->and(stockIn($this->izc))->toBe(3.0);

    $this->assertDatabaseHas('inventory_movements', ['branch_id' => $this->izc->id, 'quantity' => 3]);
});

it('el listado muestra el total, el desglose y filtra por sucursal', function () {
    $this->actingAs($this->admin)->post(route('products.store'), branchProductPayload($this->bothBranches));

    $this->get(route('products.index'))->assertInertia(fn ($page) => $page
        ->where('products.data.0.stock', fn ($v) => (float) $v === 103.0)
        ->has('products.data.0.stocks', 2)
        ->has('branches', 2));

    $this->get(route('products.index', ['branch_id' => $this->izc->id]))->assertInertia(fn ($page) => $page
        ->where('products.data.0.stock', fn ($v) => (float) $v === 3.0)
        ->where('totals.cost_value', '90.00'));
});

it('ajustar una sucursal no toca la otra', function () {
    $this->actingAs($this->admin)->post(route('products.store'), branchProductPayload($this->bothBranches));
    $product = Product::where('sku', '123')->firstOrFail();

    $this->post(route('inventory.adjust', $product), [
        'branch_id' => $this->izc->id, 'mode' => 'count', 'quantity' => 7, 'reason' => 'Conteo',
    ])->assertSessionHasNoErrors();

    expect(stockIn($this->main))->toBe(100.0)
        ->and(stockIn($this->izc))->toBe(7.0);

    $this->get(route('inventory.kardex', ['product' => $product, 'branch_id' => $this->izc->id]))
        ->assertInertia(fn ($page) => $page->where('stock', '7.000')->has('movements.data', 2));
});

it('el encargado no puede dar existencia inicial a otra sucursal', function () {
    $this->actingAs($this->manager)
        ->post(route('products.store'), branchProductPayload($this->bothBranches))
        ->assertSessionHasErrors('initial_stocks.1.branch_id');

    expect(Product::count())->toBe(0);

    $this->get(route('products.create'))->assertInertia(fn ($page) => $page->has('branches', 1));
});

it('el encargado solo consulta y ajusta el inventario de su sucursal', function () {
    $this->actingAs($this->manager)
        ->post(route('products.store'), branchProductPayload([$this->bothBranches[0]]))
        ->assertSessionHasNoErrors();
    $product = Product::where('sku', '123')->firstOrFail();

    $this->post(route('inventory.adjust', $product), [
        'branch_id' => $this->izc->id, 'mode' => 'in', 'quantity' => 5, 'reason' => 'x',
    ])->assertForbidden();
    $this->get(route('inventory.index', ['branch_id' => $this->izc->id]))->assertForbidden();
    $this->get(route('inventory.kardex', ['product' => $product, 'branch_id' => $this->izc->id]))->assertForbidden();
});

it('la búsqueda del punto de venta usa la existencia de la sucursal del cajero', function () {
    $this->actingAs($this->admin)->post(route('products.store'), branchProductPayload($this->bothBranches));

    $cashier = User::factory()->create(['branch_id' => $this->izc->id]);
    $cashier->assignRole('cajero');

    $this->actingAs($cashier)->getJson(route('pos.search', ['q' => '123']))
        ->assertJsonPath('0.stock', '3.000');
});
