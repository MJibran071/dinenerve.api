<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use App\Models\StaffProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo branches, menu, staff assignments, sample orders & reservations for analytics/admin UI.
 */
class RestaurantDemoSeeder extends Seeder
{
    private array $menuItemIdsByBranch = [];

    public function run(): void
    {
        DB::transaction(function () {
            $b1 = Branch::updateOrCreate(
                ['name' => 'DineNerve Downtown'],
                [
                    'phone' => '+923001234501',
                    'address' => 'Block 5 Clifton',
                    'city' => 'Karachi',
                    'latitude' => 24.8607,
                    'longitude' => 67.0011,
                    'is_active' => true,
                ],
            );

            $b2 = Branch::updateOrCreate(
                ['name' => 'DineNerve Gulberg'],
                [
                    'phone' => '+923001234502',
                    'address' => 'MM Alam Road',
                    'city' => 'Lahore',
                    'latitude' => 31.5204,
                    'longitude' => 74.3587,
                    'is_active' => true,
                ],
            );

            $this->seedMenu($b1->id);
            $this->seedMenu($b2->id);

            $this->assignStaffProfiles($b1->id, $b2->id);

            $customerUser = User::where('email', 'customer@dinenerve.com')->first();
            if ($customerUser) {
                $customer = Customer::firstOrCreate(
                    ['user_id' => $customerUser->id],
                    ['loyalty_points' => 100],
                );

                $this->seedOrdersForCustomer($b1, $b2, $customer);
                $this->seedReservations($b1, $b2, $customer);
                $this->seedFeedback($customer);
            }

            $this->seedWalkInOrders($b1, $b2);
        });
    }

    private function seedMenu(int $branchId): void
    {
        $this->menuItemIdsByBranch[$branchId] = [];

        $categories = [
            ['name' => 'Starters', 'description' => 'Small plates', 'items' => [
                ['name' => 'French Onion Soup', 'price' => 14.00, 'veg' => false],
                ['name' => 'Caesar Salad', 'price' => 14.00, 'veg' => false],
                ['name' => 'Truffle Arancini', 'price' => 16.00, 'veg' => true],
            ]],
            ['name' => 'Mains', 'description' => 'Chef specialties', 'items' => [
                ['name' => 'Duck Confit', 'price' => 36.00, 'veg' => false],
                ['name' => 'Grilled Salmon', 'price' => 32.00, 'veg' => false],
                ['name' => 'Mushroom Risotto', 'price' => 28.00, 'veg' => true],
            ]],
            ['name' => 'Desserts', 'description' => 'Sweet endings', 'items' => [
                ['name' => 'Chocolate Lava Cake', 'price' => 12.00, 'veg' => true],
                ['name' => 'Classic Tiramisu', 'price' => 11.00, 'veg' => true],
            ]],
        ];

        $sort = 0;
        foreach ($categories as $catDef) {
            $sort++;
            $cat = MenuCategory::create([
                'branch_id' => $branchId,
                'name' => $catDef['name'],
                'description' => $catDef['description'],
                'sort_order' => $sort,
                'is_active' => true,
            ]);

            foreach ($catDef['items'] as $itemDef) {
                $slug = Str::slug($itemDef['name']).'-b'.$branchId.'-'.Str::lower(Str::random(6));
                $item = MenuItem::create([
                    'menu_category_id' => $cat->id,
                    'name' => $itemDef['name'],
                    'slug' => $slug,
                    'description' => 'House specialty.',
                    'base_price' => $itemDef['price'],
                    'is_available' => true,
                    'is_veg' => $itemDef['veg'],
                    'spice_level' => null,
                ]);
                $this->menuItemIdsByBranch[$branchId][] = $item->id;
            }
        }
    }

