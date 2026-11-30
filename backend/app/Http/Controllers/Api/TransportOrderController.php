<?php

namespace App\Http\Controllers\Api;

use App\DataResources\TransportOrder\TransportOrderResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\TransportOrder\TransportOrderCreateRequest;
use App\Http\Requests\TransportOrder\TransportOrderSearchRequest;
use App\Http\Requests\TransportOrder\TransportOrderUpdateRequest;
use App\Services\TransportOrder\ITransportOrderService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class TransportOrderController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private ITransportOrderService $transportOrderService)
    {
        $this->transportOrderService = $transportOrderService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'transport_order';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [TransportOrderController::class, 'search']);
            Route::get($root . '/{id}', [TransportOrderController::class, 'getSingleObject']);
            Route::post($root, [TransportOrderController::class, 'create']);
            Route::put($root . '/{id}', [TransportOrderController::class, 'update']);
            Route::delete($root . '/{id}', [TransportOrderController::class, 'delete']);
            Route::post($root . '/restore/{id}', [TransportOrderController::class, 'restore']);
            Route::delete($root . '/force/{id}', [TransportOrderController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->transportOrderService;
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
        return TransportOrderResource::class;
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
                $vRequest = TransportOrderSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = TransportOrderCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = TransportOrderUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
}
