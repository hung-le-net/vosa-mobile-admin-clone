<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Resources\ClientDashboardResource;
use App\Services\ClientDashboard\IClientDashboardService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class ClientDashboardController extends ApiController
{
    // use ResponseHandlerTrait;
    use DefaultRestActions;

    private IClientDashboardService $service;
    public function __construct(IClientDashboardService $service)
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
        $root = 'client-dashboard';
        if ($role != UserRoles::ANONYMOUS) {
            Route::post($root . '/analytics', [ClientDashboardController::class, 'analysis']);
            Route::post($root . '/schedule-bl', [ClientDashboardController::class, 'getScheduleBl']);
            Route::post($root . '/options', [ClientDashboardController::class, 'getGoodOptions']);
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
        return ClientDashboardResource::class;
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

    public function analysis(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getDataAnalysisofCurrentClient($request));
    }

    public function getScheduleBl(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getScheduleBl($request));
    }

    public function getGoodOptions(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getGoodOptionsInVoyageBarges($request));
    }
}
