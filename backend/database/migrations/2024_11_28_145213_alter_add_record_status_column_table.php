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
        $tables = DB::select('SHOW TABLES');
        $databaseName = DB::getDatabaseName();
        $key = 'Tables_in_' . $databaseName;

        foreach ($tables as $table) {
            $tableName = $table->$key;

            if ($tableName === 'migrations') {
                continue;
            }

            Schema::table($tableName, function ($table) {
                if (!Schema::hasColumn($table->getTable(), 'new_column')) {
                    $table->boolean('record_status')->default(true)->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = DB::select('SHOW TABLES');
        $databaseName = DB::getDatabaseName();
        $key = 'Tables_in_' . $databaseName;

        foreach ($tables as $table) {
            $tableName = $table->$key;

            if ($tableName === 'migrations') {
                continue;
            }

            Schema::table($tableName, function ($table) {
                $table->dropColumn('record_status');
            });
        }
    }
};
