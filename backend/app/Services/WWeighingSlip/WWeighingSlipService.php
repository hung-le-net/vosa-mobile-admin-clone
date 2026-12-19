<?php

namespace App\Services\WWeighingSlip;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\Business\CustomException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\ParentWeighingSlipHasChildrenException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\PartnerType;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Models\Good;
use App\Models\Partner;
use App\Models\UndergroundWarehouse;
use App\Models\Warehouse;
use App\Models\WarehouseGood;
use App\Models\WBarge;
use App\Models\WeighingSlipRequest;
use App\Models\WTransportOrder;
use App\Models\WVesselVoyage;
use App\Models\WWeighingSlip;
use App\Repositories\WWeighingSlip\IWWeighingSlipRepository;
use App\Repositories\WWeighingSlipSplit\IWWeighingSlipSplitRepository;
use App\Services\WeighingSlipRequest\IWeighingSlipRequestService;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

class WWeighingSlipService extends \App\Services\BaseService implements IWWeighingSlipService
{
    public function __construct(
        private IWWeighingSlipRepository $wWeighingSlipRepos,
        private IWeighingSlipRequestService $weighingSlipRequestService
    ) {
        $this->wWeighingSlipRepos = $wWeighingSlipRepos;
        $this->weighingSlipRequestService = $weighingSlipRequestService;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WWeighingSlip
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WWeighingSlip
    {
        try {
            $query  = $this->wWeighingSlipRepos->queryOnAField(['id', $id]);
            $query  = $this->wWeighingSlipRepos->with($withs, $query);
            $record = $query->first();
            if (! is_null($record)) {
                return $record;
            }

            throw new RecordIsNotFoundException();
        } catch (Exception $e) {
            throw new RecordIsNotFoundException(
                message: 'get single object: ' . json_encode(['id' => $id, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    private function buildSearchQuery(array $rawConditions, bool $onlyTrashed = false): Builder
    {
        $basicFilter = new BasicFilter();
        $query       = $this->wWeighingSlipRepos->search($basicFilter, onlyTrashed: $onlyTrashed);

        $query = $query->whereNull('parent_id');

        if (isset($rawConditions['name'])) {
            $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
            $query = $this->wWeighingSlipRepos->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['name' => $param]);
        }

        if (isset($rawConditions['w_transport_order_id'])) {
            $query = $this->wWeighingSlipRepos->queryOnAField(['w_transport_order_id', '=', $rawConditions['w_transport_order_id']], $query);
        }

        if (isset($rawConditions['car_plate'])) {
            $param = StringHelper::escapeLikeQueryParameter($rawConditions['car_plate']);
            $query = $this->wWeighingSlipRepos->queryOnAField(["upper(car_plate)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['car_plate' => $param]);
        }

        if (isset($rawConditions['warehouse_id'])) {
            $query = $this->wWeighingSlipRepos->queryOnAField(['warehouse_id', '=', $rawConditions['warehouse_id']], $query);
        }

        // slip_number
        if (isset($rawConditions['slip_number'])) {
            $param = StringHelper::escapeLikeQueryParameter($rawConditions['slip_number']);
            $query = $this->wWeighingSlipRepos->queryOnAField(["upper(slip_number)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['slip_number' => $param]);
        }

        // good_id
        if (isset($rawConditions['good_id'])) {
            $query = $this->wWeighingSlipRepos->queryOnAField(['good_id', '=', $rawConditions['good_id']], $query);
        }

        // owner_good_id
        if (isset($rawConditions['owner_good_id'])) {
            $query = $this->wWeighingSlipRepos->queryOnAField(['owner_good_id', '=', $rawConditions['owner_good_id']], $query);
        }

        if (isset($rawConditions['partner_id'])) {
            $query = $this->wWeighingSlipRepos->queryOnAField(['partner_id', '=', $rawConditions['partner_id']], $query);
        }

        if (isset($rawConditions['ro'])) {
            $paramRo = StringHelper::escapeLikeQueryParameter($rawConditions['ro']);
            $query = $this->wWeighingSlipRepos->queryOnAField(["upper(ro)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['ro' => $paramRo]);
        }

        if (isset($rawConditions['input_mode'])) {
            $query = $this->wWeighingSlipRepos->queryOnAField(['input_mode', '=', $rawConditions['input_mode']], $query);
        }

        // good_direction
        if (isset($rawConditions['good_direction'])) {
            $query = $this->wWeighingSlipRepos->queryOnAField(['good_direction', '=', $rawConditions['good_direction']], $query);
        }

        // time_range
        if (isset($rawConditions['time_range']) && $rawConditions['time_range'] != []) {
            $start = $rawConditions['time_range'][0];
            $end   = $rawConditions['time_range'][1];

            $query = $this->wWeighingSlipRepos->queryOnDateRangeField($query, 'weighing_date', ['from' => $start, 'to' => $end]);
        }

        if (isset($rawConditions['vessel_id'])) {
            $query = $this->wWeighingSlipRepos->searchVesselId($query, $rawConditions['vessel_id']);
        }

        if (isset($rawConditions['w_vessel_voyage_id'])) {
            $query = $this->wWeighingSlipRepos->searchWVesselVoyageId($query, $rawConditions['w_vessel_voyage_id']);
        }

        if (isset($rawConditions['updated_date'])) {
            $query = $this->wWeighingSlipRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
        }
        if (isset($rawConditions['created_date'])) {
            $query = $this->wWeighingSlipRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
        }

        if (isset($rawConditions['vessel_voyage_num'])) {
            $query = $query->whereHas('wTransportOrder', function ($query) use ($rawConditions) {
                $query->where('vessel_voyage_num', 'like', '%' . $rawConditions['vessel_voyage_num'] . '%');
            });
        }

        if (isset($rawConditions['declaration_number'])) {
            $query = $query->whereHas('wTransportOrder', function ($query) use ($rawConditions) {
                $query->where('declaration_number', 'like', '%' . $rawConditions['declaration_number'] . '%');
            });
        }

        if (isset($rawConditions['keyword']) && trim((string) $rawConditions['keyword']) !== '') {
            $kw = trim((string) $rawConditions['keyword']);
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $kw);
            $likeUpper = '%' . mb_strtoupper($escaped, 'UTF-8') . '%';
            $likePlain = '%' . $escaped . '%';
            $query = $query->where(function ($q) use ($likeUpper, $likePlain) {
                $q->whereRaw('upper(ro) LIKE BINARY ?', [$likeUpper])
                    ->orWhereHas('wTransportOrder', function ($sub) use ($likePlain) {
                        $sub->where('declaration_number', 'like', $likePlain)
                            ->orWhere('vessel_voyage_num', 'like', $likePlain);
                    })
                    ->orWhereHas('wVesselVoyage', function ($sub) use ($likePlain) {
                        $sub->where('voyage_no', 'like', $likePlain);
                    });
            });
        }

        return $query;
    }

    public function summarizeSearch(array $rawConditions, bool $onlyTrashed = false): array
    {
        try {
            $query = $this->buildSearchQuery($rawConditions, $onlyTrashed);
            $row = $query->selectRaw(
                'COALESCE(SUM(COALESCE(netweight, 0)), 0) as total_net_weight_kg, ' .
                'COALESCE(SUM(COALESCE(netweight, 0) - COALESCE(delivered, 0)), 0) as total_difference_kg'
            )->first();

            return [
                'total_net_weight_kg' => (float) ($row->total_net_weight_kg ?? 0),
                'total_difference_kg' => (float) ($row->total_difference_kg ?? 0),
            ];
        } catch (Exception $e) {
            throw new ActionFailException(
                message: 'summarizeSearch: ' . json_encode(['conditions' => $rawConditions]),
                previous: $e
            );
        }
    }

    /**
     * Search list of items
     *
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection<int,Good>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $query = $this->buildSearchQuery($rawConditions, $onlyTrashed);
            $query = $this->wWeighingSlipRepos->with($withs, $query);

            if (! is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->wWeighingSlipRepos->sort($query, $sort)->get();
            }
            return $query->get();
        } catch (Exception $e) {
            throw new ActionFailException(
                message: 'search: ' . json_encode(['conditions' => $rawConditions, 'paging' => $paging, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    /**
     * Create new item
     *
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return Good
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WWeighingSlip
    {
        DB::beginTransaction();
        try {

            [$param, $warehouseGood, $wTransportOrder] = $this->processParamCreateWWS($param);

            $param['good_direction'] = $wTransportOrder->good_direction;

            if ($wTransportOrder->good_direction == 2) {

                $msg            = 'Khối lượng vận chuyển đã vượt quá giới hạn cho phép';
                $overloadWeight = 0;
                $sum            = $wTransportOrder->total_weight + $wTransportOrder->deviation_warning_weight;

                if ($wTransportOrder->overload_weight >= $sum) {
                    $msg            = 'Khối lượng vận chuyển đã vượt Trọng lượng cảnh báo quá hạn';
                    $overloadWeight = $sum;
                } else {
                    $overloadWeight = $wTransportOrder->overload_weight;
                }

                $sumAllNetWeight = WWeighingSlip::where('w_transport_order_id', $wTransportOrder->id)->sum('netweight');
                $sumAllNetWeight = $sumAllNetWeight + $param['netweight'];

                if ($sumAllNetWeight > $overloadWeight) {
                    throw new CustomException(message: $msg);
                }
            }

            $record        = $this->wWeighingSlipRepos->create($param, $commandMetaInfo);
            $netWeight     = $record->netweight;
            $packaging_num = $record->packaging_num;

            if ($wTransportOrder->good_direction == 1) {
                $warehouseGood->increment('total_weight', $netWeight);
                $warehouseGood->increment('amount', $packaging_num);
            } else {
                $warehouseGood->decrement('total_weight', $netWeight);
                $warehouseGood->decrement('amount', $packaging_num);
            }

            DB::commit();
            #2 Return
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            if ($e instanceof CustomException) {
                throw $e;
            }
            throw new CannotSaveToDBException(
                message: 'create: ' . json_encode(['param' => $param]),
                previous: $e
            );
        }
    }

    private function processParamCreateWWS(array $param)
    {
        $param = (object) $param;

        $wTransportOrder = WTransportOrder::with('wTransportOrderImportDetails', 'wTransportOrderExportDetails')->find($param->w_transport_order_id);

        $goodDirection = $wTransportOrder->good_direction;

        if ($goodDirection == '1') {
            $wTransportImportDetail      = $wTransportOrder->wTransportOrderImportDetails()->where('good_id', $param->good_id)->first();
            $packagingUnitId             = $wTransportImportDetail->packaging_unit_id;
            $param->weighing_date        = $param->weighing_date ?? $param->date_in;
            $param->warehouse_id         = $wTransportOrder->warehouse_id;
            $param->w_vessel_voyage_id   = $wTransportOrder->w_vessel_voyage_id;
            $param->partner_id           = $param->partner_id ?? $wTransportOrder->partner_id;
            $param->good_quality_id      = $wTransportImportDetail->good_quality_id;
            $param->good_unit_id         = $wTransportImportDetail->good_unit_id;
            $param->w_transport_order_id = $wTransportOrder->id;
            $param->w_vessel_voyage_id   = $wTransportOrder->w_vessel_voyage_id;
            $param->owner_good_id        = $wTransportOrder->partner_id;
            $param->weighing_staff_id    = auth()->user()->staff_id;
            $param->packaging_unit_id    = $wTransportImportDetail->packaging_unit_id;
            $param->good_direction       = $goodDirection;

            $grossweight = $param->in_weight - $param->out_weight;
            $tareweight  = round($param->packaging_num * $param->packaging_weight, 0, PHP_ROUND_HALF_UP);

            $netweight = $grossweight - $tareweight;

            $param->grossweight = $grossweight;
            $param->tareweight  = $tareweight;
            $param->netweight   = $netweight;
            if (property_exists($param, 'delivered')) {
                $param->delivered = $param->delivered != null ? $param->delivered : 0;
            } else {
                $param->delivered = 0; // Gán giá trị mặc định nếu không tồn tại
            }

            $warehouseGood = WarehouseGood::where([
                'warehouse_id'       => $param->warehouse_id,
                'w_vessel_voyage_id' => $param->w_vessel_voyage_id,
                'good_id'            => $param->good_id,
                'good_unit_id'       => $param->good_unit_id,
                'packaging_unit_id'  => $packagingUnitId,
                'partner_id'         => $param->owner_good_id,
                'good_quality_id'    => $param->good_quality_id,
            ])->first();

            if (! $warehouseGood) {
                $warehouseGood = WarehouseGood::create([
                    'warehouse_id'       => $param->warehouse_id,
                    'w_vessel_voyage_id' => $param->w_vessel_voyage_id,
                    'good_id'            => $param->good_id,
                    'good_unit_id'       => $param->good_unit_id,
                    'packaging_unit_id'  => $packagingUnitId,
                    'partner_id'         => $param->owner_good_id,
                    'good_quality_id'    => $param->good_quality_id,
                ]);
            }
        } else {
            $wTransportExportDetail = $wTransportOrder->WTransportOrderExportDetails()->whereHas('warehouseGood', function ($query) use ($param) {
                $query->where('good_id', $param->good_id);
            })->first();
            $whGood                      = $wTransportExportDetail->warehouseGood;
            $packagingUnitId             = $whGood->packaging_unit_id;
            $param->weighing_date        = $param->weighing_date ?? $param->date_in;
            $param->warehouse_id         = $wTransportOrder->warehouse_id;
            $param->w_vessel_voyage_id   = $wTransportOrder->w_vessel_voyage_id;
            $param->partner_id           = $param->partner_id ?? $wTransportOrder->partner_id;
            $param->good_quality_id      = $whGood->good_quality_id;
            $param->good_unit_id         = $whGood->good_unit_id;
            $param->w_transport_order_id = $wTransportOrder->id;
            $param->w_vessel_voyage_id   = $wTransportOrder->w_vessel_voyage_id;
            $param->owner_good_id        = $wTransportOrder->partner_id;
            $param->weighing_staff_id    = auth()->user()->staff_id;
            $param->packaging_unit_id    = $whGood->packaging_unit_id;

            $grossweight = $param->in_weight - $param->out_weight;
            $tareweight  = round($param->packaging_num * $param->packaging_weight, 0, PHP_ROUND_HALF_UP);

            $netweight = $grossweight - $tareweight;

            $param->grossweight = $grossweight;
            $param->tareweight  = $tareweight;
            $param->netweight   = $netweight;
            if (property_exists($param, 'delivered')) {
                $param->delivered = $param->delivered != null ? $param->delivered : 0;
            } else {
                $param->delivered = 0; // Gán giá trị mặc định nếu không tồn tại
            }

            $warehouseGood = $whGood;
        }

        return [(array) $param, $warehouseGood, $wTransportOrder];
    }

    private function processParamUpdateWWS(array $param)
    {
        return $this->processParamCreateWWS($param);
    }

    /**
     * @param int $id
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return Good
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WWeighingSlip
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->wWeighingSlipRepos->getSingleObject($id, withs: ['subSlips'])->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            if ($record->subSlips()->exists()) {
                throw new ParentWeighingSlipHasChildrenException(message: 'Không thể chỉnh sửa phiếu cân mẹ khi đang có phiếu cân con');
            }

            $oldNetWeight = $record->netweight;

            [$param, $warehouseGood, $wTransportOrder] = $this->processParamUpdateWWS($param);

            $param['good_direction'] = $wTransportOrder->good_direction;

            if ($wTransportOrder->good_direction == 2) {
                $msg = 'Khối lượng vận chuyển đã vượt quá giới hạn cho phép';

                if ($wTransportOrder->good_direction == 2) {
                    $overloadWeight = 0;
                    $sum            = $wTransportOrder->total_weight + $wTransportOrder->deviation_warning_weight;

                    if ($wTransportOrder->overload_weight >= $sum) {
                        $msg            = 'Khối lượng vận chuyển đã vượt Trọng lượng cảnh báo quá hạn';
                        $overloadWeight = $sum;
                    } else {
                        $overloadWeight = $wTransportOrder->overload_weight;
                    }

                    $sumAllNetWeight = WWeighingSlip::where('w_transport_order_id', $wTransportOrder->id)->sum('netweight');
                    $sumAllNetWeight = $sumAllNetWeight - $oldNetWeight + $param['netweight'];

                    if ($sumAllNetWeight > $overloadWeight) {
                        throw new CustomException(message: $msg);
                    }
                }
            }

            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->wWeighingSlipRepos->update($param, $commandMetaInfo);

            $newNetWeight  = $record->netweight;
            $packaging_num = $record->packaging_num;

            if ($wTransportOrder->good_direction == 1) {
                $warehouseGood->decrement('total_weight', $oldNetWeight);
                $warehouseGood->increment('total_weight', $newNetWeight);

                $warehouseGood->decrement('amount', $packaging_num);
                $warehouseGood->increment('amount', $packaging_num);
            } else {
                $warehouseGood->increment('total_weight', $oldNetWeight);
                $warehouseGood->decrement('total_weight', $newNetWeight);

                $warehouseGood->increment('amount', $packaging_num);
                $warehouseGood->decrement('amount', $packaging_num);
            }

            DB::commit();
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            if ($e instanceof CustomException) {
                throw $e;
            }

            throw new CannotUpdateDBException(
                message: 'update: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Delete item from resources
     *
     * @param int $id
     * @param bool $softDelete
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws CannotDeleteDBException
     */
    public function delete(int $id, bool $softDelete = true, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            $record = $this->wWeighingSlipRepos->getSingleObject($id, withs: ['subSlips'])->first();

            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            $transportOrder = WTransportOrder::find($record->w_transport_order_id);

            if ($record->subSlips()->exists()) {
                $existingSubSlips = $record->subSlips()->get();

                if ($transportOrder->good_direction == 1) {
                    $existingSubSlips->each(function ($item) {
                        $warehouseGood = WarehouseGood::where([
                            'warehouse_id'       => $item->warehouse_id,
                            'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                            'good_id'            => $item->good_id,
                            'good_unit_id'       => $item->good_unit_id,
                            'packaging_unit_id'  => $item->packaging_unit_id,
                            'partner_id'         => $item->owner_good_id,
                            'good_quality_id'    => $item->good_quality_id,
                        ]);
                        $warehouseGood->decrement('total_weight', $item->netweight);
                        $warehouseGood->decrement('amount', $item->packaging_num);
                        $item->forceDelete();
                    });
                } else {
                    $existingSubSlips->each(function ($item) {
                        $warehouseGood = WarehouseGood::where([
                            'warehouse_id'       => $item->warehouse_id,
                            'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                            'good_id'            => $item->good_id,
                            'good_unit_id'       => $item->good_unit_id,
                            'packaging_unit_id'  => $item->packaging_unit_id,
                            'partner_id'         => $item->owner_good_id,
                            'good_quality_id'    => $item->good_quality_id,
                        ]);
                        $warehouseGood->increment('total_weight', $item->netweight);
                        $warehouseGood->increment('amount', $item->packaging_num);
                        $item->forceDelete();
                    });
                }
            } else {
                if ($transportOrder->good_direction == 1) {
                    $warehouseGood = WarehouseGood::where([
                        'warehouse_id'       => $record->warehouse_id,
                        'w_vessel_voyage_id' => $record->w_vessel_voyage_id,
                        'good_id'            => $record->good_id,
                        'good_unit_id'       => $record->good_unit_id,
                        'packaging_unit_id'  => $record->packaging_unit_id,
                        'partner_id'         => $record->owner_good_id,
                        'good_quality_id'    => $record->good_quality_id,
                    ])->first();
                    $warehouseGood->decrement('total_weight', $record->netweight);
                    $warehouseGood->decrement('amount', $record->packaging_num);
                } else {
                    $warehouseGood = WarehouseGood::where([
                        'warehouse_id'       => $record->warehouse_id,
                        'w_vessel_voyage_id' => $record->w_vessel_voyage_id,
                        'good_id'            => $record->good_id,
                        'good_unit_id'       => $record->good_unit_id,
                        'packaging_unit_id'  => $record->packaging_unit_id,
                        'partner_id'         => $record->owner_good_id,
                        'good_quality_id'    => $record->good_quality_id,
                    ])->first();
                    $warehouseGood->increment('total_weight', $record->netweight);
                    $warehouseGood->increment('amount', $record->packaging_num);
                }
            }

            $result = $this->wWeighingSlipRepos->forceDelete(id: $id);

            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'update: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
                previous: $ex
            );
        }
    }

    /**
     * Force-delete item from resources
     *
     * @param int $id
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws ActionFailException
     */
    public function forceDelete(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->wWeighingSlipRepos->forceDelete(id: $id);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'force delete: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }

    /**
     * Restore item from resources
     *
     * @param int $id
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws ActionFailException
     */
    public function restore(int $id, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->wWeighingSlipRepos->restore(id: $id, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'restore: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }

    public function importWeighingSlip($data, $wTransportOrderId)
    {
        $dataFromRequest = collect($data);
        $finalData       = collect([]);

        $wTransportOrder = WTransportOrder::with('warehouse', 'wTransportOrderImportDetails')->find($wTransportOrderId);

        $dataFromRequest = $dataFromRequest->groupBy('good_id');

        if ($wTransportOrder->good_direction == 1) {
            $finalData = $this->processDataFromRequestWhenImportGoodToWarehouse($dataFromRequest, $wTransportOrder);
        } else {
            $finalData = $this->processDataFromRequestWhenExportFromWarehouse($dataFromRequest, $wTransportOrder);
        }

        try {
            DB::beginTransaction();
            // Insert data into WWeighingSlip
            // dd($finalData);
            WWeighingSlip::insert($finalData->toArray());

            if ($wTransportOrder->good_direction == 1) {
                $this->incrementWarehouseGood($finalData);
            } else {
                $this->decrementWarehouseGood($finalData);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function processDataFromRequestWhenExportFromWarehouse($dataFromRequest, $wTransportOrder)
    {
        $wTransportOrderId = $wTransportOrder->id;
        $warehouseId       = $wTransportOrder->warehouse_id;
        $vesselVoyageId    = $wTransportOrder->w_vessel_voyage_id;
        $ownerGoodId       = $wTransportOrder->partner_id;
        $goodDirection     = $wTransportOrder->good_direction;
        $finalData         = collect([]);
        $wWeighing         = $wTransportOrder->warehouse->wWeighings()->orderBy('created_at')->first();
        $wWeighingId       = $wWeighing ? $wWeighing->id : null;
        $ro                = $wTransportOrder->reference_code;

        foreach ($dataFromRequest as $key => $value) {
            $goodId                      = $key;
            $wTransportOrderExportDetail = $wTransportOrder->WTransportOrderExportDetails()->whereHas('warehouseGood', function ($query) use ($goodId) {
                $query->where('good_id', $goodId);
            })->first();

            $whGood = $wTransportOrderExportDetail->warehouseGood;

            $goodUnitId      = $whGood->good_unit_id;
            $goodQualityId   = $whGood->good_quality_id;
            $packagingUnitId = $whGood->packaging_unit_id;

            foreach ($value as $item) {
                $weighing_date = Carbon::parse($item['date_in']);
                $date_in       = Carbon::parse($item['date_in']);
                $date_out      = Carbon::parse($item['date_out']);

                $combined_datetime_in  = $date_in;
                $combined_datetime_out = $date_out;

                $wBarge               = null;
                $undergroundWarehouse = null;

                if (isset($item['w_barge_name']) && $item['w_barge_name']) {
                    $wBarge = WBarge::whereRaw('LOWER(name) = LOWER(?)', [$item['w_barge_name']])->first();
                    if (! $wBarge) {
                        $wBarge = WBarge::create([
                            'name' => $item['w_barge_name'],
                        ]);
                    }
                    // $wBarge->wVesselVoyage()->syncWithoutDetaching($vesselVoyageId);
                    $wBarge->wtransportOrders()->syncWithoutDetaching($wTransportOrderId);
                }

                if (isset($item['underground_name']) && $item['underground_name']) {
                    $undergroundWarehouse = UndergroundWarehouse::whereRaw('LOWER(name) = LOWER(?)', [strtolower($item['underground_name'])])->first();
                    if (! $undergroundWarehouse) {
                        $undergroundWarehouse = UndergroundWarehouse::create([
                            'name' => $item['underground_name'],
                        ]);
                    }
                }

                $finalData->push([
                    'weighing_date'            => $weighing_date,
                    'date_in'                  => $combined_datetime_in,
                    'date_out'                 => $combined_datetime_out,
                    'w_transport_order_id'     => $wTransportOrderId,
                    'good_unit_id'             => $goodUnitId,
                    'w_vessel_voyage_id'       => $vesselVoyageId,
                    'good_quality_id'          => $goodQualityId,
                    'packaging_unit_id'        => $packagingUnitId,
                    'input_mode'               => 'excel',
                    'car_plate'                => $item['car_plate'],
                    'good_id'                  => $goodId,
                    'w_barge_id'               => $wBarge?->id ?? null,
                    'underground_warehouse_id' => $undergroundWarehouse?->id ?? null,
                    'ro'                       => $item['ro'] && $item['ro'] !== null ? $item['ro'] : $ro,
                    'slip_number'              => $item['slip_number'],
                    'netweight'                => $item['netweight'],
                    'grossweight'              => $item['grossweight'],
                    'tareweight'               => $item['tareweight'],
                    'in_weight'                => $item['in_weight'],
                    'out_weight'               => $item['out_weight'],
                    'packaging_num'            => $item['packaging_num'],
                    'packaging_weight'         => $item['packaging_weight'],
                    'weighing_staff_id'        => auth()->user()->staff_id,
                    'owner_good_id'            => $ownerGoodId,
                    'partner_id'               => $item['partner_id'],
                    'warehouse_id'             => $warehouseId,
                    'delivered'                => $item['delivered'],
                    'good_direction'           => $goodDirection,
                    'w_weighing_id'            => $wWeighingId,
                    'bol'                      => $item['bol'] ?? null,
                ]);
            }
        }

        return $finalData;
    }

    private function processDataFromRequestWhenImportGoodToWarehouse($dataFromRequest, $wTransportOrder)
    {
        $wTransportOrderId = $wTransportOrder->id;
        $goodDirection     = $wTransportOrder->good_direction;
        $warehouseId       = $wTransportOrder->warehouse_id;
        $vesselVoyageId    = $wTransportOrder->w_vessel_voyage_id;
        $ownerGoodId       = $wTransportOrder->partner_id;
        $ro                = $wTransportOrder->reference_code;
        $finalData         = collect([]);
        // get first wWeighingId from warehouse
        $wWeighing   = $wTransportOrder->warehouse->wWeighings()->orderBy('created_at')->first();
        $wWeighingId = $wWeighing ? $wWeighing->id : null;
        // check exist or create w_barge_name

        foreach ($dataFromRequest as $key => $value) {
            $goodId                      = $key;
            $wTransportOrderImportDetail = $wTransportOrder->wTransportOrderImportDetails()->where('good_id', $goodId)->first();
            $goodUnitId                  = $wTransportOrderImportDetail->good_unit_id;
            $goodQualityId               = $wTransportOrderImportDetail->good_quality_id;
            $packagingUnitId             = $wTransportOrderImportDetail->packaging_unit_id;

            foreach ($value as $item) {
                $weighing_date = Carbon::parse($item['date_in']);
                $date_in       = Carbon::parse($item['date_in']);
                $date_out      = Carbon::parse($item['date_out']);

                $combined_datetime_in  = $date_in;
                $combined_datetime_out = $date_out;

                $wBarge               = null;
                $undergroundWarehouse = null;

                if (isset($item['w_barge_name']) && $item['w_barge_name']) {
                    $wBarge = WBarge::whereRaw('LOWER(name) = LOWER(?)', [strtolower($item['w_barge_name'])])->first();
                    if (! $wBarge) {
                        $wBarge = WBarge::create([
                            'name' => $item['w_barge_name'],
                        ]);
                    }
                    // $wBarge->wVesselVoyage()->syncWithoutDetaching($vesselVoyageId);
                    $wBarge->wtransportOrders()->syncWithoutDetaching($wTransportOrderId);
                }

                if (isset($item['underground_name']) && $item['underground_name']) {
                    $undergroundWarehouse = UndergroundWarehouse::whereRaw('LOWER(name) = LOWER(?)', [strtolower($item['underground_name'])])->first();
                    if (! $undergroundWarehouse) {
                        $undergroundWarehouse = UndergroundWarehouse::create([
                            'name' => $item['underground_name'],
                        ]);
                    }
                }

                $finalData->push([
                    'weighing_date'            => $weighing_date,
                    'date_in'                  => $combined_datetime_in,
                    'date_out'                 => $combined_datetime_out,
                    'w_transport_order_id'     => $wTransportOrderId,
                    'good_unit_id'             => $goodUnitId,
                    'w_vessel_voyage_id'       => $vesselVoyageId,
                    'good_quality_id'          => $goodQualityId,
                    'packaging_unit_id'        => $packagingUnitId,
                    'input_mode'               => 'excel',
                    'car_plate'                => $item['car_plate'],
                    'good_id'                  => $goodId,
                    'ro'                       => $item['ro'] ?? $ro,
                    'w_barge_id'               => $wBarge?->id ?? null,
                    'slip_number'              => $item['slip_number'],
                    'netweight'                => $item['netweight'],
                    'grossweight'              => $item['grossweight'],
                    'tareweight'               => $item['tareweight'],
                    'in_weight'                => $item['in_weight'],
                    'out_weight'               => $item['out_weight'],
                    'packaging_num'            => $item['packaging_num'],
                    'packaging_weight'         => $item['packaging_weight'],
                    'weighing_staff_id'        => auth()->user()->staff_id,
                    'owner_good_id'            => $ownerGoodId,
                    'partner_id'               => $item['partner_id'] ?? null,
                    'warehouse_id'             => $warehouseId,
                    'delivered'                => $item['delivered'],
                    'good_direction'           => $goodDirection,
                    'w_weighing_id'            => $wWeighingId,
                    'bol'                      => $item['bol'] ?? null,
                    'underground_warehouse_id' => $undergroundWarehouse?->id ?? null,
                ]);
            }
        }

        return $finalData;
    }

    private function decrementWarehouseGood($finalData)
    {
        $warehouseGoodData = $finalData
            ->groupBy(function ($item) {
                return implode('|', [
                    $item['warehouse_id'],
                    $item['w_vessel_voyage_id'],
                    $item['good_id'],
                    $item['good_unit_id'],
                    $item['packaging_unit_id'],
                    $item['partner_id'],
                    $item['good_quality_id'],
                    $item['owner_good_id'],
                ]);
            });

        $warehouseGoodData->each(function ($group, $key) {
            [$warehouseId, $vesselVoyageId, $goodId, $goodUnitId, $packagingUnitId, $partnerId, $goodQualityId, $ownerGoodId] = explode('|', $key);

            $totalWeight = $group->sum('netweight');
            $totalAmount = $group->sum('packaging_num');

            $warehouseGood = WarehouseGood::where([
                'warehouse_id'       => $warehouseId,
                'w_vessel_voyage_id' => $vesselVoyageId,
                'good_id'            => $goodId,
                'good_unit_id'       => $goodUnitId,
                'packaging_unit_id'  => $packagingUnitId,
                'partner_id'         => $ownerGoodId,
                'good_quality_id'    => $goodQualityId,
            ])->first();

            if ($warehouseGood) {
                $warehouseGood->decrement('total_weight', $totalWeight);
                $warehouseGood->decrement('amount', $totalAmount);
            }
        });
    }

    private function incrementWarehouseGood($finalData)
    {
        $warehouseGoodData = $finalData
            ->groupBy(function ($item) {
                return implode('|', [
                    $item['warehouse_id'],
                    $item['w_vessel_voyage_id'],
                    $item['good_id'],
                    $item['good_unit_id'],
                    $item['packaging_unit_id'],
                    $item['partner_id'],
                    $item['good_quality_id'],
                    $item['owner_good_id'],
                ]);
            });

        $warehouseGoodData->each(function ($group, $key) {
            [$warehouseId, $vesselVoyageId, $goodId, $goodUnitId, $packagingUnitId, $partnerId, $goodQualityId, $ownerGoodId] = explode('|', $key);

            $totalWeight = $group->sum('netweight');
            $totalAmount = $group->sum('packaging_num');

            // Kiểm tra nếu WarehouseGood đã tồn tại
            $warehouseGood = WarehouseGood::where([
                'warehouse_id'       => $warehouseId,
                'w_vessel_voyage_id' => $vesselVoyageId,
                'good_id'            => $goodId,
                'good_unit_id'       => $goodUnitId,
                'packaging_unit_id'  => $packagingUnitId,
                'partner_id'         => $ownerGoodId,
                'good_quality_id'    => $goodQualityId,
            ])->first();

            if ($warehouseGood) {
                // Cộng thêm trọng lượng vào total_weight
                $warehouseGood->increment('total_weight', $totalWeight);
                $warehouseGood->increment('amount', $totalAmount);
            } else {
                // Tạo mới nếu chưa tồn tại
                $warehouseGood = WarehouseGood::create([
                    'warehouse_id'       => $warehouseId,
                    'w_vessel_voyage_id' => $vesselVoyageId,
                    'good_id'            => $goodId,
                    'good_unit_id'       => $goodUnitId,
                    'packaging_unit_id'  => $packagingUnitId,
                    'partner_id'         => $ownerGoodId,
                    'good_quality_id'    => $goodQualityId,
                    'total_weight'       => $totalWeight,
                    'amount'             => $totalAmount,
                ]);
            }
        });
    }

    public function validateImportWeighingSlip($data, $wTransportOrderId)
    {
        $dataFromRequest = collect($data);

        $wTransportOrder = WTransportOrder::with(['warehouse', 'wTransportOrderImportDetails', 'wTransportOrderImportDetails.good', 'wTransportOrderExportDetails', 'wTransportOrderExportDetails.warehouseGood'])->find($wTransportOrderId);

        if ($wTransportOrder->good_direction == 1) {
            return $this->validateImportGoodToWareHouse($dataFromRequest, $wTransportOrder);
        } else {
            return $this->validateExportGoodFromWareHouse($dataFromRequest, $wTransportOrder);
        }
    }

    public function validateExportGoodFromWareHouse($dataFromRequest, $wTransportOrder)
    {
        $success                      = true;
        $wTransportOrderExportDetails = $wTransportOrder->wTransportOrderExportDetails();

        $allowedGoods      = collect([]);
        $allowedOwnerGoods = $wTransportOrder->partner_id;

        $partnerOptionIds = $wTransportOrder->partnerOfShipOwnerWTransportOrderExport?->ids_ship_owner ?? '[]';
        $partnerOptionIds = json_decode($partnerOptionIds, true);
        $partners         = Partner::whereIn('id', [...$partnerOptionIds, $wTransportOrder->partner_id])->get();

        // Convert partner names to lowercase
        $existingPartners = $partners->keyBy(function ($item) {
            return mb_strtolower($item->company_name);
        });

        // Convert owner good names to lowercase
        $existingOwnerGoods = Partner::whereIn('company_name', $dataFromRequest->pluck('owner_good_name'))
            ->where('type', 'good_owner')
            ->get()
            ->keyBy(function ($item) {
                return mb_strtolower($item->company_name);
            });

        // Convert good names to lowercase
        $wTransportOrderExportDetails->each(function ($item) use (&$allowedGoods) {
            $allowedGoods[mb_strtolower($item->warehouseGood->good->name)] = $item->warehouseGood->good->id;
        });

        $allowInputDelivered = $wTransportOrder->is_allowed_to_enter_quantity == 1 || $wTransportOrder->is_allowed_to_enter_quantity == '1';

        $allowedVesselVoyages = $wTransportOrder->w_vessel_voyage_id;

        // Convert voyage numbers to lowercase
        $existingVesselVoyages = WVesselVoyage::whereIn('voyage_no', $dataFromRequest->pluck('vessel_voyage'))
            ->get()
            ->keyBy(function ($item) {
                return mb_strtolower($item->voyage_no);
            });

        // Convert slip numbers to lowercase
        $existingSlipsNumber = WWeighingSlip::whereIn('slip_number', $dataFromRequest->pluck('slip_number'))
            ->get()
            ->keyBy(function ($item) {
                return mb_strtolower($item->slip_number);
            });

        // Chuẩn bị nhóm hầm ngầm cho kế hoạch xuất theo good_id
        $exportDetails  = $wTransportOrder->wTransportOrderExportDetails()->get();
        $warehousePairs = $exportDetails->flatMap(function ($detail) {
            $ids = json_decode($detail->ids_underground_warehouse, true) ?: [];
            return collect($ids)->map(function ($id) use ($detail) {
                return ['good_id' => $detail->warehouseGood->good->id, 'warehouse_id' => (int) $id];
            });
        })->unique(function ($pair) {
            return $pair['good_id'] . '|' . $pair['warehouse_id'];
        })->values();

        $warehouseIds                        = $warehousePairs->pluck('warehouse_id')->unique()->toArray();
        $warehouses                          = UndergroundWarehouse::whereIn('id', $warehouseIds)->get()->keyBy('id');
        $existingExportUndergroundWarehouses = [];
        foreach ($warehousePairs as $pair) {
            $gid = $pair['good_id'];
            $wid = $pair['warehouse_id'];
            if (isset($warehouses[$wid])) {
                $existingExportUndergroundWarehouses[$gid][mb_strtolower($warehouses[$wid]->name)] = $wid;
            }
        }

        $validatedData = $dataFromRequest->map(function ($item) use ($allowedGoods, $allowedOwnerGoods, $existingPartners, $existingOwnerGoods, $existingVesselVoyages, $allowedVesselVoyages, $allowInputDelivered, $existingSlipsNumber, &$success, $existingExportUndergroundWarehouses, $wTransportOrder) {
            $reasons = [];

            // Convert input values to lowercase for comparison
            $goodName = mb_strtolower($item['good_name']);

            $item['bol'] = $wTransportOrder->declaration_number;

            $slipNumber      = mb_strtolower($item['slip_number']);
            $vesselVoyage    = mb_strtolower($item['vessel_voyage']);
            $partnerName     = mb_strtolower($item['partner_name']);
            $undergroundName = mb_strtolower($item['underground_name']);

            $dateIn  = Carbon::createFromFormat('Y-m-d H:i', $item['date_in']);
            $dateOut = Carbon::createFromFormat('Y-m-d H:i', $item['date_out']);

            if ($dateIn->gt($dateOut)) {
                $reasons[] = "Giờ vào phải nhỏ hơn hoặc bằng giờ ra";
            }

            if (! $allowedGoods->has($goodName)) {
                $reasons[] = "Hàng hoá '{$item['good_name']}' không tồn tại trong lệnh vận chuyển";
            } else {
                $item['good_id'] = $allowedGoods[$goodName];
            }

            if ($existingSlipsNumber->has($slipNumber)) {
                $reasons[] = "Số phiếu '{$item['slip_number']}' đã tồn tại";
            } else if (empty($slipNumber)) {
                $reasons[] = "Số phiếu không được để trống";
            }

            // Kiểm tra chuyến tàu
            if (! $existingVesselVoyages->has($vesselVoyage)) {
                $reasons[] = "Chuyến tàu '{$item['vessel_voyage']}' không tồn tại";
            } else {
                $item['w_vessel_voyage_id'] = $existingVesselVoyages[$vesselVoyage]->id;

                if ($item['w_vessel_voyage_id'] !== $allowedVesselVoyages) {
                    $reasons[] = "Chuyến tàu '{$item['vessel_voyage']}' không hợp lệ trong lệnh vận chuyển";
                }
            }

            if (!$partnerName) {
                $item['partner_id'] = $wTransportOrder->partner_id;
            } else {
                if (! $existingPartners->has($partnerName)) {
                    $reasons[] = "Đối tác '{$item['partner_name']}' không tồn tại trong lệnh vận chuyển";
                } else {
                    $item['partner_id'] = $existingPartners[$partnerName]->id;
                }
            }


            if (! $allowInputDelivered) {
                if ($item['delivered'] != 0) {
                    $reasons[] = "Kế hoạch không cho phép nhập khối lượng giao";
                }
            }

            $ownerGoodName = mb_strtolower($item['owner_good_name']);
            if (! $existingOwnerGoods->has($ownerGoodName)) {
                $reasons[] = "Chủ hàng hoá '{$item['owner_good_name']}' không tồn tại";
            } else {
                $item['owner_good_id'] = $existingOwnerGoods[$ownerGoodName]->id;
                if ($item['owner_good_id'] !== $allowedOwnerGoods) {
                    $reasons[] = "Chủ hàng hoá '{$item['owner_good_name']}' không hợp lệ trong lệnh vận chuyển";
                }
            }

            // Kiểm tra hầm ngầm theo hàng
            if (! empty($undergroundName)) {
                $goodId = $item['good_id'] ?? null;
                if (! isset($existingExportUndergroundWarehouses[$goodId][$undergroundName])) {
                    $reasons[] = "Hầm '{$item['underground_name']}' không tồn tại cho hàng '{$item['good_name']}'";
                } else {
                    $item['underground_warehouse_id'] = $existingExportUndergroundWarehouses[$goodId][$undergroundName];
                }
            }

            if (! empty($reasons)) {
                $item['status']  = 'invalid';
                $item['reasons'] = $reasons;
                $success         = false;
            } else {
                $item['status'] = 'valid';
            }

            return $item;
        });

        $validatedData = $validatedData->sortBy(function ($item) {
            return $item['status'] === 'invalid' ? 0 : 1;
        })->values();

        return [
            'success'       => $success,
            'validatedData' => $validatedData,
        ];
    }

    public function validateImportGoodToWareHouse($dataFromRequest, $wTransportOrder)
    {
        $success = true;
        // Convert good names to lowercase
        $allowedGoods = $wTransportOrder->wTransportOrderImportDetails
            ->pluck('good.name', 'good.id')
            ->mapWithKeys(function ($name, $id) {
                return [mb_strtolower($name) => $id];
            });

        $allowInputDelivered = $wTransportOrder->is_allowed_to_enter_quantity == 1 || $wTransportOrder->is_allowed_to_enter_quantity == '1';
        $allowedOwnerGoods   = $wTransportOrder->partner_id;

        // Convert slip numbers to lowercase
        $existingSlipsNumber = WWeighingSlip::whereIn('slip_number', $dataFromRequest->pluck('slip_number'))
            ->get()
            ->keyBy(function ($item) {
                return mb_strtolower($item->slip_number);
            });

        // Convert warehouse names to lowercase
        $existingWarehouses = Warehouse::whereIn('name', $dataFromRequest->pluck('warehouse_name'))
            ->get()
            ->keyBy(function ($item) {
                return mb_strtolower($item->name);
            });

        // Convert company names to lowercase
        $existingOwnerGoods = Partner::whereIn('company_name', $dataFromRequest->pluck('owner_good_name'))
            ->where('type', 'good_owner')
            ->get()
            ->keyBy(function ($item) {
                return mb_strtolower($item->company_name);
            });

        $allowedVesselVoyages = $wTransportOrder->w_vessel_voyage_id;

        // Convert voyage numbers to lowercase
        $existingVesselVoyages = WVesselVoyage::whereIn('voyage_no', $dataFromRequest->pluck('vessel_voyage'))
            ->get()
            ->keyBy(function ($item) {
                return mb_strtolower($item->voyage_no);
            });

        $partnerOptionIds = $wTransportOrder->partnerOfShipOwnerWTransportOrderExport?->ids_ship_owner ?? '[]';
        $partnerOptionIds = json_decode($partnerOptionIds, true);
        $partners         = Partner::whereIn('id', [...$partnerOptionIds, $wTransportOrder->partner_id])->get();

        // Convert partner names to lowercase
        $existingPartners = $partners->keyBy(function ($item) {
            return mb_strtolower($item->company_name);
        });

        // Chuẩn bị nhóm hầm ngầm cho kế hoạch nhập
        $importDetails  = $wTransportOrder->wTransportOrderImportDetails()->get();
        $warehousePairs = $importDetails->flatMap(function ($detail) {
            $ids = json_decode($detail->ids_underground_warehouse, true) ?: [];
            return collect($ids)->map(function ($id) use ($detail) {
                return ['good_id' => $detail->good_id, 'warehouse_id' => (int) $id];
            });
        })->unique(function ($pair) {
            return $pair['good_id'] . '|' . $pair['warehouse_id'];
        })->values();
        $warehouseIds                  = $warehousePairs->pluck('warehouse_id')->unique()->toArray();
        $warehouses                    = UndergroundWarehouse::whereIn('id', $warehouseIds)->get()->keyBy('id');
        $existingUndergroundWarehouses = [];
        foreach ($warehousePairs as $pair) {
            $gid = $pair['good_id'];
            $wid = $pair['warehouse_id'];
            if (isset($warehouses[$wid])) {
                $existingUndergroundWarehouses[$gid][mb_strtolower($warehouses[$wid]->name)] = $wid;
            }
        }

        $validatedData = $dataFromRequest->map(function ($item) use ($allowedGoods, &$success, $existingSlipsNumber, $existingWarehouses, $allowedOwnerGoods, $existingOwnerGoods, $existingVesselVoyages, $allowedVesselVoyages, $allowInputDelivered, $existingPartners, $wTransportOrder, $existingUndergroundWarehouses) {
            $reasons = [];

            // Convert input values to lowercase for comparison
            $goodName = mb_strtolower($item['good_name']);

            $item['bol'] = $wTransportOrder->declaration_number;

            $slipNumber      = mb_strtolower($item['slip_number']);
            $warehouseName   = mb_strtolower($item['warehouse_name']);
            $ownerGoodName   = mb_strtolower($item['owner_good_name']);
            $vesselVoyage    = mb_strtolower($item['vessel_voyage']);
            $partnerName     = mb_strtolower($item['partner_name']);
            $undergroundName = mb_strtolower($item['underground_name']);

            $dateIn  = Carbon::createFromFormat('Y-m-d H:i', $item['date_in']);
            $dateOut = Carbon::createFromFormat('Y-m-d H:i', $item['date_out']);

            if ($dateIn->gt($dateOut)) {
                $reasons[] = "Thời gian vào phải nhỏ hơn hoặc bằng thời gian ra";
            }
            // Kiểm tra hàng hoá
            if (! $allowedGoods->has($goodName)) {
                $reasons[] = "Hàng hoá '{$item['good_name']}' không tồn tại trong lệnh vận chuyển";
            } else {
                $item['good_id'] = $allowedGoods[$goodName];
            }

            // Kiểm tra số phiếu
            if ($existingSlipsNumber->has($slipNumber)) {
                $reasons[] = "Số phiếu '{$item['slip_number']}' đã tồn tại";
            } else if (empty($slipNumber)) {
                $reasons[] = "Số phiếu không được để trống";
            }

            // Kiểm tra kho
            if (! $existingWarehouses->has($warehouseName)) {
                $reasons[] = "Kho '{$item['warehouse_name']}' không tồn tại";
            }

            // Kiểm tra owner_good_name
            if (! $existingOwnerGoods->has($ownerGoodName)) {
                $reasons[] = "Chủ hàng hoá '{$item['owner_good_name']}' không tồn tại";
            } else {
                $item['owner_good_id'] = $existingOwnerGoods[$ownerGoodName]->id;

                if ($item['owner_good_id'] !== $allowedOwnerGoods) {
                    $reasons[] = "Chủ hàng hoá '{$item['owner_good_name']}' không hợp lệ trong lệnh vận chuyển";
                }
            }

            // Kiểm tra chuyến tàu
            if (! $existingVesselVoyages->has($vesselVoyage)) {
                $reasons[] = "Chuyến tàu '{$item['vessel_voyage']}' không tồn tại";
            } else {
                $item['w_vessel_voyage_id'] = $existingVesselVoyages[$vesselVoyage]->id;

                if ($item['w_vessel_voyage_id'] !== $allowedVesselVoyages) {
                    $reasons[] = "Chuyến tàu '{$item['vessel_voyage']}' không hợp lệ trong lệnh vận chuyển";
                }
            }

            if ($partnerName != '') {
                if (! $existingPartners->has($partnerName)) {
                    $reasons[] = "Đối tác '{$item['partner_name']}' không tồn tại trong lệnh vận chuyển";
                } else {
                    $item['partner_id'] = $existingPartners[$partnerName]->id;
                }
            } else {
                $item['partner_id'] = $wTransportOrder->partner_id;
            }

            if (! $allowInputDelivered) {
                if ($item['delivered'] != 0) {
                    $reasons[] = "Kế hoạch không cho phép nhập khối lượng giao";
                }
            }

            // Kiểm tra hầm ngầm theo hàng
            if (! empty($undergroundName)) {
                $goodId = $item['good_id'] ?? null;
                if (! isset($existingUndergroundWarehouses[$goodId][$undergroundName])) {
                    $reasons[] = "Hầm '{$item['underground_name']}' không tồn tại cho hàng '{$item['good_name']}'";
                } else {
                    $item['underground_warehouse_id'] = $existingUndergroundWarehouses[$goodId][$undergroundName];
                }
            }

            if (! empty($reasons)) {
                $item['status']  = 'invalid';
                $item['reasons'] = $reasons;
                $success         = false;
            } else {
                $item['status'] = 'valid';
            }

            return $item;
        });

        $validatedData = $validatedData->sortBy(function ($item) {
            return $item['status'] === 'invalid' ? 0 : 1;
        })->values();

        return [
            'success'       => $success,
            'validatedData' => $validatedData,
        ];
    }

    public function readDataFromExcelFile($file)
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $worksheet   = $spreadsheet->getActiveSheet();

        $data       = [];
        $highestRow = $worksheet->getHighestRow();

        for ($row = 3; $row <= $highestRow; $row++) {
            try {
                // Đọc dữ liệu từ từng ô
                $slip_number = $worksheet->getCell('B' . $row)->getValue();

                // Thay đổi: Đọc ngày cân vào (cột C) và ngày cân ra (cột E), bỏ qua cột D vì đã bị ẩn
                $date_in       = $worksheet->getCell('C' . $row)->getValue();
                $date_out      = $worksheet->getCell('E' . $row)->getValue();
                $ro            = $worksheet->getCell('F' . $row)->getValue();
                $car_plate     = $worksheet->getCell('G' . $row)->getValue();
                $goodName      = $worksheet->getCell('H' . $row)->getValue();
                $underground   = $worksheet->getCell('I' . $row)->getValue();
                $warehouseName = $worksheet->getCell('J' . $row)->getValue();
                $vesselVoyage  = $worksheet->getCell('K' . $row)->getValue();
                $wBargeName    = $worksheet->getCell('L' . $row)->getValue();
                $ownerGoodName = $worksheet->getCell('M' . $row)->getValue();
                $partnerName   = $worksheet->getCell('N' . $row)->getValue();

                $inWeight        = $worksheet->getCell('O' . $row)->getValue() ?? 0;
                $outWeight       = $worksheet->getCell('P' . $row)->getValue() ?? 0;
                $grossweight     = $inWeight - $outWeight;
                $packagingWeight = $worksheet->getCell('Q' . $row)->getValue() ?? 0;
                $packagingNum    = $worksheet->getCell('R' . $row)->getValue() ?? 0;
                $tareweight      = $packagingWeight * $packagingNum;
                $netweight       = $grossweight - $tareweight;

                $delivered        = $worksheet->getCell('S' . $row)->getValue() ?? 0;
                $weightDifference = $netweight - $delivered;

                // Xử lý và kiểm tra định dạng ngày
                // Thay đổi: Sử dụng định dạng 'Y-m-d H:i' cho cả ngày cân vào (cột C) và ngày cân ra (cột E)
                $date_in  = $this->validateAndFormatDate($worksheet, 'C', $row, 'ngày cân vào', 'Y-m-d H:i');
                $date_out = $this->validateAndFormatDate($worksheet, 'E', $row, 'ngày cân ra', 'Y-m-d H:i');

                // Lấy ngày cân từ ngày cân vào để sử dụng cho weighing_date
                $weighing_date = Carbon::parse($date_in)->format('Y-m-d');

                $data[] = [
                    'slip_number'       => $slip_number,
                    'weighing_date'     => $weighing_date,
                    'date_in'           => $date_in,
                    'date_out'          => $date_out,
                    'car_plate'         => $car_plate,
                    'ro'                => $ro,
                    'w_barge_name'      => $wBargeName,
                    'good_name'         => $goodName,
                    'underground_name'  => $underground,
                    'warehouse_name'    => $warehouseName,
                    'vessel_voyage'     => $vesselVoyage,
                    'owner_good_name'   => $ownerGoodName,
                    'partner_name'      => $partnerName,
                    'in_weight'         => $inWeight,
                    'out_weight'        => $outWeight,
                    'grossweight'       => $grossweight,
                    'tareweight'        => $tareweight,
                    'packaging_weight'  => $packagingWeight,
                    'packaging_num'     => $packagingNum,
                    'netweight'         => $netweight,
                    'delivered'         => $delivered,
                    'weight_difference' => $weightDifference,
                    'status'            => 'init',
                ];
            } catch (\Exception $e) {
                throw new CustomException(message: "Lỗi ở hàng {$row}: " . $e->getMessage());
            }
        }

        return $data;
    }

    private function validateAndFormatDate($worksheet, $column, $row, $fieldName, $format = 'Y-m-d')
    {
        $cellValue = $worksheet->getCell($column . $row)->getValue();

        if (Date::isDateTime($worksheet->getCell($column . $row))) {
            return Date::excelToDateTimeObject($cellValue)->format($format);
        }

        // Xử lý định dạng dựa trên format được yêu cầu
        $formatMessage = $format === 'Y-m-d' ? 'yyyy-mm-dd' : 'yyyy-mm-dd hh:mm';

        $parsedDate = \DateTime::createFromFormat($format, $cellValue);
        if (! $parsedDate || $parsedDate->format($format) !== $cellValue) {
            throw new CustomException(message: "Định dạng ngày không hợp lệ cho trường '{$fieldName}' ở hàng {$row}. Định dạng yêu cầu: {$formatMessage}.");
        }

        return $parsedDate->format($format);
    }

    private function procressCreateSubSlipsWithTransportOrderIsImport($wWeighingSlip, $request, $id)
    {
        $existingSubSlips = WWeighingSlip::where('parent_id', $id)->get();

        $warehouseGoodParent = WarehouseGood::where([
            'good_id'            => $wWeighingSlip->good_id,
            'warehouse_id'       => $wWeighingSlip->warehouse_id,
            'w_vessel_voyage_id' => $wWeighingSlip->w_vessel_voyage_id,
            'good_unit_id'       => $wWeighingSlip->good_unit_id,
            'packaging_unit_id'  => $wWeighingSlip->packaging_unit_id,
            'partner_id'         => $wWeighingSlip->partner_id,
            'good_quality_id'    => $wWeighingSlip->good_quality_id,
        ])->first();

        if ($existingSubSlips->count() > 0) {
            $existingSubSlips->each(function ($item) {
                $warehouseGood = WarehouseGood::where([
                    'good_id'            => $item->good_id,
                    'warehouse_id'       => $item->warehouse_id,
                    'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                    'good_unit_id'       => $item->good_unit_id,
                    'packaging_unit_id'  => $item->packaging_unit_id,
                    'partner_id'         => $item->partner_id,
                    'good_quality_id'    => $item->good_quality_id,
                ]);
                $warehouseGood->decrement('total_weight', $item->netweight);
                $warehouseGood->decrement('amount', $item->packaging_num);
                $item->forceDelete();
            });

            if ($warehouseGoodParent) {
                $warehouseGoodParent->increment('total_weight', $wWeighingSlip->netweight);
                $warehouseGoodParent->increment('amount', $wWeighingSlip->packaging_num);
            }
        }

        $subSlips    = $request->input('sub_slips', []);
        $subSlipData = [];

        foreach ($subSlips as $subSlip) {
            // dd($subSlip);
            $grossweight = $subSlip['in_weight'] - $subSlip['out_weight'];
            $tareweight  = $subSlip['packaging_weight'] * $subSlip['packaging_num'];
            $netweight   = $grossweight - $tareweight;

            $subSlipData[] = [
                'parent_id'                => $id,
                'slip_number'              => $subSlip['slip_number'],
                'weighing_date'            => $subSlip['weighing_date'] ? Carbon::parse($subSlip['weighing_date'])->format('Y-m-d H:i:s') : ($subSlip['date_in'] ? Carbon::parse($subSlip['date_in'])->format('Y-m-d H:i:s') : null),
                'date_in'                  => $subSlip['date_in'] ? Carbon::parse($subSlip['date_in'])->format('Y-m-d H:i:s') : null,
                'date_out'                 => $subSlip['date_out'] ? Carbon::parse($subSlip['date_out'])->format('Y-m-d H:i:s') : null,
                'packaging_num'            => $subSlip['packaging_num'],
                'packaging_weight'         => $subSlip['packaging_weight'],
                'in_weight'                => $subSlip['in_weight'],
                'out_weight'               => $subSlip['out_weight'],
                'delivered'                => $subSlip['delivered'] ?? 0,
                'car_plate'                => $subSlip['car_plate'] ?? $wWeighingSlip->car_plate,
                'created_at'               => now(),
                'updated_at'               => now(),
                'grossweight'              => $grossweight,
                'tareweight'               => $tareweight,
                'netweight'                => $netweight,
                'good_id'                  => $subSlip['good_id'] ?? $wWeighingSlip->good_id,
                'warehouse_id'             => $wWeighingSlip->warehouse_id,
                'w_vessel_voyage_id'       => $wWeighingSlip->w_vessel_voyage_id,
                'w_transport_order_id'     => $wWeighingSlip->w_transport_order_id,
                'weighing_staff_id'        => auth()->user()->staff_id,
                'good_unit_id'             => $wWeighingSlip->good_unit_id,
                'packaging_unit_id'        => $wWeighingSlip->packaging_unit_id,
                'good_quality_id'          => $wWeighingSlip->good_quality_id,
                'owner_good_id'            => $wWeighingSlip->owner_good_id,
                'partner_id'               => $subSlip['partner_id'] ?? $wWeighingSlip->partner_id,
                'underground_warehouse_id' => $wWeighingSlip?->underground_warehouse_id,
            ];
        }

        WWeighingSlip::insert($subSlipData);

        $warehouseGoodParent->decrement('total_weight', $wWeighingSlip->netweight);
        $warehouseGoodParent->decrement('amount', $wWeighingSlip->packaging_num);

        $this->incrementWarehouseGood(collect($subSlipData));

        return $subSlipData;
    }

    private function procressCreateSubSlipsWithTransportOrderIsExport($wWeighingSlip, $request, $id)
    {
        $existingSubSlips = WWeighingSlip::where('parent_id', $id)->get();

        $warehouseGoodParent = WarehouseGood::where([
            'good_id'            => $wWeighingSlip->good_id,
            'warehouse_id'       => $wWeighingSlip->warehouse_id,
            'w_vessel_voyage_id' => $wWeighingSlip->w_vessel_voyage_id,
            'good_unit_id'       => $wWeighingSlip->good_unit_id,
            'packaging_unit_id'  => $wWeighingSlip->packaging_unit_id,
            'partner_id'         => $wWeighingSlip->partner_id,
            'good_quality_id'    => $wWeighingSlip->good_quality_id,
        ])->first();

        if ($existingSubSlips->count() > 0) {
            $existingSubSlips->each(function ($item) {
                $warehouseGood = WarehouseGood::where([
                    'good_id'            => $item->good_id,
                    'warehouse_id'       => $item->warehouse_id,
                    'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                    'good_unit_id'       => $item->good_unit_id,
                    'packaging_unit_id'  => $item->packaging_unit_id,
                    'partner_id'         => $item->partner_id,
                    'good_quality_id'    => $item->good_quality_id,
                ]);
                $warehouseGood->increment('total_weight', $item->netweight);
                $warehouseGood->increment('amount', $item->packaging_num);
                $item->forceDelete();
            });

            if ($warehouseGoodParent) {
                $warehouseGoodParent->decrement('total_weight', $wWeighingSlip->netweight);
                $warehouseGoodParent->decrement('amount', $wWeighingSlip->packaging_num);
            }
        }

        $subSlips    = $request->get('sub_slips', []);
        $subSlipData = [];

        foreach ($subSlips as $subSlip) {
            $grossweight = $subSlip['in_weight'] - $subSlip['out_weight'];
            $tareweight  = $subSlip['packaging_weight'] * $subSlip['packaging_num'];
            $netweight   = $grossweight - $tareweight;

            $subSlipData[] = [
                'parent_id'                => $id,
                'slip_number'              => $subSlip['slip_number'],
                'weighing_date'            => $subSlip['weighing_date'] ? Carbon::parse($subSlip['weighing_date'])->format('Y-m-d H:i:s') : ($subSlip['date_in'] ? Carbon::parse($subSlip['date_in'])->format('Y-m-d H:i:s') : null),
                'date_in'                  => $subSlip['date_in'] ? Carbon::parse($subSlip['date_in'])->format('Y-m-d H:i:s') : null,
                'date_out'                 => $subSlip['date_out'] ? Carbon::parse($subSlip['date_out'])->format('Y-m-d H:i:s') : null,
                'packaging_num'            => $subSlip['packaging_num'],
                'packaging_weight'         => $subSlip['packaging_weight'],
                'in_weight'                => $subSlip['in_weight'],
                'out_weight'               => $subSlip['out_weight'],
                'delivered'                => $subSlip['delivered'] ?? 0,
                'car_plate'                => $subSlip['car_plate'] ?? $wWeighingSlip->car_plate,
                'created_at'               => now(),
                'updated_at'               => now(),
                'grossweight'              => $grossweight,
                'tareweight'               => $tareweight,
                'netweight'                => $netweight,
                'good_id'                  => $subSlip['good_id'] ?? $wWeighingSlip->good_id,
                'warehouse_id'             => $wWeighingSlip->warehouse_id,
                'w_vessel_voyage_id'       => $wWeighingSlip->w_vessel_voyage_id,
                'w_transport_order_id'     => $wWeighingSlip->w_transport_order_id,
                'weighing_staff_id'        => auth()->user()->staff_id,
                'good_unit_id'             => $wWeighingSlip->good_unit_id,
                'packaging_unit_id'        => $wWeighingSlip->packaging_unit_id,
                'good_quality_id'          => $wWeighingSlip->good_quality_id,
                'owner_good_id'            => $wWeighingSlip->owner_good_id,
                'partner_id'               => $subSlip['partner_id'] ?? $wWeighingSlip->partner_id,
                'underground_warehouse_id' => $wWeighingSlip?->underground_warehouse_id,
            ];
        }

        WWeighingSlip::insert($subSlipData);

        $this->decrementWarehouseGood(collect($subSlipData));

        $warehouseGoodParent->increment('total_weight', $wWeighingSlip->netweight);
        $warehouseGoodParent->increment('amount', $wWeighingSlip->packaging_num);

        return $subSlipData;
    }

    public function createSubSlips($request, $id)
    {
        $wWeighingSlip = WWeighingSlip::find($id);

        $wTransportOrder = WTransportOrder::find($wWeighingSlip->w_transport_order_id);

        if (! $wWeighingSlip) {
            throw new Exception('Phiếu cân cha không tồn tại.');
        }

        try {
            DB::beginTransaction();

            $subSlipData = [];
            if ($wTransportOrder->good_direction == 1) {
                $subSlipData = $this->procressCreateSubSlipsWithTransportOrderIsImport($wWeighingSlip, $request, $id);
            } else {
                $subSlipData = $this->procressCreateSubSlipsWithTransportOrderIsExport($wWeighingSlip, $request, $id);
            }

            // Cập nhật trạng thái xác nhận cho yêu cầu tách phiếu cân
            $weighingSlipRequest = WeighingSlipRequest::where('weighing_slip_id', $id)
                ->where('request_type', '2') // Tách phiếu cân
                ->where('status', '0') // Yêu cầu
                ->first();

            if ($weighingSlipRequest) {
                $this->weighingSlipRequestService->approveRequest(
                    $weighingSlipRequest->id,
                    Auth::id()
                );
            }

            DB::commit();

            return [
                'message'   => 'Các phiếu cân con đã được tạo thành công.',
                'sub_slips' => $subSlipData,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteAllSubSlips(int $id): bool
    {
        try {
            DB::beginTransaction();

            $record          = $this->wWeighingSlipRepos->getSingleObject($id, withs: ['subSlips'])->first();
            $wTransportOrder = WTransportOrder::find($record->w_transport_order_id);

            if (! $record) {
                throw new RecordIsNotFoundException();
            }

            $existingSubSlips = $record->subSlips()->get();
            $deletedCount = 0;

            if ($existingSubSlips->count() > 0) {
                if ($wTransportOrder->good_direction == 1) {
                    $existingSubSlips->each(function ($item) use (&$deletedCount) {
                        $warehouseGood = WarehouseGood::where([
                            'good_id'            => $item->good_id,
                            'warehouse_id'       => $item->warehouse_id,
                            'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                            'good_unit_id'       => $item->good_unit_id,
                            'packaging_unit_id'  => $item->packaging_unit_id,
                            'partner_id'         => $item->partner_id,
                            'good_quality_id'    => $item->good_quality_id,
                        ]);
                        $warehouseGood->decrement('total_weight', $item->netweight);
                        $warehouseGood->decrement('amount', $item->packaging_num);
                        $item->forceDelete();
                        $deletedCount++;
                    });
                } else {
                    $existingSubSlips->each(function ($item) use (&$deletedCount) {
                        $warehouseGood = WarehouseGood::where([
                            'good_id'            => $item->good_id,
                            'warehouse_id'       => $item->warehouse_id,
                            'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                            'good_unit_id'       => $item->good_unit_id,
                            'packaging_unit_id'  => $item->packaging_unit_id,
                            'partner_id'         => $item->partner_id,
                            'good_quality_id'    => $item->good_quality_id,
                        ]);
                        $warehouseGood->increment('total_weight', $item->netweight);
                        $warehouseGood->increment('amount', $item->packaging_num);
                        $item->forceDelete();
                        $deletedCount++;
                    });
                }
            }

            // 2. Cập nhật lại trạng thái của WeighingSlipRequest
            $weighingSlipRequest = WeighingSlipRequest::where('weighing_slip_id', $id)
                ->where('request_type', '2') // Tách phiếu cân
                ->where('status', '1') // Đã xác nhận
                ->first();

            if ($weighingSlipRequest) {
                $weighingSlipRequest->update([
                    'status' => '0', // Trở về trạng thái Yêu cầu
                    'approved_by' => null,
                    'approved_at' => null,
                ]);
            }

            // 3. Ghi log lịch sử
            Log::channel('weighing_slip')->info('Cancel split weighing slip', [
                'weighing_slip_id' => $id,
                'user_id' => Auth::id(),
                'deleted_sub_slips_count' => $deletedCount,
                'timestamp' => Carbon::now(),
            ]);

            // 4. Gửi thông báo (có thể implement sau)
            // Notification::send(...);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Cancel split weighing slip and update request status
     *
     * @param int $id
     * @return bool
     */
    public function cancelSplitWeighingSlip(int $id): bool
    {
        try {
            DB::beginTransaction();

            // 1. Xóa tất cả sub slips (tương tự deleteAllSubSlips)
            $record          = $this->wWeighingSlipRepos->getSingleObject($id, withs: ['subSlips'])->first();
            $wTransportOrder = WTransportOrder::find($record->w_transport_order_id);

            if (!$record) {
                throw new RecordIsNotFoundException();
            }

            $existingSubSlips = $record->subSlips()->get();
            $deletedCount = 0;

            if ($existingSubSlips->count() > 0) {
                if ($wTransportOrder->good_direction == 1) {
                    $existingSubSlips->each(function ($item) use (&$deletedCount) {
                        $warehouseGood = WarehouseGood::where([
                            'good_id'            => $item->good_id,
                            'warehouse_id'       => $item->warehouse_id,
                            'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                            'good_unit_id'       => $item->good_unit_id,
                            'packaging_unit_id'  => $item->packaging_unit_id,
                            'partner_id'         => $item->partner_id,
                            'good_quality_id'    => $item->good_quality_id,
                        ]);
                        $warehouseGood->decrement('total_weight', $item->netweight);
                        $warehouseGood->decrement('amount', $item->packaging_num);
                        $item->forceDelete();
                        $deletedCount++;
                    });
                } else {
                    $existingSubSlips->each(function ($item) use (&$deletedCount) {
                        $warehouseGood = WarehouseGood::where([
                            'good_id'            => $item->good_id,
                            'warehouse_id'       => $item->warehouse_id,
                            'w_vessel_voyage_id' => $item->w_vessel_voyage_id,
                            'good_unit_id'       => $item->good_unit_id,
                            'packaging_unit_id'  => $item->packaging_unit_id,
                            'partner_id'         => $item->partner_id,
                            'good_quality_id'    => $item->good_quality_id,
                        ]);
                        $warehouseGood->increment('total_weight', $item->netweight);
                        $warehouseGood->increment('amount', $item->packaging_num);
                        $item->forceDelete();
                        $deletedCount++;
                    });
                }
            }

            // 2. Cập nhật lại trạng thái của WeighingSlipRequest
            $weighingSlipRequest = WeighingSlipRequest::where('weighing_slip_id', $id)
                ->where('request_type', '2') // Tách phiếu cân
                ->where('status', '1') // Đã xác nhận
                ->first();

            if ($weighingSlipRequest) {
                $weighingSlipRequest->update([
                    'status' => '2', // Chuyển sang trạng thái Không xác nhận
                    'approved_by' => null,
                    'approved_at' => null,
                ]);
            }

            // 3. Ghi log lịch sử
            Log::channel('weighing_slip')->info('Cancel split weighing slip', [
                'weighing_slip_id' => $id,
                'user_id' => Auth::id(),
                'deleted_sub_slips_count' => $deletedCount,
                'timestamp' => Carbon::now(),
            ]);

            // 4. Gửi thông báo (có thể implement sau)
            // Notification::send(...);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error canceling split weighing slip: ' . $e->getMessage(), [
                'weighing_slip_id' => $id,
                'user_id' => Auth::id(),
            ]);
            throw $e;
        }
    }

    public function inventoryInOutLog(Request $request): array
    {
        $record = $this->wWeighingSlipRepos->inventoryInOutLog($request);
        return $record;
    }
}
