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
        Schema::create('w_weighing_slip_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w_weighing_slip_id')->nullable()->comment('FK');
            $table->string('slip_number_detail')->unique()->comment('Số phiếu cân con, được tạo theo quy tắc weighting_code + số thứ tự phiếu');
            $table->unsignedBigInteger('partner_id')->nullable()->comment('Khách hàng của Khách, chỉ nhập với trường hợp XUẤT KHO');
            $table->string('ro', 255)->nullable()->comment('Số ro con');
            $table->unsignedBigInteger('good_unit_id')->comment('FK');
            $table->unsignedBigInteger('packaging_unit_id')->comment('FK');
            $table->unsignedBigInteger('weighing_staff_id')->comment('FK');
            $table->unsignedBigInteger('good_quality_id')->comment('FK');
            $table->double('netweight', 15, 3)->comment('Trọng lượng tịnh (hàng)');
            $table->double('grossweight', 15, 3)->comment('Trọng lượng cả bì (hàng + bao bì)');
            $table->double('tareweight', 15, 3)->comment('Trọng lượng bì (xe không hàng + bao bì)');
            $table->double('in_weight', 15, 3)->comment('Trọng lượng vào');
            $table->double('out_weight', 15, 3)->comment('Trọng lượng ra');

            // Foreign Keys
            $table->foreign('w_weighing_slip_id')->references('id')->on('w_weighing_slips')->onDelete('cascade');
            $table->foreign('partner_id')->references('id')->on('partners')->onDelete('cascade');
            $table->foreign('good_unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->foreign('packaging_unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->foreign('weighing_staff_id')->references('id')->on('staffs')->onDelete('cascade');
            $table->foreign('good_quality_id')->references('id')->on('good_qualities')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('w_weighing_slip_details');
    }
};
