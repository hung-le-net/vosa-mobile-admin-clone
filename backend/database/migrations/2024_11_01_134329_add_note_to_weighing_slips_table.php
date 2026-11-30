<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->text('note')->nullable(); // Thay 'some_existing_column' bằng tên cột mà bạn muốn cột 'note' xuất hiện sau đó
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('weighing_slips', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};
