<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Vessel\VesselResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Vessel\VesselCreateRequest;
use App\Http\Requests\Vessel\VesselSearchRequest;
use App\Http\Requests\Vessel\VesselUpdateRequest;
use App\Services\Vessel\IVesselService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class VesselController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IVesselService $vesselService)
    {
        $this->vesselService = $vesselService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'vessel';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [VesselController::class, 'search']);
            Route::get($root . '/{id}', [VesselController::class, 'getSingleObject']);
            Route::post($root, [VesselController::class, 'create']);
            Route::put($root . '/{id}', [VesselController::class, 'update']);
            Route::delete($root . '/{id}', [VesselController::class, 'delete']);
            Route::post($root . '/restore/{id}', [VesselController::class, 'restore']);
            Route::delete($root . '/force/{id}', [VesselController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->vesselService;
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
        return VesselResource::class;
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
                $vRequest = VesselSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = VesselCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = VesselUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
