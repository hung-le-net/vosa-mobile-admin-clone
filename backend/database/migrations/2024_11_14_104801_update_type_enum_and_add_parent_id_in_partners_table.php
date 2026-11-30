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
            $table->enum('type', ['customer', 'operator', 'ship_owner', 'good_owner', 'not_specs', 'end_customer'])->default('not_specs')->change();
            if (!Schema::hasColumn('partners', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable()->after('type');
            }
            $table->dropUnique('partners_company_id_unique');

            $table->string('company_name')->nullable(false)->change();
            $table->string('company_id')->nullable()->change();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {

        });
    }
};
