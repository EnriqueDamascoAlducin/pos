<?php

use App\Actions\Inventory\RegisterInventoryMovement;
use App\Enums\InventoryMovementType;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\Unit;
use App\Models\User;
use App\Queries\InventoryValuation;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, BaseDataSeeder::class]);

    $this->main = Branch::firstOrFail();
    $this->izc = Branch::create(['name' => 'IZC']);
    $this->other = Branch::create(['name' => 'Otra']);

    $user = fn (Branch $branch, string $role) => tap(
        User::factory()->create(['branch_id' => $branch->id]),
        fn (User $u) => $u->assignRole($role),
    );
    $this->admin = $user($this->main, 'admin');
    $this->mainManager = $user($this->main, 'encargado');
    $this->izcManager = $user($this->izc, 'encargado');
    $this->otherManager = $user($this->other, 'encargado');
    $this->cashier = $user($this->izc, 'cajero');

    $this->product = Product::create([
        'name' => 'Producto 123', 'sku' => '123', 'unit_id' => Unit::where('abbreviation', 'pza')->value('id'),
        'cost' => '30', 'price' => '40',
    ]);

    DB::transaction(fn () => app(RegisterInventoryMovement::class)->handle(
        $this->product, $this->main->id, InventoryMovementType::Adjustment, '100',
    ));
});

/** @return array{0: float, 1: float} disponible y congelado */
function stockState(Product $product, Branch $branch): array
{
    $stock = Stock::where('product_id', $product->id)->where('branch_id', $branch->id)->first();

    return [(float) ($stock?->quantity ?? 0), (float) ($stock?->frozen ?? 0)];
}

function transferPayload($test, array $overrides = []): array
{
    return array_merge([
        'type' => 'send',
        'from_branch_id' => $test->main->id,
        'to_branch_id' => $test->izc->id,
        'items' => [['product_id' => $test->product->id, 'quantity' => '10']],
    ], $overrides);
}

it('paso 1: al enviar, la mercancía queda congelada en el origen y no llega al destino', function () {
    $this->actingAs($this->mainManager)->post(route('transfers.store'), transferPayload($this))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('transfers.show', StockTransfer::firstOrFail()));

    expect(stockState($this->product, $this->main))->toBe([90.0, 10.0])
        ->and(stockState($this->product, $this->izc))->toBe([0.0, 0.0]);

    $this->assertDatabaseHas('inventory_movements', [
        'branch_id' => $this->main->id, 'type' => 'transfer_out', 'quantity' => -10, 'balance' => 90,
    ]);
});

it('paso 2: al confirmar, se descongela y entra al destino', function () {
    $this->actingAs($this->mainManager)->post(route('transfers.store'), transferPayload($this));
    $transfer = StockTransfer::firstOrFail();

    $this->actingAs($this->izcManager)->post(route('transfers.receive', $transfer))->assertSessionHasNoErrors();

    expect(stockState($this->product, $this->main))->toBe([90.0, 0.0])
        ->and(stockState($this->product, $this->izc))->toBe([10.0, 0.0])
        ->and($transfer->fresh()->status)->toBe('received')
        ->and($transfer->fresh()->received_by)->toBe($this->izcManager->id);

    $this->assertDatabaseHas('inventory_movements', [
        'branch_id' => $this->izc->id, 'type' => 'transfer_in', 'quantity' => 10, 'balance' => 10,
    ]);
});

it('solicitar también congela la mercancía del origen', function () {
    $this->actingAs($this->izcManager)
        ->post(route('transfers.store'), transferPayload($this, ['type' => 'request']))
        ->assertSessionHasNoErrors();

    expect(stockState($this->product, $this->main))->toBe([90.0, 10.0])
        ->and(StockTransfer::firstOrFail()->type)->toBe('request')
        ->and(StockTransfer::firstOrFail()->status)->toBe('requested');
});

