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
            $table->double('discharged')->nullable()->default(0)->change();
            $table->double('loaded')->nullable()->default(0)->change();
            $table->double('reg_quantity')->nullable()->default(0)->change();
            $table->double('delivery_quantity')->nullable()->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->integer('discharged')->nullable()->default(0)->change();
            $table->integer('loaded')->nullable()->default(0)->change();
            $table->integer('reg_quantity')->nullable()->default(0)->change();
            $table->integer('delivery_quantity')->nullable()->default(0)->change();
        });
    }
};
