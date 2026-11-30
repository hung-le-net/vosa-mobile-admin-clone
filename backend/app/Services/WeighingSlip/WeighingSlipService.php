<?php

namespace App\Services\WeighingSlip;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\DataResources\VoyageBargeDetail\VoyageBargeDetailResource;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Exports\Excel\ExportWeighingSlipExcelTemplate;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\DateHelper;
use App\Helpers\Utils\StringHelper;
use App\Models\Good;
use App\Models\Partner;
use App\Models\ScheduleBl;
use App\Models\SchedulePort;
use App\Models\TransportOrder;
use App\Models\TransportSchedule;
use App\Models\TransportScheduleDetail;
use App\Models\TransportTruck;
use App\Models\Unit;
use App\Models\VoyageBarge;
use App\Models\VoyageBargeDetail;
use App\Models\VoyageBargeDetailCustomer;
use App\Models\WeighingSlip;
use App\Repositories\ScheduleBl\IScheduleBlRepository;
use App\Repositories\SchedulePort\ISchedulePortRepository;
use App\Repositories\TransportScheduleDetail\ITransportScheduleDetailRepository;
use App\Repositories\TransportTruck\ITransportTruckRepository;
use App\Repositories\VoyageBargeDetail\IVoyageBargeDetailRepository;
use App\Repositories\VoyageBarge\IVoyageBargeRepository;
use App\Repositories\WeighingSlip\IWeighingSlipRepository;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;
use App\Exceptions\Business\CreateWeighingSlipFailed;
use App\Helpers\Enums\ErrorCodes;

