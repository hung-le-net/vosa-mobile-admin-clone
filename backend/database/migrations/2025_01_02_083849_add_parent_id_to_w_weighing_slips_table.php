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
            Schema::table('w_weighing_slips', function (Blueprint $table) {
                if (!Schema::hasColumn('w_weighing_slips', 'parent_id')) {
                    $table->unsignedBigInteger('parent_id')->nullable()->after('id');
                    $table->foreign('parent_id')->references('id')->on('w_weighing_slips')->onDelete('cascade');
                }
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            if (Schema::hasColumn('w_weighing_slips', 'parent_id')) {
                $table->dropForeign(['parent_id']);
                $table->dropColumn('parent_id');
            }
        });
    }
};
