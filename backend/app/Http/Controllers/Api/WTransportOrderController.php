<?php

namespace App\Http\Controllers\Api;

use App\DataResources\WTransportOrder\WTransportOrderResource;
use App\Exports\Excel\ExportImportExportWweightingSlip;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\PartnerType;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\WTransportOrder\WTransportOrderCreateRequest;
use App\Http\Requests\WTransportOrder\WTransportOrderSearchRequest;
use App\Http\Requests\WTransportOrder\WTransportOrderUpdateRequest;
use App\Models\Partner;
use App\Models\WTransportOrder;
use App\Models\WWeighing;
use App\Services\IService;
use App\Services\WTransportOrder\IWTransportOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WTransportOrderController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWTransportOrderService $wTransportOrderService)
    {
        $this->wTransportOrderService = $wTransportOrderService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w-transport-order';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [WTransportOrderController::class, 'search']);
            Route::get($root . '/{id}', [WTransportOrderController::class, 'getSingleObject']);
            Route::post($root, [WTransportOrderController::class, 'create']);
            Route::put($root . '/{id}', [WTransportOrderController::class, 'update']);
            Route::delete($root . '/{id}', [WTransportOrderController::class, 'delete']);
            Route::post($root . '/restore/{id}', [WTransportOrderController::class, 'restore']);
            Route::delete($root . '/force/{id}', [WTransportOrderController::class, 'forceDelete']);
        }
        Route::post($root . '/list-as-options', [WTransportOrderController::class, 'getListAsOption']);
        Route::post($root . '/search-vessel-voyage-num', [WTransportOrderController::class, 'searchVesselVoyageNum']);
        Route::post($root . '/report-import-export-wweighting-slip', [WTransportOrderController::class, 'reportImportExportWweightingSlip']);
        Route::post($root . '/export-excel-report-import-export-wweighting-slip', [WTransportOrderController::class, 'exportImportExportWweightingSlip']);
        Route::get($root . '/{id}/good-option', [WTransportOrderController::class, 'getGoodOptionByWTransportOrderId']);
        Route::get($root . '/{id}/end-customer-option', [WTransportOrderController::class, 'getEndCustomerOptionByWTransportOrderId']);
        Route::get($root . '/{id}/weighing-option', [WTransportOrderController::class, 'getWeighingByWTransportOrderId']);
    }

    public function getService(): IService
    {
        return $this->wTransportOrderService;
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
        return WTransportOrderResource::class;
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
                $vRequest = WTransportOrderSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WTransportOrderCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WTransportOrderUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function getListAsOption(Request $request)
    {
        return $this->getResponseHandler()->send($this->wTransportOrderService->getListAsOption($request));
    }

    public function getGoodOptionByWTransportOrderId($id)
    {
        $wTransportOrder = WTransportOrder::with('wTransportOrderImportDetails', 'wTransportOrderImportDetails.good', 'wTransportOrderExportDetails', 'wTransportOrderExportDetails.warehouseGood', 'wTransportOrderExportDetails.warehouseGood.good')->find($id);

        $goodDirection = $wTransportOrder->good_direction;

        if ($goodDirection == '1') {
            $wTransportOrderImportDetails = $wTransportOrder->wTransportOrderImportDetails()->get();

            $goodOption = [];

            foreach ($wTransportOrderImportDetails as $item) {
                $goodOption[] = [
                    'label' => $item->good->name,
                    'value' => $item->good_id,
                ];
            }

            // unique
            $goodOption = collect($goodOption)->unique('value');

            return $this->getResponseHandler()->send($goodOption);
        } else {
            $wTransportOrderExportDetails = $wTransportOrder->wTransportOrderExportDetails()->get();

            $goodOption = [];

            foreach ($wTransportOrderExportDetails as $item) {
                $goodOption[] = [
                    'label' => $item->warehouseGood->good->name,
                    'value' => $item->warehouseGood->good_id,
                ];
            }

            // unique
            $goodOption = collect($goodOption)->unique('value');

            return $this->getResponseHandler()->send($goodOption);
        }
    }

    public function getEndCustomerOptionByWTransportOrderId($id)
    {
        $wTransportOrder = WTransportOrder::with('partner')->find($id);

        $partnerOptionIds = $wTransportOrder->partnerOfShipOwnerWTransportOrderExport?->ids_ship_owner ?? '[]';
        $partnerOptionIds = json_decode($partnerOptionIds, true);
        $partners = Partner::whereIn('id', [...$partnerOptionIds, $wTransportOrder->partner_id])->get();
        $partnerOption = $partners->map(function ($partner) {
            return [
                'label' => $partner->company_name,
                'value' => $partner->id,
            ];
        });

        // unique
        $endCustomerOption = collect($partnerOption)->unique('value');

        return $this->getResponseHandler()->send($endCustomerOption);
    }

    public function getWeighingByWTransportOrderId($id)
    {
        $wTransportOrder = WTransportOrder::with('warehouse')->find($id);

        $whId = $wTransportOrder->warehouse_id;

        $wWeighings = WWeighing::where('warehouse_id', $whId)->get();

        $options = collect([]);

        foreach ($wWeighings as $item) {
            $options->push([
                'label' => $item->name,
                'value' => $item->id,
            ]);
        }

        return $this->getResponseHandler()->send($options);
    }

    public function reportImportExportWweightingSlip(Request $request)
    {
        return $this->getResponseHandler()->send($this->wTransportOrderService->reportImportExportWweightingSlip($request));
    }

    public function exportImportExportWweightingSlip(Request $request)
    {
        $exportIns = new ExportImportExportWweightingSlip();
        $dataBuilded = $exportIns->export($request);
        return $this->getResponseHandler()->send($dataBuilded);
    }

    public function searchVesselVoyageNum(Request $request)
    {
        $search = $request->get('search', '');

        return $this->getResponseHandler()->send($this->wTransportOrderService->searchVesselVoyageNum($search));
    }
}
