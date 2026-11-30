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
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('w_weighing_slips', 'car_plate')) {
                $table->string('car_plate')->nullable()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('w_weighing_slips', 'car_plate')) {
                $table->string('car_plate')->nullable(false)->change();
            }
        });
    }
};
