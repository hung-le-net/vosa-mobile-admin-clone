<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WarehouseGood\WarehouseGoodResource;
use App\Exports\Excel\ExportInventoryReportExporter;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WarehouseGood\WarehouseGoodCreateRequest;
use App\Http\Requests\WarehouseGood\WarehouseGoodSearchRequest;
use App\Http\Requests\WarehouseGood\WarehouseGoodUpdateRequest;
use App\Services\IService;
use App\Services\WarehouseGood\IWarehouseGoodService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WarehouseGoodController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWarehouseGoodService $warehouseGoodService)
    {
        $this->warehouseGoodService = $warehouseGoodService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'warehouse-good';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WarehouseGoodController::class, 'search']);
            Route::get($root . '/{id}', [WarehouseGoodController::class, 'getSingleObject']);
            Route::post($root, [WarehouseGoodController::class, 'create']);
            Route::put($root . '/{id}', [WarehouseGoodController::class, 'update']);
            Route::delete($root . '/{id}', [WarehouseGoodController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WarehouseGoodController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WarehouseGoodController::class, 'forceDelete']);
            Route::post($root . '/excel', [WarehouseGoodController::class, 'exportExcel']);
        }
    }

    public function getService(): IService
    {
        return $this->warehouseGoodService;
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
        return WarehouseGoodResource::class;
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
                $vRequest = WarehouseGoodSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WarehouseGoodCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WarehouseGoodUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function exportExcel(Request $request)
    {
        $exportIns = new ExportInventoryReportExporter();
        $dataBuilded = $exportIns->export($request);

        return $this->getResponseHandler()->send($dataBuilded);
    }
}
