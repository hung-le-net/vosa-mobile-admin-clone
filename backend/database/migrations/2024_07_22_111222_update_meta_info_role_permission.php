<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run this migration
     * php artisan migrate --path=/database/migrations/2024_07_22_111222_update_meta_info_role_permission.php
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            if (!Schema::hasColumn('roles', 'created_by')) {
                $table->string('created_by')->nullable();
            }
            if (!Schema::hasColumn('roles', 'created_signature')) {
                $table->string('created_signature')->nullable();
            }
            if (!Schema::hasColumn('roles', 'updated_by')) {
                $table->string('updated_by')->nullable();
            }
            if (!Schema::hasColumn('roles', 'updated_signature')) {
                $table->string('updated_signature')->nullable();
            }
            if (!Schema::hasColumn('roles', 'deleted_at')) {
                $table->string('deleted_at')->nullable();
            }
        });
        Schema::table('permissions', function (Blueprint $table) {
            if (!Schema::hasColumn('permissions', 'created_by')) {
                $table->string('created_by')->nullable();
            }
            if (!Schema::hasColumn('permissions', 'created_signature')) {
                $table->string('created_signature')->nullable();
            }
            if (!Schema::hasColumn('permissions', 'updated_by')) {
                $table->string('updated_by')->nullable();
            }
            if (!Schema::hasColumn('permissions', 'updated_signature')) {
                $table->string('updated_signature')->nullable();
            }
            if (!Schema::hasColumn('permissions', 'deleted_at')) {
                $table->string('deleted_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
