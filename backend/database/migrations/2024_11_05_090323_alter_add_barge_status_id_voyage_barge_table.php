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
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->unsignedBigInteger('barge_status_id')->nullable()->after('barge_id');
            $table->foreign('barge_status_id')->references('id')->on('barge_statuses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voyage_barges', function (Blueprint $table) {
            $table->dropForeign(['barge_status_id']);
            $table->dropColumn('barge_status_id');
        });
    }
};
