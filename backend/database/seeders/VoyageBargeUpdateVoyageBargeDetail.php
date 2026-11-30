<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VoyageBargeDetail;
use App\Models\VoyageBargeDetailCustomer;

class VoyageBargeUpdateVoyageBargeDetail extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        VoyageBargeDetail::with('voyageBarge')->get()->each(function ($voyageBargeDetail) {
            $voyageBarge = $voyageBargeDetail->voyageBarge;
            // update voyage_barge_detail_customers
            VoyageBargeDetailCustomer::where('schedule_bl_id', $voyageBargeDetail->schedule_bl_id)->where('transport_schedule_id', $voyageBarge?->transport_schedule_id)->update([
                'voyage_barge_detail_id' => $voyageBargeDetail->id
            ]);
        });
    }
}