class WeighingSlipService extends \App\Services\BaseService implements IWeighingSlipService
{
    public function __construct(
        private IWeighingSlipRepository $WeighingSlipRepos,
        private IVoyageBargeRepository $VoyageBargeRepos,
        private IVoyageBargeDetailRepository $VoyageBargeDetailRepos,
        private ITransportScheduleDetailRepository $TransportScheduleDetailRepos,
        private IScheduleBlRepository $ScheduleBlRepos,
        private ISchedulePortRepository $SchedulePortRepos,
        private ITransportTruckRepository $TransportTruckRepos,
    ) {
        $this->WeighingSlipRepos = $WeighingSlipRepos;
        $this->VoyageBargeRepos = $VoyageBargeRepos;
        $this->VoyageBargeDetailRepos = $VoyageBargeDetailRepos;
        $this->TransportScheduleDetailRepos = $TransportScheduleDetailRepos;
        $this->ScheduleBlRepos = $ScheduleBlRepos;
        $this->SchedulePortRepos = $SchedulePortRepos;
        $this->TransportTruckRepos = $TransportTruckRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WeighingSlip
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WeighingSlip
    {
        try {
            $query = $this->WeighingSlipRepos->queryOnAField(['id', $id]);
            $query = $this->WeighingSlipRepos->with($withs, $query);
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
     * @return Collection<int,WeighingSlip>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->WeighingSlipRepos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['transport_schedule_id'])) {
                $transportScheduleId = (int) $rawConditions['transport_schedule_id'];
                $query = $query->whereHas('voyageBarge.transportSchedule', function ($q) use ($transportScheduleId) {
                    $q->where('id', '=', $transportScheduleId);
                });
            }

            if (isset($rawConditions['voyage_barge_detail_id'])) {
                $voyageBargeDetailId = (int) $rawConditions['voyage_barge_detail_id'];
                $query = $query->whereHas('transportScheduleDetail.voyageBarge.details', function ($q) use ($voyageBargeDetailId) {
                    $q->where('id', $voyageBargeDetailId);
                });
            }

            if (isset($rawConditions['voyage_barge_id'])) {
                $goodOwnerId = $rawConditions['voyage_barge_id'];
                $query = $this->WeighingSlipRepos->queryOnAField(['voyage_barge_id', $goodOwnerId]);
            }

            if (isset($rawConditions['car_plate'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['car_plate']);
                $query->where(function ($query) use ($param) {
                    $query->whereRaw('LOWER(car_plate) LIKE ?', ['%' . strtolower($param) . '%'])
                        ->orWhereRelation('carPlate', DB::raw('LOWER(car_plate)'), 'LIKE', '%' . strtolower($param) . '%');
                });
            }

            if (isset($rawConditions['slip_number'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['slip_number']);
                $query = $this->WeighingSlipRepos->queryOnAField(["upper(slip_number)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], positionalBindings: ['slip_number' => $param]);
            }

            if (isset($rawConditions['good_owner_id'])) {
                $goodOwnerId = $rawConditions['good_owner_id'];
                $query = $this->WeighingSlipRepos->queryOnAField(['customer_id', $goodOwnerId]);
            }

            if (isset($rawConditions['barge_id'])) {
                $bargeId = $rawConditions['barge_id'];
                $query = $this->WeighingSlipRepos->queryOnAField(['barge_id', $bargeId]);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->WeighingSlipRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }

            if (isset($rawConditions['created_date'])) {
                $query = $this->WeighingSlipRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->WeighingSlipRepos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->WeighingSlipRepos->sort($query, $sort)->get();
            }
            return $query->orderBy('id', 'desc')->get();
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
     * @return WeighingSlip
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WeighingSlip
    {
        DB::beginTransaction();
        try {
            $voyageBargeDetail = VoyageBargeDetail::findByAttributes($param['voyage_barge_id'], $param['good_owner_id'], $param['good_id'], $param['schedule_bl_id']);
            $voyageBarge = VoyageBarge::find($param['voyage_barge_id']);

            if (!$voyageBarge) {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_VOYAGE_BARGE_NOT_FOUND, "Không tìm thấy thông tin voyage barge với ID: " . $param['voyage_barge_id']);
            }

            $transportSchedule = $voyageBarge->transportSchedule;

            if (!$transportSchedule) {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_TRANSPORT_SCHEDULE_NOT_FOUND, "Không tìm thấy thông tin transport schedule");
            }

            foreach ($transportSchedule->voyageBarges as $vBarge) {
                if ($vBarge->weighingSlips != null) {
                    foreach ($vBarge->weighingSlips as $ws) {
                        if ($ws->slip_number == $param['slip_number']) {
                            throw new CreateWeighingSlipFailed(ErrorCodes::ERR_DUPLICATE_SLIP_NUMBER, "Trùng số phiếu cân: " . $param['slip_number']);
                        }
                    }
                }
            }

            $weighingSlipData = [];
            if (isset($param['ro'])) {
                $weighingSlipData['ro'] = $param['ro'];
            }

            if (isset($param['date_in'])) {
                $weighingSlipData['weighing_date'] = $param['date_in'];
                $weighingSlipData['date_in'] = $param['date_in'];
            }

            if (isset($param['date_out'])) {
                $weighingSlipData['date_out'] = $param['date_out'];
            }

            if (isset($param['slip_number'])) {
                $weighingSlipData['slip_number'] = $param['slip_number'];
            }

            if (isset($param['packaging_num'])) {
                $weighingSlipData['packaging_num'] = $param['packaging_num'];
            }

            if (isset($param['packaging_weight'])) {
                $weighingSlipData['packaging_weight'] = $param['packaging_weight'];
            }

            if (isset($param['in_weight'])) {
                $weighingSlipData['in_weight'] = $param['in_weight'];
            }

            if (isset($param['schedule_bl_id'])) {
                $weighingSlipData['schedule_bl_id'] = $param['schedule_bl_id'];
                $scheduleBl = ScheduleBl::find($param['schedule_bl_id']);
                if (isset($scheduleBl)) {
                    $weighingSlipData['bol'] = $scheduleBl->bl_no;
                    $weighingSlipData['good_owner_id'] = $scheduleBl->good_owner_id;
                }
            }

            if (isset($param['out_weight'])) {
                $weighingSlipData['out_weight'] = $param['out_weight'];
            }

            if (isset($param['warehouse_name'])) {
                $weighingSlipData['warehouse_name'] = $param['warehouse_name'];
            }

            $user = auth()->user();
            if ($user->hasRole(['weighing_staff', 'operator', 'admin'])) {
                $weighingStaffId = $user->staff_id;
                $weighingSlipData['weighing_staff_id'] = $weighingStaffId;
            } else {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_NO_PERMISSION_TO_CREATE_WEIGHING_SLIP, "Người dùng không có quyền tạo phiếu cân");
            }

            if (isset($param['good_id'])) {
                $weighingSlipData['good_id'] = $param['good_id'];
            }

            if (isset($param['good_owner_id'])) {
                $weighingSlipData['good_owner_id'] = $param['good_owner_id'];
            }

            if (!$voyageBargeDetail) {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_VOYAGE_BARGE_DETAIL_NOT_FOUND, "Không tìm thấy thông tin chi tiết voyage barge");
            }

            $shipArrivalDate = $voyageBargeDetail->voyageBarge->transportSchedule->vesselVoyage->arriving_date;
            if (isset($shipArrivalDate)) {
                $weighingSlipData['ship_arrival_date'] = $shipArrivalDate;
            }

            $weighingSlipData['input_mode'] = 'manual';

            $weighingSlipData['good_unit_id'] = 2;

            if (isset($param['customer_id'])) {
                $weighingSlipData['customer_id'] = $param['customer_id'];
            } else {
                $weighingSlipData['customer_id'] = isset($param['good_owner_id']) ? $param['good_owner_id'] : null;
            }

            $weighingSlipData['driver_name'] = "N/A";

            if (isset($param['seal_number'])) {
                $weighingSlipData['seal_number'] = $param['seal_number'];
            }

            if (isset($param['note'])) {
                $weighingSlipData['note'] = $param['note'];
            }

            if (isset($param['voyage_barge_id'])) {
                $weighingSlipData['voyage_barge_id'] = $param['voyage_barge_id'];
            }

            $weighingSlipData['grossweight'] = $param['in_weight'] - $param['out_weight'];
            $weighingSlipData['netweight'] = $weighingSlipData['grossweight'] - $weighingSlipData['packaging_weight'] * $weighingSlipData['packaging_num'];
            $weighingSlipData['tareweight'] = $weighingSlipData['grossweight'] - $weighingSlipData['netweight'];

            if ($weighingSlipData['netweight'] <= 0) {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_INVALID_NETWEIGHT, "Khối lượng hàng tịnh phải lớn hơn 0");
            }

            // cảnh báo tổng khối lượng phiếu cân đã vượt quá khối lượng phân bổ cho khách hàng
            $voyageBargeDetailCustomerTotalAmount = VoyageBargeDetailCustomer::where('transport_schedule_id', $param['transport_schedule_id'])
                ->where('destination_port_id', $voyageBarge->location_to)
                ->where('schedule_bl_id', $param['schedule_bl_id'])
                ->where('partner_id', $param['customer_id'])
                ->sum('amount') * 1000;

            $totalPickedQuantity = WeighingSlip::where([
                'schedule_bl_id' => $param['schedule_bl_id'],
                'customer_id' => $param['customer_id'],
                'good_owner_id' => $param['good_owner_id'],
            ])->sum('netweight') + $weighingSlipData['netweight'];

            if ($totalPickedQuantity > $voyageBargeDetailCustomerTotalAmount) {
                $warning = 'Tổng khối lượng hàng giao cho khách đang vượt quá tổng khối lượng phân bổ: ' . number_format($totalPickedQuantity) . 'kg / ' . number_format($voyageBargeDetailCustomerTotalAmount) . 'kg';
            }

            if (isset($param['car_plate'])) {

                $transportTruckNo = trim($param['car_plate']);

                if (strpos($transportTruckNo, '/') !== false) {
                    [$carPlate, $moocNo] = array_map('trim', explode('/', $transportTruckNo));
                    $transportTruck = TransportTruck::where('transport_schedule_id', $param['transport_schedule_id'])
                        ->where('good_owner_id', $param['good_owner_id'])
                        ->where('car_plate', $carPlate)
                        ->where('mooc_no', $moocNo)
                        ->first();
                } else {
                    $carPlate = $transportTruckNo;
                    $moocNo = null;
                    $transportTruck = TransportTruck::where('transport_schedule_id', $param['transport_schedule_id'])
                        ->where('good_owner_id', $param['good_owner_id'])
                        ->where('car_plate', $carPlate)
                        ->first();
                }

                if (isset($transportTruck)) {
                    $weighingSlipData['driver_name'] = $transportTruck->driver_name;
                    $weighingSlipData['weighing_id'] = $transportTruck->weighing_id;
                    $weighingSlipData['mooc_no'] = $transportTruck->mooc_no;
                    $weighingSlipData['car_plate'] = $transportTruck->car_plate;

                    // check trạng thái hoạt động của xe
                    if (!$transportTruck->operator_status) {
                        throw new CreateWeighingSlipFailed(ErrorCodes::ERR_TRANSPORT_TRUCK_IS_DISABLED, "Không thể tạo phiếu cân với xe đã dừng hoạt động");
                    }

                    // check số lần lấy
                    $transportTruck->total_picked_up_count += 1;
                    if ($transportTruck->total_picked_up_count > $transportTruck->pickup_count) {
                        throw new CreateWeighingSlipFailed(ErrorCodes::ERR_OVER_PICK_UP_COUNT, "Xe này đã đạt giới hạn lấy hàng");
                    }

                    // check trọng tải
                    if ($transportTruck->maximum_load > 0) {
                        if ($weighingSlipData['netweight'] > $transportTruck->maximum_load) {
                            throw new CreateWeighingSlipFailed(ErrorCodes::ERR_OVER_MAXIMUM_LOAD, "Khối lượng hàng vượt quá tải trọng xe");
                        }
                    }

                    // check kl đăng ký
                    $transportTruck->total_picked_up_quantity += $weighingSlipData['netweight'];
                    if ($transportTruck->total_picked_up_quantity > $transportTruck->reg_quantity) {
                        throw new CreateWeighingSlipFailed(ErrorCodes::ERR_OVER_REG_QUANTITY, "Khối lượng hàng vượt quá khối lượng đăng ký");
                    }

                    $transportTruck->save();
                }
            }
            $record = $this->WeighingSlipRepos->create($weighingSlipData, $commandMetaInfo);
            if ($record != null) {
                $netWeight = $weighingSlipData['netweight'] / 1000;
                # update transportScheduleDetail discharged
                $transportScheduleDetail = new TransportScheduleDetail([
                    'schedule_number' => 1,
                    'schedule_id' => $param['transport_schedule_id'],
                    'voyage_barge_id' => $param['voyage_barge_id'],
                    'op_date' => $param['date_in'],
                    'good_id' => $param['good_id'],
                    'discharged' => $netWeight,
                    'weighing_slip_id' => $record->id,
                ]);
                $transportScheduleDetail->save();

                $this->VoyageBargeRepos->updateDischarged($param['voyage_barge_id'], $netWeight);

                $this->VoyageBargeDetailRepos->update(
                    [
                        'id' => $voyageBargeDetail->id,
                        'receive_quantity' => $voyageBargeDetail->receive_quantity + $netWeight,
                    ],
                );

                $this->VoyageBargeRepos->reCheckReceiveQuantity($param['schedule_bl_id'], $param['voyage_barge_id']);
            }

            DB::commit();
            if (isset($warning)) {
                $record['warning'] = $warning;
            }
            #2 Return
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            switch ($e->getCode()) {
                case ErrorCodes::ERR_TRANSPORT_TRUCK_IS_DISABLED:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_TRANSPORT_TRUCK_IS_DISABLED,
                        "Không thể tạo phiếu cân với xe đã dừng hoạt động"
                    );
                case ErrorCodes::ERR_OVER_PICK_UP_COUNT:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_OVER_PICK_UP_COUNT,
                        "Xe này đã đạt giới hạn lấy hàng"
                    );

                case ErrorCodes::ERR_OVER_REG_QUANTITY:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_OVER_REG_QUANTITY,
                        "Khối lượng hàng vượt quá khối lượng đăng ký"
                    );

