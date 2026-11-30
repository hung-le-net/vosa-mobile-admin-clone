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
        Schema::table('w_transport_trucks', function (Blueprint $table) {
            if (!Schema::hasColumn('w_transport_trucks', 'partner_id')) {
                $table->unsignedBigInteger('partner_id')->nullable();
                $table->foreign('partner_id')->references('id')->on('partners')->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('w_transport_trucks', function (Blueprint $table) {
            if (Schema::hasColumn('w_transport_trucks', 'partner_id')) {
                $table->dropForeign(['partner_id']);
                $table->dropColumn('partner_id');
            }
        });
    }
};
