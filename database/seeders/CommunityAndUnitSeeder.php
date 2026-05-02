<?php

namespace Database\Seeders;

use App\Models\Community;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class CommunityAndUnitSeeder extends Seeder
{
    public function run(): void
    {
        $community = Community::create([
            'name' => 'Coto Etna 20',
            'code' => 'ETNA20',
        ]);

        $buildings = ['12', '13', '14', '15'];

        $unitMap = [
            ['unit_code' => '01', 'floor_label' => 'PB', 'sort_order' => 1],
            ['unit_code' => '02', 'floor_label' => 'PB', 'sort_order' => 2],
            ['unit_code' => '03', 'floor_label' => 'PB', 'sort_order' => 3],
            ['unit_code' => '04', 'floor_label' => 'PB', 'sort_order' => 4],

            ['unit_code' => '11', 'floor_label' => '1', 'sort_order' => 11],
            ['unit_code' => '12', 'floor_label' => '1', 'sort_order' => 12],
            ['unit_code' => '13', 'floor_label' => '1', 'sort_order' => 13],
            ['unit_code' => '14', 'floor_label' => '1', 'sort_order' => 14],

            ['unit_code' => '21', 'floor_label' => '2', 'sort_order' => 21],
            ['unit_code' => '22', 'floor_label' => '2', 'sort_order' => 22],
            ['unit_code' => '23', 'floor_label' => '2', 'sort_order' => 23],
            ['unit_code' => '24', 'floor_label' => '2', 'sort_order' => 24],

            ['unit_code' => '31', 'floor_label' => '3', 'sort_order' => 31],
            ['unit_code' => '32', 'floor_label' => '3', 'sort_order' => 32],
            ['unit_code' => '33', 'floor_label' => '3', 'sort_order' => 33],
            ['unit_code' => '34', 'floor_label' => '3', 'sort_order' => 34],

            ['unit_code' => '41', 'floor_label' => '4', 'sort_order' => 41],
            ['unit_code' => '42', 'floor_label' => '4', 'sort_order' => 42],
            ['unit_code' => '43', 'floor_label' => '4', 'sort_order' => 43],
            ['unit_code' => '44', 'floor_label' => '4', 'sort_order' => 44],
        ];

        foreach ($buildings as $buildingCode) {
            foreach ($unitMap as $unit) {
                Unit::create([
                    'community_id' => $community->id,
                    'building_code' => $buildingCode,
                    'unit_code' => $buildingCode . $unit['unit_code'],
                    'floor_label' => $unit['floor_label'],
                    'sort_order' => $unit['sort_order'],
                ]);
            }
        }
    }
}
