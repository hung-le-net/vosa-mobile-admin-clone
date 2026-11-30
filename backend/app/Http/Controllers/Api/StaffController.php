<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Staff\StaffResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Staff\StaffCreateRequest;
use App\Http\Requests\Staff\StaffSearchRequest;
use App\Http\Requests\Staff\StaffUpdateRequest;
use App\Services\Staff\IStaffService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class StaffController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IStaffService $staffService)
    {
        $this->staffService = $staffService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'staff';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [StaffController::class, 'search']);
            Route::get($root . '/{id}', [StaffController::class, 'getSingleObject']);
            Route::post($root, [StaffController::class, 'create']);
            Route::put($root . '/{id}', [StaffController::class, 'update']);
            Route::delete($root . '/{id}', [StaffController::class, 'delete']);
            Route::post($root . '/restore/{id}', [StaffController::class, 'restore']);
            Route::delete($root . '/force/{id}', [StaffController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->staffService;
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
        return StaffResource::class;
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
                $vRequest = StaffSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = StaffCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = StaffUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
