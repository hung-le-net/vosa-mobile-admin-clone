<?php

namespace App\Services\WeighingSlipRequest;

use App\Services\IService;

interface IWeighingSlipRequestService extends IService
{
    /**
     * Approve a weighing slip request
     *
     * @param int $id
     * @param int $approvedBy
     * @return void
     */
    public function approveRequest(int $id, int $approvedBy): void;

    /**
     * Reject a weighing slip request
     *
     * @param int $id
     * @param int $rejectedBy
     * @return void
     */
    public function rejectRequest(int $id, int $rejectedBy): void;
}
