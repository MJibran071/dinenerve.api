<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ResolvesManagerBranch;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\RestaurantSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminOrderController extends Controller
{
    use ResolvesManagerBranch;

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $q = Order::query()
            ->with([
                'branch:id,name,latitude,longitude',
                'customer.user:id,name,email,phone',
                'items.menuItem:id,name',
            ])
            ->orderByDesc('created_at');

        if ($bid = $this->managerBranchId($request)) {
            $q->where('branch_id', $bid);
        }

        if ($request->filled('branch_id')) {
            $q->where('branch_id', (int) $request->branch_id);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->string('status')->toString());
        }
        if ($request->filled('order_type')) {
            $q->where('order_type', $request->string('order_type')->toString());
        }
        if ($request->filled('from')) {
            $q->where('created_at', '>=', $request->string('from')->toString());
        }
        if ($request->filled('to')) {
            $q->where('created_at', '<=', $request->string('to')->toString());
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim()->toString().'%';
            $q->where(function ($sub) use ($term) {
                $sub->where('order_number', 'like', $term)
                    ->orWhereHas('customer.user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        $paginator = $q->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator,
        ]);
    }

    /**
     * Create a walk-in / counter order (POS). Owner-only via /api/admin.
     * Prices and tax are computed server-side from menu and restaurant settings.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'order_type' => 'required|in:dine_in,takeaway',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|integer|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1|max:999',
            'table_id' => 'nullable|exists:dining_tables,id',
            'guest_name' => 'nullable|string|max:255',
            'discount_type' => 'nullable|in:percent,amount,none',
            'discount_value' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:32',
            'complete_sale' => 'boolean',
            'notes' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        $branchId = (int) $request->branch_id;
        if (! Branch::where('id', $branchId)->where('is_active', true)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Branch is not available.',
            ], 422);
        }

        $settings = RestaurantSetting::mergedPayload();
        $taxCfg = $settings['tax'] ?? [];
        $taxPercent = (float) ($taxCfg['taxRate'] ?? 10);
        $servicePercent = (float) ($taxCfg['serviceCharge'] ?? 0);

        $discountType = $request->input('discount_type', 'none');
        $discountVal = (float) $request->input('discount_value', 0);

        try {
            $order = DB::transaction(function () use ($request, $branchId, $user, $taxPercent, $servicePercent, $discountType, $discountVal) {
                $subtotal = 0.0;
                $lines = [];

                foreach ($request->items as $line) {
                    $menuItemId = (int) $line['menu_item_id'];
                    $qty = (int) $line['quantity'];

                    /** @var MenuItem|null $menuItem */
                    $menuItem = MenuItem::with('category')->find($menuItemId);

                    if (! $menuItem || ! $menuItem->is_available) {
                        throw new \RuntimeException("Menu item {$menuItemId} is not available.");
                    }

                    $catBranch = $menuItem->category?->branch_id;
                    if ((int) $catBranch !== $branchId) {
                        throw new \RuntimeException('One or more items do not belong to the selected branch.');
                    }

                    $unit = (float) $menuItem->base_price;
                    $lineTotal = round($unit * $qty, 2);
                    $subtotal += $lineTotal;

                    $lines[] = [
                        'menu_item' => $menuItem,
                        'quantity' => $qty,
                        'unit_price' => $unit,
                        'total_price' => $lineTotal,
                    ];
                }

                $afterDiscount = $subtotal;
                $discountAmount = 0.0;

                if ($discountType === 'percent' && $discountVal > 0) {
                    $discountAmount = round($subtotal * min($discountVal, 100) / 100, 2);
                    $afterDiscount = round($subtotal - $discountAmount, 2);
                } elseif ($discountType === 'amount' && $discountVal > 0) {
                    $discountAmount = round(min($discountVal, $subtotal), 2);
                    $afterDiscount = round($subtotal - $discountAmount, 2);
                }

                $taxAmount = round($afterDiscount * ($taxPercent / 100), 2);
                $serviceCharge = round($afterDiscount * ($servicePercent / 100), 2);
                $total = round($afterDiscount + $taxAmount + $serviceCharge, 2);

                $notesParts = array_filter([
                    trim((string) $request->input('notes', '')),
                    $request->filled('guest_name') ? 'Guest: '.$request->string('guest_name')->toString() : null,
                    'Source: POS',
                ]);

                $paymentCode = strtolower((string) $request->input('payment_method', 'cash'));
                $notesParts[] = 'Payment: '.$paymentCode;

                $orderNumber = $this->uniqueOrderNumber();

                /** @var Order $order */
                $order = Order::create([
                    'branch_id' => $branchId,
                    'order_number' => $orderNumber,
                    'order_type' => $request->string('order_type')->toString(),
                    'source' => 'pos',
                    'table_id' => $request->input('table_id'),
                    'customer_id' => null,
                    'delivery_address_id' => null,
                    'status' => $request->boolean('complete_sale', true) ? 'completed' : 'pending',
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'service_charge' => $serviceCharge,
                    'tax_amount' => $taxAmount,
                    'delivery_fee' => 0,
                    'tip_amount' => 0,
                    'total' => $total,
                    'paid_amount' => $request->boolean('complete_sale', true) ? $total : 0,
                    'due_amount' => $request->boolean('complete_sale', true) ? 0 : $total,
                    'notes' => implode("\n", $notesParts) ?: null,
                    'created_by' => $user->id,
                    'served_by' => null,
                ]);

                foreach ($lines as $row) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_item_id' => $row['menu_item']->id,
                        'menu_item_variant_id' => null,
                        'quantity' => $row['quantity'],
                        'unit_price' => $row['unit_price'],
                        'discount_amount' => 0,
                        'total_price' => $row['total_price'],
                        'notes' => null,
                    ]);
                }

                if ($request->boolean('complete_sale', true)) {
                    $pm = PaymentMethod::firstOrCreate(
                        ['code' => $paymentCode],
                        ['name' => Str::title($paymentCode), 'is_active' => true]
                    );

                    Payment::create([
                        'order_id' => $order->id,
                        'payment_method_id' => $pm->id,
                        'amount' => $total,
                        'transaction_ref' => null,
                        'paid_at' => now(),
                        'received_by' => $user->id,
                        'status' => 'successful',
                        'notes' => 'POS sale',
                    ]);
                }

                return $order->fresh(['branch', 'items.menuItem', 'payments']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Order created.',
                'data' => $order,
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $num = 'DN-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Order::where('order_number', $num)->exists());

        return $num;
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = Order::query()
            ->with([
                'branch',
                'customer.user',
                'deliveryAddress',
                'items.menuItem',
                'payments',
            ])
            ->find($id);

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        if ($bid = $this->managerBranchId($request)) {
            if ((int) $order->branch_id !== $bid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found.',
                ], 404);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * Owner sets / simulates driver position for QA (same payload as rider app).
     */
    public function updateDriverLocation(Request $request, int $id): JsonResponse
    {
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

        $order = Order::query()->find($id);

        if (! $order || $order->order_type !== 'delivery') {
            return response()->json([
                'success' => false,
                'message' => 'Delivery order not found.',
            ], 404);
        }

        $order->forceFill([
            'driver_latitude' => $request->float('latitude'),
            'driver_longitude' => $request->float('longitude'),
            'driver_location_updated_at' => now(),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Driver location saved.',
            'data' => $order->fresh(['branch', 'deliveryAddress']),
        ]);
    }
}
