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
        Schema::create('w_transport_orders', function (Blueprint $table) {
            $table->id();
            $table->dateTime('order_date')->comment('Ngày tạo');
            $table->string('order_code')->unique()->comment('Mã lệnh giao nhận');
            $table->string('reference_code')->nullable()->comment('Mã tham chiếu');
            $table->unsignedBigInteger('vessel_voyage_id')->nullable()->comment('FK_transport_order_vessel_voyage');
            $table->string('bill_of_lading')->nullable()->comment('Số vận đơn');
            $table->unsignedBigInteger('partner_id')->nullable()->comment('Chủ hàng');
            $table->unsignedBigInteger('warehouse_id')->nullable()->comment('FK_transport_order_warehouse');
            $table->string('transporter')->nullable()->comment('Đơn vị vận tải');
            $table->double('total_weight')->nullable()->comment('Tổng trọng lượng vận tải');
            $table->double('overload_weight')->nullable()->comment('Trọng lượng được phép vượt quá');
            $table->enum('packing_type', ['0', '1', '2'])
                ->default('0')
                ->comment('Quy cách đóng gói: 0:RỜI, 1:KIỆN, 2:BAO');
            $table->enum('counting_type', ['0', '1'])
                ->default('0')
                ->comment('Hình thức kiểm đếm: 0:qua cân, 1:không qua cân');
            $table->double('deviation_warning_weight')->nullable()
                ->comment('Trọng lượng cảnh báo vượt quá');
            $table->double('editing_time')->nullable()
                ->comment('Thời gian chỉnh sửa phiếu cân');
            $table->enum('truck_adding', ['0', '1'])
                ->default('0')
                ->comment('Cho phép thêm xe trên phiếu cân: 0:không thêm, 1:được thêm');
            $table->enum('state', ['1', '2', '3'])
                ->default('1')
                ->comment('Trạng thái: 1:mở, 2:đóng, 3:kết thúc');
            $table->enum('good_direction', ['1', '2'])
                ->default('1')
                ->comment('Hướng hàng: 1:nhập, 2:xuất');
            $table->string('note')->nullable()->comment('Ghi chú');

            // Foreign Keys
            $table->foreign('vessel_voyage_id')->references('id')->on('vessel_voyages')->onDelete('cascade');
            $table->foreign('partner_id')->references('id')->on('partners')->onDelete('cascade');
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');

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
        Schema::dropIfExists('w_transport_orders');
    }
};
