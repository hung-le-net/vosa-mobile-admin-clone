<?php

namespace App\Http\Controllers\Api;

use App\Services\IService;
use Illuminate\Http\Request;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Services\Good\IGoodService;
use Illuminate\Support\Facades\Route;
use App\Http\Requests\Good\GoodCreateRequest;
use App\Http\Requests\Good\GoodSearchRequest;
use App\Http\Requests\Good\GoodUpdateRequest;
use App\DataResources\GoodResource\GoodResource;
use App\Http\Controllers\Traits\DefaultRestActions;

class GoodController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IGoodService $goodService)
    {
        $this->goodService = $goodService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'good';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [GoodController::class, 'search']);
            Route::get($root . '/{id}', [GoodController::class, 'getSingleObject']);
            Route::post($root, [GoodController::class, 'create']);
            Route::put($root . '/{id}', [GoodController::class, 'update']);
            Route::delete($root . '/{id}', [GoodController::class, 'delete']);
            Route::post($root . '/restore/{id}', [GoodController::class, 'restore']);
            Route::delete($root . '/force/{id}', [GoodController::class, 'forceDelete']);
            Route::get('goods/list-as-options', [GoodController::class, 'getListAsOption']);
        }
    }

    public function getService(): IService
    {
        return $this->goodService;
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
        $goods = $this->goodService->getListAsOption();
        return $this->getResponseHandler()->success($goods);
    }

    public function getDataResourceClass(): string
    {
        return GoodResource::class;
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
                $vRequest = GoodSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = GoodCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = GoodUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
