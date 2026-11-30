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
        Schema::table('partners', function (Blueprint $table) {
            if (Schema::hasColumn('partners', 'company_address')) {
                $table->string('company_address', 255)->nullable()->change();
            }

            if (Schema::hasColumn('partners', 'contact_fname')) {
                $table->string('contact_fname')->nullable()->change();
            }

            if (Schema::hasColumn('partners', 'contact_lname')) {
                $table->string('contact_lname')->nullable()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            if (Schema::hasColumn('partners', 'company_address')) {
                $table->string('company_address', 255)->nullable(false)->change();
            }

            if (Schema::hasColumn('partners', 'contact_fname')) {
                $table->string('contact_fname')->nullable(false)->change();
            }

            if (Schema::hasColumn('partners', 'contact_lname')) {
                $table->string('contact_lname')->nullable(false)->change();
            }
        });
    }
};
