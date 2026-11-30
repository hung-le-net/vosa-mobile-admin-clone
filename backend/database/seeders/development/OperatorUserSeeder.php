<?php

namespace Database\Seeders\development;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Helpers\Enums\WeighingStaffPermissionEnum;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class OperatorUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\OperatorUserSeeder
     *
     */
    public function run(): void
    {
        $weighingStaffPermissions = WeighingStaffPermissionEnum::getConstants();
        $role = Role::firstOrCreate(['name' => 'operator_user']);
        foreach ($weighingStaffPermissions as $permission) {
            $permissionInstance = Permission::firstOrCreate(['name' => $permission]);
            $role->givePermissionTo($permissionInstance);
        }
    }
}
