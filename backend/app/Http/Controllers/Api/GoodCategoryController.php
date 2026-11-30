<?php

namespace App\Http\Controllers\Api;

use App\DataResources\GoodCategory\GoodCategoryResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\GoodCategory\GoodCategoryCreateRequest;
use App\Http\Requests\GoodCategory\GoodCategorySearchRequest;
use App\Http\Requests\GoodCategory\GoodCategoryUpdateRequest;
use App\Services\GoodCategory\IGoodCategoryService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class GoodCategoryController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IGoodCategoryService $goodCategoryService)
    {
        $this->goodCategoryService = $goodCategoryService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'good-category';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [GoodCategoryController::class, 'search']);
            Route::get($root . '/{id}', [GoodCategoryController::class, 'getSingleObject']);
            Route::post($root, [GoodCategoryController::class, 'create']);
            Route::put($root . '/{id}', [GoodCategoryController::class, 'update']);
            Route::delete($root . '/{id}', [GoodCategoryController::class, 'delete']);
            Route::post($root . '/restore/{id}', [GoodCategoryController::class, 'restore']);
            Route::delete($root . '/force/{id}', [GoodCategoryController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->goodCategoryService;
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
        return GoodCategoryResource::class;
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
                $vRequest = GoodCategorySearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = GoodCategoryCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = GoodCategoryUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
