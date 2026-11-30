<?php

namespace App\Http\Controllers\Api;

use App\Services\IService;
use App\Models\SchedulePort;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use App\DataResources\BaseDataResource;
use App\Helpers\Enums\SupportedLanguages;
use App\Models\VoyageBargeDetailCustomer;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\VoyageBargeDetailCustomer\IVoyageBargeDetailCustomerService;
use App\DataResources\VoyageBargeDetailCustomer\VoyageBargeDetailCustomerResource;
use App\Http\Requests\VoyageBargeDetailCustomer\VoyageBargeDetailCustomerCreateRequest;
use App\Http\Requests\VoyageBargeDetailCustomer\VoyageBargeDetailCustomerSearchRequest;
use App\Http\Requests\VoyageBargeDetailCustomer\VoyageBargeDetailCustomerUpdateRequest;
use App\Http\Requests\VoyageBargeDetailCustomer\VoyageBargeDetailCustomerRegistrationSearchRequest;

class VoyageBargeDetailCustomerController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IVoyageBargeDetailCustomerService $VoyageBargeDetailCustomerService)
    {
        $this->VoyageBargeDetailCustomerService = $VoyageBargeDetailCustomerService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'voyage-barge-detail-customers';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [VoyageBargeDetailCustomerController::class, 'search']);
            Route::get($root . '/{id}', [VoyageBargeDetailCustomerController::class, 'getSingleObject']);
            Route::post($root, [VoyageBargeDetailCustomerController::class, 'store']);
            Route::put($root . '/{id}', [VoyageBargeDetailCustomerController::class, 'update']);
            Route::delete($root . '/{id}', [VoyageBargeDetailCustomerController::class, 'delete']);
            Route::post($root . '/restore/{id}', [VoyageBargeDetailCustomerController::class, 'restore']);
            Route::delete($root . '/force/{id}', [VoyageBargeDetailCustomerController::class, 'forceDelete']);

            // New route for getting registrations by transport schedule
            Route::get('transport-schedule/{transportScheduleId}/registrations', [VoyageBargeDetailCustomerController::class, 'getRegistrationsBySchedule']);
            Route::post('transport-schedule/{transportScheduleId}/registrations/search', [VoyageBargeDetailCustomerController::class, 'searchRegistrationsBySchedule']);
        }
    }

    public function getService(): IService
    {
        return $this->VoyageBargeDetailCustomerService;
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
        return VoyageBargeDetailCustomerResource::class;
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
                $vRequest = VoyageBargeDetailCustomerSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = VoyageBargeDetailCustomerCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = VoyageBargeDetailCustomerUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    /**
     * Get registrations by transport schedule
     *
     * @param int $transportScheduleId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRegistrationsBySchedule(int $transportScheduleId, Request $request)
    {
        try {
            $rawConditions = $request->all();


            // Handle pagination manually
            $paging = null;
            $paginationData = null;

            // Check if pagination is in nested object or direct fields
            if ($request->has('pagination')) {
                $paginationData = $request->input('pagination');
                // Handle both pageSize (frontend) and per_page (backend) field names
                if (isset($paginationData['pageSize']) && !isset($paginationData['per_page'])) {
                    $paginationData['per_page'] = $paginationData['pageSize'];
                    unset($paginationData['pageSize']);
                }
            } elseif ($request->has('page') || $request->has('pageSize')) {
                // Handle direct pagination fields
                $paginationData = [
                    'page' => $request->input('page', 1),
                    'pageSize' => $request->input('pageSize', 10)
                ];
                // Convert pageSize to per_page
                if (isset($paginationData['pageSize'])) {
                    $paginationData['per_page'] = $paginationData['pageSize'];
                    unset($paginationData['pageSize']);
                }
            }

            if ($paginationData) {
                $paging = \App\DataResources\PaginationInfo::parse($paginationData);
            }

            $registrations = $this->VoyageBargeDetailCustomerService->getRegistrationsBySchedule(
                $transportScheduleId,
                $rawConditions,
                $paging
            );

            $resourceClass = $this->getDataResourceClass();
            $data = $resourceClass::collection($registrations);

            if ($paging) {
                $paging->total = $data->count();
                return response()->json([
                    'data' => $data,
                    'pagination' => $paging
                ]);
            }

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => $e->getCode()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'partner_id' => 'required|exists:partners,id',
                'schedule_bl_no' => 'required|string',
                'reg_amount_port' => 'required|numeric|min:0',
                'reg_quantity' => 'required|numeric|min:0',
                'good_id' => 'required|exists:goods,id',
                'destination_port_id' => 'required|exists:locations,id',
                'transport_schedule_id' => 'required|exists:transport_schedules,id',
                'unloading_quantity' => 'nullable|numeric|min:0',
            ]);

            // Find or create ScheduleBL
            $scheduleBl = $this->findOrCreateScheduleBl($validated);

            // Check duplicate registration
            $this->checkDuplicateRegistration($validated, $scheduleBl);

            // Create records in transaction
            $registration = $this->createRegistration($validated, $scheduleBl);

            return new Response([
                'data' => new VoyageBargeDetailCustomerResource($registration),
                'message' => 'Tạo mới thành công'
            ], 201);
        } catch (\Exception $e) {
            return new Response(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * Find or create ScheduleBL
     */
    private function findOrCreateScheduleBl(array $validated): \App\Models\ScheduleBl
    {
        $scheduleBl = \App\Models\ScheduleBl::where('bl_no', $validated['schedule_bl_no'])
            ->where('transport_schedule_id', $validated['transport_schedule_id'])
            ->first();

        if (!$scheduleBl) {
            $scheduleBl = \App\Models\ScheduleBl::create([
                'bl_no' => $validated['schedule_bl_no'],
                'transport_schedule_id' => $validated['transport_schedule_id'],
                'good_id' => $validated['good_id'],
                'good_owner_id' => $validated['partner_id'],
                'reg_quantity' => $validated['reg_quantity'],
                'unloading_quantity' => $validated['unloading_quantity'] ?? null,
            ]);
        }

        return $scheduleBl;
    }

    /**
     * Check for duplicate registration
     */
    private function checkDuplicateRegistration(array $validated, \App\Models\ScheduleBl $scheduleBl): void
    {
        $existing = VoyageBargeDetailCustomer::where([
            'partner_id' => $validated['partner_id'],
            'schedule_bl_id' => $scheduleBl->id,
            'destination_port_id' => $validated['destination_port_id'],
        ])->first();

        if ($existing) {
            response()->json([
                'message' => 'Đã tồn tại đăng ký cho chủ hàng này với BL và cảng',
            ], 422)->throwResponse();
        }
    }

    /**
     * Create registration and related records
     */
    private function createRegistration(array $validated, \App\Models\ScheduleBl $scheduleBl): \App\Models\VoyageBargeDetailCustomer
    {
        DB::beginTransaction();

        try {
            // Create SchedulePort
            SchedulePort::create([
                'transport_schedule_id' => $validated['transport_schedule_id'],
                'schedule_bl_id' => $scheduleBl->id,
                'location_id' => $validated['destination_port_id'],
                'reg_quantity' => $validated['reg_quantity'],
            ]);

            // Create VoyageBargeDetailCustomer
            $registration = VoyageBargeDetailCustomer::create([
                'destination_port_id' => $validated['destination_port_id'],
                'partner_id' => $validated['partner_id'],
                'schedule_bl_id' => $scheduleBl->id,
                'amount' => $validated['reg_quantity'],
                'transport_schedule_id' => $validated['transport_schedule_id'],
            ]);

            DB::commit();

            // Load relationships
            $registration->load([
                'partner',
                'scheduleBl.good',
                'scheduleBl.goodOwner',
            ]);

            return $registration;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Search registrations by transport schedule with pagination
     *
     * @param int $transportScheduleId
     * @param Request $request
     * @return Response
     */
    public function searchRegistrationsBySchedule(int $transportScheduleId, Request $request): Response
    {
        try {
            # 1. get validated payload
            $request = $this->validateRequest($request, 'search');
            $payload = $request->input();
            $meta = $this->getCurrentMetaInfo();
            $requireToTranslate = false;
            $withs = $payload['withs'] ?? [];
            $onlyTrashed = $payload['only_trashed'] ?? false;

            # Add transport schedule ID to payload
            $payload['transport_schedule_id'] = $transportScheduleId;

            if ($this->isTranslatable() && $meta->lang !== SupportedLanguages::DEFAULT_LOCALE) {
                $requireToTranslate = true;
                $withs = array_merge($withs, $this->getRelatedFields('search'));
            }

            # 2. get pagination if any
            $paging = $request->getPaginationInfo();

            # 3. Call business processes - use custom method instead of default search
            $result = $this->VoyageBargeDetailCustomerService->getRegistrationsBySchedule(
                $transportScheduleId,
                $payload,
                $paging,
                $withs
            );


            # 4. Translate if required
            if ($requireToTranslate) {
                foreach ($result as $item)
                    $item->translate($meta->lang);
            }

            # 5. Convert result to output resource
            $resourceClass = $this->getDataResourceClass();
            $result = BaseDataResource::generateResources($result, $resourceClass, $withs);

            # 6. Send response using the predefined format
            if (!is_null($paging)) {
                // Return custom response format for frontend
                return new Response([
                    'data' => $result,
                    'pagination' => [
                        'current' => $paging->page,
                        'pageSize' => $paging->perPage,
                        'total' => $paging->total,
                        'totalPages' => $paging->lastPage,
                    ]
                ], 200, ['Content-Type' => 'application/json']);
            }

            // Return simple response without pagination
            return new Response([
                'data' => $result
            ], 200, ['Content-Type' => 'application/json']);
        } catch (\Exception $e) {
            return new Response([
                'message' => $e->getMessage(),
                'code' => $e->getCode()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id)
    {
        try {
            \Log::info('Updating VoyageBargeDetailCustomer with ID: ' . $id);
            \Log::info('Request data: ', $request->all());

            $validated = $request->validate([
                'partner_id' => 'required|exists:partners,id',
                'schedule_bl_no' => 'required|string',
                'reg_amount_port' => 'required|numeric|min:0',
                'reg_quantity' => 'required|numeric|min:0',
                'good_id' => 'required|exists:goods,id',
                'destination_port_id' => 'required|exists:locations,id',
                'transport_schedule_id' => 'required|exists:transport_schedules,id',
                'unloading_quantity' => 'nullable|numeric|min:0',
            ]);

            // Find existing registration
            $registration = VoyageBargeDetailCustomer::findOrFail($id);
            \Log::info('Found registration: ', $registration->toArray());

            // Find or create ScheduleBL
            $scheduleBl = $this->findOrCreateScheduleBl($validated);
            \Log::info('Schedule BL ID: ' . $scheduleBl->id);

            // Update records in transaction
            $this->updateRegistration($registration, $validated, $scheduleBl);

            // Reload relationships
            $registration->load([
                'partner',
                'scheduleBl.good',
                'scheduleBl.goodOwner',
            ]);

            return new Response([
                'data' => new VoyageBargeDetailCustomerResource($registration),
                'message' => 'Cập nhật thành công'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Update error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return new Response(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update registration and related records
     */
    private function updateRegistration(VoyageBargeDetailCustomer $registration, array $validated, \App\Models\ScheduleBl $scheduleBl): void
    {
        DB::beginTransaction();

        try {
            // Update ScheduleBL if needed
            if ($registration->schedule_bl_id !== $scheduleBl->id) {
                // Update old ScheduleBL
                $oldScheduleBl = $registration->scheduleBl;
                if ($oldScheduleBl) {
                    $oldScheduleBl->update([
                        'good_id' => $validated['good_id'],
                        'good_owner_id' => $validated['partner_id'],
                        'reg_quantity' => $validated['reg_quantity'],
                        'unloading_quantity' => $validated['unloading_quantity'] ?? null,
                    ]);
                }
            } else {
                // Update current ScheduleBL
                $scheduleBl->update([
                    'good_id' => $validated['good_id'],
                    'good_owner_id' => $validated['partner_id'],
                    'reg_quantity' => $validated['reg_quantity'],
                    'unloading_quantity' => $validated['unloading_quantity'] ?? null,
                ]);
            }

            // Update or create SchedulePort
            SchedulePort::updateOrCreate(
                [
                    'transport_schedule_id' => $validated['transport_schedule_id'],
                    'schedule_bl_id' => $scheduleBl->id,
                    'location_id' => $validated['destination_port_id'],
                ],
                [
                    'reg_quantity' => $validated['reg_quantity'],
                ]
            );

            // Update VoyageBargeDetailCustomer
            $registration->update([
                'destination_port_id' => $validated['destination_port_id'],
                'partner_id' => $validated['partner_id'],
                'schedule_bl_id' => $scheduleBl->id,
                'amount' => $validated['reg_amount_port'], // Use reg_amount_port for amount
                'transport_schedule_id' => $validated['transport_schedule_id'],
                'reg_quantity' => $validated['reg_quantity'],
            ]);

            DB::commit();
            \Log::info('Update transaction committed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Update transaction rolled back: ' . $e->getMessage());
            throw $e;
        }
    }
}
