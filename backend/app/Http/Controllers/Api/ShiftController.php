<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Shift\ShiftResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Shift\ShiftCreateRequest;
use App\Http\Requests\Shift\ShiftSearchRequest;
use App\Http\Requests\Shift\ShiftUpdateRequest;
use App\Services\Shift\IShiftService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class ShiftController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IShiftService $shiftService)
    {
        $this->shiftService = $shiftService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'shift';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [ShiftController::class, 'search']);
            Route::get($root . '/{id}', [ShiftController::class, 'getSingleObject']);
            Route::post($root, [ShiftController::class, 'create']);
            Route::put($root . '/{id}', [ShiftController::class, 'update']);
            Route::delete($root . '/{id}', [ShiftController::class, 'delete']);
            Route::post($root . '/restore/{id}', [ShiftController::class, 'restore']);
            Route::delete($root . '/force/{id}', [ShiftController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->shiftService;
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
        return ShiftResource::class;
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
                $vRequest = ShiftSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = ShiftCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = ShiftUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
