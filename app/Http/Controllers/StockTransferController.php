<?php

namespace App\Http\Controllers;

use App\Actions\Transfers\ApproveStockTransfer;
use App\Actions\Transfers\CancelStockTransfer;
use App\Actions\Transfers\CreateStockTransfer;
use App\Actions\Transfers\ReceiveStockTransfer;
use App\Models\Branch;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Traspasos de mercancía entre sucursales.
 */
class StockTransferController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([
                StockTransfer::STATUS_REQUESTED, StockTransfer::STATUS_PENDING,
                StockTransfer::STATUS_RECEIVED, StockTransfer::STATUS_CANCELLED,
            ])],
        ]);

        $user = $request->user();

        return Inertia::render('transfers/index', [
            'transfers' => StockTransfer::query()
                ->visibleTo($user)
                ->with('fromBranch:id,name', 'toBranch:id,name', 'user:id,name')
                ->withCount('items')
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->latest('id')
                ->paginate(30)
                ->withQueryString()
                ->through(fn (StockTransfer $t) => $this->summary($t, $user)),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('transfers/create', [
            'branches' => Branch::query()->where('active', true)->orderBy('id')->get(['id', 'name']),
            'ownBranchId' => $user->currentBranchId(),
            'anyBranch' => $user->can('settings.manage'),
        ]);
    }

    public function store(Request $request, CreateStockTransfer $create): RedirectResponse
    {
        $activeBranch = Rule::exists('branches', 'id')->where('active', true);

        $data = $request->validate([
            'type' => ['required', Rule::in([StockTransfer::TYPE_SEND, StockTransfer::TYPE_REQUEST])],
            'from_branch_id' => ['required', 'integer', $activeBranch],
            'to_branch_id' => ['required', 'integer', 'different:from_branch_id', $activeBranch],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:500'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:99999999'],
        ], [
            'items.required' => 'Agrega al menos un producto.',
            'items.*.product_id.distinct' => 'Hay productos repetidos.',
            'to_branch_id.different' => 'El destino debe ser distinto del origen.',
        ], [
            'from_branch_id' => 'sucursal de origen',
            'to_branch_id' => 'sucursal de destino',
            'items.*.quantity' => 'cantidad',
            'notes' => 'notas',
        ]);

        // Se envía desde la sucursal propia o se solicita para la sucursal propia.
        $own = $data['type'] === StockTransfer::TYPE_SEND ? $data['from_branch_id'] : $data['to_branch_id'];
        abort_unless($request->user()->canOperateBranch((int) $own), 403);

        $transfer = $create->handle(
            $request->user(),
            $data['type'],
            Branch::findOrFail($data['from_branch_id']),
            Branch::findOrFail($data['to_branch_id']),
            $data['items'],
            $data['notes'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $transfer->isRequested()
                ? "Solicitud #{$transfer->id} registrada. La mercancía queda congelada en espera de que el origen la apruebe."
                : "Traspaso #{$transfer->id} registrado. La mercancía queda congelada hasta que se confirme su recepción.",
        ]);

        return to_route('transfers.show', $transfer);
    }

    public function show(Request $request, StockTransfer $transfer): Response
    {
        abort_unless($transfer->isVisibleTo($request->user()), 403);

        $transfer->load(
            'fromBranch:id,name', 'toBranch:id,name', 'user:id,name', 'approvedBy:id,name', 'receivedBy:id,name', 'cancelledBy:id,name',
            'items.product:id,name,sku,barcode,unit_id', 'items.product.unit:id,abbreviation',
        )->loadCount('items');

        return Inertia::render('transfers/show', [
            'transfer' => [
                ...$this->summary($transfer, $request->user()),
                'notes' => $transfer->notes,
                'approved_by' => $transfer->approvedBy?->name,
                'approved_at' => $transfer->approved_at,
                'received_by' => $transfer->receivedBy?->name,
                'received_at' => $transfer->received_at,
                'cancelled_by' => $transfer->cancelledBy?->name,
                'cancelled_at' => $transfer->cancelled_at,
                'cancel_reason' => $transfer->cancel_reason,
                'items' => $transfer->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->product->name,
                    'code' => $item->product->sku ?? $item->product->barcode,
                    'unit' => $item->product->unit?->abbreviation,
                    'quantity' => (string) $item->quantity,
                ]),
            ],
        ]);
    }

    public function approve(Request $request, StockTransfer $transfer, ApproveStockTransfer $approve): RedirectResponse
    {
        abort_unless($request->user()->canOperateBranch($transfer->from_branch_id), 403);

        $approve->handle($transfer, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Solicitud #{$transfer->id} aprobada. El destino ya puede confirmar la recepción."]);

        return back();
    }

    public function receive(Request $request, StockTransfer $transfer, ReceiveStockTransfer $receive): RedirectResponse
    {
        abort_unless($request->user()->canOperateBranch($transfer->to_branch_id), 403);

        $receive->handle($transfer, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Traspaso #{$transfer->id} recibido. La mercancía ya está disponible."]);

        return back();
    }

    public function cancel(Request $request, StockTransfer $transfer, CancelStockTransfer $cancel): RedirectResponse
    {
        abort_unless($transfer->isVisibleTo($request->user()), 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], attributes: ['reason' => 'motivo']);

        $cancel->handle($transfer, $request->user(), $data['reason']);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Traspaso #{$transfer->id} cancelado; la mercancía volvió al origen."]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(StockTransfer $transfer, User $user): array
    {
        return [
            'id' => $transfer->id,
            'type' => $transfer->type,
            'status' => $transfer->status,
            'from' => $transfer->fromBranch->name,
            'to' => $transfer->toBranch->name,
            'user' => $transfer->user->name,
            'items_count' => $transfer->items_count,
            'created_at' => $transfer->created_at,
            'can_approve' => $transfer->canBeApprovedBy($user),
            'can_receive' => $transfer->canBeReceivedBy($user),
            'can_cancel' => $transfer->canBeCancelledBy($user),
        ];
    }
}
