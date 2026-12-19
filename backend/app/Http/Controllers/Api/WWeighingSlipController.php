<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WWeighingSlip\WWeighingSlipResource;
use App\Exports\Excel\ExportInventoryInOutList;
use App\Exports\Excel\ExportWWeighingSlipList;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\ReadDataFromExcelRequest;
use App\Http\Requests\SplitWarehouseWeighingSlipCreateRequest;
use App\Http\Requests\WWeighingSlip\WWeighingSlipCreateRequest;
use App\Http\Requests\WWeighingSlip\WWeighingSlipSearchRequest;
use App\Http\Requests\WWeighingSlip\WWeighingSlipUpdateRequest;
use App\Services\IService;
use App\Services\WWeighingSlip\IWWeighingSlipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WWeighingSlipController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWWeighingSlipService $wWeighingSlipService)
    {
        $this->wWeighingSlipService = $wWeighingSlipService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'warehouse-weighing-slip';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [self::class, 'search']);
            Route::post($root, [self::class, 'create']);
            Route::put($root . '/{id}', [self::class, 'update']);
            Route::delete($root . '/{id}', [self::class, 'delete']);
            Route::post($root . '/restore/{id}', [self::class, 'restore']);
            Route::delete($root . '/force/{id}', [self::class, 'forceDelete']);
            Route::post($root . '/import', [self::class, 'importWeighingSlip']);
            Route::post($root . '/read-data-from-excel-file', [self::class, 'readDataFromExcelFile']);
            Route::post($root . '/validate-import', [self::class, 'validateImportWeighingSlip']);
            Route::post($root . '/{id}/split-weighing-slip', [self::class, 'createSubSlips']);
            Route::delete($root . '/{id}/delete-all-sub-slips', [self::class, 'deleteAllSubSlips']);
            Route::post($root . '/{id}/cancel-split', [self::class, 'cancelSplitWeighingSlip']);
            Route::post($root . '/export-excel', [self::class, 'exportExcel']);
        }
        Route::get($root . '/{id}', [WWeighingSlipController::class, 'getSingleObject']);
        Route::post($root . '/inventory-in-out-log', [WWeighingSlipController::class, 'inventoryInOutLog']);
        Route::post($root . '/export-excel-inventory-in-out-log', [WWeighingSlipController::class, 'exportExcelinventoryInOutLog']);
    }

    public function getService(): IService
    {
        return $this->wWeighingSlipService;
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
        return WWeighingSlipResource::class;
    }

    public function getDataResourceExtraFields(string $actionName): array
    {
        return [];
    }

    protected function getSearchSummary(array $payload, bool $onlyTrashed = false): ?array
    {
        return $this->wWeighingSlipService->summarizeSearch(
            $payload,
            onlyTrashed: $onlyTrashed,
        );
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
                $vRequest = WWeighingSlipSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WWeighingSlipCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WWeighingSlipUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function importWeighingSlip(Request $request)
    {
        $data = $request->get('data', []);
        $wTransportOrderId = $request->input('w_transport_order_id');

        return $this->wWeighingSlipService->importWeighingSlip($data, $wTransportOrderId);
    }

    public function validateImportWeighingSlip(Request $request)
    {
        $data = $request->get('data', []);
        $wTransportOrderId = $request->input('w_transport_order_id');

        return $this->getResponseHandler()->send($this->wWeighingSlipService->validateImportWeighingSlip($data, $wTransportOrderId));
    }
    public function readDataFromExcelFile(ReadDataFromExcelRequest $request)
    {
        $file = $request->file('file');
        return $this->getResponseHandler()->send($this->wWeighingSlipService->readDataFromExcelFile($file));
    }

    public function createSubSlips(SplitWarehouseWeighingSlipCreateRequest $request, $id)
    {
        return $this->getResponseHandler()->send($this->wWeighingSlipService->createSubSlips($request, $id));
    }

    public function deleteAllSubSlips($id)
    {
        return $this->getResponseHandler()->send($this->wWeighingSlipService->deleteAllSubSlips($id));
    }

    public function cancelSplitWeighingSlip($id)
    {
        return $this->getResponseHandler()->send($this->wWeighingSlipService->cancelSplitWeighingSlip($id));
    }

    public function exportExcel(Request $request)
    {
        $export = new ExportWWeighingSlipList();
        $exportIns = $export->export($request);
        return $this->getResponseHandler()->send($exportIns);
    }

    public function inventoryInOutLog(Request $request)
    {
        return $this->getResponseHandler()->send($this->wWeighingSlipService->inventoryInOutLog($request));
    }

    public function exportExcelinventoryInOutLog(Request $request)
    {
        $wWeighingSlipService = app(IWWeighingSlipService::class);
        $exportInventoryInOutList = new ExportInventoryInOutList($wWeighingSlipService);
        $exportIns = $exportInventoryInOutList->export($request);
        return $this->getResponseHandler()->send($exportIns);
    }
}
