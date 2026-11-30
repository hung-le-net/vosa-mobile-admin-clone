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
            $table->string('company_name')->nullable(false)->change();
            $table->string('company_id')->unique()->change();
            $table->string('company_phone')->nullable()->change();
            $table->string('company_address')->nullable(false)->change();
            $table->string('ceo_fname')->nullable()->change();
            $table->string('ceo_lname')->nullable()->change();
            $table->string('ceo_phone')->nullable()->change();
            $table->string('ceo_email')->nullable()->change();
            $table->string('contact_lname')->nullable(false)->change();
            $table->string('contact_position')->nullable()->change();
            $table->string('contact_phone')->nullable()->change();
            $table->string('contact_email')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->string('company_name')->nullable()->change();
            $table->string('company_id')->unique()->change();
            $table->string('company_phone')->nullable()->change();
            $table->string('company_address')->nullable()->change();
            $table->string('ceo_fname')->nullable()->change();
            $table->string('ceo_lname')->nullable()->change();
            $table->string('ceo_phone')->nullable()->change();
            $table->string('ceo_email')->nullable()->change();
            $table->string('contact_lname')->nullable()->change();
            $table->string('contact_position')->nullable()->change();
            $table->string('contact_phone')->nullable()->change();
            $table->string('contact_email')->nullable()->change();
        });
    }
};
