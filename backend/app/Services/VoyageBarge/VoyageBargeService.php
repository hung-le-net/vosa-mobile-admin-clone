<?php

namespace App\Services\VoyageBarge;

use Exception;
use Throwable;
use App\Models\VoyageBargeDetail;
use App\Models\VoyageBargeDetailCustomer;
use App\Models\SchedulePort;
use App\DataResources\SortInfo;
use App\Helpers\Common\MetaInfo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\VoyageBarge;
use App\Models\VesselVoyage;
use App\Helpers\Utils\StringHelper;
use Illuminate\Support\Facades\Log;
use App\Helpers\Filters\BasicFilter;
use App\DataResources\PaginationInfo;
use App\Helpers\Enums\ActivityLogEnum;
use App\Repositories\Barge\IBargeRepository;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Repositories\VoyageBarge\IVoyageBargeRepository;
use App\Repositories\SchedulePort\ISchedulePortRepository;
use App\Repositories\VoyageBargeLog\IVoyageBargeLogRepository;
use App\Repositories\TransportSchedule\ITransportScheduleRepository;
use App\Repositories\TransportScheduleDetail\ITransportScheduleDetailRepository;

class VoyageBargeService extends \App\Services\BaseService implements IVoyageBargeService
{
    public function __construct(
        private IVoyageBargeRepository $voyageBargeRepos,
        private ITransportScheduleRepository $transportScheduleRepos,
        private ITransportScheduleDetailRepository $transportScheduleDetailRepos,
        private ISchedulePortRepository $schedulePortRepo,
        private IBargeRepository $bargeRepo,
        private IVoyageBargeLogRepository $voyageBargeLogRepo,
    ) {
        $this->voyageBargeRepos = $voyageBargeRepos;
        $this->transportScheduleRepos = $transportScheduleRepos;
        $this->transportScheduleDetailRepos = $transportScheduleDetailRepos;
        $this->schedulePortRepo = $schedulePortRepo;
        $this->bargeRepo = $bargeRepo;
        $this->voyageBargeLogRepo = $voyageBargeLogRepo;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return VoyageBarge
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): VoyageBarge
    {
        try {
            $query = $this->voyageBargeRepos->queryOnAField(['id', $id]);
            $query = $this->voyageBargeRepos->with($withs, $query);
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
     * @return Collection<int,VoyageBarge>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->voyageBargeRepos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->voyageBargeRepos->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['name' => $param]);
            }

            if (isset($rawConditions['id'])) {
                $query = $this->voyageBargeRepos->queryOnAField(['id', '=', $rawConditions['id']], $query);
            }

            if (isset($rawConditions['transport_schedule_id'])) {
                $query = $this->voyageBargeRepos->queryOnAField(['transport_schedule_id', '=', $rawConditions['transport_schedule_id']], $query);
            }

            if (isset($rawConditions['barge_id'])) {
                $query = $this->voyageBargeRepos->queryOnAField(['barge_id', '=', $rawConditions['barge_id']], $query);
            }

            if (isset($rawConditions['barge_status_id'])) {
                $query = $this->voyageBargeRepos->searchBargeStatus($query, $rawConditions['barge_status_id']);
            }

