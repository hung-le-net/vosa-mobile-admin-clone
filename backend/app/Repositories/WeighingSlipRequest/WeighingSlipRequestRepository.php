<?php

namespace App\Repositories\WeighingSlipRequest;

use App\Models\WeighingSlipRequest;
use App\Repositories\BaseRepository;

class WeighingSlipRequestRepository extends BaseRepository implements IWeighingSlipRequestRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return WeighingSlipRequest::class;
    }
}
