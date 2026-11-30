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
        Schema::create('service_weighing_slips', function (Blueprint $table) {
            $table->id();
            $table->string('slip_code', 50)->unique()->comment('Mã phiếu cân');
            $table->unsignedBigInteger('plan_detail_id')->comment('ID chi tiết kế hoạch');
            $table->dateTime('weighing_date')->comment('Thời gian cân');

            // Thông tin xe
            $table->string('car_plate', 20)->nullable()->comment('Biển số xe');
            $table->string('mooc_no', 20)->nullable()->comment('Số mooc');
            $table->string('driver_name', 100)->nullable()->comment('Tên tài xế');

            // Thông tin cân
            $table->decimal('grossweight', 15, 3)->default(0)->comment('Trọng lượng cả');
            $table->decimal('tareweight', 15, 3)->default(0)->comment('Trọng lượng bì');
            $table->decimal('netweight', 15, 3)->storedAs('grossweight - tareweight')->comment('Trọng lượng');

            // Thông tin hàng hóa
            $table->integer('packaging_num')->default(0)->comment('Số lượng bao');
            $table->decimal('packaging_weight', 15, 3)->default(0)->comment('Trọng lượng bao bì');

            // Thông tin vận chuyển
            $table->string('transport_order_id', 50)->nullable()->comment('Mã lệnh giao nhận');
            $table->string('bol', 50)->nullable()->comment('Số B/L');

            // Người cân
            $table->unsignedBigInteger('weighing_staff_id')->nullable()->comment('ID nhân viên cân');

            // Ghi chú
            $table->text('notes')->nullable()->comment('Ghi chú');

            // Audit fields
            $table->unsignedBigInteger('created_by')->nullable()->comment('Người tạo');
            $table->timestamps();

            // Foreign keys
            $table->foreign('plan_detail_id')->references('id')->on('service_weighing_plan_details')->onDelete('restrict');
            $table->foreign('weighing_staff_id')->references('id')->on('users')->onDelete('restrict');

            // Indexes
            $table->index('slip_code');
            $table->index('plan_detail_id');
            $table->index('weighing_date');
            $table->index('car_plate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_weighing_slips');
    }
};
