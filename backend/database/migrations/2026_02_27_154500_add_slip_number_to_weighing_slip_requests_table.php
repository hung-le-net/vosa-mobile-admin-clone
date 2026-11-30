<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('weighing_slip_requests', function (Blueprint $table) {
            $table->string('slip_number')->nullable()->after('weighing_slip_id')->comment('Số phiếu cân được lưu lại khi hủy phiếu cân');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weighing_slip_requests', function (Blueprint $table) {
            $table->dropColumn('slip_number');
        });
    }
};
