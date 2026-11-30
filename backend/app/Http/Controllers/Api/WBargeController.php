<?php

namespace App\Http\Controllers\Api;

use App\Services\IService;
use Illuminate\Http\Request;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use Illuminate\Support\Facades\Route;
use App\Services\WBarge\IWBargeService;
use App\DataResources\Barge\BargeResource;
use App\DataResources\WBarge\WBargeResource;
use app\Http\Controllers\Api\ApiController;
use App\Http\Requests\WBarge\WBargeCreateRequest;
use App\Http\Requests\WBarge\WBargeSearchRequest;
use App\Http\Requests\WBarge\WBargeUpdateRequest;
use App\Http\Controllers\Traits\DefaultRestActions;

class WBargeController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWBargeService $BargeService)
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
        $root = 'w-barge';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [self::class, 'search']);
            Route::get($root . '/{id}', [self::class, 'getSingleObject']);
            Route::post($root, [self::class, 'create']);
            Route::put($root . '/{id}', [self::class, 'update']);
            Route::delete($root . '/{id}', [self::class, 'delete']);
            Route::post($root . '/restore/{id}', [self::class, 'restore']);
            Route::delete($root . '/force/{id}', [self::class, 'forceDelete']);
            Route::get($root . '/by-transport-order/{wTransportOrderId}', [self::class, 'getBargesByTransportOrderId']);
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
        return WBargeResource::class;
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
                $vRequest = WBargeSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WBargeCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WBargeUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function getBargesByTransportOrderId($wTransportOrderId)
    {
        $barges = $this->BargeService->getBargesByTransportOrderId($wTransportOrderId);
        return $this->getResponseHandler()->send($barges);
    }
}