                case ErrorCodes::ERR_OVER_MAXIMUM_LOAD:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_OVER_MAXIMUM_LOAD,
                        "Khối lượng hàng vượt quá tải trọng xe"
                    );

                case ErrorCodes::ERR_INVALID_NETWEIGHT:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_INVALID_NETWEIGHT,
                        "Khối lượng hàng tịnh phải lớn hơn 0"
                    );

                case ErrorCodes::ERR_NO_PERMISSION_TO_CREATE_WEIGHING_SLIP:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_NO_PERMISSION_TO_CREATE_WEIGHING_SLIP,
                        "Người dùng không có quyền tạo phiếu cân"
                    );

                default:
                    throw new CannotSaveToDBException(
                        message: 'create: ' . json_encode(['param' => $param]),
                        previous: $e,
                    );
            }
        }
    }

    /**
     * @param int $id
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return WeighingSlip
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WeighingSlip
    {
        DB::beginTransaction();
        try {
            $record = $this->WeighingSlipRepos->getSingleObject($id)->first();
            $voyageBarge = VoyageBarge::find($param['voyage_barge_id']);

            if (!$voyageBarge) {
                throw new \Exception("Không tìm thấy thông tin voyage barge với ID: " . $param['voyage_barge_id']);
            }

            $transportTruckNo = preg_replace('/\s+/', '', $param['car_plate']);

            if (str_contains($param['car_plate'], '/')) {
                [$param['car_plate'], $param['mooc_no']] = explode('/', $transportTruckNo);
            } else {
                $param['mooc_no'] = null;
            }

            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $user = auth()->user();
            if (!$user->hasRole(['admin'])) {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_NO_PERMISSION_TO_UPDATE_WEIGHING_SLIP, "Người dùng không có quyền sửa phiếu cân");
            }

            $transportTruck = TransportTruck::where('car_plate', $param['car_plate'])
                ->where('transport_schedule_id', $param['transport_schedule_id']);
            if ($param['mooc_no']) {
                $transportTruck = $transportTruck->where('mooc_no', $param['mooc_no'])->first();
            } else {
                $transportTruck = $transportTruck->first();
            }

            if ($transportTruck->maximum_load > 0 && $param['netweight'] > $transportTruck->maximum_load) {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_OVER_MAXIMUM_LOAD, "Khối lượng hàng vượt quá tải trọng xe");
            }

            $sumNetWeight = WeighingSlip::where('car_plate', $param['car_plate'])
                ->where('mooc_no', $param['mooc_no'])
                ->where('id', '!=', $record->id)
                ->whereHas('voyageBarge', function ($query) use ($param) {
                    $query->where('transport_schedule_id', $param['transport_schedule_id']);
                })
                ->sum('netweight');

            if ($sumNetWeight + $param['netweight'] > $transportTruck->reg_quantity) {
                throw new CreateWeighingSlipFailed(ErrorCodes::ERR_OVER_REG_QUANTITY, "Khối lượng hàng vượt quá khối lượng đăng ký");
            }

            $netweight = $param['grossweight'] - $param['packaging_weight'] * $param['packaging_num'];
            // cảnh báo tổng khối lượng phiếu cân đã vượt quá khối lượng phân bổ cho khách hàng
            $voyageBargeDetailCustomerTotalAmount = VoyageBargeDetailCustomer::where('transport_schedule_id', $param['transport_schedule_id'])
                ->where('destination_port_id', $voyageBarge->location_to)
                ->where('schedule_bl_id', $param['schedule_bl_id'])
                ->where('partner_id', $param['customer_id'])
                ->sum('amount') * 1000;

            $totalPickedQuantity = WeighingSlip::where([
                'schedule_bl_id' => $param['schedule_bl_id'],
                'customer_id' => $param['customer_id'],
                'good_owner_id' => $param['good_owner_id'],
            ])->sum('netweight') + $netweight;

            if ($totalPickedQuantity > $voyageBargeDetailCustomerTotalAmount) {
                $warning = 'Tổng khối lượng hàng giao cho khách đang vượt quá tổng khối lượng phân bổ: ' . number_format($totalPickedQuantity) . 'kg / ' . number_format($voyageBargeDetailCustomerTotalAmount) . 'kg';
            }

            $update = $this->WeighingSlipRepos->update($param, $commandMetaInfo);

            $netWeight = $param['netweight'] / 1000;
            TransportScheduleDetail::where('weighing_slip_id', $record->id)->update([
                'discharged' => $netWeight,
            ]);

            $this->VoyageBargeRepos->reCheckReceiveQuantity($param['bl_no'], $param['voyage_barge_id']);
            $this->TransportTruckRepos->reCheckPickUp($param['transport_schedule_id'], $record->car_plate, $record->mooc_no);
            if ($record->car_plate != $param['car_plate'] || $record->mooc_no != $param['mooc_no']) {
                $this->TransportTruckRepos->reCheckPickUp($param['transport_schedule_id'], $param['car_plate'], $param['mooc_no']);
            }
            $this->VoyageBargeRepos->reCheckDischarged($param['voyage_barge_id']);

            DB::commit();
            if (isset($warning)) {
                $record['warning'] = $warning;
            }
            return $update;
        } catch (\Exception $e) {
            DB::rollBack();
            switch ($e->getCode()) {
                case ErrorCodes::ERR_TRANSPORT_TRUCK_IS_DISABLED:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_TRANSPORT_TRUCK_IS_DISABLED,
                        "Không thể tạo phiếu cân với xe đã dừng hoạt động"
                    );
                case ErrorCodes::ERR_OVER_PICK_UP_COUNT:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_OVER_PICK_UP_COUNT,
                        "Xe này đã đạt giới hạn lấy hàng"
                    );

                case ErrorCodes::ERR_OVER_REG_QUANTITY:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_OVER_REG_QUANTITY,
                        "Khối lượng hàng vượt quá khối lượng đăng ký"
                    );

                case ErrorCodes::ERR_OVER_MAXIMUM_LOAD:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_OVER_MAXIMUM_LOAD,
                        "Khối lượng hàng vượt quá tải trọng xe"
                    );

                case ErrorCodes::ERR_INVALID_NETWEIGHT:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_INVALID_NETWEIGHT,
                        "Khối lượng hàng tịnh phải lớn hơn 0"
                    );

                case ErrorCodes::ERR_NO_PERMISSION_TO_CREATE_WEIGHING_SLIP:
                    throw new CreateWeighingSlipFailed(
                        ErrorCodes::ERR_NO_PERMISSION_TO_CREATE_WEIGHING_SLIP,
                        "Người dùng không có quyền tạo phiếu cân"
                    );

                default:
                    throw new CannotSaveToDBException(
                        message: 'create: ' . json_encode(['param' => $param]),
                        previous: $e,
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
            $record = $this->WeighingSlipRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }
            $netweight = $record['netweight'] / 1000;
            $voyageBarge = VoyageBarge::find($record->voyage_barge_id);

            if (!$voyageBarge) {
                throw new \Exception("Không tìm thấy thông tin voyage barge với ID: " . $record->voyage_barge_id);
            }

            $transportSchedule = $voyageBarge->transportSchedule;

            $this->TransportScheduleDetailRepos->delete($record->id, $softDelete, $commandMetaInfo, 'weighing_slip_id');

            $this->VoyageBargeRepos->updateDischarged($voyageBarge->id, $netweight, false);
            $scheduleBl = ScheduleBl::find($record->schedule_bl_id);

            if (isset($record->car_plate)) {
                if (isset($record->mooc_no) && $record->mooc_no != null) {
                    $transportTruck = TransportTruck::where('transport_schedule_id', $transportSchedule->id)
                        ->where('good_owner_id', $scheduleBl->good_owner_id)
                        ->where('car_plate', $record->car_plate)
                        ->where('mooc_no', $record->mooc_no)
                        ->first();
                } else {
                    $transportTruck = TransportTruck::where('transport_schedule_id', $transportSchedule->id)
                        ->where('good_owner_id', $scheduleBl->good_owner_id)
                        ->where('car_plate', $record->car_plate)
                        ->first();
                }

                if (isset($transportTruck)) {
                    $transportTruck->total_picked_up_count -= 1;
                    $transportTruck->total_picked_up_quantity -= $record['netweight'];
                    $transportTruck->save();
                }
            }
            $result = $this->WeighingSlipRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            $this->VoyageBargeRepos->reCheckReceiveQuantity($record->schedule_bl_id, $voyageBarge->id);
            $this->VoyageBargeRepos->reCheckDischarged($voyageBarge->id);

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
            $result = $this->WeighingSlipRepos->forceDelete(id: $id);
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
            $result = $this->WeighingSlipRepos->restore(id: $id, meta: $commandMetaInfo);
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

    public function importWeighingSlipFromExcel($uploadedFile)
    {
        $spreadsheet = IOFactory::load($uploadedFile->getPathname());

        $sheet = $spreadsheet->getActiveSheet();
        $transportData = $this->getTransportDataFromSheet($spreadsheet->getSheet(1));

        $weighingSlipDatas = [];
        $cellMap = [
            'A' => 'slip_number',
            'B' => 'ro',
            'C' => 'date_in',
            'D' => 'date_out',
            'E' => 'car_plate',
            'F' => 'mooc_no',
            'G' => 'schedule_bl',
            'H' => 'customer',
            'I' => 'in_weight',
            'J' => 'out_weight',
            'K' => 'note',
        ];
        foreach ($sheet->getRowIterator(4) as $row) {
            $rowIndex = $row->getRowIndex();
            $weighingSlipData = ['row_index' => $rowIndex];

            foreach ($cellMap as $column => $key) {
                $cell = $sheet->getCell($column . $rowIndex);
                $value = $cell->getFormattedValue();
                $weighingSlipData[$key] = $value;
            }
            if ($weighingSlipData['slip_number']) {
                $weighingSlipDatas[] = $weighingSlipData;
            } else {
                break;
            }
        }

        $errors = [];
        $scheduleDetails = [];
        $data = $this->getValidDataWeighingSlip(
            $weighingSlipDatas,
            $transportData,
            $errors,
            $scheduleDetails
        );

        DB::beginTransaction();
        try {
            $this->WeighingSlipRepos->importWeighingSlip($data, $transportData['transport_schedule_id']);
            // $this->TransportScheduleDetailRepos->importTransportScheduleDetail($scheduleDetails);
            foreach ($data as $item) {
                $this->VoyageBargeRepos->reCheckReceiveQuantity($item['schedule_bl_id'], $item['voyage_barge_id']);
                $this->TransportTruckRepos->reCheckPickUp($transportData['transport_schedule_id'], $item['car_plate'], $item['mooc_no']);
            }
            $this->VoyageBargeRepos->reCheckDischarged($transportData['voyage_barge_id']);

            DB::commit();
            return $errors;
        } catch (Exception $e) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'importWeighingSlipFromExcel: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    private function getValidDataWeighingSlip($weighingSlipDatas, $transportData, &$errors, &$scheduleDetails)
    {
        $data = [];
        foreach ($weighingSlipDatas as $item) {
            $weighingSlipData = [];
            if ($item['mooc_no']) {
                $item['car_plate'] = StringHelper::convertCarPlate($item['car_plate']) . '|' . StringHelper::convertCarPlate($item['mooc_no']);
            } else {
                $moocNo = $this->getMoocNo($item['car_plate'], $transportData['transport_schedule_id']);
                $item['car_plate'] = StringHelper::convertCarPlate($item['car_plate']) . '|' . StringHelper::convertCarPlate($moocNo);
            }

            $isNull = $this->checkNullValue($item);
            if ($isNull) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Dữ liệu chưa đủ',
                ];
                continue;
            }
            $isValidDate = $this->checkFormatDate($item);
            if ($isValidDate) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Ngày không hợp lệ',
                ];
                continue;
            }

            // check net weight
            $item['in_weight'] = (float) str_replace(',', '', (string)$item['in_weight']);
            $item['out_weight'] = (float) str_replace(',', '', (string)$item['out_weight']);

            if ($item['in_weight'] - $item['out_weight'] <= 0) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Khối lượng tổng phải lớn hơn khối lượng bì',
                ];
                continue;
            }

            $isCarplateExacly = $this->checkCarplateExacly($item, $transportData['transport_schedule_id'], $transportData['voyage_barge_id']);
            if (!$isCarplateExacly) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Biển số xe chưa đăng ký',
                ];
                continue;
            }

            $isCarplateOwner = $this->checkCarplateWithOwner($item, $transportData['transport_schedule_id'], $transportData['voyage_barge_id']);
            if (!$isCarplateOwner) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Biển số xe chưa đăng ký khớp với chủ hàng',
                ];
                continue;
            }

            $isScheduleBlExacly = $this->checkScheduleBlExacly($item, $transportData['voyage_barge_id']);
            if (!$isScheduleBlExacly) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Bl no không đúng',
                ];
                continue;
            }

            $isCustomerExacly = $this->checkCustomerExacly($item, $transportData['transport_schedule_id'], $transportData['voyage_barge_id']);
            if (!$isCustomerExacly) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Khách hàng không đúng',
                ];
                continue;
            }

            $isDuplicateSlipNumber = $this->checkDuplicateSlipNumber($item, $weighingSlipDatas, $transportData['transport_schedule_id'], $transportData['voyage_barge_id']);
            if ($isDuplicateSlipNumber) {
                $errors[] = [
                    'row_index' => $item['row_index'],
                    'message' => 'Trùng số phiếu cân',
                ];
                continue;
            }

            $weighingSlipData = $this->getWeighingSlipData($item, $transportData);

            // check transport truck
            $model = WeighingSlip::where('slip_number', $item['slip_number'])->first();
            if (!$model) {
                $scheduleDetails[] = $this->getScheduleDetailData(
                    $transportData['voyage_barge_id'],
                    $transportData['transport_schedule_id'],
                    $weighingSlipData
                );
            }
            $data[] = $weighingSlipData;
        }
        $isMax = $this->checkMaxTransportTruck($data, $transportData['transport_schedule_id']);
        if (!$isMax) {
            $errors[] = [
                'row_index' => 0,
                'message' => 'Xe đã vượt quá các giới hạn quy định về trọng tải, khối lượng đăng ký hoặc số lượt lấy',
            ];
            return [];
        }

        return $data;
    }

    private function getWeighingSlipData($item, $transportData)
    {
        $unit = Unit::where('name', 'kg')->first();
        $bl = explode('|', $item['schedule_bl']);
        $item['bl_no'] = $bl[0];
        $item['good_owner'] = $bl[1];
        $item['good'] = $bl[2];
        $car = explode('|', $item['car_plate']);
        $item['car_plate'] = $car[0];
        $item['mooc_no'] = $car[1] ?? null;
        $user = auth()->user();
        $weighingSlipData['transport_order_id'] = null;
        $weighingSlipData['good_unit_id'] = $unit->id ?? null;
        $weighingSlipData['good_id'] = $this->getGoodId($item['good']);
        $weighingSlipData['customer_id'] = $this->getGoodOwnerId($item['customer']);
        $weighingSlipData['weighing_staff_id'] = $user->staff_id ?? $user->id;
        $weighingSlipData['voyage_barge_id'] = $transportData['voyage_barge_id'];
        $weighingSlipData['ro'] = $item['ro'];
        $weighingSlipData['bol'] = $item['bl_no'];
        $weighingSlipData['weighing_date'] = $item['date_in'];
        $weighingSlipData['packaging_num'] = 0;
        $weighingSlipData['packaging_weight'] = 0;
        $weighingSlipData['slip_number'] = $item['slip_number'];
        $weighingSlipData['car_plate'] = $item['car_plate'];
        $weighingSlipData['mooc_no'] = $item['mooc_no'];
        $weighingSlipData['grossweight'] = $item['in_weight'] - $item['out_weight'];
        $weighingSlipData['netweight'] = $weighingSlipData['grossweight'] - $weighingSlipData['packaging_weight'] * $weighingSlipData['packaging_num'];
        $weighingSlipData['tareweight'] = $weighingSlipData['grossweight'] - $weighingSlipData['netweight'];
        $weighingSlipData['in_weight'] = $item['in_weight'];
        $weighingSlipData['out_weight'] = $item['out_weight'];
        $weighingSlipData['date_in'] = $item['date_in'];
        $weighingSlipData['date_out'] = $item['date_out'];
        $weighingSlipData['driver_name'] = $this->getDriverName($item['car_plate']);
        $weighingSlipData['ship_arrival_date'] = $this->getShipArrivalDate($transportData['transport_schedule_id']);
        $weighingSlipData['good_owner_id'] = $this->getGoodOwnerId($item['good_owner']);
        $weighingSlipData['note'] = $item['note'];
        $weighingSlipData['schedule_bl_id'] = $this->getScheduleBlId($item['bl_no'], $transportData['transport_schedule_id']);

        return $weighingSlipData;
    }

    private function getScheduleDetailData($voyageBargeId, $transportScheduleId, $weighingSlipData)
    {
        return [
            'schedule_number' => 1,
            'schedule_id' => $transportScheduleId,
            'voyage_barge_id' => $voyageBargeId,
            'op_date' => $weighingSlipData['date_in'],
            'good_id' => $weighingSlipData['good_id'],
            'discharged' => $weighingSlipData['netweight'] / 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function checkMaxTransportTruck($data, $transportScheduleId)
    {
        $netweightByCar = [];
        $sumCountCar = [];
        $carPlates = array_unique(array_column($data, 'car_plate'));
        $slipNumbers = array_unique(array_column($data, 'slip_number'));

        $validateData = $this->getValidateData($carPlates, $transportScheduleId);

        foreach ($data as $item) {
            if (!isset($netweightByCar[$item['car_plate'] . '_' . $item['mooc_no']])) {
                $netweightByCar[$item['car_plate'] . '_' . $item['mooc_no']] = 0;
            }
            if (!isset($sumCountCar[$item['car_plate'] . '_' . $item['mooc_no']])) {
                $sumCountCar[$item['car_plate'] . '_' . $item['mooc_no']] = 0;
            }
            $netweightByCar[$item['car_plate'] . '_' . $item['mooc_no']] += $item['netweight'];
            $sumCountCar[$item['car_plate'] . '_' . $item['mooc_no']] += 1;

            if (
                $validateData[$item['car_plate'] . '_' . $item['mooc_no']]['maximum_load'] > 0 &&
                $item['netweight'] > $validateData[$item['car_plate'] . '_' . $item['mooc_no']]['maximum_load']
            ) {
                Log::debug('checkMaxTransportTruck maximun_load: ' . json_encode($item) . ', ' . $validateData[$item['car_plate'] . '_' . $item['mooc_no']]['maximum_load']);
                return false;
            }
        }

        foreach ($validateData as $item) {
            if (
                !isset($netweightByCar[$item['car_plate'] . '_' . $item['mooc_no']])
                || !isset($sumCountCar[$item['car_plate'] . '_' . $item['mooc_no']])
            ) {
                continue;
            }
            $sumNetWeight = $this->getQueryWeighingSlipCarPlate($item, $slipNumbers, $transportScheduleId)
                ->sum('netweight');
            $sumCount = $this->getQueryWeighingSlipCarPlate($item, $slipNumbers, $transportScheduleId)
                ->count();

            if ($sumNetWeight + $netweightByCar[$item['car_plate'] . '_' . $item['mooc_no']] > $item['reg_quantity']) {
                Log::debug('checkMaxTransportTruck reg_quantity: ' . json_encode($item) . ', ' . $sumNetWeight . ', ' . $netweightByCar[$item['car_plate'] . '_' . $item['mooc_no']]);
                return false;
            }
            if ($sumCount + $sumCountCar[$item['car_plate'] . '_' . $item['mooc_no']] > $item['pickup_count']) {
                Log::debug('checkMaxTransportTruck pickup_count: ' . json_encode($item) . ', ' . $sumCount . ', ' . $sumCountCar[$item['car_plate'] . '_' . $item['mooc_no']]);
                return false;
            }
        }
        return true;
    }

    private function getQueryWeighingSlipCarPlate($item, $slipNumbers, $transportScheduleId)
    {
        return WeighingSlip::where('car_plate', $item['car_plate'])
            ->where('mooc_no', $item['mooc_no'])
            ->whereNotIn('slip_number', $slipNumbers)
            ->whereHas('scheduleBl', function ($q) use ($transportScheduleId) {
                return $q->where('transport_schedule_id', $transportScheduleId);
            });
    }

    private function getValidateData($carPlates, $transportScheduleId)
    {
        $normalizedCarPlates = array_map(function ($plate) {
            return StringHelper::convertCarPlate($plate);
        }, $carPlates);
        $validateData = TransportTruck::where('transport_schedule_id', $transportScheduleId)
            ->whereIn(
                DB::raw("REPLACE(REPLACE(REPLACE(UPPER(car_plate), ' ', ''), '.', ''), '-', '')"),
                $normalizedCarPlates
            )
            ->distinct()
            ->get(['car_plate', 'mooc_no', 'reg_quantity', 'pickup_count', 'maximum_load'])
            ->mapWithKeys(function ($item) use ($normalizedCarPlates) {
                $carPlate = StringHelper::convertCarPlate($item['car_plate']);
                $moocNo = StringHelper::convertCarPlate($item['mooc_no']);
                return [$carPlate . '_' . $moocNo => $item];
            })
            ->toArray();
        return $validateData;
    }

    private function getMoocNo($carPlate, $transportScheduleId)
    {
        $truck = TransportTruck::where(
            DB::raw("REPLACE(REPLACE(REPLACE(UPPER(car_plate), ' ', ''), '.', ''), '-', '')"),
            StringHelper::convertCarPlate($carPlate)
        )->where('transport_schedule_id', $transportScheduleId)
            ->first();
        return $truck->mooc_no ?? '';
    }

    private function getGoodId($goodName)
    {
        $good = Good::where('name', $goodName)->first();
        return $good->id;
    }

    private function getGoodOwnerId($goodOwnerName)
    {
        $goodOwner = Partner::where('company_name', $goodOwnerName)->first();
        return $goodOwner->id;
    }

    private function getDriverName($carPlate)
    {
        $truck = TransportTruck::where('car_plate', $carPlate)->first();
        return $truck->driver_name ?? 'N/A';
    }

    private function getShipArrivalDate($transportScheduleId)
    {
        try {
            $schedule = TransportSchedule::where('id', $transportScheduleId)->first();
            return $schedule->vesselVoyage->arriving_date;
        } catch (Exception $e) {
            Log::error('getShipArrivalDate: ' . $e->getMessage());
            return now();
        }
    }

    private function checkCarplateExacly($data, $transportScheduleId, $voyageBargeId)
    {
        $isValid = false;

        $voyageBarge = VoyageBarge::where('id', $voyageBargeId)->first();
        $owners = $voyageBarge->details->pluck('owner_good_id');
        $carPlates = TransportTruck::where('transport_schedule_id', $transportScheduleId)
            ->whereIn('good_owner_id', $owners)
            ->where('operator_status', 1)
            ->get();
        $carPlates = $carPlates->map(function ($carPlate) {
            return StringHelper::convertCarPlate($carPlate->car_plate) . '|' . StringHelper::convertCarPlate($carPlate->mooc_no);
        })->all();

        if (in_array(StringHelper::convertCarPlate($data['car_plate']), $carPlates)) {
            $isValid = true;
        }

        return $isValid;
    }

    private function checkCarplateWithOwner($data, $transportScheduleId, $voyageBargeId)
    {
        $carPlate = explode('|', $data['car_plate'])[0];
        $blNo = explode('|', $data['schedule_bl'])[0];
        $bl = ScheduleBl::where('bl_no', $blNo)->where('transport_schedule_id', $transportScheduleId)->first();
        if (!$bl) {
            return false;
        }
        $exists = TransportTruck::where('transport_schedule_id', $transportScheduleId)
            ->where(
                DB::raw("REPLACE(REPLACE(REPLACE(UPPER(car_plate), ' ', ''), '.', ''), '-', '')"),
                StringHelper::convertCarPlate($carPlate)
            )
            ->where('good_owner_id', $bl->good_owner_id)->exists();
        if (!$exists) {
            return false;
        }
        return true;
    }

    private function checkScheduleBlExacly($data, $voyageBargeId)
    {
        $isValid = false;
        $voyageBarge = VoyageBarge::find($voyageBargeId);

        if (!$voyageBarge) {
            return false;
        }

        $scheduleBls = $voyageBarge->scheduleBls->map(function ($scheduleBl) {
            return $scheduleBl->bl_no . '|' . $scheduleBl->goodOwner->company_name . '|' . $scheduleBl->good->name;
        })->all();

        if (in_array($data['schedule_bl'], $scheduleBls)) {
            $isValid = true;
        }
        return $isValid;
    }

    private function checkCustomerExacly($data, $transportScheduleId, $voyageBargeId)
    {
        $isValid = false;
        $voyageBarge = VoyageBarge::find($voyageBargeId);

        if (!$voyageBarge) {
            return false;
        }

        $scheduleBlIds = $voyageBarge->scheduleBls->pluck('id')->all();
        $customerIds = VoyageBargeDetailCustomer::where('transport_schedule_id', $transportScheduleId)
            ->whereIn('schedule_bl_id', $scheduleBlIds)->pluck('partner_id')->all();
        $customers = Partner::whereIn('id', $customerIds)->pluck('company_name')->all();
        if (in_array($data['customer'], $customers)) {
            $isValid = true;
        }
        return $isValid;
    }

    private function checkFormatDate($data)
    {
        $isValid = false;
        $dateIn = $data['date_in'];
        $dateIn = (new DateTime($data['date_in']))->format('Y-m-d H:i:s');
        $dateOut = (new DateTime($data['date_out']))->format('Y-m-d H:i:s');
        if (!DateHelper::isValidDate($dateIn) || !DateHelper::isValidDate($dateOut)) {
            $isValid = true;
        }
        return $isValid;
    }

    private function checkNullValue($data)
    {
        $isValid = false;
        foreach ($data as $key => $value) {
            if ($key != 'ro' && $key != 'mooc_no' && $key != 'note' && is_null($value)) {
                $isValid = true;
                break;
            }
        }
        return $isValid;
    }

    private function checkDuplicateSlipNumber($data, $weighingSlipDatas, $scheduleId, $voyageBargeId)
    {
        $isDuplicate = false;
        foreach ($weighingSlipDatas as $weighingSlipData) {
            $slipNumber = $weighingSlipData['slip_number'];
            $rowIndex = $weighingSlipData['row_index'];
            if ($data['row_index'] == $rowIndex) {
                continue;
            }
            if (isset($data['slip_number']) && $data['slip_number'] == $slipNumber) {
                $isDuplicate = true;
            }
            $exist = WeighingSlip::where('slip_number', $data['slip_number'])
                ->where('voyage_barge_id', '!=', $voyageBargeId)
                ->whereHas('voyageBarge', function ($q) use ($scheduleId) {
                    $q->where('transport_schedule_id', $scheduleId);
                })->first();
            if ($exist) {
                $isDuplicate = true;
            }
        }

        return $isDuplicate;
    }

    private function getScheduleBlId($blNo, $transportScheduleId)
    {
        $bl = ScheduleBl::where([
            'bl_no' => $blNo,
            'transport_schedule_id' => $transportScheduleId
        ])->first();
        return $bl->id;
    }

    public function getTransportDataFromSheet($sheet)
    {
        $transportData = [];
        $cellMap = [
            'A' => 'transport_schedule_id',
            'B' => 'transport_schedule_name',
            'C' => 'voyage_barge_id',
        ];
        foreach ($sheet->getRowIterator(2) as $row) {
            $rowIndex = $row->getRowIndex();
            $dataTransportDetail = [];
            foreach ($cellMap as $column => $key) {
                $cell = $sheet->getCell($column . $rowIndex);
                $dataTransportDetail[$key] = $cell->getValue();
            }
            $transportData[] = $dataTransportDetail;
        }
        $filteredData = array_filter($transportData, function ($item) {
            return !empty(array_filter($item));
        });

        return $filteredData[0];
    }

    public function exportWeighingSlipExcelTemplate($transportData)
    {
        $exportIns = new ExportWeighingSlipExcelTemplate($transportData);
        $dataBuilded = $exportIns->build();
        return $dataBuilded;
    }

    public function getCustomerOptionsByScheduleBlId($scheduleBlId, $voyageBargeId)
    {
        $scheduleBl = ScheduleBl::find($scheduleBlId);

        if (!$scheduleBl) {
            return collect([]);
        }

        $goodOwnerId = $scheduleBl->good_owner_id;
        $customers = Partner::where('parent_id', $goodOwnerId)->get();
        $customerOptions = collect([]);
        $voyageBarge = VoyageBarge::find($voyageBargeId);

        if (!$voyageBarge) {
            return $customerOptions;
        }

        $transportScheduleId = $voyageBarge->transport_schedule_id;
        $customers->each(function ($customer) use ($customerOptions, $scheduleBlId, $voyageBarge, $transportScheduleId, $goodOwnerId) {
            $voyageBargeDetailCustomerAmount = VoyageBargeDetailCustomer::where('transport_schedule_id', $transportScheduleId)
                ->where('destination_port_id', $voyageBarge->location_to)
                ->where('schedule_bl_id', $scheduleBlId)
                ->where('partner_id', $customer->id)
                ->sum('amount') * 1000;
            $totalPickedQuantity = WeighingSlip::where([
                'schedule_bl_id' => $scheduleBlId,
                'customer_id' => $customer->id,
                'good_owner_id' => $goodOwnerId,
            ])->sum('netweight');

            if ($voyageBargeDetailCustomerAmount > 0) {
                $customerOptions->push([
                    'value' => $customer->id,
                    'label' => $customer->company_name . ' | Đã lấy: ' . number_format($totalPickedQuantity) . '/' . number_format($voyageBargeDetailCustomerAmount) . ' kg',
                ]);
            }
        });

        // add good owner as customer option
        $voyageBargeDetailCustomerAmount = VoyageBargeDetailCustomer::where('transport_schedule_id', $transportScheduleId)
            ->where('destination_port_id', $voyageBarge->location_to)
            ->where('schedule_bl_id', $scheduleBlId)
            ->where('partner_id', $goodOwnerId)
            ->sum('amount') * 1000;
        $totalPickedQuantity = WeighingSlip::where([
            'schedule_bl_id' => $scheduleBlId,
            'customer_id' => $goodOwnerId,
            'good_owner_id' => $goodOwnerId,
        ])->sum('netweight');

        if ($voyageBargeDetailCustomerAmount > 0) {
            $companyName = Partner::find($goodOwnerId)->company_name;
            $customerOptions->push([
                'value' => $goodOwnerId,
                'label' => $companyName . ' | Đã lấy: ' . number_format($totalPickedQuantity) . '/' . number_format($voyageBargeDetailCustomerAmount) . ' kg',
            ]);
        }

        return $customerOptions->unique('value')->values();
    }
}
