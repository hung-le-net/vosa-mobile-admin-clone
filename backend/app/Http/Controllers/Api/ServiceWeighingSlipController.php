<?php

namespace App\Http\Controllers\Api;

use App\DataResources\ServiceWeighingSlip\ServiceWeighingSlipResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceWeighingSlip\ServiceWeighingSlipSearchRequest;
use App\Http\Requests\ServiceWeighingSlip\ServiceWeighingSlipDeleteRequest;
use App\Models\ServiceWeighingSlip;
use App\Services\ServiceWeighingSlip\IServiceWeighingSlipService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response as HttpResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServiceWeighingSlipController extends Controller
{
    public function __construct(private IServiceWeighingSlipService $serviceWeighingSlipService)
    {
        $this->serviceWeighingSlipService = $serviceWeighingSlipService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'service-weighing-slips';

        if ($role == UserRoles::ADMIN || $role == UserRoles::USER) {
            Route::get($root . '/search', [ServiceWeighingSlipController::class, 'search']);
            Route::get($root . '/{id}', [ServiceWeighingSlipController::class, 'getSingleObject']);
            Route::delete($root . '/{id}', [ServiceWeighingSlipController::class, 'delete']);
            Route::post($root . '/export', [ServiceWeighingSlipController::class, 'export']);
            Route::get($root . '/list-as-options', [ServiceWeighingSlipController::class, 'listAsOptions']);

            // Import routes
            Route::post($root . '/export-excel-template', [ServiceWeighingSlipController::class, 'exportExcelTemplate']);
            Route::post($root . '/read-excel-data', [ServiceWeighingSlipController::class, 'readExcelData']);
            Route::post($root . '/validate-import', [ServiceWeighingSlipController::class, 'validateImport']);
            Route::post($root . '/import-validated', [ServiceWeighingSlipController::class, 'importValidated']);
        }
    }

    /**
     * Search service weighing slips
     * @param ServiceWeighingSlipSearchRequest $request
     * @return JsonResponse
     */
    public function search(ServiceWeighingSlipSearchRequest $request): JsonResponse
    {
        try {
            $slips = $this->serviceWeighingSlipService->search($request->validated());

            $resource = new ServiceWeighingSlipResource($slips['data']);
            $result = $resource->toArray($request);

            // Add pagination info
            $result['pagination'] = $slips['meta'];

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => $result['message'],
                    'pagination' => $result['pagination'] ?? [],
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Search service weighing slips error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Search failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Get single service weighing slip
     * @param int $id
     * @return JsonResponse
     */
    public function getSingleObject(int $id): JsonResponse
    {
        try {
            $slip = $this->serviceWeighingSlipService->getById($id);

            if (!$slip) {
                return HttpResponse::json([
                    'version' => '1.0',
                    'result' => false,
                    'data' => [
                        'errors' => [
                            [
                                'code' => 0,
                                'message' => 'Service weighing slip not found',
                            ]
                        ]
                    ]
                ], 404);
            }

            $resource = new ServiceWeighingSlipResource($slip);
            $result = $resource->toArray(request());

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => $result['message'][0] ?? [],
                    'pagination' => $result['pagination'] ?? [],
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get service weighing slip error: ' . $e->getMessage());
            return HttpResponse::json([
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

    /**
     * Delete service weighing slip
     * @param int $id
     * @return JsonResponse
     */
    public function delete(int $id): JsonResponse
    {
        try {
            $slip = $this->serviceWeighingSlipService->getById($id);

            if (!$slip) {
                return HttpResponse::json([
                    'version' => '1.0',
                    'result' => false,
                    'data' => [
                        'errors' => [
                            [
                                'code' => 0,
                                'message' => 'Service weighing slip not found',
                            ]
                        ]
                    ]
                ], 404);
            }

            $this->serviceWeighingSlipService->delete($id);

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => 'Service weighing slip deleted successfully',
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Delete service weighing slip error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Delete failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Export service weighing slips
     * @param Request $request
     * @return BinaryFileResponse|JsonResponse
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        try {
            $filters = $request->all();
            $filePath = $this->serviceWeighingSlipService->export($filters);

            return response()->download($filePath, 'service-weighing-slips.xlsx')->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('Export service weighing slips error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Export failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Get list as options for dropdown
     * @return JsonResponse
     */
    public function listAsOptions(): JsonResponse
    {
        try {
            $slips = $this->serviceWeighingSlipService->listAsOptions();

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => $slips
            ]);
        } catch (\Exception $e) {
            Log::error('List service weighing slips as options error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'List failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Export Excel template for import
     * @param Request $request
     * @return BinaryFileResponse|JsonResponse
     */
    public function exportExcelTemplate(Request $request): BinaryFileResponse|JsonResponse
    {
        try {
            $filePath = $this->serviceWeighingSlipService->exportExcelTemplate();

            $headers = [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="service-weighing-slips-template.xlsx"',
            ];

            return response()->download($filePath, 'service-weighing-slips-template.xlsx', $headers)->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('Export template error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Export template failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Read data from Excel file (for preview)
     * @param Request $request
     * @return JsonResponse
     */
    public function readExcelData(Request $request): JsonResponse
    {
        try {
            Log::info('Request headers:', $request->headers->all());
            Log::info('Request all files:', $request->allFiles());
            Log::info('Request all data:', $request->all());

            $uploadedFile = $request->file('file');
            if (!$uploadedFile) {
                return HttpResponse::json([
                    'version' => '1.0',
                    'result' => false,
                    'data' => [
                        'errors' => [
                            [
                                'code' => 0,
                                'message' => 'File not found',
                            ]
                        ]
                    ]
                ], 400);
            }

            $data = $this->serviceWeighingSlipService->readExcelData($uploadedFile);

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => $data
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Read Excel data error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Read failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Validate import data
     * @param Request $request
     * @return JsonResponse
     */
    public function validateImport(Request $request): JsonResponse
    {
        try {
            $planId = $request->input('service_weighing_plan_id');
            $data = $request->input('data', []);

            $result = $this->serviceWeighingSlipService->validateImportData($planId, $data);

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => $result
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Validate import error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Validate failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Import validated data
     * @param Request $request
     * @return JsonResponse
     */
    public function importValidated(Request $request): JsonResponse
    {
        try {
            $planId = $request->input('service_weighing_plan_id');
            $data = $request->input('data', []);

            $result = $this->serviceWeighingSlipService->importValidatedData($planId, $data);

            return response()->json([
                'version' => '1.0',
                'result' => true,
                'data' => [
                    'message' => 'Import successful',
                    'imported' => $result
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Import validated error: ' . $e->getMessage());
            return HttpResponse::json([
                'version' => '1.0',
                'result' => false,
                'data' => [
                    'errors' => [
                        [
                            'code' => 0,
                            'message' => 'Import failed: ' . $e->getMessage(),
                        ]
                    ]
                ]
            ], 500);
        }
    }
}
