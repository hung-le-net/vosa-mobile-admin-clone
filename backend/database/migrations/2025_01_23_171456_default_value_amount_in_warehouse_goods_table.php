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
            WarehouseGood::query()->where('amount', null)->update(['amount' => 0]);
            if (Schema::hasColumn('warehouse_goods', 'amount')) {
                $table->double('amount', 8, 2)->default(0)->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouse_goods', function (Blueprint $table) {
            if (Schema::hasColumn('warehouse_goods', 'amount')) {
                $table->double('amount', 8, 2)->change();
            }
        });
    }
};
