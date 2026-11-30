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
        Schema::table('units', function (Blueprint $table) {
            if (!Schema::hasColumn('units', 'created_by')) {
                $table->string('created_by')->nullable();
            }
            if (!Schema::hasColumn('units', 'created_signature')) {
                $table->string('created_signature')->nullable();
            }
            if (!Schema::hasColumn('units', 'updated_by')) {
                $table->string('updated_by')->nullable();
            }
            if (!Schema::hasColumn('units', 'updated_signature')) {
                $table->string('updated_signature')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            if (Schema::hasColumn('units', 'created_by')) {
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('units', 'created_signature')) {
                $table->dropColumn('created_signature');
            }
            if (Schema::hasColumn('units', 'updated_by')) {
                $table->dropColumn('updated_by');
            }
            if (Schema::hasColumn('units', 'updated_signature')) {
                $table->dropColumn('updated_signature');
            }
        });
    }
};
