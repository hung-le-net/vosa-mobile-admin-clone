<?php

namespace App\Services\WTransportTruck;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\Business\WTransportTruckException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\ErrorCodes;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Models\Partner;
use App\Models\WTransportOrder;
use App\Models\WTransportTruck;
use App\Models\WWeighingSlip;
use App\Repositories\WTransportTruck\IWTransportTruckRepository;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WTransportTruckService extends \App\Services\BaseService implements IWTransportTruckService
{
    private ?IWTransportTruckRepository $repo = null;

    public function __construct(IWTransportTruckRepository $repos)
    {
        $this->repo = $repos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WTransportTruck
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WTransportTruck
    {
        try {
            $query = $this->repo->queryOnAField(['id', $id]);
            $query = $this->repo->with($withs, $query);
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
     * @return Collection<int,DanhMuc>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repo->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['w_transport_order_id'])) {
                $query = $this->repo->queryOnAField(['w_transport_order_id', '=', $rawConditions['w_transport_order_id']], $query);
            }

            if (isset($rawConditions['partner_name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['partner_name']);
                $query = $query->whereHas('partner', function ($query) use ($param) {
                    $query->where('company_name', 'LIKE', '%' . $param . '%');
                });
            }

            if (isset($rawConditions['order_state'])) {
                $state = $rawConditions['order_state'];
                $query = $query->whereHas('wTransportOrder', function ($query) use ($state) {
                    $query->where('state', $state);
                });
            }

            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->repo->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['name' => $param]);
            }

            if (isset($rawConditions['address'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['address']);
                $query = $this->repo->queryOnAField(["upper(address)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['address' => $param]);
            }

            if (isset($rawConditions['driver_name']) && $rawConditions['driver_name'] !== '') {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['driver_name']);
                $query = $this->repo->queryOnAField(["upper(driver_name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['driver_name' => $param]);
            }

            if (isset($rawConditions['driver_phone'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['driver_phone']);
                $query = $this->repo->queryOnAField(["upper(driver_phone)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['driver_phone' => $param]);
            }

            if (isset($rawConditions['driver_id'])) {
                $query = $this->repo->queryOnAField(['driver_id', '=', $rawConditions['driver_id']], $query);
            }

            if (isset($rawConditions['car_plate'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['car_plate']);
                $query = $this->repo->queryOnAField(["upper(car_plate)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['car_plate' => $param]);
            }

            if (isset($rawConditions['mooc_no'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['mooc_no']);
                $query = $this->repo->queryOnAField(["upper(mooc_no)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['mooc_no' => $param]);
            }

            if (isset($rawConditions['operator_status'])) {
                $query = $this->repo->queryOnAField(['operator_status', '=', $rawConditions['operator_status']], $query);
            }

            if (isset($rawConditions['type'])) {
                $query = $this->repo->queryOnAField(['type', '=', $rawConditions['type']], $query);
            }

            if (isset($rawConditions['w_transport_order_id'])) {
                $query = $this->repo->queryOnAField(['w_transport_order_id', '=', $rawConditions['w_transport_order_id']], $query);
            }

            if (isset($rawConditions['w_vessel_voyage_id'])) {
                $wTransportOrder = WTransportOrder::where('w_vessel_voyage_id', $rawConditions['w_vessel_voyage_id'])->first();
                if ($wTransportOrder) {
                    $rawConditions['w_transport_order_id'] = $wTransportOrder->id;
                    $query = $this->repo->queryOnAField(['w_transport_order_id', '=', $rawConditions['w_transport_order_id']], $query);
                }
            }

            if (isset($rawConditions['default'])) {
                $query = $this->repo->queryOnAField(['default', '=', $rawConditions['default']], $query);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->repo->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->repo->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            if (isset($rawConditions['available_pickup']) && $rawConditions['available_pickup'] == true) {
                $query = $query->whereRaw('pickup_count - picked_up_count > 0');
            }

            $query = $this->repo->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->repo->sort($query, $sort)->get();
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
     * @return WTransportTruck
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WTransportTruck
    {
        DB::beginTransaction();
        try {
            #1 Create
            $wTransportOrder = WTransportOrder::where('id', $param['w_transport_order_id'])->first();

            if (!$param['partner_id']) {
                $param['partner_id'] = $wTransportOrder->partner_id;
            }
            $record = $this->repo->create($param, $commandMetaInfo);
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
     * @return WTransportTruck
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WTransportTruck
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->repo->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            $wTransportOrder = WTransportOrder::find($record->w_transport_order_id);
            if (!$param['partner_id']) {
                $param['partner_id'] = $wTransportOrder->partner_id;
            }
            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->repo->update($param, $commandMetaInfo);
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
            $record = $this->repo->getSingleObject($id)->first();

            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            if ($record->car_plate) {
                $targetPlate = !empty($record->mooc_no)
                    ? trim($record->car_plate) . ' / ' . trim($record->mooc_no)
                    : trim($record->car_plate);

                $hasWeighingSlip = WWeighingSlip::where('w_transport_order_id', $record->w_transport_order_id)
                    ->where('car_plate', $targetPlate)
                    ->exists();

                if ($hasWeighingSlip) {
                    throw new WTransportTruckException(ErrorCodes::ERR_W_TRANSPORT_TRUCK, message: "Xe đã được đưa vào sử dụng, không được phép xóa");
                }
            }

            $result = $this->repo->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            switch ($ex->getCode()) {
                case ErrorCodes::ERR_W_TRANSPORT_TRUCK:
                    throw new WTransportTruckException(
                        ErrorCodes::ERR_W_TRANSPORT_TRUCK,
                        "Xe đã được đưa vào sử dụng, không được phép xóa"
                    );
                default:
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
            $result = $this->repo->forceDelete(id: $id);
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
            $result = $this->repo->restore(id: $id, meta: $commandMetaInfo);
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

    public function readDataFromExcelFile($file)
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();

        $data = [];
        $highestRow = $worksheet->getHighestRow();

        for ($row = 2; $row <= $highestRow; $row++) {
            $car_plate = $worksheet->getCell('B' . $row)->getValue();
            $mooc_no = $worksheet->getCell('C' . $row)->getValue();
            $driver_name = $worksheet->getCell('D' . $row)->getValue();
            $driver_id = $worksheet->getCell('E' . $row)->getValue();
            $driver_phone = $worksheet->getCell('F' . $row)->getValue();
            $pickup_count = $worksheet->getCell('G' . $row)->getValue();
            $reg_quantity = $worksheet->getCell('H' . $row)->getValue();
            $partner_name = $worksheet->getCell('I' . $row)->getValue();
            $note = $worksheet->getCell('J' . $row)->getValue();

            // Check if all fields are null/empty
            $allFieldsEmpty = empty($car_plate) &&
                empty($mooc_no) &&
                empty($driver_name) &&
                empty($driver_id) &&
                empty($driver_phone) &&
                empty($pickup_count) &&
                empty($reg_quantity) &&
                empty($partner_name) &&
                empty($note);

            // Skip row if all fields are empty
            if ($allFieldsEmpty) {
                continue;
            }

            $data[] = [
                'unique_key' => Str::uuid()->toString(),
                'car_plate' => $car_plate,
                'mooc_no' => $mooc_no,
                'driver_name' => $driver_name,
                'driver_id' => $driver_id,
                'driver_phone' => $driver_phone,
                'pickup_count' => is_numeric($pickup_count) ? (int) $pickup_count : 1,
                'reg_quantity' => is_numeric($reg_quantity) ? (int) $reg_quantity : 0,
                'partner_name' => $partner_name,
                'note' => $note,
                'status' => 'init',
            ];
        }

        return $data;
    }

    public function validateDataImport($request)
    {
        $w_transport_order_id = $request->get('w_transport_order_id');
        $allRecord = WTransportTruck::where('w_transport_order_id', $w_transport_order_id)->get();
        $commingData = collect($request->get('data', []));

        $wTransportOrder = WTransportOrder::with(['partnerOfShipOwnerWTransportOrderExport'])->find($w_transport_order_id);

        $partnerOptionIds = $wTransportOrder->partnerOfShipOwnerWTransportOrderExport?->ids_ship_owner ?? '[]';
        $partnerOptionIds = json_decode($partnerOptionIds, true);
        $partners         = Partner::whereIn('id', [...$partnerOptionIds, $wTransportOrder->partner_id])->get();

        // Convert partner names to lowercase
        $existingPartners = $partners->keyBy(function ($item) {
            return mb_strtolower($item->company_name);
        });

        $success = true;
        $existingCombinations = [];


        // Create a map of existing combinations in the database
        foreach ($allRecord as $record) {
            // If mooc_no is empty, use a special prefix
            $key = !empty($record->mooc_no) ? $record->mooc_no . '-' . $record->car_plate : 'empty-' . $record->car_plate;
            $existingCombinations[$key] = true;
        }

        $validatedData = $commingData->map(function ($item, $index) use (&$success, $existingCombinations, $commingData, $w_transport_order_id, $existingPartners, $wTransportOrder) {
            $reasons = [];
            $car_plate = $item['car_plate'] ?? null;
            $mooc_no = $item['mooc_no'] ?? null;
            $partner_name = $item['partner_name'] ?? null;

            $item['w_transport_order_id'] = $w_transport_order_id;

            // Check if car_plate is empty
            if (empty($car_plate)) {
                $reasons[] = 'Biển số xe không được để trống';
            }

            // Validate pickup_count is numeric
            $pickup_count = $item['pickup_count'] ?? null;
            if (!empty($pickup_count) && !is_numeric($pickup_count)) {
                $reasons[] = 'Số lần lấy hàng phải là số';
            }

            // Validate reg_quantity is numeric
            $reg_quantity = $item['reg_quantity'] ?? null;
            if (!empty($reg_quantity) && !is_numeric($reg_quantity)) {
                $reasons[] = 'Số lượng đăng ký phải là số';
            }

            if (!empty($partner_name)) {
                $partner = $existingPartners->get(mb_strtolower($partner_name));
                if (is_null($partner)) {
                    $reasons[] = 'Đối tác ' . $partner_name . ' không tồn tại';
                } else {
                    $item['partner_id'] = $partner->id;
                }
            } else {
                $item['partner_id'] = $wTransportOrder->partner_id;
            }

            // Check uniqueness based on car_plate and mooc_no (if provided)
            if (!empty($car_plate)) {
                // Create a combination key - if mooc_no is empty, we'll just use the car_plate
                $combination = !empty($mooc_no) ? $mooc_no . '-' . $car_plate : 'empty-' . $car_plate;

                // Check if this combination already exists in the database
                if (isset($existingCombinations[$combination])) {
                    $reasons[] = 'Cặp số mooc và biển số xe đã tồn tại trong kế hoạch';
                }

                // Check for duplicates within the incoming data
                $duplicateCount = 0;
                foreach ($commingData as $otherItem) {
                    $otherCarPlate = $otherItem['car_plate'] ?? null;
                    $otherMoocNo = $otherItem['mooc_no'] ?? null;

                    if (!empty($otherCarPlate)) {
                        $otherCombination = !empty($otherMoocNo) ? $otherMoocNo . '-' . $otherCarPlate : 'empty-' . $otherCarPlate;
                        if ($otherCombination === $combination) {
                            $duplicateCount++;
                        }
                    }
                }

                if ($duplicateCount > 1) {
                    $reasons[] = 'Cặp số mooc và biển số xe đã tồn tại trong dữ liệu nhập';
                }
            }

            if (!empty($reasons)) {
                $item['status'] = 'invalid';
                $item['reasons'] = $reasons;
                $success = false;
            } else {
                $item['status'] = 'valid';
                $item['reasons'] = [];
            }

            return $item;
        });

        // Sort invalid items to the top
        $validatedData = $validatedData->sortBy(function ($item) {
            return $item['status'] === 'invalid' ? 0 : 1;
        })->values();

        return [
            'success' => $success,
            'validatedData' => $validatedData,
        ];
    }

    public function importFromExcel($request)
    {
        try {
            DB::beginTransaction();

            $commingData = $request->get('data', []);

            $finalData = collect($commingData)->map(function ($item) {
                return [
                    'w_transport_order_id' => $item['w_transport_order_id'],
                    'car_plate' => $item['car_plate'],
                    'mooc_no' => $item['mooc_no'],
                    'driver_name' => $item['driver_name'],
                    'driver_id' => $item['driver_id'],
                    'driver_phone' => $item['driver_phone'],
                    'pickup_count' => $item['pickup_count'] ?? 0,
                    'reg_quantity' => $item['reg_quantity'] ?? 0,
                    'note' => $item['note'],
                    'partner_id' => $item['partner_id'],
                ];
            });

            WTransportTruck::insert($finalData->toArray());

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
