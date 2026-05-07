<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\StaffProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffCashierController extends Controller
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
            'customer.user:id,name,phone,email',
            'deliveryAddress',
        ])->orderByDesc('created_at');

        if ($branchId) {
            $q->where('branch_id', $branchId);
        }

        if ($request->filled('status')) {
            $statuses = explode(',', $request->string('status')->toString());
            $q->whereIn('status', array_map('trim', $statuses));
        }

        if ($request->filled('order_type')) {
            $q->where('order_type', $request->string('order_type')->toString());
        }

        $orders = $q->get()->map(fn ($order) => [
            'id'           => $order->id,
            'order_number' => $order->order_number,
            'order_type'   => $order->order_type,
            'status'       => $order->status,
            'total'        => $order->total,
            'table'        => $order->table?->name,
            'notes'        => $order->notes,
            'created_at'   => $order->created_at,
            'customer'     => $order->customer?->user ? [
                'name'  => $order->customer->user->name,
                'phone' => $order->customer->user->phone,
                'email' => $order->customer->user->email,
            ] : null,
            'delivery_address' => $order->deliveryAddress ? [
                'label'         => $order->deliveryAddress->label,
                'address_line1' => $order->deliveryAddress->address_line1,
                'address_line2' => $order->deliveryAddress->address_line2,
                'city'          => $order->deliveryAddress->city,
            ] : null,
            'items' => $order->items->map(fn ($item) => [
                'id'          => $item->id,
                'name'        => $item->menuItem?->name ?? 'Unknown',
                'quantity'    => $item->quantity,
                'total_price' => $item->total_price,
            ])->values(),
        ])->values();

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function customers(Request $request): JsonResponse
    {
        $branchId = $this->staffBranchId($request);

        $q = Customer::with(['user:id,name,phone,email', 'orders' => function ($qo) use ($branchId) {
            if ($branchId) {
                $qo->where('branch_id', $branchId);
            }
        }])->whereHas('user');

        if ($branchId) {
            $q->whereHas('orders', fn ($qo) => $qo->where('branch_id', $branchId));
        }

        $customers = $q->get()->map(function ($customer) {
            $orders = $customer->orders;
            return [
                'id'           => $customer->id,
                'name'         => $customer->user->name,
                'email'        => $customer->user->email,
                'phone'        => $customer->user->phone,
                'total_orders' => $orders->count(),
                'total_spent'  => round((float) $orders->sum('total'), 2),
                'last_order'   => $orders->max('created_at'),
            ];
        })->sortByDesc('last_order')->values();

        return response()->json(['success' => true, 'data' => $customers]);
    }
}
