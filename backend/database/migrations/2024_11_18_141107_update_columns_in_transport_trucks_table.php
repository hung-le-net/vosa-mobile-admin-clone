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
            $table->string('driver_id')->nullable(true)->change();
            $table->string('driver_phone')->nullable(true)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_trucks', function (Blueprint $table) {
            $table->string('driver_id')->nullable(false)->change();
            $table->string('driver_phone')->nullable(false)->change();
        });
    }
};
