<?php

namespace App\Http\Controllers\Api;

use App\DataResources\VoyageBargeDetail\VoyageBargeDetailResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\VoyageBargeDetail\VoyageBargeDetailCreateRequest;
use App\Http\Requests\VoyageBargeDetail\VoyageBargeDetailSearchRequest;
use App\Http\Requests\VoyageBargeDetail\VoyageBargeDetailUpdateRequest;
use App\Services\VoyageBargeDetail\IVoyageBargeDetailService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class VoyageBargeDetailController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IVoyageBargeDetailService $voyageBargeDetailService)
    {
        $this->voyageBargeDetailService = $voyageBargeDetailService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'voyage-barge-detail';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [VoyageBargeDetailController::class, 'search']);
            Route::get($root . '/{id}', [VoyageBargeDetailController::class, 'getSingleObject']);
            Route::post($root, [VoyageBargeDetailController::class, 'create']);
            Route::put($root . '/{id}', [VoyageBargeDetailController::class, 'update']);
            Route::delete($root . '/{id}', [VoyageBargeDetailController::class, 'delete']);
            Route::post($root . '/restore/{id}', [VoyageBargeDetailController::class, 'restore']);
            Route::delete($root . '/force/{id}', [VoyageBargeDetailController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->voyageBargeDetailService;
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
        return VoyageBargeDetailResource::class;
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
                $vRequest = VoyageBargeDetailSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = VoyageBargeDetailCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = VoyageBargeDetailUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
