<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ServiceWeighingPlan\ServiceWeighingPlanCreateRequest;
use App\Http\Requests\ServiceWeighingPlan\ServiceWeighingPlanSearchRequest;
use App\Http\Requests\ServiceWeighingPlan\ServiceWeighingPlanUpdateRequest;
use App\Http\Requests\ServiceWeighingPlan\ServiceWeighingPlanImportRequest;
use App\Models\ServiceWeighingPlan;
use App\Services\IService;
use App\Services\ServiceWeighingPlan\IServiceWeighingPlanService;
use App\DataResources\BaseDataResource;
use App\DataResources\ServiceWeighingPlan\ServiceWeighingPlanResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;

class ServiceWeighingPlanController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IServiceWeighingPlanService $serviceWeighingPlanService)
    {
        $this->serviceWeighingPlanService = $serviceWeighingPlanService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'service-weighing-plans';

        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [ServiceWeighingPlanController::class, 'search']);
            Route::get($root . '/{id}', [ServiceWeighingPlanController::class, 'getSingleObject']);
            Route::post($root, [ServiceWeighingPlanController::class, 'create']);
            Route::put($root . '/{id}', [ServiceWeighingPlanController::class, 'update']);
            Route::delete($root . '/{id}', [ServiceWeighingPlanController::class, 'delete']);
            Route::post($root . '/restore/{id}', [ServiceWeighingPlanController::class, 'restore']);
            Route::delete($root . '/force/{id}', [ServiceWeighingPlanController::class, 'forceDelete']);
            Route::post($root . '/{id}/status', [ServiceWeighingPlanController::class, 'updateStatus']);
            Route::post($root . '/{id}/close', [ServiceWeighingPlanController::class, 'close']);
            Route::post($root . '/{id}/finish', [ServiceWeighingPlanController::class, 'finish']);
            // Custom routes
            Route::post($root . '/list-as-options', [ServiceWeighingPlanController::class, 'getListAsOption']);
            Route::get($root . '/import/template', [ServiceWeighingPlanController::class, 'getImportTemplate']);
            Route::post($root . '/import/preview', [ServiceWeighingPlanController::class, 'importPreview']);
            Route::post($root . '/{id}/import', [ServiceWeighingPlanController::class, 'import']);
        }
    }

    public function getService(): IService
    {
        return $this->serviceWeighingPlanService;
    }

    public function getRelatedFields(string $actionName): array
    {
        if ($actionName === 'getSingleObject') {
            return ['details', 'slips'];
        }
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
        return ServiceWeighingPlanResource::class;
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
                Log::info('Search request input:', $request->all());
                $vRequest = ServiceWeighingPlanSearchRequest::createFrom($request);
                Log::info('After createFrom, input:', $vRequest->all());
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = ServiceWeighingPlanCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = ServiceWeighingPlanUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    /**
     * Get import template
     */
    public function getImportTemplate(): BinaryFileResponse
    {
        try {
            $filePath = $this->serviceWeighingPlanService->getImportTemplate();
            return response()->download($filePath);
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Preview import data
     */
    public function importPreview(Request $request): JsonResponse
    {
        try {
            $vRequest = ServiceWeighingPlanImportRequest::createFrom($request);
            $vRequest->validate();

            $preview = $this->serviceWeighingPlanService->importPreview($vRequest->file('file'));

            return response()->json([
                'success' => true,
                'data' => $preview
            ]);
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Import slips to plan
     */
    public function import(Request $request, int $id): JsonResponse
    {
        try {
            $vRequest = ServiceWeighingPlanImportRequest::createFrom($request);
            $vRequest->validate();

            $result = $this->serviceWeighingPlanService->import($id, $vRequest->file('file'));

            return response()->json([
                'success' => true,
                'message' => 'Import thành công',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Close plan
     */
    public function close(int $id): JsonResponse
    {
        try {
            $plan = $this->serviceWeighingPlanService->close($id);

            return response()->json([
                'success' => true,
                'message' => 'Đóng kế hoạch thành công',
                'data' => new ServiceWeighingPlanResource($plan)
            ]);
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Create new object
     */
    public function create(Request $request): Response
    {
        # 1. get validated payload
        $request = $this->validateRequest($request, 'create');
        $payload = $request->input();

        # 2. Call business processes
        $result = $this->serviceWeighingPlanService->createWithDetails($payload, $this->getCurrentMetaInfo());

        # 3. Send response using the predefined format
        $resourceClass = $this->getDataResourceClass();
        $ret = new $resourceClass($result);
        return $this->getResponseHandler()->send($ret);
    }

    /**
     * Update object
     */
    public function update(Request $request, int $id): Response
    {
        # 1. get validated payload
        $request = $this->validateRequest($request, 'update');
        $payload = $request->input();
        $meta = $this->getCurrentMetaInfo();

        # 2. Call business processes
        $result = $this->serviceWeighingPlanService->updateWithDetails($id, $payload, $meta);

        # 3. Send response using the predefined format
        $resourceClass = $this->getDataResourceClass();
        $ret = new $resourceClass($result);
        return $this->getResponseHandler()->send($ret);
    }

    /**
     * Search list of items
     */
    public function search(Request $request)
    {
        try {
            # 1. get validated payload
            $request = $this->validateRequest($request, 'search');
            $payload = $request->input();

            # 2. get pagination if any
            $paging = $request->getPaginationInfo();

            # 3. Call business processes
            $result = $this->serviceWeighingPlanService->search($payload, $paging);

            # 4. Convert result to output resource
            $resourceClass = $this->getDataResourceClass();
            $result = BaseDataResource::generateResources($result, $resourceClass);

            # 5. Send response using the predefined format
            $response = $this->getResponseHandler();
            if (!is_null($paging)) {
                $response = $response->withTotalPages($paging->lastPage, $paging->total);
            }

            return $response->send($result);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return $this->handleException($e);
        }
    }

    /**
     * Update plan status
     */
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        try {
            $request->validate([
                'status' => 'required|in:open,closed,finished'
            ]);

            $plan = $this->serviceWeighingPlanService->updateStatus($id, $request->status);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật trạng thái thành công',
                'data' => $plan
            ]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Cập nhật trạng thái thất bại'
            ], 500);
        }
    }

    /**
     * Finish plan
     */
    public function finish(int $id): JsonResponse
    {
        try {
            $plan = $this->serviceWeighingPlanService->finish($id);

            return response()->json([
                'success' => true,
                'message' => 'Kết thúc kế hoạch thành công',
                'data' => new ServiceWeighingPlanResource($plan)
            ]);
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Get list as options for dropdown
     */
    public function getListAsOption(Request $request): JsonResponse
    {
        try {
            $plans = $this->serviceWeighingPlanService->listAsOptions();

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => $plans
            ]);
        } catch (\Exception $e) {
            Log::error('Get service weighing plan options error: ' . $e->getMessage());
            return response()->json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Get failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }
}
