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
        Schema::table('transport_trucks', function (Blueprint $table) {
            $table->string('driver_id')->nullable(false);
            $table->string('driver_phone')->nullable(false);
            $table->double('reg_quantity')->nullable(false);
            $table->integer('pickup_count')->nullable(false);
            $table->dateTime('from_date')->nullable();
            $table->dateTime('to_date')->nullable();
            $table->boolean('operator_status')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_trucks', function (Blueprint $table) {
            // Xóa các cột đã thêm trong phương thức up()
            $table->dropColumn('driver_id');
            $table->dropColumn('driver_phone');
            $table->dropColumn('reg_quantity');
            $table->dropColumn('pickup_count');
            $table->dropColumn('from_date');
            $table->dropColumn('to_date');
            $table->dropColumn('operator_status');
        });
    }
};