it('una solicitud no se puede recibir hasta que el origen la apruebe', function () {
    $this->actingAs($this->izcManager)->post(route('transfers.store'), transferPayload($this, ['type' => 'request']));
    $transfer = StockTransfer::firstOrFail();

    // Ni recibirla antes de tiempo ni aprobarse a sí mismo.
    $this->post(route('transfers.receive', $transfer))->assertSessionHasErrors('transfer');
    $this->post(route('transfers.approve', $transfer))->assertForbidden();
    $this->actingAs($this->otherManager)->post(route('transfers.approve', $transfer))->assertForbidden();
    expect(stockState($this->product, $this->izc))->toBe([0.0, 0.0]);

    $this->actingAs($this->mainManager);
    $this->get(route('transfers.index', ['status' => 'requested']))->assertInertia(fn ($page) => $page
        ->has('transfers.data', 1)->where('transfers.data.0.can_approve', true)->where('transfers.data.0.can_receive', false));
    $this->post(route('transfers.approve', $transfer))->assertSessionHasNoErrors();
    $this->post(route('transfers.approve', $transfer))->assertSessionHasErrors('transfer');

    // Aprobar no mueve existencias.
    expect(stockState($this->product, $this->main))->toBe([90.0, 10.0])
        ->and($transfer->fresh()->status)->toBe('pending')
        ->and($transfer->fresh()->approved_by)->toBe($this->mainManager->id);

    $this->actingAs($this->izcManager)->post(route('transfers.receive', $transfer))->assertSessionHasNoErrors();
    expect(stockState($this->product, $this->main))->toBe([90.0, 0.0])
        ->and(stockState($this->product, $this->izc))->toBe([10.0, 0.0]);
});

it('el origen puede rechazar una solicitud y recupera su mercancía', function () {
    $this->actingAs($this->izcManager)->post(route('transfers.store'), transferPayload($this, ['type' => 'request']));
    $transfer = StockTransfer::firstOrFail();

    $this->actingAs($this->mainManager)
        ->post(route('transfers.cancel', $transfer), ['reason' => 'La necesito'])->assertSessionHasNoErrors();
    $this->post(route('transfers.approve', $transfer))->assertSessionHasErrors('transfer');

    expect(stockState($this->product, $this->main))->toBe([100.0, 0.0])
        ->and($transfer->fresh()->status)->toBe('cancelled');
});

it('un envío no necesita aprobación', function () {
    $this->actingAs($this->mainManager)->post(route('transfers.store'), transferPayload($this));
    $transfer = StockTransfer::firstOrFail();

    expect($transfer->status)->toBe('pending');
    $this->post(route('transfers.approve', $transfer))->assertSessionHasErrors('transfer');
});

it('cancelar regresa la mercancía al origen', function () {
    $this->actingAs($this->mainManager)->post(route('transfers.store'), transferPayload($this));
    $transfer = StockTransfer::firstOrFail();

    $this->post(route('transfers.cancel', $transfer))->assertSessionHasErrors('reason');
    $this->post(route('transfers.cancel', $transfer), ['reason' => 'No salió'])->assertSessionHasNoErrors();

    expect(stockState($this->product, $this->main))->toBe([100.0, 0.0])
        ->and($transfer->fresh()->status)->toBe('cancelled');
});

it('no se puede confirmar dos veces ni cancelar lo ya recibido', function () {
    $this->actingAs($this->admin)->post(route('transfers.store'), transferPayload($this));
    $transfer = StockTransfer::firstOrFail();

    $this->post(route('transfers.receive', $transfer))->assertSessionHasNoErrors();
    $this->post(route('transfers.receive', $transfer))->assertSessionHasErrors('transfer');
    $this->post(route('transfers.cancel', $transfer), ['reason' => 'x'])->assertSessionHasErrors('transfer');

    expect(stockState($this->product, $this->main))->toBe([90.0, 0.0])
        ->and(stockState($this->product, $this->izc))->toBe([10.0, 0.0]);
});

it('no deja traspasar más de lo disponible, ni lo ya congelado, ni permitiendo negativos', function () {
    Setting::set('allow_negative_stock', '1');
    $this->actingAs($this->mainManager);

    $this->post(route('transfers.store'), transferPayload($this, [
        'items' => [['product_id' => $this->product->id, 'quantity' => '60']],
    ]))->assertSessionHasNoErrors();

    $this->post(route('transfers.store'), transferPayload($this, [
        'items' => [['product_id' => $this->product->id, 'quantity' => '41']],
    ]))->assertSessionHasErrors('items.0.quantity');

    expect(StockTransfer::count())->toBe(1)
        ->and(stockState($this->product, $this->main))->toBe([40.0, 60.0]);
});

it('si un producto falla, no se congela ninguno', function () {
    $second = Product::create([
        'name' => 'Sin existencia', 'sku' => '456', 'unit_id' => $this->product->unit_id, 'cost' => '1', 'price' => '2',
    ]);

    // El producto con error va primero: el error debe señalar su renglón.
    $this->actingAs($this->mainManager)->post(route('transfers.store'), transferPayload($this, ['items' => [
        ['product_id' => $second->id, 'quantity' => '1'],
        ['product_id' => $this->product->id, 'quantity' => '10'],
    ]]))->assertSessionHasErrors('items.0.quantity');

    expect(StockTransfer::count())->toBe(0)
        ->and(InventoryMovement::where('type', 'transfer_out')->count())->toBe(0)
        ->and(stockState($this->product, $this->main))->toBe([100.0, 0.0]);
});

