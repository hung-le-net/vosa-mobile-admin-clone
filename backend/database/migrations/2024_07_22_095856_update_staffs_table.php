<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run this migration
     * php artisan migrate --path=/database/migrations/2024_07_22_095856_update_staffs_table.php
     */
    public function up(): void
    {
        Schema::table('staffs', function (Blueprint $table) {
            $table->string('lname')->nullable()->change();
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->change();
            $table->string('job_title')->nullable()->change();
            $table->string('phone')->nullable()->change();
            $table->string('address')->nullable()->change();
            $table->date('birthday')->nullable()->change();
            if (Schema::hasColumn('staffs', 'email')) {
                $table->dropColumn('email');
            }
        });
    }

};
