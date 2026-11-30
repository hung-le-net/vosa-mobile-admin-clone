<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            $table->unsignedBigInteger('w_weighing_id')->nullable();
            $table->foreign('w_weighing_id')->references('id')->on('w_weighings')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::table('w_weighing_slips', function (Blueprint $table) {
            $table->dropForeign(['w_weighing_id']);
            $table->dropColumn('w_weighing_id');
        });
    }
};
