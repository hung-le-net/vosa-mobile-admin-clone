<?php

namespace App\Http\Controllers\Api;

use App\DataResources\GoodUndergroundWarehouse\GoodUndergroundWarehouseResource;
use App\Helpers\Common\MetaInfo;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\GoodUndergroundWarehouse\GoodUndergroundWarehouseCreateRequest;
use App\Http\Requests\GoodUndergroundWarehouse\GoodUndergroundWarehouseSearchRequest;
use App\Http\Requests\GoodUndergroundWarehouse\GoodUndergroundWarehouseUpdateRequest;
use App\Services\GoodUndergroundWarehouse\IGoodUndergroundWarehouseService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class GoodUndergroundWarehouseController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IGoodUndergroundWarehouseService $goodundergroundWarehouseService)
    {
        $this->goodundergroundWarehouseService = $goodundergroundWarehouseService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'good_underground_warehouse';
        // if ($role == UserRoles::USER) {
        Route::post($root . '/search', [GoodUndergroundWarehouseController::class, 'search']);
        Route::get($root . '/{id}', [GoodUndergroundWarehouseController::class, 'getSingleObject']);
        Route::post($root, [GoodUndergroundWarehouseController::class, 'create']);
        Route::put($root . '/{id}', [GoodUndergroundWarehouseController::class, 'update']);
        Route::delete($root . '/{id}', [GoodUndergroundWarehouseController::class, 'delete']);
        Route::post($root . '/restore/{id}', [GoodUndergroundWarehouseController::class, 'restore']);
        Route::delete($root . '/force/{id}', [GoodUndergroundWarehouseController::class, 'forceDelete']);
        // }
    }

    public function getService(): IService
    {
        return $this->goodundergroundWarehouseService;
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
        return GoodUndergroundWarehouseResource::class;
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
                $vRequest = GoodUndergroundWarehouseSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = GoodUndergroundWarehouseCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = GoodUndergroundWarehouseUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
