<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserClientPlainPasswordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Role::where('name', 'client')->first();
        if ($role) {
            User::where('role_id', $role->id)->update([
                'plain_password' => config('app.client_default_password'),
            ]);
        }
    }
}
