<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Department\DepartmentResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Department\DepartmentCreateRequest;
use App\Http\Requests\Department\DepartmentSearchRequest;
use App\Http\Requests\Department\DepartmentUpdateRequest;
use App\Services\Department\IDepartmentService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DepartmentController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IDepartmentService $DepartmentService)
    {
        $this->DepartmentService = $DepartmentService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'department';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [DepartmentController::class, 'search']);
            Route::get($root . '/{id}', [DepartmentController::class, 'getSingleObject']);
            Route::post($root, [DepartmentController::class, 'create']);
            Route::put($root . '/{id}', [DepartmentController::class, 'update']);
            Route::delete($root . '/{id}', [DepartmentController::class, 'delete']);
            Route::post($root . '/restore/{id}', [DepartmentController::class, 'restore']);
            Route::delete($root . '/force/{id}', [DepartmentController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->DepartmentService;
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
        return DepartmentResource::class;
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
                $vRequest = DepartmentSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = DepartmentCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = DepartmentUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
