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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uid')->unique();
            $table->unsignedBigInteger('transport_schedule_id');
            $table->foreign('transport_schedule_id')->references('id')->on('transport_schedules')->onDelete('cascade');
            $table->string('report_type');
            $table->date('report_date');
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->text('report_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
