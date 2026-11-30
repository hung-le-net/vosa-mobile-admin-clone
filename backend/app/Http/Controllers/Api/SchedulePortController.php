<?php

namespace App\Http\Controllers\Api;

use App\DataResources\SchedulePort\SchedulePortResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\SchedulePort\SchedulePortCreateRequest;
use App\Http\Requests\SchedulePort\SchedulePortSearchRequest;
use App\Http\Requests\SchedulePort\SchedulePortUpdateRequest;
use App\Services\SchedulePort\ISchedulePortService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class SchedulePortController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private ISchedulePortService $schedulePortService)
    {
        $this->schedulePortService = $schedulePortService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'schedule-port';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [SchedulePortController::class, 'search']);
            Route::get($root . '/{id}', [SchedulePortController::class, 'getSingleObject']);
            Route::post($root, [SchedulePortController::class, 'create']);
            Route::put($root . '/{id}', [SchedulePortController::class, 'update']);
            Route::delete($root . '/{id}', [SchedulePortController::class, 'delete']);
            Route::post($root . '/restore/{id}', [SchedulePortController::class, 'restore']);
            Route::delete($root . '/force/{id}', [SchedulePortController::class, 'forceDelete']);

            // Get ports by schedule_bl_id
            Route::get($root . '/by-schedule-bl/{scheduleBlId}', [SchedulePortController::class, 'getByScheduleBlId']);
        }
    }

    public function getService(): IService
    {
        return $this->schedulePortService;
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
        return SchedulePortResource::class;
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
                $vRequest = SchedulePortSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = SchedulePortCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = SchedulePortUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    /**
     * Get ports by schedule_bl_id
     * @param Request $request
     * @param int $scheduleBlId
     * @return Response
     */
    public function getByScheduleBlId(Request $request, int $scheduleBlId): Response
    {
        $request = $this->validateRequest($request, 'search');
        $withs = $request->input('withs') ?? [];
        $ports = $this->schedulePortService->getByScheduleBlId($scheduleBlId, $withs);

        // Transform the collection to array
        $portsArray = $ports->map(function ($port) {
            return [
                'id' => $port->id,
                'transport_schedule_id' => $port->transport_schedule_id,
                'schedule_bl_id' => $port->schedule_bl_id,
                'location_id' => $port->location_id,
                'reg_quantity' => $port->reg_quantity,
                'receive_quantity' => $port->receive_quantity ?? 0,
                'created_at' => $port->created_at,
                'updated_at' => $port->updated_at,
                'updated_signature' => $port->updated_signature,
                'record_status' => $port->record_status,
                'location' => $port->location ? [
                    'id' => $port->location->id,
                    'name' => $port->location->name,
                    'address' => $port->location->address,
                    'type' => $port->location->type,
                ] : null,
            ];
        });

        return $this->getResponseHandler()->send($portsArray);
    }

    /**
     * Override create method to handle single port creation
     * @param SchedulePortCreateRequest $request
     * @return Response
     */
    public function create(SchedulePortCreateRequest $request): Response
    {
        $port = $this->schedulePortService->createSinglePort($request->validated(), $this->currentMetaInfo());
        return $this->getResponseHandler()->send(new SchedulePortResource($port));
    }

    /**
     * Override update method to handle single port update
     * @param SchedulePortUpdateRequest $request
     * @param int $id
     * @return Response
     */
    public function update(SchedulePortUpdateRequest $request, int $id): Response
    {
        $port = $this->schedulePortService->updateSinglePort($id, $request->validated(), $this->currentMetaInfo());
        return $this->getResponseHandler()->send(new SchedulePortResource($port));
    }

    /**
     * Override delete method to handle single port delete
     * @param int $id
     * @return Response
     */
    public function delete(int $id): Response
    {
        $result = $this->schedulePortService->deleteSinglePort($id, $this->currentMetaInfo());
        return $this->getResponseHandler()->send(['success' => $result]);
    }
}
