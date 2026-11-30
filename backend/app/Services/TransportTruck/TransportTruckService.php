<?php

namespace App\Services\TransportTruck;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Models\TransportTruck;
use App\Models\ScheduleBl;
use App\Models\TransportSchedule;
use App\Helpers\Enums\ErrorCodes;
use App\Models\Partner;
use App\Repositories\TransportTruck\ITransportTruckRepository;
use App\Repositories\TransportScheduleDetail\ITransportScheduleDetailRepository;
use App\Repositories\WarehouseGood\IWarehouseGoodRepository;
use App\Repositories\GoodUnit\IGoodUnitRepository;
use App\Exceptions\Business\RegisterTransportTruckFailed;
use Carbon\Carbon;


use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransportTruckService extends \App\Services\BaseService implements ITransportTruckService
{
    public function __construct(
        private ITransportTruckRepository $repos,
        private ITransportScheduleDetailRepository $transportScheduleDetailRepos,
        private IWarehouseGoodRepository $warehouseGoodRepos,
        private IGoodUnitRepository $goodUnitRepos,
    ) {
        $this->repos = $repos;
        $this->transportScheduleDetailRepos = $transportScheduleDetailRepos;
        $this->warehouseGoodRepos = $warehouseGoodRepos;
        $this->goodUnitRepos = $goodUnitRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return TransportTruck
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): TransportTruck
    {
        try {
            $query = $this->repos->queryOnAField(['id', $id]);
            $query = $this->repos->with($withs, $query);
            $record = $query->first();
            if (!is_null($record))
                return $record;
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
     * @return Collection<int,TransportTruck>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['car_plate'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['car_plate']);
                $query = $this->repos->queryOnAField(["upper(car_plate)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], positionalBindings: ['car_plate' => $param]);
            }

            if (isset($rawConditions['transport_schedule_id'])) {
                $query = $this->repos->queryOnAField(['transport_schedule_id', '=', $rawConditions['transport_schedule_id']], $query);
            }

            if (isset($rawConditions['good_owner_id'])) {
                $query = $this->repos->queryOnAField(['good_owner_id', '=', $rawConditions['good_owner_id']], $query);
            }

            if (isset($rawConditions['operator_status'])) {
                $query = $this->repos->queryOnAField(['operator_status', '=', $rawConditions['operator_status']], $query);
            }

            if (isset($rawConditions['schedule_bl_id'])) {
                $goodOwnerId = ScheduleBl::find($rawConditions['schedule_bl_id'])->good_owner_id;
                $query = $this->repos->queryOnAField(['good_owner_id', '=',  $goodOwnerId], $query);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->repos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->repos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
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
     * @return TransportTruck
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): TransportTruck
    {
        DB::beginTransaction();
        try {
            $fromDate = Carbon::parse($param['date_range'][0])->setTimezone('Asia/Ho_Chi_Minh');
            $toDate = Carbon::parse($param['date_range'][1])->setTimezone('Asia/Ho_Chi_Minh');

            $transportTruckData = [
                'transport_schedule_id' => $param['transport_schedule_id'],
                'good_owner_id' => $param['good_owner_id'],
                'car_plate' => $param['car_plate'],
                'driver_name' => $param['driver_name'],
                'reg_quantity' => (int) $param['reg_quantity'],
                'pickup_count' => $param['pickup_count'],
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'weighing_id' => $param['weighing_id'],
                'note' => '',
            ];

            if (isset($param['warehouse_name'])) {
                $transportTruckData['warehouse_name'] = $param['warehouse_name'];
            }

            if (isset($param['driver_phone'])) {
                $transportTruckData['driver_phone'] = $param['driver_phone'];
            }

            if (isset($param['driver_id'])) {
                $transportTruckData['driver_id'] = $param['driver_id'];
            }

            if (isset($param['maximum_load'])) {
                $transportTruckData['maximum_load'] = $param['maximum_load'];
            }

            if (isset($param['note'])) {
                $transportTruckData['note'] = $param['note'];
            }

            if (isset($param['mooc_no'])) {
                $transportTruckData['mooc_no'] = $param['mooc_no'];
            }
            # Create
            $record = $this->repos->create($transportTruckData, $commandMetaInfo);
            DB::commit();
            # Return
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            if ($e->getCode() == ErrorCodes::ERR_DUPLICATE_CAR_PLATE) {
                throw new RegisterTransportTruckFailed(ErrorCodes::ERR_DUPLICATE_CAR_PLATE, 'The car plate must be unique within the transport schedule.');
            } elseif ($e->getCode() == ErrorCodes::ERR_DUPLICATE_MOOC_NO) {
                throw new RegisterTransportTruckFailed(ErrorCodes::ERR_DUPLICATE_MOOC_NO, 'The mooc no must be unique within the transport schedule.');
            } else {
                throw new CannotSaveToDBException(
                    message: 'create: ' . json_encode(['param' => $param]),
                    previous: $e
                );
            }
        }
    }

    /**
     * @param int $id
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return TransportTruck
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): TransportTruck
    {
        DB::beginTransaction();
        try {
            $record = $this->repos->getSingleObject($id)->first();

            $fromDate = Carbon::parse($param['date_range'][0])->setTimezone('Asia/Ho_Chi_Minh');
            $toDate = Carbon::parse($param['date_range'][1])->setTimezone('Asia/Ho_Chi_Minh');

            if (isset($param['date_range'])) {
                $param['from_date'] = $fromDate;
                $param['to_date'] = $toDate;
            }

            if (empty($record))
                throw new RecordIsNotFoundException();
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);
            $record = $this->repos->update($param, $commandMetaInfo);
            DB::commit();
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            if ($e->getCode() == ErrorCodes::ERR_DUPLICATE_CAR_PLATE) {
                throw new RegisterTransportTruckFailed(ErrorCodes::ERR_DUPLICATE_CAR_PLATE, 'The car plate must be unique within the transport schedule.');
            } elseif ($e->getCode() == ErrorCodes::ERR_DUPLICATE_MOOC_NO) {
                throw new RegisterTransportTruckFailed(ErrorCodes::ERR_DUPLICATE_MOOC_NO, 'The mooc no must be unique within the transport schedule.');
            } else {
                throw new CannotUpdateDBException(
                    message: 'update: ' . $e->getMessage(),
                    previous: $e
                );
            }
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
            if ($record->total_picked_up_quantity > 0) {
                throw new RegisterTransportTruckFailed(ErrorCodes::ERR_TRANSPORT_TRUCK_IS_OPERATING, 'Transport truck has been operated and can not be deleted');
            }
            if (empty($record))
                throw new RecordIsNotFoundException();
            $result = $this->repos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            if ($ex->getCode() == ErrorCodes::ERR_TRANSPORT_TRUCK_IS_OPERATING) {
                throw new RegisterTransportTruckFailed(ErrorCodes::ERR_TRANSPORT_TRUCK_IS_OPERATING, 'Transport truck has been operated and can not be deleted');
            } else {
                throw new CannotDeleteDBException(
                    message: 'update: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
                    previous: $ex
                );
            }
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

    public function getGoodOwnerOptionsByTransportScheduleId($transportScheduleId)
    {
        $transportSchedule = TransportSchedule::with('scheduleBl')->find($transportScheduleId);

        $goodOwnerOptions = collect([]);

        $transportSchedule->scheduleBl->each(function ($scheduleBl) use ($goodOwnerOptions) {
            $goodOwnerOptions->push([
                'value' => $scheduleBl->goodOwner->id,
                'label' => $scheduleBl->goodOwner->company_name,
            ]);
        });

        return $goodOwnerOptions->unique('value')->values();
    }

    public function getCustomerOptionsByGoodOwnerId($goodOwnerId)
    {

        $customers = Partner::where('parent_id', $goodOwnerId)->get();

        $customerOptions = collect([]);

        $customers->each(function ($customer) use ($customerOptions) {
            $customerOptions->push([
                'value' => $customer->id,
                'label' => $customer->company_name,
            ]);
        });

        return $customerOptions->unique('value')->values();
    }
    public function getGoodOwnersByTransportScheduleId($transportScheduleId)
    {
        $transportSchedule = TransportSchedule::with('scheduleBl.goodOwner')->find($transportScheduleId);

        //Find all good owner in transport schedule
        $goodOwners = collect([]);
        foreach ($transportSchedule->scheduleBl as $bl) {
            $goodOwners->push($bl->goodOwner);
        }
        $goodOwners = $goodOwners->unique('id')->values();
        foreach ($goodOwners as $goodOwner) {
            $totalTransportTrucks = 0;
            $totalPickupCounts = 0;
            $totalRegQuantity = 0;

            $goodOwner['transport_trucks'] = TransportTruck::where('transport_schedule_id', $transportScheduleId)
                ->where('good_owner_id',  $goodOwner->id)
                ->where('operator_status', 1)
                ->get();

            $goodOwner['transport_schedule_name'] = $transportSchedule->name;
            $goodOwner['transport_schedule_id'] = $transportSchedule->id;
            // Thông tin đăng ký
            $goodOwner['total_of_transport_trucks'] = count($goodOwner['transport_trucks']);
            $goodOwner['total_pickup_counts'] = $goodOwner['transport_trucks']->sum('pickup_count');
            $goodOwner['total_reg_quantitys'] =  $goodOwner['transport_trucks']->sum('reg_quantity');
            // Thông tin đã lấy
            $count = $goodOwner['transport_trucks']->filter(function ($truck) {
                return $truck['total_picked_up_quantity'] > 0;
            })->count();
            $goodOwner['total_of_transport_trucks_operated'] = $count;
            $goodOwner['total_pickup_counts_operated'] = $goodOwner['transport_trucks']->sum('total_picked_up_count');
            $goodOwner['total_reg_quantitys_operated'] =  $goodOwner['transport_trucks']->sum('total_picked_up_quantity');
        }
        return $goodOwners;
    }


    public function enableTransportTruckOperatorStatus($transportTruckId)
    {
        $transportTruck = TransportTruck::find($transportTruckId);
        $operatorStatus = 1;
        if ($transportTruck->operator_status == 1) {
            $operatorStatus = 0;
        }
        $record = $this->repos->enableTransportTruckOperatorStatus($transportTruckId, $operatorStatus);
        return $record;
    }
}
