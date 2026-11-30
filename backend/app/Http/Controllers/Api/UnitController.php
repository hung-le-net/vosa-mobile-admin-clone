<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Unit\UnitResource;
use App\Http\Requests\Unit\UnitUpdateRequest;
use App\Http\Requests\Unit\UnitCreateRequest;
use App\Http\Requests\Unit\UnitSearchRequest;
use app\Http\Controllers\Api\ApiController;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\IService;
use App\Services\Unit\IUnitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class UnitController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IUnitService $unitService)
    {
        $this->unitService = $unitService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'unit';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [UnitController::class, 'search']);
            Route::get($root . '/{id}', [UnitController::class, 'getSingleObject']);
            Route::post($root, [UnitController::class, 'create']);
            Route::put($root . '/{id}', [UnitController::class, 'update']);
            Route::delete($root . '/{id}', [UnitController::class, 'delete']);
            Route::post($root . '/restore/{id}', [UnitController::class, 'restore']);
            Route::delete($root . '/force/{id}', [UnitController::class, 'forceDelete']);
            Route::get('units/list-as-options', [UnitController::class, 'getListAsOption']);
        }
    }

    public function getService(): IService
    {
        return $this->unitService;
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
        $units = $this->unitService->getListAsOption();
        return $this->getResponseHandler()->success($units);
    }

    public function getDataResourceClass(): string
    {
        return UnitResource::class;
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
                $vRequest = UnitSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = UnitCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = UnitUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
