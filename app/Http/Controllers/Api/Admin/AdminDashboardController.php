<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ResolvesManagerBranch;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Models\StaffProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Owner / manager dashboard aggregates (admin + manager route prefixes).
 */
class AdminDashboardController extends Controller
{
    use ResolvesManagerBranch;

    public function summary(Request $request): JsonResponse
    {
        $todayStart = now()->startOfDay();
        $branchId = $this->managerBranchId($request);

        $ordersTodayBase = Order::query()->where('created_at', '>=', $todayStart);
        if ($branchId) {
            $ordersTodayBase->where('branch_id', $branchId);
        }
        $ordersToday = (clone $ordersTodayBase)->count();
        $revenueToday = (float) (clone $ordersTodayBase)->sum('total');

        $reservationsTodayQ = Reservation::query()
            ->whereDate('reservation_time', $todayStart->toDateString());
        if ($branchId) {
            $reservationsTodayQ->where('branch_id', $branchId);
        }
        $reservationsToday = $reservationsTodayQ->count();

        if ($branchId) {
            $branch = Branch::query()->find($branchId);
            $branchesTotal = 1;
            $branchesActive = $branch && $branch->is_active ? 1 : 0;
            $staffTotal = StaffProfile::query()->where('branch_id', $branchId)->count();
            $ordersTotal = Order::query()->where('branch_id', $branchId)->count();
        } else {
            $branchesTotal = Branch::query()->count();
            $branchesActive = Branch::query()->where('is_active', true)->count();
            $staffTotal = StaffProfile::query()->count();
            $ordersTotal = Order::query()->count();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'branches_total' => $branchesTotal,
                'branches_active' => $branchesActive,
                'staff_total' => $staffTotal,
                'orders_today' => $ordersToday,
                'revenue_today' => round($revenueToday, 2),
                'orders_total' => $ordersTotal,
                'reservations_today' => $reservationsToday,
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * Charts & tables for the owner dashboard (real DB aggregates).
     *
     * @query days 1–90 (default 7): rolling window ending today
     */
    public function analytics(Request $request): JsonResponse
    {
        $days = min(max((int) $request->query('days', 7), 1), 90);
        $start = now()->subDays($days - 1)->startOfDay();
        $branchId = $this->managerBranchId($request);

        $ordersInRangeQ = Order::query()
            ->where('created_at', '>=', $start);
        if ($branchId) {
            $ordersInRangeQ->where('branch_id', $branchId);
        }
        $ordersInRange = $ordersInRangeQ->get(['id', 'order_type', 'total', 'created_at', 'branch_id']);

        $totalRevenue = round((float) $ordersInRange->sum('total'), 2);

        $orderTypeBreakdown = $ordersInRange->groupBy('order_type')->map(function ($group, $type) {
            return [
                'order_type' => $type,
                'order_count' => $group->count(),
                'revenue' => round((float) $group->sum('total'), 2),
            ];
        })->values();

        $revenueByDay = $ordersInRange
            ->groupBy(fn (Order $o) => $o->created_at->format('Y-m-d'))
            ->map(function ($group, $day) {
                return [
                    'day' => $day,
                    'revenue' => round((float) $group->sum('total'), 2),
                    'orders' => $group->count(),
                ];
            })
            ->sortKeys()
            ->values();

        $topMenuItemsQ = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->where('orders.created_at', '>=', $start);
        if ($branchId) {
            $topMenuItemsQ->where('orders.branch_id', $branchId);
        }
        $topMenuItems = $topMenuItemsQ
            ->groupBy('menu_items.id', 'menu_items.name')
            ->selectRaw('menu_items.name as name, SUM(order_items.quantity) as quantity, SUM(order_items.total_price) as revenue')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'quantity' => (int) $row->quantity,
                'revenue' => round((float) $row->revenue, 2),
            ]);

        // Payment breakdown from actual Payment records grouped by method code
        $orderIds = $ordersInRange->pluck('id');
        $paymentRows = Payment::query()
            ->whereIn('order_id', $orderIds)
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->selectRaw('payment_methods.code as method, COUNT(DISTINCT payments.order_id) as order_count, SUM(payments.amount) as revenue')
            ->where('payments.status', 'successful')
            ->groupBy('payment_methods.code')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'method' => $row->method,
                'order_count' => (int) $row->order_count,
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'days' => $days,
                    'start' => $start->toIso8601String(),
                    'end' => now()->endOfDay()->toIso8601String(),
                ],
                'totals' => [
                    'orders' => $ordersInRange->count(),
                    'revenue' => $totalRevenue,
                ],
                'order_type_breakdown' => $orderTypeBreakdown,
                'revenue_by_day' => $revenueByDay,
                'top_menu_items' => $topMenuItems,
                'payment_breakdown' => $paymentRows,
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
