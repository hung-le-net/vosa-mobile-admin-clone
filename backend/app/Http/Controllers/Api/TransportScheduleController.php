<?php

namespace App\Http\Controllers\Api;

use App\DataResources\TransportSchedule\TransportScheduleResource;
use App\DataResources\ScheduleBl\ScheduleBlResource;
use App\Exports\Excel\ExportTransportSchdule;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\TransportSchedule\TransportScheduleCreateRequest;
use App\Http\Requests\TransportSchedule\TransportScheduleSearchRequest;
use App\Http\Requests\TransportSchedule\TransportScheduleUpdateRequest;
use App\Services\IService;
use App\Services\TransportSchedule\ITransportScheduleService;
use App\Models\ScheduleBl;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class TransportScheduleController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private ITransportScheduleService $transportScheduleService)
    {
        $this->transportScheduleService = $transportScheduleService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'transport-schedule';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [TransportScheduleController::class, 'search']);
            Route::get($root . '/{id}', [TransportScheduleController::class, 'getSingleObject']);
            Route::post($root, [TransportScheduleController::class, 'create']);
            Route::put($root . '/{id}', [TransportScheduleController::class, 'update']);
            Route::delete($root . '/{id}', [TransportScheduleController::class, 'delete']);
            Route::post($root . '/restore/{id}', [TransportScheduleController::class, 'restore']);
            Route::delete($root . '/force/{id}', [TransportScheduleController::class, 'forceDelete']);
            Route::post($root . '/complete', [TransportScheduleController::class, 'completeSchedule']);
            Route::post($root . '/end', [TransportScheduleController::class, 'endSchedule']);
            Route::post($root . '/search-options', [TransportScheduleController::class, 'getScheduleOptions']);
            Route::post($root . '/neo-port', [TransportScheduleController::class, 'getInfoNeoPort']);
            Route::get($root . '/{id}/export', [TransportScheduleController::class, 'export']);
            Route::get($root . '/{id}/schedule-bls', [TransportScheduleController::class, 'getScheduleBLs']);
            Route::get($root . '/{id}/schedule-bl/{blNumber}', [TransportScheduleController::class, 'findBLByNumber']);
            Route::get($root . '/{id}/check-bl/{blNumber}', [TransportScheduleController::class, 'checkBLExists']);
        }
    }

    public function getService(): IService
    {
        return $this->transportScheduleService;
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
        return TransportScheduleResource::class;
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
                $vRequest = TransportScheduleSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = TransportScheduleCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = TransportScheduleUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function completeSchedule(Request $request)
    {
        $data = $request->all();
        $result = $this->transportScheduleService->completeTransportSchedule($data);

        $result['data'] = new TransportScheduleResource($result['data']);

        return $this->getResponseHandler()->send($result);
    }

    public function endSchedule(Request $request)
    {
        $data = $request->all();
        $result = $this->transportScheduleService->endTransportSchedule($data['id']);

        return $this->getResponseHandler()->send($result);
    }

    public function getScheduleOptions(Request $request)
    {
        $request = $this->validateRequest($request, 'search');
        $payload = $request->input();

        $result = $this->getService()->search($payload);

        $response = $this->getResponseHandler();
        return $response->send($result);
    }

    public function getInfoNeoPort(Request $request)
    {
        $result = $this->transportScheduleService->getPositionNeoPort($request->id);

        $response = $this->getResponseHandler();
        return $response->send($result);
    }

    public function export($transportScheduleId)
    {
        $exportIns = new ExportTransportSchdule();
        return $this->getResponseHandler()->send($exportIns->export($transportScheduleId));
    }

    /**
     * Get schedule BLs by transport schedule ID
     */
    public function getScheduleBLs($transportScheduleId)
    {
        try {
            $scheduleBLs = ScheduleBl::where('transport_schedule_id', $transportScheduleId)
                ->with(['good', 'goodOwner'])
                ->orderBy('id', 'desc')
                ->get();

            $result = [];
            foreach ($scheduleBLs as $bl) {
                $result[] = new ScheduleBlResource($bl);
            }

            return new Response([
                'data' => $result,
            ], 200);
        } catch (\Exception $e) {
            return new Response([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Find BL by number in transport schedule
     */
    public function findBLByNumber($transportScheduleId, $blNumber)
    {
        try {
            $scheduleBL = ScheduleBl::where('transport_schedule_id', $transportScheduleId)
                ->where('bl_no', $blNumber)
                ->with(['good', 'goodOwner'])
                ->first();

            if (!$scheduleBL) {
                return new Response([
                    'data' => null,
                ], 200);
            }

            return new Response([
                'data' => new ScheduleBlResource($scheduleBL),
            ], 200);
        } catch (\Exception $e) {
            return new Response([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if BL exists in transport schedule
     */
    public function checkBLExists($transportScheduleId, $blNumber)
    {
        try {
            $scheduleBL = ScheduleBl::where('transport_schedule_id', $transportScheduleId)
                ->where('bl_no', $blNumber)
                ->first();

            if (!$scheduleBL) {
                return new Response([
                    'data' => null,
                    'message' => 'BL không tồn tại trong kế hoạch',
                ], 200);
            }

            return new Response([
                'data' => new ScheduleBlResource($scheduleBL),
                'message' => 'BL tồn tại trong kế hoạch',
            ], 200);
        } catch (\Exception $e) {
            return new Response([
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
