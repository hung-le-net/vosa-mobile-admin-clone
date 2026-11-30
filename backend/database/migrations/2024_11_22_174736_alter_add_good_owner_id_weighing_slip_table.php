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
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->unsignedBigInteger('good_owner_id')->nullable()->after('good_id');
            $table->foreign('good_owner_id')->references('id')->on('partners');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->dropForeign(['good_owner_id']);
            $table->dropColumn(['good_owner_id']);
        });
    }
};
