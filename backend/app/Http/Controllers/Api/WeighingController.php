<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Weighing\WeighingResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Weighing\WeighingCreateRequest;
use App\Http\Requests\Weighing\WeighingSearchRequest;
use App\Http\Requests\Weighing\WeighingUpdateRequest;
use App\Services\Weighing\IWeighingService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WeighingController extends ApiController
{
    // use ResponseHandlerTrait;
    use DefaultRestActions;

    private IWeighingService $service;
    public function __construct(IWeighingService $service)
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
        $root = 'weighing';
        $model = 'App\Models\Weighing';
        if ($role != UserRoles::ANONYMOUS) {
            Route::post($root . '/search', [WeighingController::class, 'search']);
            Route::get($root . '/{id}', [WeighingController::class, 'getSingleObject']);
            Route::post($root, [WeighingController::class, 'create']);
            Route::put($root . '/{id}', [WeighingController::class, 'update']);
            Route::delete($root . '/{id}', [WeighingController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WeighingController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WeighingController::class, 'forceDelete']);
        }
        else {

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
        return WeighingResource::class;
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
                $vRequest = WeighingSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WeighingCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WeighingUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
