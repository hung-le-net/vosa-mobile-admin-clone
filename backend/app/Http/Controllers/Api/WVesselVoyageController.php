<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WVesselVoyage\WVesselVoyageResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WVesselVoyage\WVesselVoyageCreateRequest;
use App\Http\Requests\WVesselVoyage\WVesselVoyageSearchRequest;
use App\Http\Requests\WVesselVoyage\WVesselVoyageUpdateRequest;
use App\Services\WVesselVoyage\IWVesselVoyageService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WVesselVoyageController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWVesselVoyageService $wVesselVoyageService)
    {
        $this->wVesselVoyageService = $wVesselVoyageService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w-vessel-voyage';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WVesselVoyageController::class, 'search']);
            Route::get($root . '/{id}', [WVesselVoyageController::class, 'getSingleObject']);
            Route::post($root, [WVesselVoyageController::class, 'create']);
            Route::put($root . '/{id}', [WVesselVoyageController::class, 'update']);
            Route::delete($root . '/{id}', [WVesselVoyageController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WVesselVoyageController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WVesselVoyageController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->wVesselVoyageService;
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
        return WVesselVoyageResource::class;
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
                $vRequest = WVesselVoyageSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WVesselVoyageCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WVesselVoyageUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
