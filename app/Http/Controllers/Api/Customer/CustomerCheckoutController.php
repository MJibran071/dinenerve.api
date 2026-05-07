<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CustomerCheckoutController extends Controller
{
    private const TAX_RATE = 0.10;

    private const DELIVERY_FEE = 5.0;

    private function customerFor(Request $request): Customer
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return Customer::firstOrCreate(
            ['user_id' => $user->id],
            ['loyalty_points' => 0],
        );
    }

    /**
     * Place an online order (delivery or takeaway). Prices are taken from the database, not the client.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'order_type' => 'required|in:delivery,takeaway',
            'delivery_address_id' => 'nullable|exists:customer_addresses,id',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|integer|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1|max:99',
            'notes' => 'nullable|string|max:2000',
            'payment_method' => 'nullable|in:cod,card',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $branchId = (int) $request->branch_id;
        $orderType = $request->string('order_type')->toString();
        $customer = $this->customerFor($request);
        $paymentMethod = $request->input('payment_method', 'cod');

        if (! Branch::where('id', $branchId)->where('is_active', true)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Branch is not available.',
            ], 422);
        }

        if ($orderType === 'delivery' && ! $request->filled('delivery_address_id')) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery address is required for delivery orders.',
            ], 422);
        }

        if ($request->filled('delivery_address_id')) {
            $addrId = (int) $request->delivery_address_id;
            $owns = $customer->addresses()->where('id', $addrId)->exists();
            if (! $owns) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid delivery address.',
                ], 422);
            }
        }

        try {
            $order = DB::transaction(function () use ($request, $branchId, $orderType, $customer, $paymentMethod) {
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

                $taxAmount = round($subtotal * self::TAX_RATE, 2);
                $deliveryFee = $orderType === 'delivery' ? self::DELIVERY_FEE : 0.0;
                $total = round($subtotal + $taxAmount + $deliveryFee, 2);

                $orderNumber = $this->uniqueOrderNumber();

                $notes = trim((string) $request->input('notes', ''));
                if ($paymentMethod === 'card') {
                    $notes = trim($notes."\nPayment: card (authorized in app — settle via POS if needed)");
                } else {
                    $notes = trim($notes."\nPayment: cash on delivery");
                }

                /** @var Order $order */
                $order = Order::create([
                    'branch_id' => $branchId,
                    'order_number' => $orderNumber,
                    'order_type' => $orderType,
                    'source' => 'online',
                    'customer_id' => $customer->id,
                    'delivery_address_id' => $orderType === 'delivery' ? $request->delivery_address_id : null,
                    'status' => 'pending',
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'service_charge' => 0,
                    'tax_amount' => $taxAmount,
                    'delivery_fee' => $deliveryFee,
                    'tip_amount' => 0,
                    'total' => $total,
                    'paid_amount' => 0,
                    'due_amount' => $total,
                    'notes' => $notes ?: null,
                    'created_by' => null,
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

                return $order->fresh(['branch', 'items.menuItem', 'deliveryAddress']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully.',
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
}
