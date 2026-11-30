<?php

namespace App\Http\Controllers\Api;

use App\DataResources\BaseDataResource;
use App\DataResources\DevicePosition\DevicePositionResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\DevicePosition\DevicePositionCreateRequest;
use App\Http\Requests\DevicePosition\DevicePositionSearchRequest;
use App\Http\Requests\DevicePosition\DevicePositionUpdateRequest;
use App\Services\DevicePosition\IDevicePositionService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DevicePositionController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IDevicePositionService $devicePositionService)
    {
        $this->devicePositionService = $devicePositionService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'device-position';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [DevicePositionController::class, 'search']);
            Route::post($root . '/search-map', [DevicePositionController::class, 'searchMap']);
            Route::post($root . '/unlink', [DevicePositionController::class, 'unlink']);
            Route::get($root . '/{id}', [DevicePositionController::class, 'getSingleObject']);
            Route::post($root, [DevicePositionController::class, 'create']);
            Route::put($root . '/{id}', [DevicePositionController::class, 'update']);
            Route::delete($root . '/{id}', [DevicePositionController::class, 'delete']);
            Route::post($root . '/restore/{id}', [DevicePositionController::class, 'restore']);
            Route::delete($root . '/force/{id}', [DevicePositionController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->devicePositionService;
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
        return DevicePositionResource::class;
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
                $vRequest = DevicePositionSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = DevicePositionCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = DevicePositionUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function searchMap(Request $request)
    {
        $data = $request->all();
        $message = $this->devicePositionService->searchForMap($data);

        $results = BaseDataResource::generateResources($message, DevicePositionResource::class);

        return $this->getResponseHandler()->send($results);
    }

    public function unlink(Request $request)
    {
        $data = $request->all();
        $ret = $this->devicePositionService->unlinkDevice($data);

        return $this->getResponseHandler()->report($ret);
    }
}
