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
        Schema::table('good_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('good_categories', 'created_by')) {
                $table->string('created_by')->nullable();
            }
            if (!Schema::hasColumn('good_categories', 'created_signature')) {
                $table->string('created_signature')->nullable();
            }
            if (!Schema::hasColumn('good_categories', 'updated_by')) {
                $table->string('updated_by')->nullable();
            }
            if (!Schema::hasColumn('good_categories', 'updated_signature')) {
                $table->string('updated_signature')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('good_categories', function (Blueprint $table) {
            if (Schema::hasColumn('good_categories', 'created_by')) {
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('good_categories', 'created_signature')) {
                $table->dropColumn('created_signature');
            }
            if (Schema::hasColumn('good_categories', 'updated_by')) {
                $table->dropColumn('updated_by');
            }
            if (Schema::hasColumn('good_categories', 'updated_signature')) {
                $table->dropColumn('updated_signature');
            }
        });
    }
};
