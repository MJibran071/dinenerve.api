<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerOrderController extends Controller
{
    private function customerFor(Request $request): Customer
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return Customer::firstOrCreate(
            ['user_id' => $user->id],
            ['loyalty_points' => 0],
        );
    }

    public function index(Request $request): JsonResponse
    {
        $customer = $this->customerFor($request);

        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $paginator = Order::query()
            ->where('customer_id', $customer->id)
            ->with(['branch:id,name,latitude,longitude', 'items.menuItem:id,name'])
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $customer = $this->customerFor($request);

        $order = Order::query()
            ->where('customer_id', $customer->id)
            ->where('id', $id)
            ->with(['branch', 'items.menuItem', 'payments', 'deliveryAddress'])
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }
}
