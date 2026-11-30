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
        Schema::create('w_weighing_slips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transport_order_id')->nullable();
            $table->string('ro')->nullable();
            $table->string('bol')->nullable();
            $table->dateTime('weighing_date');
            $table->integer('packaging_num');
            $table->double('packaging_weight');
            $table->string('slip_number')->unique();
            $table->string('seal_number')->nullable();
            $table->unsignedBigInteger('partner_id')->nullable();
            $table->foreign('partner_id')->references('id')->on('partners');
            $table->double('netweight', 15, 3);
            $table->double('grossweight', 15, 3);
            $table->double('tareweight', 15, 3);
            $table->double('in_weight');
            $table->double('out_weight');
            $table->dateTime('date_in');
            $table->dateTime('date_out');
            $table->unsignedBigInteger('good_unit_id');
            $table->foreign('good_unit_id')->references('id')->on('units');
            $table->unsignedBigInteger('packaging_unit_id');
            $table->foreign('packaging_unit_id')->references('id')->on('units');
            $table->unsignedBigInteger('weighing_staff_id');
            $table->unsignedBigInteger('good_quality_id');
            $table->foreign('good_quality_id')->references('id')->on('good_qualities');
            $table->unsignedBigInteger('voyage_barge_id');
            $table->string('driver_name');
            $table->enum('input_mode', ['manual', 'automatic', 'excel'])->default('automatic');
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
        Schema::dropIfExists('w_weighing_slips');
    }
};
