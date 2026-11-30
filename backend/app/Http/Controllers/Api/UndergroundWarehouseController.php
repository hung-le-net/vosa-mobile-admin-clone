<?php

namespace App\Http\Controllers\Api;

use App\DataResources\UndergroundWarehouse\UndergroundWarehouseResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\UndergroundWarehouse\UndergroundWarehouseCreateRequest;
use App\Http\Requests\UndergroundWarehouse\UndergroundWarehouseSearchRequest;
use App\Http\Requests\UndergroundWarehouse\UndergroundWarehouseUpdateRequest;
use App\Services\UndergroundWarehouse\IUndergroundWarehouseService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class UndergroundWarehouseController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IUndergroundWarehouseService $undergroundWarehouseService)
    {
        $this->undergroundWarehouseService = $undergroundWarehouseService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'underground_warehouse';
        // if ($role == UserRoles::USER) {
        Route::post($root . '/search', [UndergroundWarehouseController::class, 'search']);
        Route::get($root . '/{id}', [UndergroundWarehouseController::class, 'getSingleObject']);
        Route::post($root, [UndergroundWarehouseController::class, 'create']);
        Route::put($root . '/{id}', [UndergroundWarehouseController::class, 'update']);
        Route::delete($root . '/{id}', [UndergroundWarehouseController::class, 'delete']);
        Route::post($root . '/restore/{id}', [UndergroundWarehouseController::class, 'restore']);
        Route::delete($root . '/force/{id}', [UndergroundWarehouseController::class, 'forceDelete']);
        // }
    }

    public function getService(): IService
    {
        return $this->undergroundWarehouseService;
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
        return UndergroundWarehouseResource::class;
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
                $vRequest = UndergroundWarehouseSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = UndergroundWarehouseCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = UndergroundWarehouseUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
