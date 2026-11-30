<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->double('loaded', 15, 2)->default(0)->nullable()->change();
            $table->double('discharged', 15, 2)->default(0)->nullable()->change();
            $table->double('reg_quantity', 15, 2)->default(0)->nullable()->change();
            $table->double('delivery_quantity', 15, 2)->default(0)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->double('loaded')->default(0)->nullable()->change();
            $table->double('discharged')->default(0)->nullable()->change();
            $table->double('reg_quantity')->default(0)->nullable()->change();
            $table->double('delivery_quantity')->default(0)->nullable()->change();
        });
    }
};
