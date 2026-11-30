<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WTransportOrderLog\WTransportOrderLogResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WTransportOrderLog\WTransportOrderLogCreateRequest;
use App\Http\Requests\WTransportOrderLog\WTransportOrderLogSearchRequest;
use App\Http\Requests\WTransportOrderLog\WTransportOrderLogUpdateRequest;
use App\Services\IService;
use App\Services\WTransportOrderLog\IWTransportOrderLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WTransportOrderLogController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWTransportOrderLogService $service)
    {
        $this->service = $service;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w-transport-order-log';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WTransportOrderLogController::class, 'search']);
            Route::get($root . '/{id}', [WTransportOrderLogController::class, 'getSingleObject']);
            Route::post($root, [WTransportOrderLogController::class, 'create']);
            Route::put($root . '/{id}', [WTransportOrderLogController::class, 'update']);
            Route::delete($root . '/{id}', [WTransportOrderLogController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WTransportOrderLogController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WTransportOrderLogController::class, 'forceDelete']);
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
        return WTransportOrderLogResource::class;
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
                $vRequest = WTransportOrderLogSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WTransportOrderLogCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WTransportOrderLogUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
