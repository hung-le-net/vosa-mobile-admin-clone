<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WTransportOrderExportDetail\WTransportOrderExportDetailResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WTransportOrderExportDetail\WTransportOrderExportDetailCreateRequest;
use App\Http\Requests\WTransportOrderExportDetail\WTransportOrderExportDetailSearchRequest;
use App\Http\Requests\WTransportOrderExportDetail\WTransportOrderExportDetailUpdateRequest;
use App\Services\IService;
use App\Services\WTransportOrderExportDetail\IWTransportOrderExportDetailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class WTransportOrderExportDetailController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWTransportOrderExportDetailService $wTransportOrderExportDetailService)
    {
        $this->wTransportOrderExportDetailService = $wTransportOrderExportDetailService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w-transport-order-export-detail';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WTransportOrderExportDetailController::class, 'search']);
            Route::get($root . '/{id}', [WTransportOrderExportDetailController::class, 'getSingleObject']);
            Route::post($root, [WTransportOrderExportDetailController::class, 'create']);
            Route::put($root . '/{id}', [WTransportOrderExportDetailController::class, 'update']);
            Route::delete($root . '/{id}', [WTransportOrderExportDetailController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WTransportOrderExportDetailController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WTransportOrderExportDetailController::class, 'forceDelete']);

            Route::post($root . '/delete-transport-order-id', [WTransportOrderExportDetailController::class, 'deleteByTransportOrderId']);
        }
    }

    public function getService(): IService
    {
        return $this->wTransportOrderExportDetailService;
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
        return WTransportOrderExportDetailResource::class;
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
                $vRequest = WTransportOrderExportDetailSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WTransportOrderExportDetailCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WTransportOrderExportDetailUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function deleteByTransportOrderId (Request $request) {
        return $this->wTransportOrderExportDetailService->deleteByTransportOrderId($request);
    }
}
