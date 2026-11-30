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
        Schema::create('good_units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('good_id')->nullable(false);
            $table->unsignedBigInteger('unit_id')->nullable(false);
            $table->foreign('good_id')->references('id')->on('goods');
            $table->foreign('unit_id')->references('id')->on('units');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('good_units');
    }
};
