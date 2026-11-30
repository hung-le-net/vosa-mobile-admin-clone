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
        Schema::create('weighing_slip_requests', function (Blueprint $table) {
            $table->id();
            $table->enum('request_type', ['1', '2'])->comment('Hủy phiếu cân, Tách phiếu cân');
            $table->unsignedBigInteger('weighing_slip_id')->nullable(false);
            $table->date('request_date')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['0', '1', '2'])->comment('0-Yêu cầu, 1-Đã xác nhận, 2-Không xác nhận');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();

            $table->foreign('weighing_slip_id')->references('id')->on('w_weighing_slips');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('approved_by')->references('id')->on('users');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weighing_slip_requests');
    }
};
