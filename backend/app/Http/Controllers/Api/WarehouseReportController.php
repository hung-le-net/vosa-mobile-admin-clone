<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WarehouseReport\WarehouseReportResource;
use App\Exports\Excel\ExportWarehouseDeliveryDetailReport;
use App\Exports\Excel\ExportWarehouseStatus;
use App\Exports\Excel\ExportWarehouseTransportTruckReport;
use App\Exports\Excel\ExportWarehouseVesselTransaction;
use App\Exports\Excel\ExportWarehouseSodaDeliveryDetailReport;
use App\Exports\Excel\ExportWarehouseReportByItemType;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\IService;
use App\Services\WarehouseReport\WarehouseReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WarehouseReportController extends ApiController
{
    // use ResponseHandlerTrait;
    use DefaultRestActions;

    private WarehouseReportService $service;
    public function __construct(WarehouseReportService $service)
    {
        $this->service = $service;
    }

    /**
     * Register default routes
     * @param UserRoles|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'warehouse-report';
        Route::post($root . '/delivery-detail-report', [WarehouseReportController::class, 'getDeliveryDetailReport']);
        Route::post($root . '/w-transport-order-options', [WarehouseReportController::class, 'getWTransportOrderOptions']);
        Route::post($root . '/vessel-transaction', [WarehouseReportController::class, 'getVesselTransactionReport']);
        Route::post($root . '/vessel-transaction/excel', [WarehouseReportController::class, 'getVesselTransactionReportExcel']);
        Route::get($root . '/export/delivery-detail-report', [WarehouseReportController::class, 'exportWarehouseDeliveryDetailReport']);
        Route::get($root . '/export/soda-delivery-detail-report', [WarehouseReportController::class, 'exportWarehouseSodaDeliveryDetailReport']);
        Route::post($root . '/warehouse-status', [WarehouseReportController::class, 'getWarehouseStatusReport']);
        Route::post($root . '/warehouse-status/excel', [WarehouseReportController::class, 'exportWarehouseStatusReport']);
        Route::post($root . '/w-transport-truck-report', [WarehouseReportController::class, 'getWTransportTruckReport']);
        Route::get($root . '/export/w-transport-truck-report', [WarehouseReportController::class, 'exportWarehouseTransportTruckReport']);
        Route::post($root . '/warehouse-customer-stats', [WarehouseReportController::class, 'getWarehouseCustomerStats']);
        Route::post($root . '/warehouse-time-stats', [WarehouseReportController::class, 'getWarehouseTimeStats']);
        Route::post($root . '/warehouse-report-by-item-type', [WarehouseReportController::class, 'getWarehouseReportByItemType']);
        Route::post($root . '/warehouse-report-by-item-type/excel', [WarehouseReportController::class, 'exportWarehouseReportByItemType']);
    }

    public function getService(): IService
    {
        return $this->service;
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
        return WarehouseReportResource::class;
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
            default:
                return $request;
        }
    }

    public function getDeliveryDetailReport(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getDeliveryDetailReport($request));
    }

    public function getWTransportOrderOptions(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getWTransportOrderOptions($request));
    }

    public function getVesselTransactionReport(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getVesselTransactionReport($request));
    }

    public function getVesselTransactionReportExcel(Request $request)
    {
        $exportIns = new ExportWarehouseVesselTransaction();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send(
            $dataBuilded
        );
    }

    public function exportWarehouseDeliveryDetailReport(Request $request)
    {
        $exportIns = new ExportWarehouseDeliveryDetailReport();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function exportWarehouseSodaDeliveryDetailReport(Request $request)
    {
        $exportIns = new ExportWarehouseSodaDeliveryDetailReport();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function getWarehouseStatusReport(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getWarehouseStatusReport($request));
    }

    public function exportWarehouseStatusReport(Request $request)
    {
        $exportIns = new ExportWarehouseStatus();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }
    public function getWTransportTruckReport(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getWTransportTruckReport($request));
    }

    public function exportWarehouseTransportTruckReport(Request $request)
    {
        $exportIns = new ExportWarehouseTransportTruckReport();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function getWarehouseCustomerStats(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getWarehouseCustomerStats($request));
    }

    public function getWarehouseTimeStats(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getWarehouseTimeStats($request));
    }

    public function getWarehouseReportByItemType(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getWarehouseReportByItemType($request));
    }

    public function exportWarehouseReportByItemType(Request $request)
    {
        $exportIns = new ExportWarehouseReportByItemType();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }
}
