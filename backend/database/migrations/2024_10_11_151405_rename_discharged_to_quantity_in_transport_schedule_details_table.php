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
            if (Schema::hasColumn('transport_schedule_details', 'discharged')) {
                // Rename the column if it exists
                $table->renameColumn('discharged', 'quantity');
            } else {
                // Add the 'quantity' column if 'discharged' does not exist
                if (!Schema::hasColumn('transport_schedule_details', 'quantity')) {
                    $table->integer('quantity')->nullable(); // Use the appropriate column type
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_schedule_details', function (Blueprint $table) {
            if (Schema::hasColumn('transport_schedule_details', 'quantity')) {
                if (Schema::hasColumn('transport_schedule_details', 'discharged')) {
                    // If 'discharged' also exists, it means 'quantity' was added and not renamed, so we drop it
                    $table->dropColumn('quantity');
                } else {
                    // Otherwise, rename it back to 'discharged'
                    $table->renameColumn('quantity', 'discharged');
                }
            }
        });
    }
};
