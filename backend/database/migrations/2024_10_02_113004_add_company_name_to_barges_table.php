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
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            // Renaming the discharged column to quantity
            $table->renameColumn('discharged', 'quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            // Reverting the quantity column back to discharged
            $table->renameColumn('quantity', 'discharged');
        });
    }
};
