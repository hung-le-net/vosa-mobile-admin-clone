<?php

namespace App\Repositories\VoyageBargeDetailCustomer;

use App\Models\VoyageBarge;
use App\Models\VoyageBargeDetailCustomer;
use App\Repositories\BaseRepository;

class VoyageBargeDetailCustomerRepository extends BaseRepository implements IVoyageBargeDetailCustomerRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return VoyageBargeDetailCustomer::class;
    }

    public function reCheckRegQuantity($voyageBargeId)
    {
        $details = VoyageBargeDetailCustomer::where('voyage_barge_id', $voyageBargeId)->get();

        $sum = 0;
        foreach ($details as $detail) {
            $sum += $detail->reg_quantity;
        }

        VoyageBarge::where('id', $voyageBargeId)->update(['reg_quantity' => $sum]);
    }

    public function reCheckReceiveQuantity($voyageBargeId)
    {
        $details = VoyageBargeDetailCustomer::where('voyage_barge_id', $voyageBargeId)->get();

        $sum = 0;
        foreach ($details as $detail) {
            $sum += $detail->receive_quantity;
        }

        VoyageBarge::where('id', $voyageBargeId)->update(['discharged' => $sum]);
    }
}
