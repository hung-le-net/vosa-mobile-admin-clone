<?php

namespace Database\Seeders\development;

use App\Helpers\Enums\GenderTypes;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        for ($i = 0; $i < 10; $i++) {
            User::create([
                'username' => "dev$i",
                'email' => "dev-$i@test.localhost",
                'password' => Hash::make(md5('password')),
            ]);
        }
    }
}