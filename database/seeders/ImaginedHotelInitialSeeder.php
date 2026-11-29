<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ImaginedHotelInitialSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'guest', 'account_user'] as $roleName) {
            DB::table('user_roles')->updateOrInsert(
                ['role_name' => $roleName],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        $roomTypes = [
            ['name' => 'Single-bed-room', 'PricePerNight' => 999.00,  'maxGuest' => 1],
            ['name' => 'Double-bed-room', 'PricePerNight' => 1999.00, 'maxGuest' => 2],
            ['name' => 'Family-Room',     'PricePerNight' => 2999.00, 'maxGuest' => 4],
            ['name' => 'Deluxe-Room',     'PricePerNight' => 4999.00, 'maxGuest' => 6],
        ];

        $typeIds = [];
        foreach ($roomTypes as $type) {
            DB::table('room_types')->updateOrInsert(
                ['name' => $type['name']],
                [
                    'PricePerNight' => $type['PricePerNight'],
                    'maxGuest'      => $type['maxGuest'],
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]
            );

            $typeIds[$type['name']] = DB::table('room_types')
                ->where('name', $type['name'])
                ->value('room_type_id');
        }

        // Keep 1 available Single (Room 101) and 1 available Double (Room 201)
        // so overlap & booking tests remain deterministic, while ensuring all 4 categories are bookable.
        $rooms = [
            ['room_type_id' => $typeIds['Single-bed-room'], 'room_number' => 'Room 101', 'status' => 'available'],
            ['room_type_id' => $typeIds['Single-bed-room'], 'room_number' => 'Room 102', 'status' => 'booked'],
            ['room_type_id' => $typeIds['Double-bed-room'], 'room_number' => 'Room 201', 'status' => 'available'],
            ['room_type_id' => $typeIds['Family-Room'],     'room_number' => 'Room 301', 'status' => 'unavailable'],
            ['room_type_id' => $typeIds['Family-Room'],     'room_number' => 'Room 302', 'status' => 'available'],
            ['room_type_id' => $typeIds['Deluxe-Room'],     'room_number' => 'Room 401', 'status' => 'available'],
        ];

        foreach ($rooms as $room) {
            DB::table('rooms')->updateOrInsert(
                ['room_number' => $room['room_number']],
                [
                    'room_type_id' => $room['room_type_id'],
                    'status'       => $room['status'],
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]
            );
        }

        foreach ([
            ['name' => 'OTC',      'down_payment_percent' => 50.00],
            ['name' => 'E-Wallet', 'down_payment_percent' => 100.00],
        ] as $method) {
            DB::table('payment_methods')->updateOrInsert(
                ['name' => $method['name']],
                [
                    'down_payment_percent' => $method['down_payment_percent'],
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ]
            );
        }
    }
}