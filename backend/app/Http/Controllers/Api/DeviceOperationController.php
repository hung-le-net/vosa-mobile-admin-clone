<?php

namespace App\Http\Controllers\Api;

use App\DataResources\DeviceOperation\DeviceOperationResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\DeviceOperation\DeviceOperationCreateRequest;
use App\Http\Requests\DeviceOperation\DeviceOperationSearchRequest;
use App\Http\Requests\DeviceOperation\DeviceOperationUpdateRequest;
use App\Services\DeviceOperation\IDeviceOperationService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DeviceOperationController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IDeviceOperationService $deviceOperationService)
    {
        $this->deviceOperationService = $deviceOperationService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'device-operation';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [DeviceOperationController::class, 'search']);
            Route::get($root . '/{id}', [DeviceOperationController::class, 'getSingleObject']);
            Route::post($root, [DeviceOperationController::class, 'create']);
            Route::put($root . '/{id}', [DeviceOperationController::class, 'update']);
            Route::delete($root . '/{id}', [DeviceOperationController::class, 'delete']);
            Route::post($root . '/restore/{id}', [DeviceOperationController::class, 'restore']);
            Route::delete($root . '/force/{id}', [DeviceOperationController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->deviceOperationService;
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
        return DeviceOperationResource::class;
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
                $vRequest = DeviceOperationSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = DeviceOperationCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = DeviceOperationUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
