<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('warehouse_goods', function (Blueprint $table) {
            $table->unsignedBigInteger('w_vessel_voyage_id')->nullable()->after('warehouse_id');
            $table->dropForeign(['vessel_voyage_id']);
            $table->dropColumn('vessel_voyage_id');
        });

        // $wVesselVoyageIds = DB::table('w_vessel_voyages')->pluck('id')->toArray();
        // if (!empty($wVesselVoyageIds)) {
        //     DB::table('warehouse_goods')->get()->each(function ($record) use ($wVesselVoyageIds) {
        //         $randomId = $wVesselVoyageIds[array_rand($wVesselVoyageIds)];
        //         DB::table('warehouse_goods')
        //             ->where('id', $record->id)
        //             ->update(['w_vessel_voyage_id' => $randomId]);
        //     });
        // }

        Schema::table('warehouse_goods', function (Blueprint $table) {
            $table->foreign('w_vessel_voyage_id')->references('id')->on('w_vessel_voyages')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_goods', function (Blueprint $table) {
            $table->unsignedBigInteger('vessel_voyage_id')->after('warehouse_id');
        });

        $vesselVoyageIds = DB::table('vessel_voyages')->pluck('id')->toArray();

        if (!empty($vesselVoyageIds)) {
            DB::table('warehouse_goods')->get()->each(function ($record) use ($vesselVoyageIds) {
                $randomId = $vesselVoyageIds[array_rand($vesselVoyageIds)];
                DB::table('warehouse_goods')
                    ->where('id', $record->id)
                    ->update(['vessel_voyage_id' => $randomId]);
            });
        }

        Schema::table('warehouse_goods', function (Blueprint $table) {
            $table->dropForeign(['w_vessel_voyage_id']);
            $table->dropColumn('w_vessel_voyage_id');

            $table->foreign('vessel_voyage_id')->references('id')->on('vessel_voyages')->onDelete('cascade');
        });
    }
};
