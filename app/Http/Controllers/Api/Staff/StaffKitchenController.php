<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\StaffProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StaffKitchenController extends Controller
{
    private function staffBranchId(Request $request): ?int
    {
        return StaffProfile::where('user_id', $request->user()->id)->value('branch_id');
    }

    public function orders(Request $request): JsonResponse
    {
        $branchId = $this->staffBranchId($request);

        $q = Order::with([
            'items.menuItem:id,name',
            'table:id,name',
        ])
            ->whereIn('status', ['pending', 'in_kitchen', 'ready'])
            ->orderBy('created_at');

        if ($branchId) {
            $q->where('branch_id', $branchId);
        }

        $orders = $q->get()->map(fn ($order) => [
            'id'           => $order->id,
            'order_number' => $order->order_number,
            'order_type'   => $order->order_type,
            'status'       => $order->status,
            'table'        => $order->table?->name,
            'notes'        => $order->notes,
            'created_at'   => $order->created_at,
            'items'        => $order->items->map(fn ($item) => [
                'id'       => $item->id,
                'name'     => $item->menuItem?->name ?? 'Unknown',
                'quantity' => $item->quantity,
                'notes'    => $item->notes,
            ])->values(),
        ])->values();

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:in_kitchen,ready,served',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branchId = $this->staffBranchId($request);

        $order = Order::find($id);

        if (! $order || ($branchId && (int) $order->branch_id !== $branchId)) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        $order->status = $request->string('status')->toString();
        $order->save();

        return response()->json(['success' => true, 'data' => ['id' => $order->id, 'status' => $order->status]]);
    }

    public function completedOrders(Request $request): JsonResponse
    {
        $branchId = $this->staffBranchId($request);

        $q = Order::with([
            'items.menuItem:id,name',
            'table:id,name',
            'servedBy:id,name',
        ])
            ->whereIn('status', ['served', 'completed'])
            ->orderByDesc('created_at')
            ->limit(100);

        if ($branchId) {
            $q->where('branch_id', $branchId);
        }

        $orders = $q->get()->map(fn ($order) => [
            'id'           => $order->id,
            'order_number' => $order->order_number,
            'order_type'   => $order->order_type,
            'status'       => $order->status,
            'table'        => $order->table?->name,
            'notes'        => $order->notes,
            'created_at'   => $order->created_at,
            'updated_at'   => $order->updated_at,
            'items'        => $order->items->map(fn ($item) => [
                'id'       => $item->id,
                'name'     => $item->menuItem?->name ?? 'Unknown',
                'quantity' => $item->quantity,
                'notes'    => $item->notes,
            ])->values(),
        ])->values();

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function menuItems(Request $request): JsonResponse
    {
        $branchId = $this->staffBranchId($request);

        $q = MenuItem::with('category:id,name,branch_id')
            ->orderBy('name');

        if ($branchId) {
            $q->whereHas('category', fn ($c) => $c->where('branch_id', $branchId));
        }

        $items = $q->get()->map(fn ($item) => [
            'id'           => $item->id,
            'name'         => $item->name,
            'category'     => $item->category?->name ?? 'Uncategorised',
            'is_available' => (bool) $item->is_available,
        ])->values();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function toggleItemAvailability(Request $request, int $id): JsonResponse
    {
        $branchId = $this->staffBranchId($request);

        $item = MenuItem::with('category:id,branch_id')->find($id);

        if (! $item) {
            return response()->json(['success' => false, 'message' => 'Item not found.'], 404);
        }

        if ($branchId && (int) $item->category?->branch_id !== $branchId) {
            return response()->json(['success' => false, 'message' => 'Item not found.'], 404);
        }

        $item->update(['is_available' => ! $item->is_available]);

        return response()->json([
            'success' => true,
            'data'    => ['id' => $item->id, 'is_available' => (bool) $item->is_available],
        ]);
    }

    public function tables(Request $request): JsonResponse
    {
        $branchId = $request->integer('branch_id') ?: $this->staffBranchId($request);

        if (! $branchId) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $tables = DiningTable::where('branch_id', $branchId)
            ->orderBy('name')
            ->get(['id', 'name', 'capacity', 'status']);

        return response()->json(['success' => true, 'data' => $tables]);
    }
}
