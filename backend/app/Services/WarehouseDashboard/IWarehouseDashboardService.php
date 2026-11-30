<?php

namespace App\Services\WarehouseDashboard;

use App\Services\IService;

interface IWarehouseDashboardService extends IService
{
    public function getDashboardData();
}
