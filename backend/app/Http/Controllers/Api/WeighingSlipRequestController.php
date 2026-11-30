<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WeighingSlipRequest\WeighingSlipRequestResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WeighingSlipRequest\WeighingSlipRequestSearchRequest;
use App\Services\IService;
use App\Services\WeighingSlipRequest\IWeighingSlipRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\DB;
use App\Models\WeighingSlipRequest;
use App\Models\WeighingSlipSplit;
use Carbon\Carbon;

class WeighingSlipRequestController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWeighingSlipRequestService $weighingSlipRequestService)
    {
        $this->weighingSlipRequestService = $weighingSlipRequestService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'weighing-slip-requests';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [self::class, 'search']);
            Route::post($root, [self::class, 'create']);
            Route::get($root . '/{id}', [self::class, 'getSingleObject']);
            Route::put($root . '/{id}', [self::class, 'update']);
            Route::post($root . '/{id}/approve', [self::class, 'approveRequest']);
            Route::post($root . '/{id}/reject', [self::class, 'rejectRequest']);
        }
    }

    public function getService(): IService
    {
        return $this->weighingSlipRequestService;
    }

    /**
     * Create new weighing slip request (Override from DefaultRestActions)
     */
    public function create(Request $request)
    {
        try {
            DB::beginTransaction();

            $weighingSlipId = $request->input('weighing_slip_id');
            $existingPending = WeighingSlipRequest::where('weighing_slip_id', $weighingSlipId)
                ->where('status', '0')
                ->exists();

            if ($existingPending) {
                return response()->json([
                    'version' => '1.0',
                    'result' => false,
                    'data' => [
                        'errors' => [['code' => 0, 'message' => 'Phiếu cân này đang có một yêu cầu chờ duyệt khác. Không thể tạo thêm!']]
                    ]
                ], 400);
            }


            $requestType = $request->input('request_type');

            $newRequest = new WeighingSlipRequest();
            $newRequest->request_type = $requestType;
            $newRequest->weighing_slip_id = $weighingSlipId;
            $newRequest->slip_number = $request->input('slip_number');
            $newRequest->notes = $request->input('notes');
            $newRequest->status = '0';
            $newRequest->created_by = $request->user()->id;
            $newRequest->request_date = Carbon::now();
            $newRequest->save();


            if ($requestType == '2') {
                $subSlips = $request->input('weighing_slip_splits', []);

                if (empty($subSlips) || !is_array($subSlips)) {
                    DB::rollBack();
                    return response()->json([
                        'version' => '1.0',
                        'result' => false,
                        'data' => ['errors' => [['code' => 0, 'message' => 'Yêu cầu tách phiếu phải có danh sách phiếu con!']]]
                    ], 400);
                }

                $splitsToInsert = [];
                $now = Carbon::now();

                foreach ($subSlips as $sub) {
                    $splitsToInsert[] = [
                        'id_request' => $newRequest->id,
                        'slip_number' => $sub['slip_number'] ?? '',
                        'date_in' => $sub['date_in'] ?? $now,
                        'date_out' => $sub['date_out'] ?? $now,
                        'good_id' => $sub['good_id'] ?? null,
                        'partner_id' => $sub['partner_id'] ?? 0,
                        'packaging_num' => $sub['packaging_num'] ?? 0,
                        'packaging_weight' => $sub['packaging_weight'] ?? 0,
                        'in_weight' => $sub['in_weight'] ?? 0,
                        'out_weight' => $sub['out_weight'] ?? 0,
                        'delivered' => $sub['delivered'] ?? 0,
                        'car_plate' => $sub['car_plate'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                WeighingSlipSplit::insert($splitsToInsert);
            }

            DB::commit();

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => $newRequest
                ]
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [['code' => 0, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]]
                ]
            ], 500);
        }
    }

    public function getRelatedFields(string $actionName): array
    {
        return match ($actionName) {
            'search' => ['weighingSlip', 'weighingSlipSplits', 'weighingSlipSplits.partner', 'creator', 'approver'],
            'getSingleObject' => ['weighingSlip', 'weighingSlipSplits', 'weighingSlipSplits.good', 'weighingSlipSplits.partner', 'creator', 'approver'],
            default => [],
        };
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
        return WeighingSlipRequestResource::class;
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
                $vRequest = WeighingSlipRequestSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    /**
     * Approve weighing slip request
     */
    public function approveRequest(Request $request, int $id)
    {
        try {
            $this->weighingSlipRequestService->approveRequest($id, $request->user()->id);
            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => 'Yêu cầu đã được xác nhận thành công!'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => $e->getMessage()
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Reject weighing slip request
     */
    public function rejectRequest(Request $request, int $id)
    {
        try {
            $this->weighingSlipRequestService->rejectRequest($id, $request->user()->id);
            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => 'Yêu cầu đã bị từ chối thành công!'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => $e->getMessage()
                        ]
                    ]
                ]
            ], 500);
        }
    }
}
