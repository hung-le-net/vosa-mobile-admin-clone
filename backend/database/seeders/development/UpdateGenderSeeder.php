<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UpdateGenderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\UpdateGenderToMaleSeeder
     *
     */
    public function run()
    {
        DB::table('users')->update(['gender' => 'other']);
    }
}
