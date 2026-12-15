<?php

use App\Actions\Cash\OpenCashSession;
use App\Models\Branch;
use App\Models\StockTransfer;
use App\Models\User;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, BaseDataSeeder::class]);

    $this->main = Branch::first();
    $this->admin = User::factory()->create(['branch_id' => $this->main->id]);
    $this->admin->assignRole('admin');

    $this->actingAs($this->admin)->post(route('admin.branches.store'), ['name' => 'Bodega'])->assertRedirect();
    $this->branch = Branch::where('name', 'Bodega')->firstOrFail();
});

it('crea la sucursal activa aunque no venga el campo', function () {
    expect($this->branch->active)->toBeTrue();
});

it('desactiva desde el formulario cuando el checkbox va sin marcar', function () {
    $this->put(route('admin.branches.update', $this->branch), ['name' => 'Bodega'])
        ->assertSessionHasNoErrors();

    expect($this->branch->fresh()->active)->toBeFalse();
});

it('desactiva y vuelve a activar con el botón directo', function () {
    $this->put(route('admin.branches.update', $this->branch), ['name' => 'Bodega', 'active' => false])
        ->assertSessionHasNoErrors();
    expect($this->branch->fresh()->active)->toBeFalse();

    $this->put(route('admin.branches.update', $this->branch), ['name' => 'Bodega', 'active' => true])
        ->assertSessionHasNoErrors();
    expect($this->branch->fresh()->active)->toBeTrue();
});

it('no deja desactivar una sucursal con turno de caja abierto', function () {
    app(OpenCashSession::class)->handle($this->branch->cashRegisters()->first(), $this->admin, '0');

    $this->put(route('admin.branches.update', $this->branch), ['name' => 'Bodega', 'active' => false])
        ->assertSessionHasErrors('active');

    expect($this->branch->fresh()->active)->toBeTrue();
});

it('no deja desactivar una sucursal con traspasos pendientes', function () {
    StockTransfer::create([
        'type' => StockTransfer::TYPE_SEND,
        'from_branch_id' => $this->main->id,
        'to_branch_id' => $this->branch->id,
        'status' => StockTransfer::STATUS_PENDING,
        'user_id' => $this->admin->id,
    ]);

    $this->put(route('admin.branches.update', $this->branch), ['name' => 'Bodega', 'active' => false])
        ->assertSessionHasErrors('active');

    expect($this->branch->fresh()->active)->toBeTrue();
});
