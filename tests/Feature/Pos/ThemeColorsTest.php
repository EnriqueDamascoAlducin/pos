<?php

use App\Models\Branch;
use App\Models\Setting;
use App\Models\User;
use App\Support\ThemeColors;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, BaseDataSeeder::class]);

    $this->admin = User::factory()->create(['branch_id' => Branch::first()->id]);
    $this->admin->assignRole('admin');
});

it('comparte los colores predeterminados si no se han configurado', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('colors', ThemeColors::DEFAULTS));
});

it('guarda los colores elegidos y los comparte a toda la app', function () {
    $this->actingAs($this->admin)->post(route('admin.business.update'), [
        'business_name' => 'Ferretería',
        'default_tax_rate' => '0.16',
        'color_grid_header_bg' => '#14532D',
        'color_sales_primary' => '#7c3aed',
    ])->assertSessionHasNoErrors();

    expect(Setting::get('color_grid_header_bg'))->toBe('#14532d');

    $this->get(route('sales.index'))->assertInertia(fn ($page) => $page
        ->where('colors.color_grid_header_bg', '#14532d')
        ->where('colors.color_sales_primary', '#7c3aed')
        ->where('colors.color_grid_stripe', ThemeColors::DEFAULTS['color_grid_stripe']));

    $this->get(route('admin.business.edit'))
        ->assertInertia(fn ($page) => $page->where('colorDefaults', ThemeColors::DEFAULTS));
});

it('no cambia los colores si la petición no los trae', function () {
    Setting::set('color_sales_primary', '#123456');

    $this->actingAs($this->admin)->post(route('admin.business.update'), [
        'business_name' => 'Ferretería',
        'default_tax_rate' => '0.16',
    ])->assertSessionHasNoErrors();

    expect(Setting::get('color_sales_primary'))->toBe('#123456');
});

it('rechaza colores inválidos', function (string $value) {
    $this->actingAs($this->admin)->post(route('admin.business.update'), [
        'business_name' => 'Ferretería',
        'default_tax_rate' => '0.16',
        'color_grid_hover' => $value,
    ])->assertSessionHasErrors('color_grid_hover');
})->with(['red', '#fff', '#12345g', '', '#123456;}body{display:none']);

it('ignora un color guardado inválido y usa el predeterminado', function () {
    Setting::set('color_grid_header_text', 'url(javascript:alert(1))');

    expect(ThemeColors::current()['color_grid_header_text'])
        ->toBe(ThemeColors::DEFAULTS['color_grid_header_text']);
});

it('un cajero no puede cambiar los colores', function () {
    $cashier = User::factory()->create(['branch_id' => Branch::first()->id]);
    $cashier->assignRole('cajero');

    $this->actingAs($cashier)->post(route('admin.business.update'), [
        'business_name' => 'X',
        'default_tax_rate' => '0.16',
        'color_grid_header_bg' => '#000000',
    ])->assertForbidden();

    expect(Setting::get('color_grid_header_bg'))->toBeNull();
});
