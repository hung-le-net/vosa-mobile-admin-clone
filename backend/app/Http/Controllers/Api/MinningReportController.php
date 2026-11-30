<?php

namespace App\Http\Controllers\Api;

use App\DataResources\MinningReport\MinningReportResource;
use App\Exports\Excel\ExportBargeStatusReport;
use App\Exports\Excel\ExportDeliveryDetailReport;
use App\Exports\Excel\ExportSummaryByBarge;
use App\Exports\Excel\ExportSummaryByGoodOwner;
use App\Exports\Excel\ExportSummaryByShift;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\IService;
use App\Services\MinningReport\IMinningReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class MinningReportController extends ApiController
{
    // use ResponseHandlerTrait;
    use DefaultRestActions;

    private IMinningReportService $service;
    public function __construct(IMinningReportService $service)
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
        $root = 'minning-report';
        if ($role = UserRoles::ANONYMOUS) {
            Route::post($root . '/dailyReport', [MinningReportController::class, 'getDailyReport']);
            Route::post($root . '/barge-status-report/{transportScheduleId}', [MinningReportController::class, 'getBargeStatusReport']);
            Route::post($root . '/delivery-details/good-owner-options/{transportScheduleId}', [MinningReportController::class, 'getGoodOwnerOptionsByScheduleId']);
            Route::post($root . '/delivery-details/schedule-options', [MinningReportController::class, 'getScheduleOptions']);
            Route::post($root . '/delivery-details/voyage-barge-options-by-schedule/{transportScheduleId}', [MinningReportController::class, 'getVoyageOptionsByTransportScheduleId']);
            Route::post($root . '/report-data-production-summary-by-good-owner/{transportScheduleId}', [MinningReportController::class, 'getReportDataProductionSummaryByGoodOwner']);
            Route::post($root . '/report-data-production-summary-by-barge/{transportScheduleId}', [MinningReportController::class, 'getReportDataProductionSummaryByBarge']);
            Route::post($root . '/report-data-production-summary-by-shift/{transportScheduleId}', [MinningReportController::class, 'getReportDataProductionSummaryByShift']);
            Route::post($root . '/delivery-detail-report', [MinningReportController::class, 'getDeliveryDetailReport']);
            Route::post($root . '/chart/report-data-production-summary-by-good-owner/{transportScheduleId}', [MinningReportController::class, 'getReportDataProductionSummaryByGoodOwnerChart']);
            Route::post($root . '/chart/report-data-production-summary-by-location-to/{transportScheduleId}', [MinningReportController::class, 'getReportDataProductionSummaryByLocationToChart']);
            Route::get($root . '/delivery-details/last-time-range-of-ws/{transportScheduleId}', [MinningReportController::class, 'getLastTimeRangeOfWS']);

            // Export
            Route::get($root . '/export/delivery-detail-report', [MinningReportController::class, 'exportDeliveryDetailReport']);
            Route::get($root . '/export/barge-status-report', [MinningReportController::class, 'exportBargeStatusReport']);
            Route::get($root . '/export/summary-by-barge', [MinningReportController::class, 'exportSummaryByBarge']);
            Route::get($root . '/export/summary-by-good-owner', [MinningReportController::class, 'exportSummaryByGoodOwner']);
            Route::get($root . '/export/summary-by-shift', [MinningReportController::class, 'exportSummaryByShift']);
        }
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
        return MinningReportResource::class;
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

    public function getDailyReport(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getDailyReport($request));
    }

    public function getBargeStatusReport($transportScheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getBargeStatusReport($transportScheduleId, $request));
    }

    public function getDeliveryDetailReport(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getDeliveryDetailReport($request));
    }

    public function getScheduleMakePlanReport(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getScheduleMakePlanReport($request));
    }

    public function getScheduleOptions(Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getScheduleOptions($request));
    }

    public function getVoyageOptionsByTransportScheduleId($transportScheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getVoyageOptionsByTransportScheduleId($transportScheduleId, $request));
    }

    public function getGoodOwnerOptionsByScheduleId($transportScheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getGoodOwnerOptionsByScheduleId($transportScheduleId, $request));
    }

    public function getReportDataProductionSummaryByGoodOwner($scheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getReportDataProductionSummaryByGoodOwner($scheduleId, $request));
    }

    public function getReportDataProductionSummaryByBarge($scheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getReportDataProductionSummaryByBarge($scheduleId, $request));
    }

    public function getReportDataProductionSummaryByShift($scheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getReportDataProductionSummaryByShift($scheduleId, $request));
    }

    public function exportDeliveryDetailReport(Request $request)
    {
        $exportIns = new ExportDeliveryDetailReport();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function exportBargeStatusReport(Request $request)
    {
        $exportIns = new ExportBargeStatusReport();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function exportSummaryByBarge(Request $request)
    {
        $exportIns = new ExportSummaryByBarge();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function exportSummaryByGoodOwner(Request $request)
    {
        $exportIns = new ExportSummaryByGoodOwner();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function exportSummaryByShift(Request $request)
    {
        $exportIns = new ExportSummaryByShift();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function getReportDataProductionSummaryByGoodOwnerChart($scheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getReportDataProductionSummaryByGoodOwnerChart($scheduleId, $request));
    }

    public function getReportDataProductionSummaryByLocationToChart($scheduleId, Request $request)
    {
        return $this->getResponseHandler()->send($this->service->getReportDataProductionSummaryByLocationToChart($scheduleId, $request));
    }

    public function getLastTimeRangeOfWS($transportScheduleId)
    {
        return $this->getResponseHandler()->send($this->service->getLastTimeRangeOfWS($transportScheduleId));
    }
}
