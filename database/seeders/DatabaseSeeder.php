<?php

namespace Database\Seeders;

use App\Models\Owner;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed baseline roles, single-commission settings, and demo accounts.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'admin@turfsaas.test'],
            [
                'name' => 'Platform Admin',
                'phone' => '9000000001',
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $ownerUser = User::firstOrCreate(
            ['email' => 'owner@turfsaas.test'],
            [
                'name' => 'Vikram Patel',
                'phone' => '9000000002',
                'role' => 'owner',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        Owner::firstOrCreate(
            ['user_id' => $ownerUser->id],
            [
                'business_name' => 'GreenField Sports Arena',
                'slug' => 'greenfield-sports-arena',
                'email' => 'owner@turfsaas.test',
                'phone' => '9000000002',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'status' => 'active',
                'verification_fee_paid' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'customer@turfsaas.test'],
            [
                'name' => 'Priya Mehta',
                'phone' => '9000000003',
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $this->call([
            OwnerDemoSeeder::class,
            CustomerDemoSeeder::class,
            BookingDemoSeeder::class,
        ]);
    }
}
