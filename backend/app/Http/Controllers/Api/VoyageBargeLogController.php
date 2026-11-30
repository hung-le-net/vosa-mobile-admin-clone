<?php

namespace App\Http\Controllers\Api;

use App\DataResources\VoyageBargeLog\VoyageBargeLogResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\VoyageBargeLog\VoyageBargeLogCreateRequest;
use App\Http\Requests\VoyageBargeLog\VoyageBargeLogSearchRequest;
use App\Http\Requests\VoyageBargeLog\VoyageBargeLogUpdateRequest;
use App\Services\IService;
use App\Services\VoyageBargeLog\IVoyageBargeLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class VoyageBargeLogController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IVoyageBargeLogService $service)
    {
        $this->service = $service;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'voyage-barge-log';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [VoyageBargeLogController::class, 'search']);
            Route::get($root . '/{id}', [VoyageBargeLogController::class, 'getSingleObject']);
            Route::post($root, [VoyageBargeLogController::class, 'create']);
            Route::put($root . '/{id}', [VoyageBargeLogController::class, 'update']);
            Route::delete($root . '/{id}', [VoyageBargeLogController::class, 'delete']);
            Route::post($root . '/restore/{id}', [VoyageBargeLogController::class, 'restore']);
            Route::delete($root . '/force/{id}', [VoyageBargeLogController::class, 'forceDelete']);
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
        return VoyageBargeLogResource::class;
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
                $vRequest = VoyageBargeLogSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = VoyageBargeLogCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = VoyageBargeLogUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}