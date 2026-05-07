<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminPurchaseOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = PurchaseOrder::query()
            ->with(['supplier', 'branch', 'createdBy:id,name'])
            ->orderByDesc('created_at');

        if ($request->filled('branch_id')) {
            $q->where('branch_id', (int) $request->branch_id);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->string('status')->toString());
        }

        $list = $q->limit(200)->get();

        return response()->json([
            'success' => true,
            'data' => $list,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $po = PurchaseOrder::query()
            ->with(['supplier', 'branch', 'items.inventoryItem', 'createdBy:id,name'])
            ->find($id);

        if (! $po) {
            return response()->json(['success' => false, 'message' => 'Not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $po,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'branch_id' => 'required|exists:branches,id',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity_ordered' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'expected_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $branchId = (int) $request->branch_id;

        try {
            $po = DB::transaction(function () use ($request, $branchId) {
                $total = 0.0;
                $lines = [];

                foreach ($request->items as $line) {
                    $invId = (int) $line['inventory_item_id'];
                    $qty = (float) $line['quantity_ordered'];
                    $unit = (float) $line['unit_cost'];

                    /** @var InventoryItem|null $inv */
                    $inv = InventoryItem::query()->find($invId);
                    if (! $inv || (int) $inv->branch_id !== $branchId) {
                        throw new \RuntimeException("Inventory item {$invId} is not in this branch.");
                    }

                    $lineTotal = round($qty * $unit, 2);
                    $total += $lineTotal;

                    $lines[] = [
                        'inventory_item_id' => $invId,
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_cost' => $unit,
                        'total_cost' => $lineTotal,
                    ];
                }

                $poNumber = $this->uniquePoNumber();

                /** @var PurchaseOrder $po */
                $po = PurchaseOrder::create([
                    'supplier_id' => (int) $request->supplier_id,
                    'branch_id' => $branchId,
                    'po_number' => $poNumber,
                    'status' => 'sent',
                    'total_amount' => round($total, 2),
                    'ordered_at' => now(),
                    'expected_at' => $request->input('expected_at'),
                    'received_at' => null,
                    'created_by' => $request->user()?->id,
                ]);

                foreach ($lines as $row) {
                    PurchaseOrderItem::create([
                        'purchase_order_id' => $po->id,
                        'inventory_item_id' => $row['inventory_item_id'],
                        'quantity_ordered' => $row['quantity_ordered'],
                        'quantity_received' => 0,
                        'unit_cost' => $row['unit_cost'],
                        'total_cost' => $row['total_cost'],
                    ]);
                }

                return $po->fresh(['supplier', 'branch', 'items.inventoryItem']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Purchase order created.',
                'data' => $po,
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function uniquePoNumber(): string
    {
        do {
            $num = 'PO-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (PurchaseOrder::where('po_number', $num)->exists());

        return $num;
    }
}
