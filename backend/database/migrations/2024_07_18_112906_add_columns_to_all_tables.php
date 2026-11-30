<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnsToAllTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $tables = Schema::getAllTables();

        foreach ($tables as $table) {
            $tableName = array_values((array)$table)[0];

            if (!Schema::hasColumn($tableName, 'created_by') &&
                !Schema::hasColumn($tableName, 'created_signature') &&
                !Schema::hasColumn($tableName, 'updated_by') &&
                !Schema::hasColumn($tableName, 'updated_signature')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('created_by')->nullable();
                    $table->string('created_signature')->nullable();
                    $table->string('updated_by')->nullable();
                    $table->string('updated_signature')->nullable();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $tables = Schema::getAllTables();

        foreach ($tables as $table) {
            $tableName = array_values((array)$table)[0];

            if (Schema::hasColumn($tableName, 'created_by') &&
                Schema::hasColumn($tableName, 'created_signature') &&
                Schema::hasColumn($tableName, 'updated_by') &&
                Schema::hasColumn($tableName, 'updated_signature')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn(['created_by', 'created_signature', 'updated_by', 'updated_signature']);
                });
            }
        }
    }
}
