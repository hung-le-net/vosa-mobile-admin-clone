<?php

namespace App\Services\WTransportOrder;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\WTransportOrderState;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Models\PartnerOfShipOwnerWTransportOrderExport;
use App\Models\WTransportOrder;
use App\Repositories\WTransportOrder\IWTransportOrderRepository;
use App\Repositories\WTransportOrderLog\IWTransportOrderLogRepository;
use App\Services\BaseService;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class WTransportOrderService extends BaseService implements IWTransportOrderService
{
    public function __construct(
        private IWTransportOrderRepository $repos,
        private IWTransportOrderLogRepository $wTransportOrderLogRepository
    ) {
        $this->repos = $repos;
        $this->wTransportOrderLogRepository = $wTransportOrderLogRepository;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return Good
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WTransportOrder
    {
        try {
            $query = $this->repos->queryOnAField(['id', $id]);
            $query = $this->repos->with($withs, $query);
            $record = $query->first();
            if (!is_null($record)) {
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

    /**
     * Search list of items
     *
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection<int,WTransportOrder>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['id'])) {
                $query = $this->repos->queryOnAField(['id', $rawConditions['id']], $query);
            }

            if (isset($rawConditions['name'])) {
                $query->where('name', 'like', '%' . $rawConditions['name'] . '%');
            }

            if (isset($rawConditions['warehouse_name']) && !empty($rawConditions['warehouse_name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['warehouse_name']);
                $query = $this->repos->searchWarehouseName($param, $query);
            }

            if (isset($rawConditions['vessel_voyage_no']) && !empty($rawConditions['vessel_voyage_no'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['vessel_voyage_no']);
                $query = $this->repos->searchVesselVoyageNo($param, $query);
            }

            if (isset($rawConditions['partner_name']) && !empty($rawConditions['partner_name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['partner_name']);
                $query = $this->repos->searchPartnerName($param, $query);
            }

            if (isset($rawConditions['state'])) {
                $query = $this->repos->queryOnAField(['state', '=', $rawConditions['state']], $query);
            }

            if (isset($rawConditions['good_direction'])) {
                $query = $this->repos->queryOnAField(['good_direction', '=', $rawConditions['good_direction']], $query);
            }

            if (isset($rawConditions['order_code'])) {
                $query->where('order_code', 'like', '%' . $rawConditions['order_code'] . '%');
            }

            if (isset($rawConditions['vessel_id']) && !empty($rawConditions['vessel_id'])) {
                $query = $this->repos->searchByVesselId($rawConditions['vessel_id'], $query);
            }

            if (isset($rawConditions['is_change'])) {
                Log::info('is_change: ' . $rawConditions['is_change']);
                $query = $this->repos->queryOnAField(['is_change', '=', $rawConditions['is_change']], $query);
            }

            $query = $this->repos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->repos->sort($query, $sort)->get();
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
     * @return WTransportOrder
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WTransportOrder
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->repos->create($param, $commandMetaInfo);
            if (!empty($param['partnerOfshipOwner'])) {
                PartnerOfShipOwnerWTransportOrderExport::create([
                    'id_w_transport_order' => $record->id,
                    'ids_ship_owner' => json_encode(
                        is_array($param['partnerOfshipOwner'])
                            ? $param['partnerOfshipOwner']
                            : [$param['partnerOfshipOwner']]
                    )
                ]);
            }

            // Sync w_barges
            if (isset($param['ids_w_barge']) && is_array($param['ids_w_barge'])) {
                $record->wBarges()->sync($param['ids_w_barge']);
            }

            DB::commit();
            #2 Return
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotSaveToDBException(
                message: 'create: ' . json_encode(['param' => $param]),
                previous: $e
            );
        }
    }

    /**
     * @param int $id
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return TransportSchedule
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WTransportOrder
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->repos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->repos->update($param, $commandMetaInfo);
            if (isset($param['log_date'])) {
                $this->wTransportOrderLogRepository->createLog('UPDATE_STATE', $id, $param['state'], $param['log_date']);
            }

            if (isset($param['state']) && $param['state'] == WTransportOrderState::STATE_COMPLETED) {
                $record->date_finish = now();
                $record->save();
            }

            if (isset($param['partnerOfshipOwner'])) {
                if (json_encode($param['partnerOfshipOwner']) == "[null]") {
                    $param['partnerOfshipOwner'] = [];
                    $find = PartnerOfShipOwnerWTransportOrderExport::where('id_w_transport_order', $id)->count();
                    if ($find > 0) {
                        PartnerOfShipOwnerWTransportOrderExport::where('id_w_transport_order', $id)->delete();
                    }
                } else {
                    PartnerOfShipOwnerWTransportOrderExport::where('id_w_transport_order', $id)->delete();
                    PartnerOfShipOwnerWTransportOrderExport::create([
                        'id_w_transport_order' => $record->id,
                        'ids_ship_owner' => json_encode($param['partnerOfshipOwner'])
                    ]);
                }
            }

            // Sync w_barges
            if (isset($param['ids_w_barge'])) {
                if (is_array($param['ids_w_barge'])) {
                    $record->wBarges()->sync($param['ids_w_barge']);
                } else {
                    $record->wBarges()->detach();
                }
            }

            DB::commit();
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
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
            $record = $this->repos->getSingleObject($id)->first();
            // if ($record->voyageBargeDetail()) {
            //     throw new CannotDeleteDBException();
            // }
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            $result = $this->repos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            // GoodUnit::where('good_id', $id)->delete();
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

    public function getListAsOption($request)
    {
        return $this->repos->getListAsOption($request);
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
            $result = $this->repos->forceDelete(id: $id);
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
            $result = $this->repos->restore(id: $id, meta: $commandMetaInfo);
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

    public function reportImportExportWweightingSlip($request)
    {
        return $this->repos->reportImportExportWweightingSlip($request);
    }

    public function searchVesselVoyageNum($search)
    {
        return $this->repos->searchVesselVoyageNum($search);
    }
}
