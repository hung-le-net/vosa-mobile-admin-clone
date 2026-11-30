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
        Schema::create('w_transport_trucks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transport_order_id')->nullable();
            $table->foreign('transport_order_id')->references('id')->on('transport_orders');
            $table->string('car_plate');
            $table->string('mooc_no')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('driver_id')->nullable();
            $table->string('driver_phone')->nullable();
            $table->integer('pickup_count')->default(0);
            $table->double('reg_quantity', 15, 3)->default(0);
            $table->boolean('operator_status')->default(1);
            $table->text('note')->nullable();
            $table->string('created_by')->nullable();
            $table->string('created_signature')->nullable();
            $table->string('updated_by')->nullable();
            $table->string('updated_signature')->nullable();
            $table->string('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('w_transport_trucks');
    }
};
