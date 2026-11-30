<?php

namespace App\Http\Controllers\Api;

use App\DataResources\ScheduleBl\ScheduleBlResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\ScheduleBl\ScheduleBlCreateRequest;
use App\Http\Requests\ScheduleBl\ScheduleBlSearchRequest;
use App\Http\Requests\ScheduleBl\ScheduleBlUpdateRequest;
use App\Services\IService;
use App\Services\ScheduleBl\IScheduleBlService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class ScheduleBlController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IScheduleBlService $scheduleBlService)
    {
        $this->scheduleBlService = $scheduleBlService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'schedule-bl';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [ScheduleBlController::class, 'search']);
            Route::get($root . '/{id}', [ScheduleBlController::class, 'getSingleObject']);
            Route::post($root, [ScheduleBlController::class, 'create']);
            Route::put($root . '/{id}', [ScheduleBlController::class, 'update']);
            Route::delete($root . '/{id}', [ScheduleBlController::class, 'delete']);
            Route::post($root . '/restore/{id}', [ScheduleBlController::class, 'restore']);
            Route::delete($root . '/force/{id}', [ScheduleBlController::class, 'forceDelete']);
            Route::put($root . '/{id}/distribute-good', [ScheduleBlController::class, 'updateListDistributeGoodByScheduleBlId']);
            Route::get($root . '/{id}/destination-port-options', [ScheduleBlController::class, 'getDestinationPortOptionsByScheduleBlId']);

            // New endpoint for creating ScheduleBL with different business logic
            Route::post($root . '/create-new', [ScheduleBlController::class, 'createScheduleBL']);
        }
    }

    public function getService(): IService
    {
        return $this->scheduleBlService;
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
        return ScheduleBlResource::class;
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
                $vRequest = ScheduleBlSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = ScheduleBlCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = ScheduleBlUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function updateListDistributeGoodByScheduleBlId($scheduleBlId, Request $request)
    {
        $result = $this->scheduleBlService->updateListDistributeGoodByScheduleBlId($scheduleBlId, $request);

        return $this->getResponseHandler()->send($result);
    }

    public function getDestinationPortOptionsByScheduleBlId($scheduleBlId)
    {
        $result = $this->scheduleBlService->getDestinationPortOptionsByScheduleBlId($scheduleBlId);

        return $this->getResponseHandler()->send($result);
    }

    /**
     * Create new ScheduleBL with custom business logic
     */
    public function createScheduleBL(Request $request)
    {
        try {
            // Validate request
            $request = $this->validateRequest($request, 'create');
            $payload = $request->input();

            // Call business process
            $result = $this->getService()->registerNewScheduleBl($payload, $this->getCurrentMetaInfo());

            // Send response
            $resourceClass = $this->getDataResourceClass();
            $ret = new $resourceClass($result);
            return $this->getResponseHandler()->send($ret);
        } catch (\Exception $e) {
            return new Response(['message' => $e->getMessage()], 500);
        }
    }
}
