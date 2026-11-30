<?php

namespace App\Repositories\VoyageBargeDetail;

use App\Helpers\Common\MetaInfo;
use App\Models\Role;
use App\Repositories\IRepository;

interface IVoyageBargeDetailRepository extends IRepository
{
    function reCheckRegQuantity($voyageBargeId);
    function reCheckReceiveQuantity($voyageBargeId);
    function getDetails($transportScheduleId);
    function createVoyageBargeDetailCustomer($param);
}
