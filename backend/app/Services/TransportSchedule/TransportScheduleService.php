<?php

namespace App\Services\TransportSchedule;

use Exception;
use Throwable;
use App\Models\VoyageBarge;
use App\DataResources\SortInfo;
use App\Helpers\Common\MetaInfo;
use App\Models\TransportSchedule;
use App\Models\VoyageBargeDetail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Helpers\Utils\StringHelper;
use App\Helpers\Filters\BasicFilter;
use App\DataResources\PaginationInfo;
use App\Models\VoyageBargeDetailCustomer;
use App\Repositories\User\IUserRepository;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Helpers\Enums\TransportScheduleStatus;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Repositories\ScheduleBl\IScheduleBlRepository;
use App\Services\DevicePosition\IDevicePositionService;
use App\Repositories\VoyageBarge\IVoyageBargeRepository;
use App\Repositories\SchedulePort\ISchedulePortRepository;
use App\Repositories\VesselVoyage\IVesselVoyageRepository;
use App\Repositories\DevicePosition\IDevicePositionRepository;
use App\Repositories\DeviceOperation\IDeviceOperationRepository;
use App\Repositories\TransportSchedule\ITransportScheduleRepository;
use App\Repositories\VoyageBargeDetail\IVoyageBargeDetailRepository;
use App\Repositories\TransportScheduleDetail\ITransportScheduleDetailRepository;

class TransportScheduleService extends \App\Services\BaseService implements ITransportScheduleService
{
    public function __construct(
        private ITransportScheduleRepository $repos,
        private IVesselVoyageRepository $vesselVoyageRepo,
        private IDeviceOperationRepository $deviceOperationRepo,
        private IScheduleBlRepository $scheduleBlRepo,
        private IUserRepository $userRepo,
        private ITransportScheduleRepository $transportScheduleRepo,
        private ITransportScheduleDetailRepository $transportScheduleDetailRepo,
        private ISchedulePortRepository $schedulePortRepo,
        private IVoyageBargeRepository $voyageBargeRepo,
        private IDevicePositionRepository $devicePositionRepo,
        private IDevicePositionService $devicePositionService,
        private IVoyageBargeDetailRepository $voyageBargeDetailRepo,
    ) {
        $this->repos = $repos;
        $this->vesselVoyageRepo = $vesselVoyageRepo;
        $this->deviceOperationRepo = $deviceOperationRepo;
        $this->scheduleBlRepo = $scheduleBlRepo;
        $this->userRepo = $userRepo;
        $this->transportScheduleRepo = $transportScheduleRepo;
        $this->transportScheduleDetailRepo = $transportScheduleDetailRepo;
        $this->schedulePortRepo = $schedulePortRepo;
        $this->devicePositionRepo = $devicePositionRepo;
        $this->devicePositionService = $devicePositionService;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return TransportSchedule
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): TransportSchedule
    {
        try {
            $query = $this->repos->queryOnAField(['id', $id]);
            $this->devicePositionService->updateDevicePosition();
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
     * @return Collection<int,TransportSchedule>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->repos->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['name' => $param]);
            }
            if (isset($rawConditions['id'])) {
                $query = $this->repos->queryOnAField(['id', '=', $rawConditions['id']], $query);
            }

            if (isset($rawConditions['transport_schedule_uid'])) {
                $query = $this->repos->queryOnAField(['uid', $rawConditions['transport_schedule_uid']], $query);
            }

