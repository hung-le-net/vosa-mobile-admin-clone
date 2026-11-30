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
    Schema::create('inventory_checks', function (Blueprint $table) {
        $table->id();
        $table->text('description')->nullable(false);
        $table->date('check_date')->nullable(false);
        $table->unsignedBigInteger('warehouse_good_id')->nullable(false);
        $table->foreign('warehouse_good_id')->references('id')->on('warehouse_goods');
        $table->double('total_weight');
        $table->double('total_weight_actual');
        $table->timestamps();
        $table->softDeletes();
    });}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_checks');
    }
};