    private function assignStaffProfiles(int $branch1Id, int $branch2Id): void
    {
        $map = [
            'manager@dinenerve.com' => ['branch_id' => $branch1Id, 'designation' => 'Manager', 'employee_code' => 'EMP-M01'],
            'chef@dinenerve.com' => ['branch_id' => $branch1Id, 'designation' => 'Chef', 'employee_code' => 'EMP-C01'],
            'cashier@dinenerve.com' => ['branch_id' => $branch1Id, 'designation' => 'Cashier', 'employee_code' => 'EMP-K01'],
            'waiter@dinenerve.com' => ['branch_id' => $branch1Id, 'designation' => 'Waiter', 'employee_code' => 'EMP-W01'],
            'rider@dinenerve.com' => ['branch_id' => $branch2Id, 'designation' => 'Delivery Rider', 'employee_code' => 'EMP-R01'],
            'inventory@dinenerve.com' => ['branch_id' => $branch2Id, 'designation' => 'Inventory Manager', 'employee_code' => 'EMP-I01'],
        ];

        foreach ($map as $email => $meta) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            StaffProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'branch_id' => $meta['branch_id'],
                    'employee_code' => $meta['employee_code'],
                    'designation' => $meta['designation'],
                    'salary' => 85000,
                    'joined_at' => now()->subMonths(6)->toDateString(),
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedOrdersForCustomer(Branch $b1, Branch $b2, Customer $customer): void
    {
        $types = ['delivery', 'takeaway', 'dine_in'];
        $statuses = ['pending', 'in_kitchen', 'completed', 'completed', 'completed'];

        for ($d = 0; $d < 14; $d++) {
            $day = Carbon::now()->subDays($d)->setHour(rand(11, 21))->setMinute(rand(0, 59));
            $branch = $d % 2 === 0 ? $b1 : $b2;
            $type = $types[$d % count($types)];
            $status = $statuses[$d % count($statuses)];

            $subtotal = 0;
            $lines = [];
            $ids = $this->menuItemIdsByBranch[$branch->id] ?? [];
            if ($ids === []) {
                continue;
            }
            $pickCount = min(3, count($ids));
            $shuffled = $ids;
            shuffle($shuffled);
            $picked = array_slice($shuffled, 0, $pickCount);

            foreach ($picked as $mid) {
                $menu = MenuItem::find($mid);
                if (! $menu) {
                    continue;
                }
                $qty = rand(1, 3);
                $unit = (float) $menu->base_price;
                $lineTotal = round($unit * $qty, 2);
                $subtotal += $lineTotal;
                $lines[] = compact('menu', 'qty', 'unit', 'lineTotal');
            }

            if ($lines === []) {
                continue;
            }

            $tax = round($subtotal * 0.10, 2);
            $delivery = $type === 'delivery' ? 5.0 : 0.0;
            $total = round($subtotal + $tax + $delivery, 2);

            $order = Order::create([
                'branch_id' => $branch->id,
                'order_number' => $this->uniqueOrderNumber(),
                'order_type' => $type,
                'source' => 'online',
                'customer_id' => $customer->id,
                'delivery_address_id' => null,
                'status' => $status,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'service_charge' => 0,
                'tax_amount' => $tax,
                'delivery_fee' => $delivery,
                'tip_amount' => 0,
                'total' => $total,
                'paid_amount' => $status === 'completed' ? $total : 0,
                'due_amount' => $status === 'completed' ? 0 : $total,
                'notes' => $type === 'delivery' ? 'Payment: cash on delivery' : null,
                'created_at' => $day,
                'updated_at' => $day,
            ]);

            foreach ($lines as $row) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $row['menu']->id,
                    'menu_item_variant_id' => null,
                    'quantity' => $row['qty'],
                    'unit_price' => $row['unit'],
                    'discount_amount' => 0,
                    'total_price' => $row['lineTotal'],
                    'notes' => null,
                ]);
            }
        }
    }

    private function seedWalkInOrders(Branch $b1, Branch $b2): void
    {
        for ($i = 0; $i < 25; $i++) {
            $branch = $i % 2 === 0 ? $b1 : $b2;
            $day = Carbon::now()->subDays(rand(0, 13))->setHour(rand(11, 22))->setMinute(rand(0, 59));
            $ids = $this->menuItemIdsByBranch[$branch->id] ?? [];
            if ($ids === []) {
                continue;
            }
            $mid = $ids[array_rand($ids)];
            $menu = MenuItem::find($mid);
            if (! $menu) {
                continue;
            }
            $qty = rand(1, 4);
            $unit = (float) $menu->base_price;
            $subtotal = round($unit * $qty, 2);
            $tax = round($subtotal * 0.10, 2);
            $total = round($subtotal + $tax, 2);

            $order = Order::create([
                'branch_id' => $branch->id,
                'order_number' => $this->uniqueOrderNumber(),
                'order_type' => 'dine_in',
                'source' => 'pos',
                'customer_id' => null,
                'delivery_address_id' => null,
                'status' => ['completed', 'completed', 'served', 'ready'][random_int(0, 3)],
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'service_charge' => 0,
                'tax_amount' => $tax,
                'delivery_fee' => 0,
                'tip_amount' => 0,
                'total' => $total,
                'paid_amount' => $total,
                'due_amount' => 0,
                'notes' => null,
                'created_at' => $day,
                'updated_at' => $day,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'menu_item_id' => $menu->id,
                'menu_item_variant_id' => null,
                'quantity' => $qty,
                'unit_price' => $unit,
                'discount_amount' => 0,
                'total_price' => $subtotal,
                'notes' => null,
            ]);
        }
    }

    private function seedReservations(Branch $b1, Branch $b2, Customer $customer): void
    {
        foreach ([$b1, $b2] as $branch) {
            for ($k = 0; $k < 3; $k++) {
                $t = Carbon::now()->addDays(rand(1, 20))->setHour(rand(17, 21))->setMinute([0, 30][rand(0, 1)]);
                Reservation::create([
                    'branch_id' => $branch->id,
                    'table_id' => null,
                    'customer_id' => $customer->id,
                    'reserved_name' => 'Emma Wilson',
                    'phone' => '+10000000008',
                    'reservation_time' => $t,
                    'guest_count' => rand(2, 6),
                    'status' => 'pending',
                    'special_requests' => $k === 0 ? 'Window seating if possible.' : null,
                    'linked_order_id' => null,
                ]);
            }
        }
    }

    private function seedFeedback(Customer $customer): void
    {
        $orders = Order::where('customer_id', $customer->id)->limit(3)->pluck('id');
        foreach ($orders as $idx => $oid) {
            Feedback::create([
                'order_id' => $oid,
                'customer_id' => $customer->id,
                'rating' => 5 - ($idx % 2),
                'comment' => 'Great food and fast service.',
                'would_recommend' => true,
            ]);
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
