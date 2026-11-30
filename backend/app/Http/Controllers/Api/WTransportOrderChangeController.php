<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WTransportOrderChange\WTransportOrderChangeResource;
use App\Helpers\Common\MetaInfo;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WTransportOrderChange\WTransportOrderChangeCreateRequest;
use App\Http\Requests\WTransportOrderChange\WTransportOrderChangeSearchRequest;
use App\Http\Requests\WTransportOrderChange\WTransportOrderChangeUpdateRequest;
use App\Services\WTransportOrderChange\IWTransportOrderChangeService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WTransportOrderChangeController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWTransportOrderChangeService $wTransportOrderChangeService)
    {
        $this->wTransportOrderChangeService = $wTransportOrderChangeService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w_transport_order_change';
        // if ($role == UserRoles::USER) {
        Route::post($root . '/search', [WTransportOrderChangeController::class, 'search']);
        Route::get($root . '/{id}', [WTransportOrderChangeController::class, 'getSingleObject']);
        Route::post($root, [WTransportOrderChangeController::class, 'create']);
        Route::put($root . '/{id}', [WTransportOrderChangeController::class, 'update']);
        Route::delete($root . '/{id}', [WTransportOrderChangeController::class, 'delete']);
        Route::post($root . '/restore/{id}', [WTransportOrderChangeController::class, 'restore']);
        Route::delete($root . '/force/{id}', [WTransportOrderChangeController::class, 'forceDelete']);
        // }
    }

    public function getService(): IService
    {
        return $this->wTransportOrderChangeService;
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
        return WTransportOrderChangeResource::class;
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
            case 'search':
                $vRequest = WTransportOrderChangeSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WTransportOrderChangeCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WTransportOrderChangeUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
