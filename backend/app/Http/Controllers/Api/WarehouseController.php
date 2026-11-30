<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Warehouse\WarehouseResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Warehouse\WarehouseCreateRequest;
use App\Http\Requests\Warehouse\WarehouseSearchRequest;
use App\Http\Requests\Warehouse\WarehouseUpdateRequest;
use App\Services\Warehouse\IWarehouseService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WarehouseController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWarehouseService $warehouseService)
    {
        $this->warehouseService = $warehouseService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'warehouse';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WarehouseController::class, 'search']);
            Route::get($root . '/{id}', [WarehouseController::class, 'getSingleObject']);
            Route::post($root, [WarehouseController::class, 'create']);
            Route::put($root . '/{id}', [WarehouseController::class, 'update']);
            Route::delete($root . '/{id}', [WarehouseController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WarehouseController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WarehouseController::class, 'forceDelete']);
            
        }
    }

    public function getService(): IService
    {
        return $this->warehouseService;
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
        return WarehouseResource::class;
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
                $vRequest = WarehouseSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WarehouseCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WarehouseUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