            if (isset($rawConditions['vessel_name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['vessel_name']);
                $query = $this->repos->searchVesselName($query, $param);
            }

            if (isset($rawConditions['vessel_id'])) {
                $query = $this->repos->searchVesselId($query, $rawConditions['vessel_id']);
            }

            if (isset($rawConditions['good_direction'])) {
                $query = $this->repos->queryOnAField(['good_direction', $rawConditions['good_direction']]);
            }
            if (isset($rawConditions['status'])) {
                $query = $this->repos->queryOnAField(['status', '=', $rawConditions['status']], $query);
            }

            if (isset($rawConditions['status_process'])) {
                $query = $this->repos->queryOnAField(['status_process', '=', $rawConditions['status_process']], $query);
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
     * @return TransportSchedule
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): TransportSchedule
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->repos->create($param, $commandMetaInfo);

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
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): TransportSchedule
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
            $transportSchedule = $this->repos->getSingleObject($id)->first();
            if (empty($transportSchedule)) {
                throw new RecordIsNotFoundException();
            }

            $this->scheduleBlRepo->deleteBl($id);
            $this->schedulePortRepo->deletePort($id);
            $this->transportScheduleDetailRepo->deleteDetails($id);
            foreach ($transportSchedule->voyageBarges as $voyageBarge) {
                $this->voyageBargeDetailRepo->delete($voyageBarge->id, soft: $softDelete, idColumnName: 'voyage_barge_id');
            }
            $this->voyageBargeRepo->deleteVoyageBarge($id);

            // Cuối cùng xóa mềm TransportSchedule
            $result = $this->repos->delete($id, soft: $softDelete, meta: $commandMetaInfo);
            $this->userRepo->changeClientPassword($id);

            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'delete: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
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

    public function completeTransportSchedule($data)
    {
        try {
            DB::beginTransaction();

            $schedule = $this->transportScheduleRepo->createSchedule($data['transport_schedule']);
            $scheduleId = $schedule->id;
            $createdVoyageBarges = [];
            $scheduleBlLookup = [];
            $createdScheduleBls = collect([]);

            $schedulePortsFromRequest = isset($data['schedule_ports']) ? collect($data['schedule_ports']) : collect([]);

            if (isset($data['schedule_bls'])) {
                foreach ($data['schedule_bls'] as $scheduleBls) {
                    $scheduleBls['transport_schedule_id'] = $scheduleId;
                    $warehouseQuantity = $scheduleBls['unloading_quantity'] - $schedulePortsFromRequest->filter(function ($schedulePort) use ($scheduleBls) {
                        return $schedulePort['bl_no'] === $scheduleBls['bl_no'];
                    })->sum('reg_quantity');

                    $scheduleBls['warehouse_quantity'] = $warehouseQuantity;

                    $createdScheduleBl = $this->scheduleBlRepo->createScheduleBl($scheduleBls);
                    $createdScheduleBls->push($createdScheduleBl);

                    if (isset($createdScheduleBl->bl_no)) {
                        $scheduleBlLookup[$createdScheduleBl->bl_no] = $createdScheduleBl->id;
                    }
                }
            }

            if (isset($data['schedule_ports'])) {
                foreach ($data['schedule_ports'] as $schedulePort) {
                    $schedulePort['transport_schedule_id'] = $scheduleId;

                    if (!isset($schedulePort['bl_no'])) {
                        throw new \Exception("Missing bl_no in schedule_ports data.");
                    }
                    $blNo = $schedulePort['bl_no'];
                    $schedulePort['schedule_bl_id'] = $scheduleBlLookup[$blNo] ?? null;
                    if ($schedulePort['schedule_bl_id'] === null) {
                        throw new \Exception("No matching schedule_bl_id found for bl_no: {$blNo}");
                    }

                    $createdSchedulePort = $this->schedulePortRepo->createSchedulePort($schedulePort);

                    if (isset($schedulePort['voyage_barge_detail_customers']) && count($schedulePort['voyage_barge_detail_customers']) > 0) {
                        foreach ($schedulePort['voyage_barge_detail_customers'] as $voyage_barge_detail_customer) {
                            // $customer['voyage_barge_detail_id'] = $createdScheduleBl->id;
                            $customer['schedule_bl_id'] = $scheduleBlLookup[$blNo];
                            $customer['owner_good_id'] = $createdScheduleBl->owner_good_id;
                            $customer['destination_port_id'] = $voyage_barge_detail_customer['destination_port_id'];
                            $customer['partner_id'] = $voyage_barge_detail_customer['partner_id'];
                            $customer['amount'] = $voyage_barge_detail_customer['amount'];
                            $customer['transport_schedule_id'] = $scheduleId;
                            VoyageBargeDetailCustomer::create($customer);
                        }
                    } else {
                        $foundScheduleBl = $createdScheduleBls->first(function ($scheduleBl) use ($blNo) {
                            return $scheduleBl->bl_no === $blNo;
                        });

                        if ($foundScheduleBl) {
                            $customer = [];
                            $customer['schedule_bl_id'] = $foundScheduleBl->id;
                            $customer['owner_good_id'] = $foundScheduleBl->owner_good_id;
                            $customer['destination_port_id'] = $createdSchedulePort->location_id;
                            $customer['partner_id'] = $foundScheduleBl->good_owner_id;
                            $customer['amount'] = $createdSchedulePort->reg_quantity;
                            $customer['transport_schedule_id'] = $scheduleId;
                            VoyageBargeDetailCustomer::create($customer);
                        }
                    }
                }
            }

            if (isset($data['voyage_barges'])) {
                foreach ($data['voyage_barges'] as $voyageBarge) {
                    if (!isset($voyageBarge['details']) || empty($voyageBarge['details'])) {
                        continue;
                    }

                    $voyageBarge['transport_schedule_id'] = $scheduleId;
                    $createdVoyageBarge = $this->voyageBargeRepo->createVoyageBarge($voyageBarge);
                    $voyageBargeId = $createdVoyageBarge->id;
                    $locationTo = $createdVoyageBarge->location_to;
                    $details = [];

                    foreach ($voyageBarge['details'] as $detail) {
                        $detail['voyage_barge_id'] = $voyageBargeId;
                        $detail['transport_schedule_id'] = $scheduleId;
                        $createdDetail = $this->voyageBargeRepo->createVoyageBargeDetail($detail);

                        $details[] = $createdDetail;
                    }

                    $createdVoyageBarge->details = $details;
                    $createdVoyageBarges[] = $createdVoyageBarge;
                }
            }


            if ($schedule && isset($data['schedule_bls']) && isset($data['schedule_ports']) && isset($data['voyage_barges'])) {
                $result = $this->userRepo->createClientAccount($data['account'], $scheduleId);
                $user = $result['user']->username;
                $password = $result['raw_password'];
            }

            foreach ($createdVoyageBarges as $voyageBarge) {
                $this->syncVoyageBargeDetailCustomers($voyageBarge, $scheduleId);
            }

            DB::commit();

            // Return the result with the voyage barges and their details
            return [
                'user' => $user ?? '',
                'password' => $password ?? '',
                'data' => $schedule,
                'voyage_barges' => $createdVoyageBarges, // Array of voyage barges with details
            ];
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'completeTransportSchedule',
                previous: $ex
            );
        }
    }

