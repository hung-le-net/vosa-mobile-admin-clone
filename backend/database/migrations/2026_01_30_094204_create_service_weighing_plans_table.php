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
        Schema::create('service_weighing_plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan_code', 50)->unique()->comment('Mã kế hoạch');
            $table->date('plan_date')->comment('Ngày kế hoạch');
            $table->unsignedBigInteger('partner_id')->comment('ID khách hàng chính (đối tác)');
            $table->string('bill_of_lading', 100)->nullable()->comment('Mã vận đơn');
            $table->string('reference_code', 100)->nullable()->comment('Mã tham chiếu');
            $table->text('notes')->nullable()->comment('Ghi chú');

            // Trạng thái: open, closed, finished
            $table->enum('status', ['open', 'closed', 'finished'])->default('open')->comment('Trạng thái kế hoạch');

            // Audit fields
            $table->unsignedBigInteger('created_by')->nullable()->comment('Người tạo');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('Người cập nhật');
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('partner_id')->references('id')->on('partners')->onDelete('restrict');

            // Indexes
            $table->index('partner_id');
            $table->index('plan_date');
            $table->index('status');
            $table->index('plan_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_weighing_plans');
    }
};
