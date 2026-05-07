<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Shared QA password for local/staging seeded accounts (change in production).
     * Stored plain: User model hashes via `password` => `hashed` cast.
     */
    public const SEED_PASSWORD = 'Password123';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'John Smith', 'email' => 'owner@dinenerve.com', 'phone' => '+10000000001', 'role' => 'owner'],
            ['name' => 'Michael Chen', 'email' => 'manager@dinenerve.com', 'phone' => '+10000000002', 'role' => 'manager'],
            ['name' => 'Antoine Dubois', 'email' => 'chef@dinenerve.com', 'phone' => '+10000000003', 'role' => 'chef'],
            ['name' => 'Emily Rodriguez', 'email' => 'cashier@dinenerve.com', 'phone' => '+10000000004', 'role' => 'cashier'],
            ['name' => 'David Kim', 'email' => 'waiter@dinenerve.com', 'phone' => '+10000000005', 'role' => 'waiter'],
            ['name' => 'James Rider', 'email' => 'rider@dinenerve.com', 'phone' => '+10000000006', 'role' => 'delivery_rider'],
            ['name' => 'Alex Morgan', 'email' => 'inventory@dinenerve.com', 'phone' => '+10000000007', 'role' => 'inventory_manager'],
            ['name' => 'Emma Wilson', 'email' => 'customer@dinenerve.com', 'phone' => '+10000000008', 'role' => 'customer'],
        ];

        foreach ($accounts as $row) {
            User::updateOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'phone' => $row['phone'],
                    'password' => self::SEED_PASSWORD,
                    'role' => $row['role'],
                ]
            );
        }

        $this->call(RestaurantDemoSeeder::class);
    }
}
