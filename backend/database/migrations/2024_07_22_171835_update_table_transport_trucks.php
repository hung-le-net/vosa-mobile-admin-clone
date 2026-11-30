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
            $table->unsignedBigInteger('transport_order_id')->nullable()->change();
            $table->string('note')->nullable()->change();
        });
    }

};
