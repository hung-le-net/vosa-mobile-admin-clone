<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\WarehouseDashboard\IWarehouseDashboardService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Resources\WarehouseDashboardResource;

class WarehouseDashboardController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWarehouseDashboardService $warehouseDashboardService)
    {
        $this->warehouseDashboardService = $warehouseDashboardService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'warehouse-dashboard';
        if ($role == UserRoles::USER) {
            Route::get($root, [WarehouseDashboardController::class, 'getWarehouseDashboardData']);
        }
    }

    public function getService(): IService
    {
        return $this->warehouseDashboardService;
    }

    public function getRelatedFields(string $actionName): array
    {
        return [];
    }

    public function getCurrentMetaInfo(): MetaInfo
    {
        return $this->currentMetaInfo();
    }

    public function isTranslatable(): bool
    {
        return false;
    }

    public function getDataResourceClass(): string
    {
        return WarehouseDashboardResource::class;
    }

    public function getDataResourceExtraFields(string $actionName): array
    {
        return [];
    }

    /**
     * @param Request $request
     * @param string $actionName
     * @return Request
     */
    public function validateRequest(Request $request, string $actionName): Request
    {
        switch ($actionName) {
            default:
                return $request;
        }
    }

    public function getWarehouseDashboardData()
    {
        return $this->getResponseHandler()->send($this->warehouseDashboardService->getDashboardData());
    }
}
