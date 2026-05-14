<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run the role seeder first to create roles
        $this->call(RoleSeeder::class);
        
        // Run the test users seeder after roles are created
        $this->call(CreateTestUsersSeeder::class);

        // Create categories
        $electronics = Category::create(['name' => 'Electronics', 'description' => 'Electronic devices and accessories']);
        $food = Category::create(['name' => 'Food & Beverages', 'description' => 'Food and drinks']);
        $clothing = Category::create(['name' => 'Clothing', 'description' => 'Apparel and fashion items']);

        // Create products
        Product::create([
            'category_id' => $electronics->id,
            'sku' => 'ELEC001',
            'name' => 'Wireless Mouse',
            'description' => 'Ergonomic wireless mouse with USB receiver',
            'buy_price' => 50000,
            'sell_price' => 85000,
            'stock' => 25,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $electronics->id,
            'sku' => 'ELEC002',
            'name' => 'USB Keyboard',
            'description' => 'Standard USB keyboard',
            'buy_price' => 75000,
            'sell_price' => 120000,
            'stock' => 3,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $food->id,
            'sku' => 'FOOD001',
            'name' => 'Mineral Water',
            'description' => '600ml bottled water',
            'buy_price' => 2000,
            'sell_price' => 4000,
            'stock' => 100,
            'min_stock' => 20,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $clothing->id,
            'sku' => 'CLTH001',
            'name' => 'Cotton T-Shirt',
            'description' => '100% cotton t-shirt, various colors',
            'buy_price' => 45000,
            'sell_price' => 85000,
            'stock' => 15,
            'min_stock' => 10,
            'is_active' => true,
        ]);

        // Create customers
        Customer::create([
            'name' => 'John Doe',
            'phone' => '081234567890',
            'email' => 'john@example.com',
            'address' => 'Jl. Example No. 123',
            'points' => 150,
            'is_member' => true,
            'member_since' => now()->subYear(),
            'is_active' => true,
        ]);

        Customer::create([
            'name' => 'Jane Smith',
            'phone' => '081234567891',
            'email' => 'jane@example.com',
            'points' => 0,
            'is_member' => false,
            'is_active' => true,
        ]);

        // Create suppliers
        Supplier::create([
            'name' => 'Tech Supplier Inc.',
            'phone' => '02112345678',
            'email' => 'info@techsupplier.com',
            'address' => 'Jl. Supplier No. 1',
            'contact_person' => 'Budi Santoso',
            'is_active' => true,
        ]);

        Supplier::create([
            'name' => 'Food Distribution Co.',
            'phone' => '02187654321',
            'email' => 'orders@fooddistro.com',
            'address' => 'Jl. Food Street No. 5',
            'contact_person' => 'Siti Rahayu',
            'is_active' => true,
        ]);

        $this->command->info('Database seeded successfully with sample data!');
    }
}
