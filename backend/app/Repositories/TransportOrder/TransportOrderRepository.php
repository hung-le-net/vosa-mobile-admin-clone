<?php

namespace App\Repositories\TransportOrder;

use App\Repositories\BaseRepository;
use App\Models\TransportOrder;

class TransportOrderRepository extends BaseRepository implements ITransportOrderRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return TransportOrder::class;
    }
}
