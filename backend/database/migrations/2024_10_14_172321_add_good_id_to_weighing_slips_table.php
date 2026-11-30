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
        Schema::table('weighing_slips', function (Blueprint $table) {
            // Thêm cột good_id vào bảng weighing_slips
            $table->unsignedBigInteger('good_id')->nullable(false)->after('good_unit_id');
            $table->unsignedBigInteger('customer_id')->nullable(false)->after('good_id');
            // Thêm khóa ngoại cho good_id
            $table->foreign('good_id')->references('id')->on('goods');
            $table->foreign('customer_id')->references('id')->on('partners');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            // Xóa khóa ngoại và cột good_id
            $table->dropForeign(['good_id']);
            $table->dropColumn('good_id');
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });
    }
};
