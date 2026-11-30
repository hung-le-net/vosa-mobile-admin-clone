<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use App\Helpers\Enums\PermissionEnum;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\PermissionSeeder
     *
     * @return void
     */
    public function run()
    {
        // Retrieve all constants from the PermissionEnum class
        $permissions = PermissionEnum::getConstants();

        foreach ($permissions as $permission) {
            // Check if the permission already exists
            if (!Permission::where('name', $permission)->exists()) {
                Permission::create(['name' => $permission]);
            }
        }
    }
}
