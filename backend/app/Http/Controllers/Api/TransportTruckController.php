<?php

namespace App\Http\Controllers\Api;

use App\DataResources\TransportTruck\TransportTruckResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\TransportTruck\TransportTruckCreateRequest;
use App\Http\Requests\TransportTruck\TransportTruckSearchRequest;
use App\Http\Requests\TransportTruck\TransportTruckUpdateRequest;
use App\Services\TransportTruck\ITransportTruckService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class TransportTruckController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private ITransportTruckService $transportTruckService)
    {
        $this->transportTruckService = $transportTruckService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'transport-truck';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [TransportTruckController::class, 'search']);
            Route::get($root . '/{id}', [TransportTruckController::class, 'getSingleObject']);
            Route::post($root, [TransportTruckController::class, 'create']);
            Route::put($root . '/{id}', [TransportTruckController::class, 'update']);
            Route::delete($root . '/{id}', [TransportTruckController::class, 'delete']);
            Route::post($root . '/restore/{id}', [TransportTruckController::class, 'restore']);
            Route::delete($root . '/force/{id}', [TransportTruckController::class, 'forceDelete']);
            Route::get($root . '/good-owner-options-by-transport-schedule/{id}', [TransportTruckController::class, 'getGoodOwnerOptionsByTransportScheduleId']);
            Route::get($root . '/customer-options-by-good-owner/{id}', [TransportTruckController::class, 'getCustomerOptionsByGoodOwnerId']);
            Route::get($root . '/good-owners-by-transport-schedule/{id}', [TransportTruckController::class, 'getGoodOwnersByTransportScheduleId']);
            Route::post($root . '/enable-operator-status/{id}', [TransportTruckController::class, 'enableTransportTruckOperatorStatus']);
        }
    }

    public function getGoodOwnersByTransportScheduleId($transportScheduleId)
    {
        return $this->getResponseHandler()->send($this->transportTruckService->getGoodOwnersByTransportScheduleId($transportScheduleId));
    }
    public function getCustomerOptionsByGoodOwnerId($goodOwnerId)
    {
        return $this->getResponseHandler()->send($this->transportTruckService->getCustomerOptionsByGoodOwnerId($goodOwnerId));
    }
    public function getGoodOwnerOptionsByTransportScheduleId($transportScheduleId)
    {
        return $this->getResponseHandler()->send($this->transportTruckService->getGoodOwnerOptionsByTransportScheduleId($transportScheduleId));
    }
    public function enableTransportTruckOperatorStatus($transportTruckId)
    {
        return $this->getResponseHandler()->send($this->transportTruckService->enableTransportTruckOperatorStatus($transportTruckId));
    }

    public function getService(): IService
    {
        return $this->transportTruckService;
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
        return TransportTruckResource::class;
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
                $vRequest = TransportTruckSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = TransportTruckCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = TransportTruckUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
