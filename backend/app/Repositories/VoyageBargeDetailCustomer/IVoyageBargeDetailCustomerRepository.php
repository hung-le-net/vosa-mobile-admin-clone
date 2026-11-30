<?php

namespace App\Repositories\VoyageBargeDetailCustomer;

use App\Helpers\Common\MetaInfo;
use App\Models\Role;
use App\Repositories\IRepository;

interface IVoyageBargeDetailCustomerRepository extends IRepository
{
    function reCheckRegQuantity($voyageBargeId);
    function reCheckReceiveQuantity($voyageBargeId);
}
