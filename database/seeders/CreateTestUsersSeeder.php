<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreateTestUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Super Admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->assignRole('Super Admin');

        // Create Owner
        $owner = User::firstOrCreate(
            ['email' => 'owner@example.com'],
            [
                'name' => 'Business Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $owner->assignRole('Owner');

        // Create Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Store Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $admin->assignRole('Admin');

        // Create Kasir (Cashier)
        $kasir = User::firstOrCreate(
            ['email' => 'kasir@example.com'],
            [
                'name' => 'Cashier Staff',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $kasir->assignRole('Kasir');

        // Create Gudang (Warehouse)
        $gudang = User::firstOrCreate(
            ['email' => 'gudang@example.com'],
            [
                'name' => 'Warehouse Staff',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $gudang->assignRole('Gudang');

        // Create Manager
        $manager = User::firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Store Manager',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $manager->assignRole('Manager');

        $this->command->info('Test users created successfully!');
        $this->command->info('=====================================');
        $this->command->info('SUPER ADMIN: superadmin@example.com / password');
        $this->command->info('OWNER: owner@example.com / password');
        $this->command->info('ADMIN: admin@example.com / password');
        $this->command->info('KASIR: kasir@example.com / password');
        $this->command->info('GUDANG: gudang@example.com / password');
        $this->command->info('MANAGER: manager@example.com / password');
        $this->command->info('=====================================');
    }
}
