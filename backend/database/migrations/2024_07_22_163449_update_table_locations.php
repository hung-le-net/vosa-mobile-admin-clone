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
        Schema::table('locations', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->unsignedBigInteger('parent_id')->nullable()->change();
            $table->enum('type', ['port', 'bearth', 'anchor', 'buoy'])->nullable(false)->change();
            $table->string('address')->nullable()->change();
            $table->double('lat')->nullable()->change();
            $table->double('long')->nullable()->change();
        });
    }

};
