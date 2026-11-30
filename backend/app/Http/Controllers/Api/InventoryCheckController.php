<?php

namespace App\Http\Controllers\Api;

use App\DataResources\InventoryCheck\InventoryCheckResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\InventoryCheck\InventoryCheckCreateRequest;
use App\Http\Requests\InventoryCheck\InventoryCheckSearchRequest;
use App\Http\Requests\InventoryCheck\InventoryCheckUpdateRequest;
use App\Services\InventoryCheck\IInventoryCheckService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class InventoryCheckController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IInventoryCheckService $inventoryCheckService)
    {
        $this->inventoryCheckService = $inventoryCheckService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'inventory_check';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [InventoryCheckController::class, 'search']);
            Route::get($root . '/{id}', [InventoryCheckController::class, 'getSingleObject']);
            Route::post($root, [InventoryCheckController::class, 'create']);
            Route::put($root . '/{id}', [InventoryCheckController::class, 'update']);
            Route::delete($root . '/{id}', [InventoryCheckController::class, 'delete']);
            Route::post($root . '/restore/{id}', [InventoryCheckController::class, 'restore']);
            Route::delete($root . '/force/{id}', [InventoryCheckController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->inventoryCheckService;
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
        return InventoryCheckResource::class;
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
                $vRequest = InventoryCheckSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = InventoryCheckCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = InventoryCheckUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
