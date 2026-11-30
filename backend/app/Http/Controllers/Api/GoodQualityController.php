<?php

namespace App\Http\Controllers\Api;

use App\DataResources\GoodQuality\GoodQualityResource;
use App\Http\Requests\GoodQuality\GoodQualityUpdateRequest;
use App\Http\Requests\GoodQuality\GoodQualityCreateRequest;
use App\Http\Requests\GoodQuality\GoodQualitySearchRequest;
use app\Http\Controllers\Api\ApiController;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\IService;
use App\Services\GoodQuality\IGoodQualityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class GoodQualityController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IGoodQualityService $goodQualityService)
    {
        $this->goodQualityService = $goodQualityService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'good-quality';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [GoodQualityController::class, 'search']);
            Route::get($root . '/{id}', [GoodQualityController::class, 'getSingleObject']);
            Route::post($root, [GoodQualityController::class, 'create']);
            Route::put($root . '/{id}', [GoodQualityController::class, 'update']);
            Route::delete($root . '/{id}', [GoodQualityController::class, 'delete']);
            Route::post($root . '/restore/{id}', [GoodQualityController::class, 'restore']);
            Route::delete($root . '/force/{id}', [GoodQualityController::class, 'forceDelete']);
            Route::get('good-qualities/list-as-options', [GoodQualityController::class, 'getListAsOption']);
        }
    }

    public function getService(): IService
    {
        return $this->goodQualityService;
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

    public function getListAsOption()
    {
        $qualities = $this->goodQualityService->getListAsOption();
        return $this->getResponseHandler()->success($qualities);
    }

    public function getDataResourceClass(): string
    {
        return GoodQualityResource::class;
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
                $vRequest = GoodQualitySearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = GoodQualityCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = GoodQualityUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
