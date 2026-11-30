<?php

namespace Database\Seeders\development;

use App\Models\WBarge;
use Illuminate\Database\Seeder;

class WBargeSeeder extends Seeder
{
    public function run(): void
    {
        $barges = [
            'QN-3218',
            'HP-1122',
            'SB-2345',
            'NB-5678',
            'QN-9876',
        ];

        foreach ($barges as $name) {
            WBarge::firstOrCreate(['name' => $name]);
        }
    }
}

