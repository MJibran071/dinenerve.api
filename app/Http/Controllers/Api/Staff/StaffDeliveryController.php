<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StaffProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Delivery rider: assigned-branch delivery orders + driver GPS for live tracking.
 */
class StaffDeliveryController extends Controller
{
    private function riderBranchId(Request $request): ?int
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return StaffProfile::query()
            ->where('user_id', $user->id)
            ->value('branch_id');
    }

    public function orders(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'delivery_rider') {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $branchId = $this->riderBranchId($request);
        if (! $branchId) {
            return response()->json([
                'success' => false,
                'message' => 'No branch assigned to your rider profile.',
            ], 422);
        }

        $q = Order::query()
            ->where('branch_id', $branchId)
            ->where('order_type', 'delivery')
            ->with(['customer.user:id,name,email,phone', 'deliveryAddress'])
            ->orderByDesc('created_at')
            ->limit(50);

        if ($request->filled('status')) {
            $q->where('status', $request->string('status')->toString());
        }

        $rows = $q->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function updateDriverLocation(Request $request, int $orderId): JsonResponse
    {
        if ($request->user()->role !== 'delivery_rider') {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $branchId = $this->riderBranchId($request);
        if (! $branchId) {
            return response()->json([
                'success' => false,
                'message' => 'No branch assigned to your rider profile.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $order = Order::query()
            ->where('id', $orderId)
            ->where('branch_id', $branchId)
            ->where('order_type', 'delivery')
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery order not found for your branch.',
            ], 404);
        }

        $order->forceFill([
            'driver_latitude' => $request->float('latitude'),
            'driver_longitude' => $request->float('longitude'),
            'driver_location_updated_at' => now(),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Location updated.',
            'data' => $order->fresh(['branch:id,name,latitude,longitude']),
        ]);
    }

    /**
     * Rider marks a delivery as completed (customer receives order).
     */
    public function completeDelivery(Request $request, int $orderId): JsonResponse
    {
        if ($request->user()->role !== 'delivery_rider') {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $branchId = $this->riderBranchId($request);
        if (! $branchId) {
            return response()->json([
                'success' => false,
                'message' => 'No branch assigned to your rider profile.',
            ], 422);
        }

        $order = Order::query()
            ->where('id', $orderId)
            ->where('branch_id', $branchId)
            ->where('order_type', 'delivery')
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery order not found for your branch.',
            ], 404);
        }

        if ($order->status !== 'served') {
            return response()->json([
                'success' => false,
                'message' => 'Only orders that are out for delivery (served) can be marked completed.',
            ], 422);
        }

        $order->forceFill(['status' => 'completed'])->save();

        return response()->json([
            'success' => true,
            'message' => 'Order marked as delivered.',
            'data' => $order->fresh(['customer.user:id,name,email,phone', 'deliveryAddress']),
        ]);
    }
}
