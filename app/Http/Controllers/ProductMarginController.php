<?php

namespace App\Http\Controllers;

use App\Actions\Products\UpdateProfitMargin;
use App\Http\Requests\ProfitMarginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Actualización masiva del % de ganancia de los productos.
 */
class ProductMarginController extends Controller
{
    public function preview(ProfitMarginRequest $request, UpdateProfitMargin $margin): JsonResponse
    {
        return response()->json($margin->preview($request->products(), $request->percent()));
    }

    public function update(ProfitMarginRequest $request, UpdateProfitMargin $margin): RedirectResponse
    {
        $updated = $margin->handle($request->products(), $request->percent());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $updated === 1 ? 'Se actualizó 1 producto.' : "Se actualizaron {$updated} productos.",
        ]);

        return back();
    }
}