it('valida sucursales, cantidades y productos', function (array $overrides, string $error) {
    $this->actingAs($this->admin)->post(route('transfers.store'), transferPayload($this, $overrides))
        ->assertSessionHasErrors($error);

    expect(StockTransfer::count())->toBe(0);
})->with([
    'mismo origen y destino' => fn () => [['to_branch_id' => $this->main->id], 'to_branch_id'],
    'sin productos' => fn () => [['items' => []], 'items'],
    'cantidad cero' => fn () => [['items' => [['product_id' => $this->product->id, 'quantity' => '0']]], 'items.0.quantity'],
    'fracción de pieza' => fn () => [['items' => [['product_id' => $this->product->id, 'quantity' => '1.5']]], 'items.0.quantity'],
]);

it('cada quien opera solo lo de su sucursal', function () {
    // No puede enviar lo de otra sucursal ni solicitar para otra.
    $this->actingAs($this->izcManager)->post(route('transfers.store'), transferPayload($this))->assertForbidden();
    $this->actingAs($this->mainManager)
        ->post(route('transfers.store'), transferPayload($this, ['type' => 'request']))->assertForbidden();

    $this->post(route('transfers.store'), transferPayload($this))->assertSessionHasNoErrors();
    $transfer = StockTransfer::firstOrFail();

    // El origen no confirma la recepción.
    $this->post(route('transfers.receive', $transfer))->assertForbidden();

    // Un tercero no lo ve ni lo mueve.
    $this->actingAs($this->otherManager);
    $this->get(route('transfers.show', $transfer))->assertForbidden();
    $this->post(route('transfers.receive', $transfer))->assertForbidden();
    $this->post(route('transfers.cancel', $transfer), ['reason' => 'x'])->assertForbidden();
    $this->get(route('transfers.index'))->assertInertia(fn ($page) => $page->has('transfers.data', 0));

    // El cajero no tiene acceso a traspasos.
    $this->actingAs($this->cashier)->get(route('transfers.index'))->assertForbidden();

    expect(stockState($this->product, $this->main))->toBe([90.0, 10.0]);
});

it('muestra el traspaso al destino con la opción de recibir', function () {
    $this->actingAs($this->mainManager)->post(route('transfers.store'), transferPayload($this));
    $transfer = StockTransfer::firstOrFail();

    $this->get(route('transfers.show', $transfer))->assertInertia(fn ($page) => $page
        ->where('transfer.can_receive', false)->where('transfer.can_cancel', true));

    $this->actingAs($this->izcManager)->get(route('transfers.index', ['status' => 'pending']))
        ->assertInertia(fn ($page) => $page->component('transfers/index')
            ->has('transfers.data', 1)->where('transfers.data.0.can_receive', true));
    $this->get(route('transfers.show', $transfer))->assertInertia(fn ($page) => $page
        ->component('transfers/show')->has('transfer.items', 1)->where('transfer.can_receive', true));
    $this->get(route('transfers.create'))->assertInertia(fn ($page) => $page->has('branches', 3)->where('anyBranch', false));
});

it('lo congelado no es vendible pero sigue contando en el valor del inventario', function () {
    $this->actingAs($this->mainManager)->post(route('transfers.store'), transferPayload($this));

    $row = (new InventoryValuation)->products()->whereKey($this->product->id)->firstOrFail();
    expect((float) $row->stock)->toBe(90.0)
        ->and((float) $row->frozen)->toBe(10.0)
        ->and((float) $row->stock_cost_value)->toBe(3000.0)
        ->and((new InventoryValuation)->totals()['cost_value'])->toBe('3000.00')
        ->and((new InventoryValuation)->totals()['units'])->toBe('100.000');

    $this->getJson(route('pos.search', ['q' => '123']))->assertJsonPath('0.stock', '90.000');
});

it('el buscador muestra lo disponible en la sucursal indicada', function () {
    $this->actingAs($this->izcManager);

    expect((float) $this->getJson(route('inventory.search', ['q' => '123']))->json('0.stock'))->toBe(0.0)
        ->and((float) $this->getJson(route('inventory.search', ['q' => '123', 'branch_id' => $this->main->id]))->json('0.stock'))->toBe(100.0);
});

it('un producto eliminado en camino todavía se puede recibir', function () {
    $this->actingAs($this->admin)->post(route('transfers.store'), transferPayload($this));
    $this->product->delete();

    $this->post(route('transfers.receive', StockTransfer::firstOrFail()))->assertSessionHasNoErrors();

    expect(stockState($this->product, $this->izc))->toBe([10.0, 0.0]);
});
