<?php

namespace App\Repositories\VoyageBarge;

use App\Repositories\IRepository;

interface IVoyageBargeRepository extends IRepository
{
    function updateLoaded($id, $total, $add = true);
    function updateDischarged($id, $total, $add = true);
    function searchBargeStatus($query, $id);

    function createVoyageBarge($data);
    function createVoyageBargeDetail($data);
    function createVoyageBargeDetailCustomer($data);
    function deleteVoyageBarge($id);

    function reCheckLoaded($id);
    function reCheckDischarged($id);
    function reCheckReceiveQuantity($scheduleBlId, $voyageBargeId);
}
