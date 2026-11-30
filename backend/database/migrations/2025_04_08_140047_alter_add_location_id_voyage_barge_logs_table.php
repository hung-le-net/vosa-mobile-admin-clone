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
        Schema::table('voyage_barge_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('location_id')->nullable()->after('barge_status_id');
            $table->enum('activity', [
                'link_barge',
                'unlink_barge',
                'link_vessel',
                'unlink_vessel',
                'update_status',
                'link_location',
                'unlink_location'
            ])->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voyage_barge_logs', function (Blueprint $table) {
            $table->dropColumn('location_id');
            $table->enum('activity', [
                'link_barge',
                'unlink_barge',
                'link_vessel',
                'unlink_vessel',
                'update_status'
            ])->nullable()->change();
        });
    }
};
