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
        Schema::table('schedule_ports', function (Blueprint $table) {
            $table->string('updated_by')->nullable();
            $table->string('updated_signature')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedule_ports', function (Blueprint $table) {
            $table->dropColumn(['updated_by', 'updated_signature']);
        });
    }
};
