<?php

namespace App\Http\Controllers\Api;

use App\DataResources\VesselVoyage\VesselVoyageResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\VesselVoyage\VesselVoyageCreateRequest;
use App\Http\Requests\VesselVoyage\VesselVoyageSearchRequest;
use App\Http\Requests\VesselVoyage\VesselVoyageUpdateRequest;
use App\Services\VesselVoyage\IVesselVoyageService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class VesselVoyageController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IVesselVoyageService $vesselVoyageService)
    {
        $this->vesselVoyageService = $vesselVoyageService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'vessel-voyage';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [VesselVoyageController::class, 'search']);
            Route::get($root . '/{id}', [VesselVoyageController::class, 'getSingleObject']);
            Route::post($root, [VesselVoyageController::class, 'create']);
            Route::put($root . '/{id}', [VesselVoyageController::class, 'update']);
            Route::delete($root . '/{id}', [VesselVoyageController::class, 'delete']);
            Route::post($root . '/restore/{id}', [VesselVoyageController::class, 'restore']);
            Route::delete($root . '/force/{id}', [VesselVoyageController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->vesselVoyageService;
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
        return VesselVoyageResource::class;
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
                $vRequest = VesselVoyageSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = VesselVoyageCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = VesselVoyageUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
