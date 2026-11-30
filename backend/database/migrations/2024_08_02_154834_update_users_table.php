<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Helpers\Enums\GenderTypes;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('lname')->nullable();
            $table->string('fname')->nullable();
            $table->string('avatar')->nullable();
            $table->string('phone', 20)->nullable();
            $table->date('birthday')->nullable();
            $table->string('address')->nullable();
            $table->tinyInteger('gender')->default(GenderTypes::UNKNOWN); # Default unknown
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