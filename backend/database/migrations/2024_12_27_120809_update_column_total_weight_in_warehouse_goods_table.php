<?php

use App\Models\WarehouseGood;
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
        Schema::table('warehouse_goods', function (Blueprint $table) {
            WarehouseGood::query()->where('total_weight', null)->update(['total_weight' => 0]);
            $table->double('total_weight', 15, 3)->nullable(false)->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouse_good', function (Blueprint $table) {
            //
        });
    }
};
