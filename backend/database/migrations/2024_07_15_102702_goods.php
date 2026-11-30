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
    Schema::create('goods', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable(false);
        $table->unsignedBigInteger('category_id')->nullable(false);
        $table->unsignedBigInteger('unit_id')->nullable(false);
        $table->text('description')->nullable();
        $table->string('image')->nullable();
        $table->foreign('category_id')->references('id')->on('good_categories');
        $table->foreign('unit_id')->references('id')->on('units'); 
        $table->timestamps();
        $table->softDeletes();
    });}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goods');
    }
};
