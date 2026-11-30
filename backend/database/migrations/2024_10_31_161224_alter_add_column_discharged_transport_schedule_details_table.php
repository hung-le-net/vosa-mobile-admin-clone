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
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            $table->double('discharged')->default(0)->after('loaded');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            $table->dropColumn('discharged');
        });
    }
};