            if (isset($rawConditions['vessel_voyage_id'])) {
                $vesselVoyage = VesselVoyage::find($rawConditions['vessel_voyage_id']);
                if ($vesselVoyage && $vesselVoyage->transportSchedule) {
                    $transportScheduleId = $vesselVoyage->transportSchedule->id;
                    $query = $this->voyageBargeRepos->queryOnAField(['transport_schedule_id', $transportScheduleId]);
                }
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->voyageBargeRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->voyageBargeRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->voyageBargeRepos->with($withs, $query);


            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->voyageBargeRepos->sort($query, $sort)->get();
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
     * @return VoyageBarge
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): VoyageBarge
    {
        DB::beginTransaction();
        try {
            $barge = $this->bargeRepo->getSingleObject($param['barge_id'])->first();

            if ($barge) {
                $param['barge_status_id'] = $barge->barge_status_id;
            }

            $record = $this->voyageBargeRepos->create($param, $commandMetaInfo);

            DB::commit();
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
     * @return VoyageBarge
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): VoyageBarge
    {
        DB::beginTransaction();
        try {
            $record = $this->voyageBargeRepos->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);
            $update = $this->voyageBargeRepos->update($param, $commandMetaInfo);

            if (isset($param['barge_status_id'])) {
                $this->bargeRepo->update([
                    'id' => $record->barge_id,
                    'barge_status_id' => $param['barge_status_id'],
                ], $commandMetaInfo, 'id');
                $this->voyageBargeLogRepo->createLog(
                    activity: ActivityLogEnum::UPDATE_STATUS,
                    voyageBargeId: $record->id,
                    vesselVoyageId: null,
                    deviceId: null,
                    bargeStatusId: $param['barge_status_id'],
                    locationId: $record->location_from,
                    logDate: $param['log_date'] ?? null
                );
            }

            // Cập nhật cảng đích của transport schedule theo xà lan
            if (isset($param['location_to'])) {

                $oldDestinationPort = $record->location_to;
                $newDestinationPort = $param['location_to'];

                $this->syncSchedulePortsForDestination($record, $oldDestinationPort, $newDestinationPort);
                $this->syncVoyageBargeDetailCustomersForDestination($record, $newDestinationPort);
            }

            DB::commit();
            return $update;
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
            $record = $this->voyageBargeRepos->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            $result = $this->voyageBargeRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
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
            $result = $this->voyageBargeRepos->forceDelete(id: $id);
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
            $result = $this->voyageBargeRepos->restore(id: $id, meta: $commandMetaInfo);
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

    public function getWeight($transportScheduleId)
    {
        $sumRegQuantity = 0;
        $sumLoaded = 0;
        $sumDischarged = 0;
        $voyageBarges = VoyageBarge::where('transport_schedule_id', $transportScheduleId)->get();
        foreach ($voyageBarges as $voyageBarge) {
            $sumRegQuantity += $voyageBarge->reg_quantity;
            $sumLoaded += $voyageBarge->loaded;
            $sumDischarged += $voyageBarge->discharged;
        }
        return [
            'sum_reg_quantity' => $sumRegQuantity,
            'sum_loaded' => $sumLoaded,
            'sum_discharged' => $sumDischarged
        ];
    }

    /**
     * Đảm bảo các ScheduleBl có VoyageBargeDetailCustomers cho cảng đích
     */
    private function syncVoyageBargeDetailCustomersForDestination(VoyageBarge $voyageBarge, $destinationPortId)
    {
        // Lấy tất cả ScheduleBl của transport schedule
        $details = VoyageBargeDetail::where('voyage_barge_id', $voyageBarge->id)->get();

        foreach ($details as $detail) {
            $voyageBargeDetailCustomer = VoyageBargeDetailCustomer::where('voyage_barge_detail_id', $detail->id)
                ->first();

            if ($voyageBargeDetailCustomer) {
                // update
                $voyageBargeDetailCustomer->update([
                    'destination_port_id' => $destinationPortId,
                ]);
            }
        }
    }

    /**
     * Đảm bảo các ScheduleBl có SchedulePort cho cảng đích
     */
    private function syncSchedulePortsForDestination(VoyageBarge $voyageBarge, $oldDestinationPortId, $newDestinationPortId)
    {
        $transportScheduleId = $voyageBarge->transport_schedule_id;
        Log::info("Ensuring SchedulePorts for transport schedule: {$transportScheduleId}, destination: {$newDestinationPortId}");

        $voyageBargeDetails = $voyageBarge->details;
        $scheduleBlIds = $voyageBargeDetails->pluck('schedule_bl_id')->toArray();
        $scheduleBls = \App\Models\ScheduleBl::whereIn('id', $scheduleBlIds)->get();


        foreach ($scheduleBls as $scheduleBl) {
            $existSchedulePort = SchedulePort::where('schedule_bl_id', $scheduleBl->id)
                ->where('location_id', $newDestinationPortId)
                ->where('transport_schedule_id', $transportScheduleId)
                ->first();

            if (!$existSchedulePort) {
                // Tạo mới SchedulePort
                SchedulePort::create([
                    'schedule_bl_id' => $scheduleBl->id,
                    'location_id' => $newDestinationPortId,
                    'transport_schedule_id' => $transportScheduleId,
                    'reg_quantity' => $scheduleBl->reg_quantity - $scheduleBl->receive_quantity,
                    'receive_quantity' => 0,
                ]);

                Log::info('Created SchedulePort');
            }
        }
    }

    public function duplicate($id)
    {
        DB::beginTransaction();
        try {
            Log::info('=== BAT DAU NHAN DOI CHUYEN TAU ===');
            Log::info('ID Chuyến tàu: ' . $id);

            // Lấy lịch trình hiện tại
            $originalVoyageBarge = VoyageBarge::with(['details', 'details.good', 'transportScheduleDetail'])->find($id);

            if (!$originalVoyageBarge) {
                Log::error('Khong tim thay chuyen tau voi ID: ' . $id);
                throw new RecordIsNotFoundException('Không tìm thấy lịch trình');
            }

            Log::info('Chuyến tàu gốc:', [
                'id' => $originalVoyageBarge->id,
                'loaded' => $originalVoyageBarge->loaded,
                'reg_quantity' => $originalVoyageBarge->reg_quantity,
                'details_count' => $originalVoyageBarge->details->count(),
                'transport_schedule_details_count' => $originalVoyageBarge->transportScheduleDetail->count(),
            ]);

            // Tạo lịch trình mới trước
            $newVoyageBarge = $originalVoyageBarge->replicate();
            $newVoyageBarge->discharged = 0;
            $newVoyageBarge->save();

            Log::info('Da tao Chuyến tau mới với ID: ' . $newVoyageBarge->id);

            // Mảng lưu số lượng còn lại theo từng (chủ hàng, hàng hóa)
            $remainingQuantities = [];
            $receivedQuantities = [];

            // Xử lý transport schedule detail
            if ($originalVoyageBarge->transportScheduleDetail && $originalVoyageBarge->transportScheduleDetail->isNotEmpty()) {
                Log::info('Đang xử lý Transport Schedule Details...');

                // Nhóm các detail theo (chủ hàng, hàng hóa)
                $groupedDetails = [];
                foreach ($originalVoyageBarge->transportScheduleDetail as $detail) {
                    $goodId = $detail->good_id;
                    // Transport Schedule Details chỉ có good_id, không có partner_id
                    $key = "good_{$goodId}";

                    if (!isset($groupedDetails[$key])) {
                        $groupedDetails[$key] = [];
                    }
                    $groupedDetails[$key][] = $detail;
                }

                // Xử lý từng nhóm hàng hóa
                foreach ($groupedDetails as $key => $details) {
                    $goodId = $details[0]->good_id;

                    // Lấy tổng số lượng đã nhận cho nhóm này (chỉ theo good_id)
                    $totalReceivedQuantity = $originalVoyageBarge->details
                        ->where('good_id', $goodId)
                        ->sum('receive_quantity');

                    // Tính tổng loaded của nhóm
                    $totalLoaded = 0;
                    foreach ($details as $detail) {
                        $totalLoaded += $detail->loaded;
                    }

                    // Tính newLoaded = tổng loaded - đã nhận
                    $newLoaded = $totalLoaded - $totalReceivedQuantity;

                    Log::info("Đang xử lý nhóm (Hàng: {$goodId}):", [
                        'tong_da_tai' => $totalLoaded,
                        'tong_da_nhan' => $totalReceivedQuantity,
                        'con_lai' => $newLoaded
                    ]);

                    // Nếu newLoaded > 0, trừ vào các detail theo tỉ lệ
                    if ($newLoaded > 0) {
                        foreach ($details as $originalDetail) {
                            // Tính tỉ lệ của detail này
                            $ratio = $originalDetail->loaded / $totalLoaded;

                            // Số lượng cần trừ từ detail này
                            $deductQuantity = $ratio * $totalReceivedQuantity;

                            // Số lượng còn lại của detail
                            $remainingQuantity = $originalDetail->loaded - $deductQuantity;

                            Log::info("Tính toán chi tiết:", [
                                'da_tai' => $originalDetail->loaded,
                                'ratio' => $ratio,
                                'deduct_quantity' => $deductQuantity,
                                'con_lai' => $remainingQuantity
                            ]);

                            // Cập nhật detail cũ - chỉ cập nhật loaded
                            $originalDetail->loaded = $deductQuantity;
                            $originalDetail->save();

                            // Tạo detail mới nếu còn số lượng
                            if ($remainingQuantity > 0.001) { // tránh số quá nhỏ
                                $newDetail = $originalDetail->replicate();
                                $newDetail->voyage_barge_id = $newVoyageBarge->id;
                                $newDetail->loaded = $remainingQuantity;
                                $newDetail->discharged = 0;
                                $newDetail->save();

                                Log::info("Đã tạo transport schedule detail mới với ID: " . $newDetail->id . ", đã tải: {$remainingQuantity}");

                                // Lưu vào mảng để dùng sau
                                $remainingQuantities[$key] = ($remainingQuantities[$key] ?? 0) + $remainingQuantity;
                                $receivedQuantities[$key] = ($receivedQuantities[$key] ?? 0) + $deductQuantity;
                            }
                        }
                    } else {
                        // newLoaded <= 0, set tất cả về số lượng đã nhận
                        // foreach ($details as $originalDetail) {
                        //     $ratio = $originalDetail->loaded / $totalLoaded;
                        //     $deductQuantity = $ratio * $totalReceivedQuantity;

                        //     $originalDetail->loaded = $deductQuantity;
                        //     $originalDetail->save();

                        // }
                        Log::info("Không còn số lượng để phân chia");
                    }
                }
            }

            // // Kiểm tra nếu không còn số lượng nào thì xóa voyage barge mới và return
            // $totalRemaining = array_sum($remainingQuantities);
            // if ($totalRemaining <= 0) {
            Log::info('Không còn số lượng. Đang xóa chuyến tàu mới và trả về chuyến tàu gốc.');
            //     $newVoyageBarge->delete();
            //     DB::commit();
            //     return $originalVoyageBarge;
            // }

            // Sao chép các details
            $totalLoaded = 0;
            $totalRegQuantity = 0;

            Log::info('Đang xử lý Voyage Barge Details...');

            foreach ($originalVoyageBarge->details as $detail) {
                $goodId = $detail->good_id;
                $detailReceivedQuantity = $detail->receive_quantity ?? 0;
                $detailOKRevivedQty = $detail->reg_quantity - $detailReceivedQuantity > 0;

                // Tạo key để kiểm tra - chỉ theo good_id
                $key = "good_{$goodId}";

                Log::info("Đang xử lý chi tiết - Hàng ID: {$goodId}, Đã nhận: {$detailReceivedQuantity}");
                $orgRegQty = $detail->reg_quantity;

                // Cập nhật detail cũ - trừ đi số lượng đã nhận
                $detail->reg_quantity = $detailReceivedQuantity;
                $detail->save();

                // Chỉ tạo detail mới cho những detail CHƯA nhận hàng (receive_quantity = 0)
                if ($detailOKRevivedQty) {
                    $newDetail = $detail->replicate();
                    $newDetail->voyage_barge_id = $newVoyageBarge->id;
                    $newDetail->reg_quantity = $orgRegQty - $detailReceivedQuantity; // Số lượng còn lại
                    $newDetail->receive_quantity = 0;
                    $newDetail->save();

                    $totalLoaded += $newDetail->reg_quantity;
                    $totalRegQuantity += $newDetail->reg_quantity;

                    Log::info("Đã tạo chi tiết chuyến tàu mới với reg_quantity: {$newDetail->reg_quantity}");
                } else {
                    Log::info("Detail đã nhận hàng, giữ lại ở chuyến tàu cũ");
                }
            }

            // Cập nhật voyage barge mới với số lượng thực tế
            $newVoyageBarge->loaded = $originalVoyageBarge->loaded - $originalVoyageBarge->total_received_quantity;
            $newVoyageBarge->reg_quantity = $totalRegQuantity;
            $newVoyageBarge->save();

            // Cập nhật cảng đích của transport schedule theo xà lan mới
            Log::info('Đang cập nhật cảng đích của transport schedule theo xà lan mới...');

            Log::info('Đã cập nhật Chuyến tàu mới:', [
                'id' => $newVoyageBarge->id,
                'loaded' => $newVoyageBarge->loaded,
                'reg_quantity' => $newVoyageBarge->reg_quantity
            ]);

            // Cập nhật voyage barge cũ
            // loaded = tổng receive_quantity của tất cả details
            $totalReceived = $originalVoyageBarge->details()->sum('receive_quantity');
            // reg_quantity = tổng reg_quantity còn lại của tất cả details
            $totalRemainingReg = $originalVoyageBarge->details()->sum('reg_quantity');

            $originalVoyageBarge->loaded = $totalReceived;
            $originalVoyageBarge->reg_quantity = $totalRemainingReg;
            $originalVoyageBarge->save();

            Log::info('Đã cập nhật Chuyến tàu cũ:', [
                'id' => $originalVoyageBarge->id,
                'loaded' => $originalVoyageBarge->loaded,
                'reg_quantity' => $originalVoyageBarge->reg_quantity
            ]);

            // Tạo VoyageBargeDetailCustomer cho chuyến tàu mới
            Log::info('Đang tạo VoyageBargeDetailCustomer cho chuyến tàu mới...');

            // Lấy tất cả VoyageBargeDetailCustomer của chuyến tàu cũ
            // Cần join với voyage_barge_details để lấy đúng các customer của chuyến tàu cũ
            $detailIds = $originalVoyageBarge->details->pluck('id');
            Log::info('Detail IDs để tìm customer: ' . json_encode($detailIds));

            $originalCustomers = \App\Models\VoyageBargeDetailCustomer::whereIn(
                'voyage_barge_detail_id',
                $detailIds
            )
                ->with(['partner', 'scheduleBl', 'scheduleBl.good'])
                ->get();

            Log::info('Số lượng original customers tìm thấy: ' . $originalCustomers->count());

            foreach ($originalCustomers as $customer) {
                // Lấy voyage_barge_detail cũ để lấy số lượng đã nhận
                $oldDetail = \App\Models\VoyageBargeDetail::find($customer->voyage_barge_detail_id);
                $receivedQuantity = $oldDetail ? $oldDetail->receive_quantity : 0;

                // Tính số lượng còn lại cho customer này
                $remainingQuantity = $customer->amount - $receivedQuantity;

                // Cập nhật customer cũ - chỉ giữ lại số lượng đã nhận
                $customer->amount = $receivedQuantity;
                $customer->save();

                // Chỉ tạo customer mới cho những khách còn số lượng chưa nhận
                if ($remainingQuantity > 0.001) { // tránh số quá nhỏ
                    // Tìm voyage_barge_detail mới tương ứng với detail cũ
                    $oldDetailId = $customer->voyage_barge_detail_id;
                    $newDetail = \App\Models\VoyageBargeDetail::where('voyage_barge_id', $newVoyageBarge->id)
                        ->where('schedule_bl_id', $customer->schedule_bl_id)
                        ->first();

                    if ($newDetail) {
                        $newCustomer = $customer->replicate();
                        $newCustomer->voyage_barge_detail_id = $newDetail->id;
                        $newCustomer->amount = $remainingQuantity;
                        $newCustomer->save();

                        Log::info("Đã tạo VoyageBargeDetailCustomer mới:", [
                            'id' => $newCustomer->id,
                            'partner' => $newCustomer->partner->name ?? 'N/A',
                            'good' => $newCustomer->scheduleBl->good->name ?? 'N/A',
                            'amount' => $newCustomer->amount,
                            'voyage_barge_detail_id' => $newCustomer->voyage_barge_detail_id
                        ]);
                    } else {
                        Log::warning("Không tìm thấy voyage_barge_detail mới cho customer:", [
                            'partner' => $customer->partner->name ?? 'N/A',
                            'good' => $customer->scheduleBl->good->name ?? 'N/A',
                            'old_detail_id' => $oldDetailId
                        ]);
                    }
                } else {
                    Log::info("Customer đã nhận hết hàng, giữ lại ở chuyến tàu cũ:", [
                        'partner' => $customer->partner->name ?? 'N/A',
                        'good' => $customer->scheduleBl->good->name ?? 'N/A'
                    ]);
                }
            }

            Log::info('=== NHAN DOI CHUYEN TAU HOAN TAT ===');

            DB::commit(); // Comment để xem log trước khi commit
            return $newVoyageBarge;
        } catch (\Exception $e) {
            Log::error('LOI NHAN DOI: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            DB::rollBack();
            throw $e;
        }
    }
}
