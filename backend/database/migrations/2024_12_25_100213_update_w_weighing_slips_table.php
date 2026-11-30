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
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            // add column delivered
            if (!Schema::hasColumn('w_weighing_slips', 'delivered')) {
                $table->double('delivered', 15, 3)->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            // drop column delivered
            if (Schema::hasColumn('w_weighing_slips', 'delivered')) {
                $table->dropColumn('delivered');
            }
        });
    }
};
