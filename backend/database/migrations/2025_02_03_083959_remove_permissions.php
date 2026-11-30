<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration {
    public function up()
    {
        $permissions = [
            'W_WeighingSlipDetail.create',
            'W_WeighingSlipDetail.search',
            'W_WeighingSlipDetail.update',
            'W_WeighingSlipDetail.delete',
            'W_WeighingSlipDetail.forceDelete',
            'W_WeighingSlipDetail.getSingleObject',
            'W_WeighingSlipDetail.restore',
            'TransportOrderExportDetail.create',
            'TransportOrderExportDetail.search',
            'TransportOrderExportDetail.update',
            'TransportOrderExportDetail.delete',
            'TransportOrderExportDetail.forceDelete',
            'TransportOrderExportDetail.getSingleObject',
            'TransportOrderExportDetail.restore',
            'TransportOrderImportDetail.create',
            'TransportOrderImportDetail.search',
            'TransportOrderImportDetail.update',
            'TransportOrderImportDetail.delete',
            'TransportOrderImportDetail.forceDelete',
            'TransportOrderImportDetail.getSingleObject',
            'TransportOrderImportDetail.restore',
        ];

        // Xóa các quyền không sử dụng
        Permission::whereIn('name', $permissions)->delete();
    }

    public function down()
    {
        $permissions = [
            'W_WeighingSlipDetail.create',
            'W_WeighingSlipDetail.search',
            'W_WeighingSlipDetail.update',
            'W_WeighingSlipDetail.delete',
            'W_WeighingSlipDetail.forceDelete',
            'W_WeighingSlipDetail.getSingleObject',
            'W_WeighingSlipDetail.restore',

            'TransportOrderExportDetail.create',
            'TransportOrderExportDetail.search',
            'TransportOrderExportDetail.update',
            'TransportOrderExportDetail.delete',
            'TransportOrderExportDetail.forceDelete',
            'TransportOrderExportDetail.getSingleObject',
            'TransportOrderExportDetail.restore',

            'TransportOrderImportDetail.create',
            'TransportOrderImportDetail.search',
            'TransportOrderImportDetail.update',
            'TransportOrderImportDetail.delete',
            'TransportOrderImportDetail.forceDelete',
            'TransportOrderImportDetail.getSingleObject',
            'TransportOrderImportDetail.restore',
        ];

        // Khôi phục lại các quyền đã xóa
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
    }
};
