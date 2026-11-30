<?php

use App\Models\WWeighingSlip;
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
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            // Xóa khóa ngoại cũ
            $table->dropForeign(['w_vessel_voyage_id']);

            // Tạo khóa ngoại mới liên kết với bảng w_vessel_voyages
            $table->foreign('w_vessel_voyage_id')
                ->references('id')
                ->on('w_vessel_voyages')
                ->onDelete('cascade'); // Xử lý cascade nếu cần
        });

        $allWeighingSlips = WWeighingSlip::all();

        foreach ($allWeighingSlips as $weighingSlip) {
            $weighingSlip->w_vessel_voyage_id = $weighingSlip->wTransportOrder->w_vessel_voyage_id;
            $weighingSlip->save();
        }

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
