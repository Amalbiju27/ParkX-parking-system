<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Default Admin
        User::firstOrCreate(
            ['email' => 'admin@parkx.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('admin123'),
                'role' => 'admin',
                'status' => true,
            ]
        );

        // 2. Default Regular User
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
                'role' => 'user',
                'status' => true,
            ]
        );

        // 3. Default Space Owner
        $owner = User::firstOrCreate(
            ['email' => 'owner@parkx.com'],
            [
                'name' => 'Default Owner',
                'password' => bcrypt('owner123'),
                'role' => 'owner',
                'status' => true,
            ]
        );

        if (!DB::table('parking_space_owners')->where('user_id', $owner->id)->exists()) {
            DB::table('parking_space_owners')->insert([
                'user_id' => $owner->id,
                'contact' => '9999999999',
                'address' => 'Sector 15, Near Metro',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 4. Vehicle Categories (idempotent by name)
        foreach ([
            ['name' => 'Car', 'base_charge' => 40, 'hourly_rate' => 50],
            ['name' => 'Bike', 'base_charge' => 20, 'hourly_rate' => 25],
        ] as $cat) {
            if (!DB::table('vehicle_categories')->where('name', $cat['name'])->exists()) {
                DB::table('vehicle_categories')->insert(array_merge($cat, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // 5. Initial Parking Space & Slots (only on fresh DB with no spaces)
        if (DB::table('parking_spaces')->count() === 0) {
            $spaceId = DB::table('parking_spaces')->insertGetId([
                'name' => 'ParkX Central Hub',
                'location' => 'Sector 15, Near Metro',
                'capacity' => 10,
                'available_slots' => 10,
                'status' => 'active',
                'owner_id' => $owner->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $slots = [];
            foreach (['A1', 'A2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8', 'S9', 'S10'] as $slotNumber) {
                $slots[] = [
                    'parking_space_id' => $spaceId,
                    'slot_number' => $slotNumber,
                    'slot_type' => 'car',
                    'status' => 'available',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('parking_slots')->insert($slots);
        }
    }
}