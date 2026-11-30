<?php
use App\Models\VoyageBargeDetailCustomer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        Schema::table('voyage_barge_detail_customers', function (Blueprint $table) {
            // Thêm 2 cột mới
            if (!Schema::hasColumn('voyage_barge_detail_customers', 'schedule_bl_id')) {
                $table->unsignedBigInteger('schedule_bl_id')->nullable();
            }
            if (!Schema::hasColumn('voyage_barge_detail_customers', 'transport_schedule_id')) {
                $table->unsignedBigInteger('transport_schedule_id')->nullable();
            }
        });

        // Cập nhật dữ liệu bằng Eloquent
        $detailCustomers = VoyageBargeDetailCustomer::with([
            'voyageBargeDetail.voyageBarge',
        ])->get();

        foreach ($detailCustomers as $detailCustomer) {
            $voyageBargeDetail = $detailCustomer->voyageBargeDetail;

            if ($voyageBargeDetail && $voyageBargeDetail->voyageBarge) {
                $detailCustomer->schedule_bl_id = $voyageBargeDetail->schedule_bl_id;
                $detailCustomer->transport_schedule_id = $voyageBargeDetail->voyageBarge->transport_schedule_id;
                $detailCustomer->save();
            }
        }

        Schema::table('voyage_barge_detail_customers', function (Blueprint $table) {
            $table->dropForeign(['voyage_barge_detail_id']);
            $table->dropColumn('voyage_barge_detail_id');
        });

        Schema::table('voyage_barge_detail_customers', function (Blueprint $table) {
            // Thêm các foreign key mới
            $table->foreign('schedule_bl_id')
                ->references('id')
                ->on('schedule_bls')
                ->onDelete('cascade');

            $table->foreign('transport_schedule_id')
                ->references('id')
                ->on('transport_schedules')
                ->onDelete('cascade');
        });

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    public function down()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        Schema::table('voyage_barge_detail_customers', function (Blueprint $table) {
            // Nếu cần rollback
            $table->dropForeign(['schedule_bl_id']);
            $table->dropForeign(['transport_schedule_id']);

            $table->unsignedBigInteger('voyage_barge_detail_id');
            $table->foreign('voyage_barge_detail_id')
                ->references('id')
                ->on('voyage_barge_details')
                ->onDelete('cascade');

            $table->dropColumn(['schedule_bl_id', 'transport_schedule_id']);
        });

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
};
