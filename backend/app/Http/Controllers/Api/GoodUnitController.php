<?php

namespace App\Http\Controllers\Api;

use App\DataResources\GoodUnit\GoodUnitResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\GoodUnit\GoodUnitCreateRequest;
use App\Http\Requests\GoodUnit\GoodUnitSearchRequest;
use App\Http\Requests\GoodUnit\GoodUnitUpdateRequest;
use App\Services\GoodUnit\IGoodUnitService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class GoodUnitController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IGoodUnitService $goodUnitService)
    {
        $this->goodUnitService = $goodUnitService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'good-unit';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [GoodUnitController::class, 'search']);
            Route::get($root . '/{id}', [GoodUnitController::class, 'getSingleObject']);
            Route::post($root, [GoodUnitController::class, 'create']);
            Route::put($root . '/{id}', [GoodUnitController::class, 'update']);
            Route::delete($root . '/{id}', [GoodUnitController::class, 'delete']);
            Route::post($root . '/restore/{id}', [GoodUnitController::class, 'restore']);
            Route::delete($root . '/force/{id}', [GoodUnitController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->goodUnitService;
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
        return GoodUnitResource::class;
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
                $vRequest = GoodUnitSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = GoodUnitCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = GoodUnitUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
