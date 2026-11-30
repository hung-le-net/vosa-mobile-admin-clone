<?php

namespace App\Http\Controllers\Api;

use App\DataResources\BargeStatus\BargeStatusResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\BargeStatus\BargeStatusCreateRequest;
use App\Http\Requests\BargeStatus\BargeStatusSearchRequest;
use App\Http\Requests\BargeStatus\BargeStatusUpdateRequest;
use App\Services\BargeStatus\IBargeStatusService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class BargeStatusController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IBargeStatusService $BargeStatusService)
    {
        $this->BargeStatusService = $BargeStatusService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'barge-status';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [BargeStatusController::class, 'search']);
            Route::get($root . '/{id}', [BargeStatusController::class, 'getSingleObject']);
            Route::post($root, [BargeStatusController::class, 'create']);
            Route::put($root . '/{id}', [BargeStatusController::class, 'update']);
            Route::delete($root . '/{id}', [BargeStatusController::class, 'delete']);
            Route::post($root . '/restore/{id}', [BargeStatusController::class, 'restore']);
            Route::delete($root . '/force/{id}', [BargeStatusController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->BargeStatusService;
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
        return BargeStatusResource::class;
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
                $vRequest = BargeStatusSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = BargeStatusCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = BargeStatusUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
