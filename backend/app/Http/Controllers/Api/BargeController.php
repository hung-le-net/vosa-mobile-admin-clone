<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Barge\BargeResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Barge\BargeCreateRequest;
use App\Http\Requests\Barge\BargeSearchRequest;
use App\Http\Requests\Barge\BargeUpdateRequest;
use App\Services\Barge\IBargeService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class BargeController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IBargeService $BargeService)
    {
        $this->BargeService = $BargeService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'barge';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [BargeController::class, 'search']);
            Route::get($root . '/{id}', [BargeController::class, 'getSingleObject']);
            Route::post($root, [BargeController::class, 'create']);
            Route::put($root . '/{id}', [BargeController::class, 'update']);
            Route::delete($root . '/{id}', [BargeController::class, 'delete']);
            Route::post($root . '/restore/{id}', [BargeController::class, 'restore']);
            Route::delete($root . '/force/{id}', [BargeController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->BargeService;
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
        return BargeResource::class;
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
                $vRequest = BargeSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = BargeCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = BargeUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
