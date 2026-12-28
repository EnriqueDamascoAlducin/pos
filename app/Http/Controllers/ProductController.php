<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\RegisterInventoryMovement;
use App\Actions\Products\SyncProductImages;
use App\Enums\InventoryMovementType;
use App\Http\Requests\ProductRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Queries\InventoryValuation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        // Sin sucursal elegida, la existencia es la suma de todas.
        $valuation = new InventoryValuation($filters['branch_id'] ?? null);

        $products = $valuation->products()
            ->with('category:id,name', 'unit:id,abbreviation', 'stocks:id,product_id,branch_id,quantity,frozen', 'images')
            ->search($filters['search'] ?? null)
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('products/index', [
            'products' => $products,
            'totals' => $valuation->totals(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'branches' => Branch::forInventory()->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('products/create', [
            'branches' => $request->user()->operableBranches(),
            ...$this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request, RegisterInventoryMovement $inventory, SyncProductImages $images): RedirectResponse
    {
        DB::transaction(function () use ($request, $inventory, $images) {
            $product = Product::create($request->productData());

            foreach ($request->validated('initial_stocks') ?? [] as $row) {
                $initial = (string) ($row['quantity'] ?? '0');

                if (bccomp($initial, '0', 3) !== 1) {
                    continue;
                }

                $inventory->handle(
                    product: $product,
                    branchId: (int) $row['branch_id'],
                    type: InventoryMovementType::Adjustment,
                    quantity: $initial,
                    user: $request->user(),
                    reference: $product,
                    notes: 'Inventario inicial',
                );
            }

            $this->syncImages($request, $product, $images);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto registrado.']);

        return to_route('products.index');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('products/edit', [
            'product' => (new InventoryValuation)->products()
                ->with('stocks:id,product_id,branch_id,quantity,frozen', 'images')
                ->whereKey($product->id)
                ->firstOrFail(),
            'branches' => Branch::forInventory()->get(['id', 'name']),
            ...$this->formOptions($product->unit_id),
        ]);
    }

    public function update(ProductRequest $request, Product $product, SyncProductImages $images): RedirectResponse
    {
        DB::transaction(function () use ($request, $product, $images) {
            $product->update($request->productData());
            $this->syncImages($request, $product, $images);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto actualizado.']);

        return to_route('products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto eliminado.']);

        return to_route('products.index');
    }

    private function syncImages(ProductRequest $request, Product $product, SyncProductImages $images): void
    {
        $images->handle(
            $product,
            files: $request->validated('images') ?? [],
            removeIds: $request->validated('remove_images') ?? [],
            main: $request->validated('main_image'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?int $currentUnitId = null): array
    {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            // Solo las unidades activas del negocio (más la que ya tenga el producto, aunque esté desactivada).
            'units' => Unit::query()
                ->where(fn ($q) => $q->where('active', true)->when($currentUnitId, fn ($q, $id) => $q->orWhere('id', $id)))
                ->orderBy('name')
                ->get(['id', 'name', 'abbreviation', 'allows_decimals']),
            'defaultTaxRate' => (string) (float) Setting::get('default_tax_rate', '0.16'),
        ];
    }
}
