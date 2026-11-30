<?php

namespace App\Http\Controllers\Api;

use App\DataResources\TransportScheduleDetail\TransportScheduleDetailResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\TransportScheduleDetail\TransportScheduleDetailCreateRequest;
use App\Http\Requests\TransportScheduleDetail\TransportScheduleDetailSearchRequest;
use App\Http\Requests\TransportScheduleDetail\TransportScheduleDetailUpdateRequest;
use App\Services\TransportScheduleDetail\ITransportScheduleDetailService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class TransportScheduleDetailController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private ITransportScheduleDetailService $tsDetailService)
    {
        $this->tsDetailService = $tsDetailService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'transport-schedule-detail';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [TransportScheduleDetailController::class, 'search']);
            Route::get($root . '/{id}', [TransportScheduleDetailController::class, 'getSingleObject']);
            Route::post($root, [TransportScheduleDetailController::class, 'create']);
            Route::put($root . '/{id}', [TransportScheduleDetailController::class, 'update']);
            Route::delete($root . '/{id}', [TransportScheduleDetailController::class, 'delete']);
            Route::post($root . '/restore/{id}', [TransportScheduleDetailController::class, 'restore']);
            Route::delete($root . '/force/{id}', [TransportScheduleDetailController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->tsDetailService;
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
        return TransportScheduleDetailResource::class;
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
                $vRequest = TransportScheduleDetailSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = TransportScheduleDetailCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = TransportScheduleDetailUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
