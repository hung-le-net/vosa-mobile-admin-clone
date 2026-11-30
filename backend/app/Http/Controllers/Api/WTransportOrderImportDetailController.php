<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WTransportOrderImportDetail\WTransportOrderImportDetailResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WTransportOrderImportDetail\WTransportOrderImportDetailCreateRequest;
use App\Http\Requests\WTransportOrderImportDetail\WTransportOrderImportDetailSearchRequest;
use App\Http\Requests\WTransportOrderImportDetail\WTransportOrderImportDetailUpdateRequest;
use App\Services\IService;
use App\Services\WTransportOrderImportDetail\IWTransportOrderImportDetailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class WTransportOrderImportDetailController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWTransportOrderImportDetailService $wTransportOrderImportDetailService)
    {
        $this->wTransportOrderImportDetailService = $wTransportOrderImportDetailService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w-transport-order-import-detail';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WTransportOrderImportDetailController::class, 'search']);
            Route::get($root . '/{id}', [WTransportOrderImportDetailController::class, 'getSingleObject']);
            Route::post($root, [WTransportOrderImportDetailController::class, 'create']);
            Route::put($root . '/{id}', [WTransportOrderImportDetailController::class, 'update']);
            Route::delete($root . '/{id}', [WTransportOrderImportDetailController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WTransportOrderImportDetailController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WTransportOrderImportDetailController::class, 'forceDelete']);

            Route::post($root . '/delete-transport-order-id', [WTransportOrderImportDetailController::class, 'deleteByTransportOrderId']);
        }
    }

    public function getService(): IService
    {
        return $this->wTransportOrderImportDetailService;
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
        return WTransportOrderImportDetailResource::class;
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
                $vRequest = WTransportOrderImportDetailSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WTransportOrderImportDetailCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WTransportOrderImportDetailUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function deleteByTransportOrderId (Request $request) {
        return $this->wTransportOrderImportDetailService->deleteByTransportOrderId($request);
    }
}
