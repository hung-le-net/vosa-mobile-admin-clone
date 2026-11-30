<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\Dashboard\IDashboardService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DashboardController extends ApiController
{
    // use ResponseHandlerTrait;
    use DefaultRestActions;

    private IDashboardService $service;
    public function __construct(IDashboardService $service)
    {
        $this->service = $service;
    }

    /**
     * Register default routes
     * @param UserRoles|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'dashboard';
        if ($role != UserRoles::ANONYMOUS) {
            Route::get($root . '/good-data-from-ports/{id}', [DashboardController::class, 'getGoodDataFromPortOfScheduleId']);
            Route::post($root . '/chart-data/{id}', [DashboardController::class, 'getDataByShiftFromEarliestDate']);
        }
    }

    public function getService(): IService
    {
        return $this->service;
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
        return '';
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

    public function getGoodDataFromPortOfScheduleId($id)
    {
        return $this->getResponseHandler()->send($this->service->getGoodDataFromPortOfScheduleId($id));
    }

    public function getDataByShiftFromEarliestDate($id, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getDataByShiftFromEarliestDate($id, $request));
    }
}