    /**
     * Đảm bảo các ScheduleBl có VoyageBargeDetailCustomers cho cảng đích
     */
    private function syncVoyageBargeDetailCustomers(VoyageBarge $voyageBarge, $transportScheduleId)
    {
        // Lấy tất cả ScheduleBl của transport schedule
        $details = VoyageBargeDetail::where('voyage_barge_id', $voyageBarge->id)->get();

        foreach ($details as $detail) {
            $scheduleBlId = $detail->schedule_bl_id;

            $existVoyageBargeDetails = VoyageBargeDetailCustomer::where('transport_schedule_id', $transportScheduleId)
                ->where('schedule_bl_id', $scheduleBlId)
                ->first();

            if ($existVoyageBargeDetails) {
                // update
                $existVoyageBargeDetails->update([
                    'voyage_barge_detail_id' => $detail->id,
                ]);
            }
        }
    }

    public function endTransportSchedule($id)
    {
        try {
            DB::beginTransaction();
            $schedule = $this->transportScheduleRepo->getSingleObject($id)->first();
            if (empty($schedule)) {
                throw new RecordIsNotFoundException();
            }

            $schedule->status_process = TransportScheduleStatus::FINISHED;
            $schedule->date_finish = now();
            $schedule->save();

            $this->userRepo->changeClientPassword($id);

            DB::commit();
            return true;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'endTransportSchedule',
                previous: $ex
            );
        }
    }

    public function getPositionNeoPort($id)
    {
        $schedule = $this->getSingleObject($id);
        $location = $schedule->location ?? $schedule->vesselVoyage->locationTo;
        $goods = $this->getGoodsScheduleDetail($id);
        $actual = 0;
        foreach ($goods as $good) {
            $actual += $good['loaded'];
        }

        return [
            'location' => $location->name,
            'coord' => [$location->long, $location->lat],
            'total' => $schedule->total_production,
            'actual' => $actual,
            'goods' => $goods,
            'position' => $location->device->position ?? null,
            'device' => $location->device,
        ];
    }

    private function getGoodsScheduleDetail($id)
    {
        $goods = [];
        $voyageBargeDetails = $this->voyageBargeDetailRepo->getDetails($id);
        foreach ($voyageBargeDetails as $detail) {
            if (in_array($detail->good_id, array_column($goods, 'id'))) {
                $goods[$detail->good_id]['reg_quantity'] += $detail->reg_quantity;
            } else {
                $goods[$detail->good_id] = [
                    'id' => $detail->good_id,
                    'name' => $detail->good ? $detail->good->name : '',
                    'reg_quantity' => $detail->reg_quantity,
                    'loaded' => 0,
                    'discharged' => 0,
                ];
            }
        }

        $scheduleDetails = $this->transportScheduleDetailRepo->getDetails($id);
        foreach ($scheduleDetails as $scheduleDetail) {
            if (isset($goods[$scheduleDetail->good_id])) {
                $goods[$scheduleDetail->good_id]['loaded'] += $scheduleDetail->loaded;
                $goods[$scheduleDetail->good_id]['discharged'] += $scheduleDetail->discharged;
            }
        }

        return array_values($goods);
    }
}
