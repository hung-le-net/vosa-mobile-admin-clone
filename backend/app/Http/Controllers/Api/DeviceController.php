<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Device\DeviceResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Device\DeviceCreateRequest;
use App\Http\Requests\Device\DeviceSearchRequest;
use App\Http\Requests\Device\DeviceUpdateRequest;
use App\Services\Device\IDeviceService;
use App\Services\DevicePosition\DevicePositionService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DeviceController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IDeviceService $deviceService, private DevicePositionService $devicePositionService)
    {
        $this->deviceService = $deviceService;
        $this->devicePositionService = $devicePositionService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'device';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [DeviceController::class, 'search']);
            Route::get($root . '/{id}', [DeviceController::class, 'getSingleObject']);
            Route::post($root, [DeviceController::class, 'create']);
            Route::put($root . '/{id}', [DeviceController::class, 'update']);
            Route::delete($root . '/{id}', [DeviceController::class, 'delete']);
            Route::post($root . '/restore/{id}', [DeviceController::class, 'restore']);
            Route::delete($root . '/force/{id}', [DeviceController::class, 'forceDelete']);
        }
        Route::get($root . '/live/{id}', [DeviceController::class, 'getLiveLink']);
    }

    public function getService(): IService
    {
        return $this->deviceService;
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
        return DeviceResource::class;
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
                $vRequest = DeviceSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = DeviceCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = DeviceUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function getLiveLink(Request $request)
    {
        $deviceId = $request->id;

        $liveLink = $this->devicePositionService->getLiveLink($deviceId);

        return redirect($liveLink);
    }
}
