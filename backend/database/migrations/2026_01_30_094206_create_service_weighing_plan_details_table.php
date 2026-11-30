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
        Schema::create('service_weighing_plan_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id')->comment('ID kế hoạch');
            $table->unsignedBigInteger('good_id')->comment('ID hàng hóa');
            $table->unsignedBigInteger('unit_id')->comment('ID đơn vị tính');
            $table->unsignedBigInteger('good_quality_id')->nullable()->comment('ID chất lượng hàng');
            $table->decimal('planned_quantity', 15, 3)->default(0)->comment('Số lượng kế hoạch');
            $table->decimal('weighed_quantity', 15, 3)->default(0)->comment('Số lượng đã cân');
            $table->decimal('remaining_quantity', 15, 3)->storedAs('planned_quantity - weighed_quantity')->comment('Số lượng còn lại');
            $table->string('notes', 500)->nullable()->comment('Ghi chú chi tiết');
            $table->timestamps();

            // Foreign keys
            $table->foreign('plan_id')->references('id')->on('service_weighing_plans')->onDelete('cascade');
            $table->foreign('good_id')->references('id')->on('goods')->onDelete('restrict');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('restrict');
            $table->foreign('good_quality_id')->references('id')->on('good_qualities')->onDelete('restrict');

            // Indexes
            $table->index('plan_id');
            $table->index('good_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_weighing_plan_details');
    }
};
