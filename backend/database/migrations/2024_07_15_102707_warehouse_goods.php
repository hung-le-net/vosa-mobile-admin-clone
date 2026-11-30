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
    Schema::create('warehouse_goods', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('warehouse_id')->nullable(false);
        $table->unsignedBigInteger('vessel_voyage_id')->nullable(false);
        $table->unsignedBigInteger('good_id')->nullable(false);
        $table->unsignedBigInteger('good_unit_id')->nullable(false);
        $table->unsignedBigInteger('packaging_unit_id')->nullable(false);
        $table->unsignedBigInteger('partner_id')->nullable(false);
        $table->double('total_weight');
        $table->foreign('warehouse_id')->references('id')->on('warehouses');
        $table->foreign('good_id')->references('id')->on('goods');
        $table->foreign('good_unit_id')->references('id')->on('units');
        $table->foreign('packaging_unit_id')->references('id')->on('units');
        $table->foreign('partner_id')->references('id')->on('partners');
        $table->foreign('vessel_voyage_id')->references('id')->on('vessel_voyages');
        $table->timestamps();
        $table->softDeletes();
    });}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_goods');
    }
};
