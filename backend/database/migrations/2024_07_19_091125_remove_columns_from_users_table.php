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
            // Remove the specified columns
            $table->dropColumn(['name', 'photo', 'phone', 'birthday', 'address', 'gender']);

            // Add the new columns with foreign keys
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();

            // Add foreign key constraints (assuming roles and staff tables exist)
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('set null');
            $table->foreign('staff_id')->references('id')->on('staffs')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add the removed columns back
            $table->string('name');
            $table->string('email')->unique();
            $table->string('photo')->nullable();
            $table->string('phone', 20)->nullable();
            $table->date('birthday')->nullable();
            $table->string('address')->nullable();
            $table->tinyInteger('gender')->default(GenderTypes::UNKNOWN); # Default unknown

            // Drop the new columns with foreign keys
            $table->dropForeign(['role_id']);
            $table->dropForeign(['staff_id']);
            $table->dropColumn(['role_id', 'staff_id']);
        });
    }
};
