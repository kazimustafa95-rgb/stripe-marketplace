<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Seller;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name'     => 'Admin User',
            'email'    => 'admin@marketpay.test',
            'password' => Hash::make('password'),
            'role'     => 'admin',
        ]);

        // Seller 1
        $seller1 = User::create([
            'name'     => 'Alice Smith',
            'email'    => 'alice@marketpay.test',
            'password' => Hash::make('password'),
            'role'     => 'seller',
        ]);

        $sellerRecord1 = Seller::create([
            'user_id'          => $seller1->id,
            'onboarding_status' => 'pending',
            // In real use: filled via Stripe OAuth
        ]);

        Product::create([
            'seller_id'   => $sellerRecord1->id,
            'name'        => 'Handmade Ceramic Mug',
            'description' => 'Beautiful hand-thrown ceramic mug, food-safe glaze, holds 12oz.',
            'price'       => 35.00,
            'stock'       => 50,
            'category'    => 'Home & Kitchen',
            'is_active'   => true,
        ]);

        Product::create([
            'seller_id'   => $sellerRecord1->id,
            'name'        => 'Artisan Soap Set',
            'description' => 'Set of 3 handmade soaps with lavender, eucalyptus, and citrus scents.',
            'price'       => 22.00,
            'stock'       => 100,
            'category'    => 'Beauty',
            'is_active'   => true,
        ]);

        // Seller 2
        $seller2 = User::create([
            'name'     => 'Bob Jones',
            'email'    => 'bob@marketpay.test',
            'password' => Hash::make('password'),
            'role'     => 'seller',
        ]);

        $sellerRecord2 = Seller::create([
            'user_id'          => $seller2->id,
            'onboarding_status' => 'pending',
        ]);

        Product::create([
            'seller_id'   => $sellerRecord2->id,
            'name'        => 'Leather Wallet',
            'description' => 'Full-grain leather bifold wallet, slim profile, 6 card slots.',
            'price'       => 65.00,
            'stock'       => 30,
            'category'    => 'Accessories',
            'is_active'   => true,
        ]);

        // Buyer
        User::create([
            'name'     => 'Carol Buyer',
            'email'    => 'buyer@marketpay.test',
            'password' => Hash::make('password'),
            'role'     => 'buyer',
        ]);

        $this->command->info('✅ Seeded: admin, 2 sellers, 3 products, 1 buyer');
        $this->command->info('   All passwords: password');
    }
}
