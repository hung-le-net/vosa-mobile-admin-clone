<?php

namespace App\Http\Controllers\Api;

use App\DataResources\VoyageBarge\VoyageBargeResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\VoyageBarge\VoyageBargeCreateRequest;
use App\Http\Requests\VoyageBarge\VoyageBargeSearchRequest;
use App\Http\Requests\VoyageBarge\VoyageBargeUpdateRequest;
use App\Services\VoyageBarge\IVoyageBargeService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class VoyageBargeController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IVoyageBargeService $voyageBargeService)
    {
        $this->voyageBargeService = $voyageBargeService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'voyage-barge';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [VoyageBargeController::class, 'search']);
            Route::get($root . '/{id}', [VoyageBargeController::class, 'getSingleObject']);
            Route::post($root, [VoyageBargeController::class, 'create']);
            Route::put($root . '/{id}', [VoyageBargeController::class, 'update']);
            Route::delete($root . '/{id}', [VoyageBargeController::class, 'delete']);
            Route::post($root . '/restore/{id}', [VoyageBargeController::class, 'restore']);
            Route::delete($root . '/force/{id}', [VoyageBargeController::class, 'forceDelete']);
            Route::post($root . '/get-weight', [VoyageBargeController::class, 'getWeight']);
            Route::post($root . '/{id}/duplicate', [VoyageBargeController::class, 'duplicate']);
        }
    }

    public function getService(): IService
    {
        return $this->voyageBargeService;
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
        return VoyageBargeResource::class;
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
                $vRequest = VoyageBargeSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = VoyageBargeCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = VoyageBargeUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function getWeight(Request $request)
    {
        $id = $request->transport_schedule_id;
        $result = $this->voyageBargeService->getWeight($id);
        return $this->getResponseHandler()->send($result);
    }

    public function duplicate(int $id, Request $request)
    {
        try {
            $result = $this->voyageBargeService->duplicate($id);
            return $this->getResponseHandler()->send($result);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => $e->getCode()
            ], 500);
        }
    }
}
