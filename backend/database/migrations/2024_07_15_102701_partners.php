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
    Schema::create('partners', function (Blueprint $table) {
        $table->id();
        $table->string('company_name');
        $table->string('company_id');
        $table->string('company_phone');
        $table->string('company_address');
        $table->string('ceo_fname');
        $table->string('ceo_lname');
        $table->string('ceo_phone');
        $table->string('ceo_email');
        $table->string('contact_fname')->nullable(false);
        $table->string('contact_lname');
        $table->string('contact_position');
        $table->string('contact_phone');
        $table->string('contact_email');
        $table->enum('type', ['customer', 'operator', 'ship_owner', 'good_owner', 'not_specs'])->default('not_specs');
        $table->string('image')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
