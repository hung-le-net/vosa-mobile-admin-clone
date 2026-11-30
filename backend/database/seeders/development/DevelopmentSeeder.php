<?php

namespace Database\Seeders\development;

use App\Models\Good;
use Database\Seeders\DevicePositionSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DevelopmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach ([
            'w_weighing_slip_details',
            'w_weighing_slips',
            'w_transport_trucks',
            'w_transport_order_export_details',
            'w_transport_order_import_details',
            'w_transport_order_w_barge',
            'w_transport_orders',
            'warehouse_goods',
            'w_weighings',
            'w_barges',
            'w_vessel_voyages',
            'vessels',
            'warehouses',
            'partners',
            'good_units',
            'goods',
            'good_categories',
            'units',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
            'roles',
            'staffs',
            'users',
        ] as $table) {
            DB::table($table)->truncate();
        }
        $this->call([
            RoleSeeder::class,
            StaffSeeder::class,
            UserSeeder::class,
            AdminRolesAndPermissionsSeeder::class,
            PermissionSeeder::class,
            WarehouseRoleAndPermissionSeeder::class,
            UserRoleSeeder::class,
            PartnerSeeder::class,
            UpdateUserSeeder::class,
            DepartmentSeeder::class,
            VesselSeeder::class,
            BargeStatusSeeder::class,
            BargeSeeder::class,
            UnitSeeder::class,
            GoodCategorySeeder::class,
            GoodSeeder::class,
            ShiftSeeder::class,
            PortLocationSeeder::class,
            WarehouseSeeder::class,
            WeighingSeeder::class,
            WWeighingSeeder::class,
            WBargeSeeder::class,
            WeighingStaffSeeder::class,
            GoodUnitSeeder::class,
            GoodQualitySeeder::class,
            WVesselVoyageSeeder::class,
            WarehouseGoodSeeder::class,
            WTransportOrderSeeder::class,
            TransportScheduleSeeder::class,
            WTransportTruckSeeder::class,
            WTransportOrderExportDetailSeeder::class,
            WTransportOrderImportDetailSeeder::class,
            WWeighingSlipSeeder::class,
            WWeighingSlipDetailSeeder::class,
        ]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
}
