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
            $table->integer('reg_quantity')->default(0)->nullable()->change();
            $table->integer('delivery_quantity')->default(0)->nullable()->change();
            $table->integer('loaded')->default(0)->nullable()->change();
            $table->integer('discharged')->default(0)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->integer('reg_quantity')->default(null)->nullable()->change();
            $table->integer('delivery_quantity')->default(null)->nullable()->change();
            $table->integer('loaded')->default(null)->nullable()->change();
            $table->integer('discharged')->default(null)->nullable()->change();
        });
    }
};
