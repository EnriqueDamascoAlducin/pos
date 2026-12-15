<?php

namespace Database\Seeders;

use App\Actions\Inventory\RegisterInventoryMovement;
use App\Enums\InventoryMovementType;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo para visitas a ferreterías y refaccionarias (demo-pos.myflight.com.mx).
 *
 * php artisan migrate:fresh --seeder=FerreteriaDemoSeeder
 *
 * Usuarios: 1 = admin, 2 = encargado, 101 = cajero. Contraseña "password"; el admin
 * y el encargado autorizan con la clave 1234.
 */
class FerreteriaDemoSeeder extends Seeder
{
    public function run(RegisterInventoryMovement $inventory): void
    {
        $this->call([RolesAndPermissionsSeeder::class, BaseDataSeeder::class]);

        Setting::set('business_name', 'Ferretería y Refacciones Demo');
        Setting::set('business_address', 'Av. Principal 123, Centro');
        Setting::set('business_phone', '55 0000 0000');

        $u = Unit::pluck('id', 'abbreviation');
        $branch = Branch::first();

        $cat = fn (string $name) => Category::firstOrCreate(['name' => $name])->id;

        $products = [
            // Ferretería
            ['barcode' => '7501206612345', 'name' => 'Martillo de uña 16 oz', 'category' => 'Herramienta', 'unit' => 'pza', 'cost' => '95.00', 'price' => '149.00'],
            ['barcode' => '7501206612352', 'name' => 'Desarmador plano 1/4 x 6"', 'category' => 'Herramienta', 'unit' => 'pza', 'cost' => '28.00', 'price' => '45.00'],
            ['barcode' => '7501206612369', 'name' => 'Pinza de electricista 8"', 'category' => 'Herramienta', 'unit' => 'pza', 'cost' => '110.00', 'price' => '175.00'],
            ['barcode' => '7501206612376', 'name' => 'Flexómetro 5 m', 'category' => 'Herramienta', 'unit' => 'pza', 'cost' => '55.00', 'price' => '89.00'],
            ['barcode' => '7501206612383', 'name' => 'Llave perica 10"', 'category' => 'Herramienta', 'unit' => 'pza', 'cost' => '120.00', 'price' => '189.00'],
            ['barcode' => '7501206612390', 'name' => 'Brocha 3"', 'category' => 'Pintura', 'unit' => 'pza', 'cost' => '22.00', 'price' => '38.00'],
            ['barcode' => '7501206612406', 'name' => 'Pintura vinílica blanca 4 L', 'category' => 'Pintura', 'unit' => 'pza', 'cost' => '310.00', 'price' => '459.00'],
            ['barcode' => '7501206612413', 'name' => 'Thinner estándar 1 L', 'category' => 'Pintura', 'unit' => 'pza', 'cost' => '38.00', 'price' => '58.00'],
            ['barcode' => '7501206612420', 'name' => 'Cinta de aislar negra', 'category' => 'Eléctrico', 'unit' => 'pza', 'cost' => '12.00', 'price' => '22.00', 'wholesale_price' => '18.00', 'wholesale_min_quantity' => '10'],
            ['sku' => 'CABLE-12', 'name' => 'Cable THW calibre 12', 'category' => 'Eléctrico', 'unit' => 'm', 'cost' => '9.50', 'price' => '16.00', 'min_sale_quantity' => '0.5', 'sale_step' => '0.5', 'stock' => '300'],
            ['barcode' => '7501206612437', 'name' => 'Contacto doble polarizado', 'category' => 'Eléctrico', 'unit' => 'pza', 'cost' => '25.00', 'price' => '42.00'],
            ['barcode' => '7501206612444', 'name' => 'Foco LED 9 W luz blanca', 'category' => 'Eléctrico', 'unit' => 'pza', 'cost' => '18.00', 'price' => '35.00', 'wholesale_price' => '29.00', 'wholesale_min_quantity' => '10'],
            ['barcode' => '7501206612451', 'name' => 'Tubo PVC hidráulico 1/2" (6 m)', 'category' => 'Plomería', 'unit' => 'pza', 'cost' => '65.00', 'price' => '98.00'],
            ['barcode' => '7501206612468', 'name' => 'Codo PVC 1/2" x 90°', 'category' => 'Plomería', 'unit' => 'pza', 'cost' => '3.00', 'price' => '6.00', 'wholesale_price' => '4.50', 'wholesale_min_quantity' => '20'],
            ['barcode' => '7501206612475', 'name' => 'Llave de nariz 1/2"', 'category' => 'Plomería', 'unit' => 'pza', 'cost' => '75.00', 'price' => '119.00'],
            ['barcode' => '7501206612482', 'name' => 'Cinta teflón 1/2"', 'category' => 'Plomería', 'unit' => 'pza', 'cost' => '6.00', 'price' => '12.00'],
            ['sku' => 'CLAVO-2.5', 'name' => 'Clavo estándar 2 1/2" a granel', 'category' => 'Tornillería', 'unit' => 'kg', 'cost' => '32.00', 'price' => '52.00', 'sells_by_weight' => true, 'min_sale_quantity' => '0.25', 'sale_step' => '0.25', 'stock' => '40'],
            ['barcode' => '7501206612499', 'name' => 'Pija para tablaroca 1" (caja 100)', 'category' => 'Tornillería', 'unit' => 'cja', 'cost' => '35.00', 'price' => '58.00'],
            ['barcode' => '7501206612505', 'name' => 'Taquete plástico 1/4" (bolsa 25)', 'category' => 'Tornillería', 'unit' => 'pza', 'cost' => '10.00', 'price' => '18.00'],
            ['barcode' => '7501206612512', 'name' => 'Cemento gris 50 kg', 'category' => 'Materiales', 'unit' => 'pza', 'cost' => '205.00', 'price' => '255.00', 'stock' => '30'],

            // Refaccionaria
            ['barcode' => '7502207712340', 'name' => 'Aceite motor 5W-30 sintético 1 L', 'category' => 'Lubricantes', 'unit' => 'pza', 'cost' => '115.00', 'price' => '169.00', 'wholesale_price' => '155.00', 'wholesale_min_quantity' => '5'],
            ['barcode' => '7502207712357', 'name' => 'Aceite motor 20W-50 multigrado 1 L', 'category' => 'Lubricantes', 'unit' => 'pza', 'cost' => '72.00', 'price' => '109.00', 'wholesale_price' => '99.00', 'wholesale_min_quantity' => '5'],
            ['barcode' => '7502207712364', 'name' => 'Anticongelante 50/50 galón', 'category' => 'Lubricantes', 'unit' => 'pza', 'cost' => '135.00', 'price' => '199.00'],
            ['barcode' => '7502207712371', 'name' => 'Líquido de frenos DOT 3 350 ml', 'category' => 'Lubricantes', 'unit' => 'pza', 'cost' => '48.00', 'price' => '79.00'],
            ['sku' => 'FA-TSURU', 'barcode' => '7502207712388', 'name' => 'Filtro de aceite Nissan Tsuru / Sentra', 'category' => 'Filtros', 'unit' => 'pza', 'cost' => '58.00', 'price' => '95.00'],
            ['sku' => 'FA-AVEO', 'barcode' => '7502207712395', 'name' => 'Filtro de aceite Chevrolet Aveo / Spark', 'category' => 'Filtros', 'unit' => 'pza', 'cost' => '62.00', 'price' => '99.00'],
            ['sku' => 'FAI-VERSA', 'barcode' => '7502207712401', 'name' => 'Filtro de aire Nissan Versa / March', 'category' => 'Filtros', 'unit' => 'pza', 'cost' => '95.00', 'price' => '149.00'],
            ['sku' => 'FG-UNIV', 'barcode' => '7502207712418', 'name' => 'Filtro de gasolina universal', 'category' => 'Filtros', 'unit' => 'pza', 'cost' => '45.00', 'price' => '75.00'],
            ['sku' => 'BAL-DEL-TSURU', 'barcode' => '7502207712425', 'name' => 'Balatas delanteras Nissan Tsuru', 'category' => 'Frenos', 'unit' => 'pza', 'cost' => '230.00', 'price' => '359.00'],
            ['sku' => 'BAL-DEL-AVEO', 'barcode' => '7502207712432', 'name' => 'Balatas delanteras Chevrolet Aveo', 'category' => 'Frenos', 'unit' => 'pza', 'cost' => '245.00', 'price' => '379.00'],
            ['sku' => 'DISCO-JETTA', 'barcode' => '7502207712449', 'name' => 'Disco de freno delantero VW Jetta A4', 'category' => 'Frenos', 'unit' => 'pza', 'cost' => '420.00', 'price' => '639.00'],
            ['sku' => 'BUJ-IRID', 'barcode' => '7502207712456', 'name' => 'Bujía de iridio', 'category' => 'Encendido', 'unit' => 'pza', 'cost' => '95.00', 'price' => '149.00', 'wholesale_price' => '135.00', 'wholesale_min_quantity' => '4'],
            ['sku' => 'BUJ-COBRE', 'barcode' => '7502207712463', 'name' => 'Bujía de cobre estándar', 'category' => 'Encendido', 'unit' => 'pza', 'cost' => '32.00', 'price' => '55.00', 'wholesale_price' => '48.00', 'wholesale_min_quantity' => '4'],
            ['sku' => 'BAT-42', 'barcode' => '7502207712470', 'name' => 'Batería 12 V grupo 42', 'category' => 'Eléctrico automotriz', 'unit' => 'pza', 'cost' => '1650.00', 'price' => '2290.00', 'stock' => '8'],
            ['sku' => 'FOCO-H4', 'barcode' => '7502207712487', 'name' => 'Foco H4 halógeno 12 V', 'category' => 'Eléctrico automotriz', 'unit' => 'pza', 'cost' => '45.00', 'price' => '79.00'],
            ['sku' => 'BANDA-ALT', 'barcode' => '7502207712494', 'name' => 'Banda de accesorios 6PK1040', 'category' => 'Motor', 'unit' => 'pza', 'cost' => '160.00', 'price' => '249.00'],
            ['sku' => 'BOMBA-AGUA-TSURU', 'barcode' => '7502207712500', 'name' => 'Bomba de agua Nissan Tsuru', 'category' => 'Motor', 'unit' => 'pza', 'cost' => '380.00', 'price' => '569.00', 'stock' => '6'],
            ['sku' => 'TERM-UNIV', 'barcode' => '7502207712517', 'name' => 'Termostato con empaque', 'category' => 'Motor', 'unit' => 'pza', 'cost' => '85.00', 'price' => '139.00'],
            ['sku' => 'PLUMA-20', 'barcode' => '7502207712524', 'name' => 'Pluma limpiaparabrisas 20"', 'category' => 'Accesorios', 'unit' => 'pza', 'cost' => '55.00', 'price' => '89.00'],
            ['sku' => 'AMORT-DEL-AVEO', 'barcode' => '7502207712531', 'name' => 'Amortiguador delantero Chevrolet Aveo', 'category' => 'Suspensión', 'unit' => 'pza', 'cost' => '620.00', 'price' => '899.00', 'stock' => '6'],
        ];

        DB::transaction(function () use ($products, $branch, $inventory, $u, $cat) {
            foreach ($products as $data) {
                $stock = $data['stock'] ?? '25';
                $attributes = collect($data)->except(['category', 'unit', 'stock'])->all() + [
                    'category_id' => $cat($data['category']),
                    'unit_id' => $u[$data['unit']],
                    'min_stock' => '5',
                ];

                $product = Product::firstOrCreate(
                    isset($data['barcode']) ? ['barcode' => $data['barcode']] : ['sku' => $data['sku']],
                    $attributes,
                );

                if ($product->wasRecentlyCreated) {
                    $inventory->handle($product, $branch->id, InventoryMovementType::Adjustment, $stock, notes: 'Inventario inicial');
                }
            }
        });

        Customer::firstOrCreate(['name' => 'Público en general']);
        Customer::firstOrCreate(['name' => 'Taller Mecánico Hernández'], ['phone' => '5511112222', 'credit_limit' => '5000']);
        Customer::firstOrCreate(['name' => 'Construcciones López'], ['phone' => '5533334444', 'credit_limit' => '10000']);
        Customer::firstOrCreate(['name' => 'Ing. Roberto Martínez'], ['phone' => '5555556666', 'credit_limit' => '3000']);

        foreach (['1' => 'admin', '2' => 'encargado', '101' => 'cajero'] as $number => $role) {
            User::firstOrCreate(
                ['employee_number' => (string) $number],
                [
                    'name' => ucfirst($role),
                    'email' => "{$role}@example.com",
                    'password' => 'password',
                    'pin' => $role === 'cajero' ? null : '1234',
                    'branch_id' => $branch->id,
                    'email_verified_at' => now(),
                ],
            )->syncRoles([$role]);
        }
    }
}
