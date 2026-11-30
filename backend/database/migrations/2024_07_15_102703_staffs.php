<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('staffs', function (Blueprint $table) {
            $table->id();
            $table->string('fname')->nullable(false);
            $table->string('lname');
            $table->enum('gender', ['male', 'female', 'other']);
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('job_title');
            $table->string('phone');
            $table->string('address');
            $table->date('birthday');
            $table->string('image')->nullable();
            $table->string('email')->nullable(false);

            $table->foreign('department_id')->references('id')->on('departments');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staffs');
    }
};
