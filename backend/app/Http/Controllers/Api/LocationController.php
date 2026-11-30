<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Location\LocationResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Location\LocationCreateRequest;
use App\Http\Requests\Location\LocationSearchRequest;
use App\Http\Requests\Location\LocationUpdateRequest;
use App\Services\Location\ILocationService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class LocationController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private ILocationService $LocationService)
    {
        $this->LocationService = $LocationService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'location';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [LocationController::class, 'search']);
            Route::get($root . '/{id}', [LocationController::class, 'getSingleObject']);
            Route::post($root, [LocationController::class, 'create']);
            Route::put($root . '/{id}', [LocationController::class, 'update']);
            Route::delete($root . '/{id}', [LocationController::class, 'delete']);
            Route::post($root . '/restore/{id}', [LocationController::class, 'restore']);
            Route::delete($root . '/force/{id}', [LocationController::class, 'forceDelete']);
            Route::post($root . '/link-device', [LocationController::class, 'linkDevice']);
            Route::post($root . '/unlink-device', [LocationController::class, 'unlinkDevice']);
        }
    }

    public function getService(): IService
    {
        return $this->LocationService;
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
        return LocationResource::class;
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
                $vRequest = LocationSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = LocationCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = LocationUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function linkDevice(Request $request)
    {
        $data = $request->all();
        $result = $this->LocationService->linkDevice($data['id'], $data['device_id']);

        return $this->getResponseHandler()->send($result);
    }

    public function unlinkDevice(Request $request)
    {
        $data = $request->all();
        $result = $this->LocationService->unlinkDevice($data['id']);

        return $this->getResponseHandler()->send($result);
    }
}
