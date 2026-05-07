<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminInventoryItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = InventoryItem::query()->with('branch');

        if ($request->filled('branch_id')) {
            $q->where('branch_id', (int) $request->branch_id);
        }
        if ($request->has('is_active')) {
            $q->where('is_active', $request->boolean('is_active'));
        }

        $items = $q->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'nullable|exists:branches,id',
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'unit' => 'required|string|max:32',
            'current_stock' => 'nullable|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'max_stock' => 'nullable|numeric|min:0',
            'unit_cost' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $branchId = $request->input('branch_id');
        if ($branchId && ! Branch::where('id', $branchId)->exists()) {
            return response()->json(['success' => false, 'message' => 'Invalid branch.'], 422);
        }

        $item = InventoryItem::create([
            'branch_id' => $branchId,
            'name' => $request->string('name')->toString(),
            'sku' => $request->input('sku'),
            'unit' => $request->string('unit')->toString(),
            'current_stock' => (float) ($request->input('current_stock', 0)),
            'reorder_level' => (float) ($request->input('reorder_level', 0)),
            'max_stock' => $request->filled('max_stock') ? (float) $request->max_stock : null,
            'unit_cost' => $request->filled('unit_cost') ? (float) $request->unit_cost : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Stock item created.',
            'data' => $item->fresh('branch'),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = InventoryItem::query()->find($id);

        if (! $item) {
            return response()->json(['success' => false, 'message' => 'Not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'branch_id' => 'nullable|exists:branches,id',
            'name' => 'sometimes|string|max:255',
            'sku' => 'nullable|string|max:100',
            'unit' => 'sometimes|string|max:32',
            'current_stock' => 'sometimes|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'max_stock' => 'nullable|numeric|min:0',
            'unit_cost' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item->fill($request->only([
            'branch_id', 'name', 'sku', 'unit', 'current_stock',
            'reorder_level', 'max_stock', 'unit_cost', 'is_active',
        ]));
        $item->save();

        return response()->json([
            'success' => true,
            'message' => 'Stock item updated.',
            'data' => $item->fresh('branch'),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $item = InventoryItem::query()->find($id);

        if (! $item) {
            return response()->json(['success' => false, 'message' => 'Not found.'], 404);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Deleted.',
        ]);
    }

    /**
     * Adjust on-hand quantity and record a stock movement (auditable trail).
     */
    public function adjust(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'delta' => 'required|numeric',
            'reason' => 'nullable|string|max:500',
            'movement_type' => 'nullable|in:adjustment_in,adjustment_out,wastage,consumption,purchase',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item = InventoryItem::query()->with('branch')->find($id);

        if (! $item || ! $item->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory item or branch missing.',
            ], 422);
        }

        $delta = (float) $request->input('delta');
        if ($delta === 0.0) {
            return response()->json(['success' => false, 'message' => 'Delta cannot be zero.'], 422);
        }

        try {
            $updated = DB::transaction(function () use ($request, $item, $delta) {
                $qty = abs($delta);
                $type = $request->input('movement_type');
                if (! $type) {
                    $type = $delta > 0 ? 'adjustment_in' : 'adjustment_out';
                }

                $nextStock = round((float) $item->current_stock + $delta, 3);
                if ($nextStock < 0) {
                    throw new \RuntimeException('Stock cannot go negative.');
                }

                StockMovement::create([
                    'inventory_item_id' => $item->id,
                    'branch_id' => $item->branch_id,
                    'movement_type' => $type,
                    'quantity' => $qty,
                    'unit_cost' => $item->unit_cost,
                    'related_order_id' => null,
                    'related_purchase_order_id' => null,
                    'reason' => $request->input('reason'),
                    'moved_at' => now(),
                    'created_by' => $request->user()?->id,
                ]);

                $item->current_stock = $nextStock;
                $item->save();

                return $item->fresh(['branch']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Stock adjusted.',
                'data' => $updated,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
