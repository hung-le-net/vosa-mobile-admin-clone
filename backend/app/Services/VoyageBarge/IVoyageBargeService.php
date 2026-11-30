<?php

namespace App\Services\VoyageBarge;

use App\Services\IService;

interface IVoyageBargeService extends IService
{
    function getWeight($transportScheduleId);
    function duplicate($id);
}
