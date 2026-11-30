<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WWeighing\WWeighingResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WWeighing\WWeighingCreateRequest;
use App\Http\Requests\WWeighing\WWeighingSearchRequest;
use App\Http\Requests\WWeighing\WWeighingUpdateRequest;
use App\Services\WWeighing\IWWeighingService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WWeighingController extends ApiController
{
    // use ResponseHandlerTrait;
    use DefaultRestActions;

    private IWWeighingService $service;
    public function __construct(IWWeighingService $service)
    {
        $this->service = $service;
    }

    /**
     * Register default routes
     * @param UserRoles|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w-weighing';
        $model = 'App\Models\WWeighing';
        if ($role != UserRoles::ANONYMOUS) {
            Route::post($root . '/search', [WWeighingController::class, 'search']);
            Route::get($root . '/{id}', [WWeighingController::class, 'getSingleObject']);
            Route::post($root, [WWeighingController::class, 'create']);
            Route::put($root . '/{id}', [WWeighingController::class, 'update']);
            Route::delete($root . '/{id}', [WWeighingController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WWeighingController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WWeighingController::class, 'forceDelete']);
        } else {
        }
    }

    public function getService(): IService
    {
        return $this->service;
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
        return WWeighingResource::class;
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
                $vRequest = WWeighingSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WWeighingCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WWeighingUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

   
}
