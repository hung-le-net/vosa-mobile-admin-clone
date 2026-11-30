<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Shift;

class ShiftSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ca sáng từ 8h -> 12h
        Shift::firstOrCreate([
            'name' => 'Ca sáng',
            'from_time' => '08:00:00',
            'to_time' => '12:00:00',
        ]);

        // Ca chiều từ 1h30 -> 5h30
        Shift::firstOrCreate([
            'name' => 'Ca chiều',
            'from_time' => '13:30:00',
            'to_time' => '17:30:00',
        ]);

        // Ca tối từ 7h -> 11h
        Shift::firstOrCreate([
            'name' => 'Ca tối',
            'from_time' => '19:00:00',
            'to_time' => '23:00:00',
        ]);
    }
}
