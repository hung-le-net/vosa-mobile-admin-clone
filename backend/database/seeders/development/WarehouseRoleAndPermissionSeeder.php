<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Helpers\Enums\WarehouseRoleAndPermission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class WarehouseRoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * php artisan db:seed --class=Database\\Seeders\\development\\WarehouseRoleAndPermissionSeeder
     *
     * @return void
     */
    public function run()
    {
        $warehouseManagerPermissions = WarehouseRoleAndPermission::WAREHOUSE_MANAGER_PERMISSION;
        foreach ($warehouseManagerPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'api']);
        }
        $warehouseStaffPermissions = WarehouseRoleAndPermission::WAREHOUSE_STAFF_PERMISSION;
        foreach ($warehouseStaffPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'api']);
        }

        $warehouseManagerRole = Role::firstOrCreate(['name' => 'warehouse_manager', 'guard_name' => 'api']);
        $warehouseManagerRole->syncPermissions($warehouseManagerPermissions);
        $warehouseStaffRole = Role::firstOrCreate(['name' => 'warehouse_staff', 'guard_name' => 'api']);
        $warehouseStaffRole->syncPermissions($warehouseStaffPermissions);

        // Ensure CEO and Operator also have realistic RBAC matrix entries for mobile/web inspection
        $ceoPermissions = Permission::where('guard_name', 'api')
            ->where(function ($q) {
                $q->where('name', 'like', '%.search')
                  ->orWhere('name', 'like', '%.getSingleObject');
            })
            ->pluck('name')
            ->toArray();
        if (!empty($ceoPermissions)) {
            $ceoRole = Role::firstOrCreate(['name' => 'ceo', 'guard_name' => 'api']);
            $ceoRole->syncPermissions($ceoPermissions);
        }

        $operatorPermissions = Permission::where('guard_name', 'api')
            ->where(function ($q) {
                $q->where('name', 'like', 'WTransportOrder.%')
                  ->orWhere('name', 'like', 'WVesselVoyage.%')
                  ->orWhere('name', 'like', 'Vessel.%')
                  ->orWhere('name', 'like', 'Barge.%')
                  ->orWhere('name', 'like', 'Warehouse.%')
                  ->orWhere('name', 'like', 'WarehouseGood.%')
                  ->orWhere('name', 'like', 'WWeighingSlip.search')
                  ->orWhere('name', 'like', 'WWeighingSlip.getSingleObject');
            })
            ->pluck('name')
            ->toArray();
        if (!empty($operatorPermissions)) {
            $operatorRole = Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'api']);
            $operatorRole->syncPermissions($operatorPermissions);
        }
    }
}
