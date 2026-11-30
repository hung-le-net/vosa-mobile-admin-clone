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
            // add good direction
            if (!Schema::hasColumn('w_weighing_slips', 'good_direction')) {
                $table->enum('good_direction', ['1', '2'])
                    ->default('1')
                    ->comment('Hướng hàng: 1:nhập, 2:xuất');
            }
        });

        $allWeighingSlips = WWeighingSlip::all();

        foreach ($allWeighingSlips as $weighingSlip) {
            $weighingSlip->good_direction = $weighingSlip->wTransportOrder->good_direction;
            $weighingSlip->save();
        }

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            $table->dropColumn('good_direction');
        });
    }
};
