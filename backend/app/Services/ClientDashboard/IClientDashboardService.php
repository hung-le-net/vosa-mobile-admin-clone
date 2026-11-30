<?php

namespace App\Services\ClientDashboard;

use App\Services\IService;

interface IClientDashboardService extends IService
{
    public function getDataAnalysisofCurrentClient($request);

    public function getScheduleBl($request);

    public function getGoodOptionsInVoyageBarges($request);
}
