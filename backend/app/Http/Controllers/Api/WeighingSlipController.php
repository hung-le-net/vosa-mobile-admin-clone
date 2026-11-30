<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WeighingSlip\WeighingSlipResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WeighingSlip\WeighingSlipCreateRequest;
use App\Http\Requests\WeighingSlip\WeighingSlipSearchRequest;
use App\Http\Requests\WeighingSlip\WeighingSlipUpdateRequest;
use App\Services\IService;
use App\Services\WeighingSlip\IWeighingSlipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WeighingSlipController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWeighingSlipService $WeighingSlipService)
    {
        $this->WeighingSlipService = $WeighingSlipService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'weighing-slip';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WeighingSlipController::class, 'search']);
            Route::post($root, [WeighingSlipController::class, 'create']);
            Route::put($root . '/{id}', [WeighingSlipController::class, 'update']);
            Route::delete($root . '/{id}', [WeighingSlipController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WeighingSlipController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WeighingSlipController::class, 'forceDelete']);
            Route::post($root . '/import-weighing-slip-from-excel', [WeighingSlipController::class, 'importWeighingSlipFromExcel']);
            Route::post($root . '/export-weighing-slip-excel-template', [WeighingSlipController::class, 'exportWeighingSlipExcelTemplate']);
            Route::get($root . '/customer-options-by-schedule-bl/{id}', [WeighingSlipController::class, 'getCustomerOptionsByScheduleBlId']);
        }
        Route::get($root . '/{id}', [WeighingSlipController::class, 'getSingleObject']);
    }

    public function getService(): IService
    {
        return $this->WeighingSlipService;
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
        return WeighingSlipResource::class;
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
                $vRequest = WeighingSlipSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WeighingSlipCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WeighingSlipUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }
    public function importWeighingSlipFromExcel(Request $request)
    {
        $uploadedFile = $request->file('file');
        if (!$uploadedFile) {
            return response()->json(['error' => 'File not found.'], 400);
        }

        $result = $this->WeighingSlipService->importWeighingSlipFromExcel($uploadedFile);

        return $this->getResponseHandler()->send([
            'message' => $result,
        ]);
    }

    public function exportWeighingSlipExcelTemplate(Request $request)
    {
        $result = $this->WeighingSlipService->exportWeighingSlipExcelTemplate($request);

        return $this->getResponseHandler()->send($result);
    }

    public function getCustomerOptionsByScheduleBlId($scheduleBlId, Request $request)
    {
        return $this->getResponseHandler()->send($this->WeighingSlipService->getCustomerOptionsByScheduleBlId($scheduleBlId, $request->voyageBargeId));
    }
}
