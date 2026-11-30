<?php

use App\Models\TransportSchedule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AddUidToTransportSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transport_schedules', function (Blueprint $table) {
            $table->uuid('uid')->nullable()->after('id');
        });
        $transportSchedules = TransportSchedule::all();
        foreach ($transportSchedules as $transportSchedule) {
            if (!$transportSchedule->uid) {
                $transportSchedule->uid = (string) Str::uuid();
                $transportSchedule->save();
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
        Schema::table('transport_schedules', function (Blueprint $table) {
            $table->dropColumn('uid');
        });
    }
}
