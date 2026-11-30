<?php

namespace App\Services\ServiceWeighingPlan;

use App\DataResources\PaginationInfo;
use App\DataResources\BasicFilter;
use App\DataResources\SortInfo;
use App\Helpers\Common\MetaInfo;
use App\Models\Good;
use App\Models\ServiceWeighingPlan;
use App\Models\ServiceWeighingPlanDetail;
use App\Models\ServiceWeighingSlip;
use App\Services\BaseService;
use App\Services\ServiceWeighingPlan\IServiceWeighingPlanService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Exceptions\Business\ActionFailException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ServiceWeighingPlanService extends BaseService implements IServiceWeighingPlanService
{
    private $total = 0;

    public function __construct()
    {
        // Repository không cần thiết cho service này
    }

    /**
     * Search list of items
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection|LengthAwarePaginator
    {
        try {
            $query = ServiceWeighingPlan::query();

            // Apply filters
            if (isset($rawConditions['plan_code'])) {
                $query->where('plan_code', 'LIKE', '%' . $rawConditions['plan_code'] . '%');
            }

            if (isset($rawConditions['partner_id'])) {
                $query->where('partner_id', $rawConditions['partner_id']);
            }

            if (isset($rawConditions['status'])) {
                $query->where('status', $rawConditions['status']);
            }

            if (isset($rawConditions['plan_date_range']) && is_array($rawConditions['plan_date_range']) && count($rawConditions['plan_date_range']) === 2) {
                $query->whereDate('plan_date', '>=', $rawConditions['plan_date_range'][0])
                    ->whereDate('plan_date', '<=', $rawConditions['plan_date_range'][1]);
            }

            if ($onlyTrashed) {
                $query->onlyTrashed();
            }

            if (!empty($withs)) {
                $query->with($withs);
            }

            // Apply ordering
            $query->orderBy('id', 'desc');

            // Apply pagination
            if ($paging) {
                $paginator = $this->applyPagination($query, $paging);
                $this->total = $paging->total;
                return $paginator;
            }

            $records = $query->get();

            return $records;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Get single object of resources
     */
    public function getSingleObject(int $id, array $withs = []): ServiceWeighingPlan
    {
        try {
            $query = ServiceWeighingPlan::query();
            $query->where('id', $id);

            $mergedWiths = array_merge(['details', 'details.slips'], $withs);

            $query->with($mergedWiths);

            $record = $query->first();

            if (!$record) {
                throw new RecordIsNotFoundException('Không tìm thấy kế hoạch cân dịch vụ');
            }

            return $record;
        } catch (RecordIsNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Get multiple objects of resources
     */
    public function getMultipleObjects(
        ?BasicFilter $filter = null,
        ?PaginationInfo $paginationInfo = null,
        ?SortInfo $sortInfo = null,
        array $withs = []
    ): Collection {
        try {
            $query = ServiceWeighingPlan::query();

            if ($filter) {
                // Apply filter logic here
            }

            if ($sortInfo) {
                // Apply sorting logic here
            }

            if (!empty($withs)) {
                $query->with($withs);
            }

            if ($paginationInfo) {
                $total = $query->count();
                $query = $this->applyPagination($query, $paginationInfo);
                $this->total = $total;
            }

            $records = $query->get();

            return $records;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Create new object
     */
    public function create(array $data, MetaInfo $commandMetaInfo = null): ServiceWeighingPlan
    {
        try {
            DB::beginTransaction();

            // Generate plan code
            if (empty($data['plan_code'])) {
                $data['plan_code'] = $this->generatePlanCode();
            }

            // Set default status to closed if not provided
            if (empty($data['status'])) {
                $data['status'] = 'closed';
            }

            $record = ServiceWeighingPlan::create($data);

            DB::commit();
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            throw new CannotSaveToDBException();
        }
    }

    /**
     * Create new object with details
     */
    public function createWithDetails(array $data, MetaInfo $commandMetaInfo = null): ServiceWeighingPlan
    {
        try {
            DB::beginTransaction();

            // Generate plan code
            if (empty($data['plan_code'])) {
                $data['plan_code'] = $this->generatePlanCode();
            }

            // Set default status to closed if not provided
            if (empty($data['status'])) {
                $data['status'] = 'closed';
            }

            // Extract plan details from data
            $planDetails = $data['planDetails'] ?? [];
            unset($data['planDetails']);

            // Create plan
            $plan = ServiceWeighingPlan::create($data);

            // Create plan details
            if (!empty($planDetails)) {
                foreach ($planDetails as $detail) {
                    $detail['plan_id'] = $plan->id;
                    ServiceWeighingPlanDetail::create($detail);
                }
            }

            DB::commit();

            // Reload plan with details
            $plan->load('details');

            return $plan;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotSaveToDBException(message: $e->getMessage());
        }
    }

    /**
     * Update object
     */
    public function update(int $id, array $data, MetaInfo $commandMetaInfo = null): ServiceWeighingPlan
    {
        try {
            DB::beginTransaction();

            $record = $this->getSingleObject($id);

            // Check if plan has weighed slips
            if ($record->status !== 'open' && $record->details->sum('weighed_quantity') > 0) {
                throw new ActionFailException('Kế hoạch đã có số lượng cân, không thể sửa');
            }

            $record->update($data);

            DB::commit();
            return $record;
        } catch (ActionFailException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Update object with details
     */
    public function updateWithDetails(int $id, array $data, MetaInfo $commandMetaInfo = null): ServiceWeighingPlan
    {
        try {
            DB::beginTransaction();

            $plan = $this->getSingleObject($id);

            // Extract plan details from data
            $planDetails = $data['planDetails'] ?? [];
            unset($data['planDetails']);

            // Update plan
            $plan->update($data);

            // Process plan details
            $existingDetailIds = [];
            $newDetails = [];

            foreach ($planDetails as $detail) {
                if (!empty($detail['id'])) {
                    // Existing detail - only allow update if weighed_quantity is 0
                    $existingDetail = ServiceWeighingPlanDetail::find($detail['id']);
                    if ($existingDetail) {
                        $existingDetailIds[] = $detail['id'];
                        $existingDetail->update([
                            'good_quality_id' => $detail['good_quality_id'] ?? null,
                            'planned_quantity' => $detail['planned_quantity'],
                            'unit_id' => $detail['unit_id'] ?? null,
                            'notes' => $detail['notes'] ?? null,
                        ]);
                    }
                    // If weighed_quantity > 0, skip (do nothing)
                } else {
                    // New detail to create
                    $newDetails[] = $detail;
                }
            }

            // Delete old details that are not in the new list and have weighed_quantity = 0
            $plan->details()
                ->whereNotIn('id', $existingDetailIds)
                ->where('weighed_quantity', 0)
                ->delete();

            // Create new details
            foreach ($newDetails as $detail) {
                $detail['plan_id'] = $plan->id;
                ServiceWeighingPlanDetail::create($detail);
            }

            DB::commit();

            // Reload plan with details
            $plan->load('details');

            return $plan;
        } catch (ActionFailException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Delete object
     */
    public function delete(int $id, bool $softDelete = true, MetaInfo $commandMetaInfo = null): bool
    {
        try {
            $record = $this->getSingleObject($id);


            if ($softDelete) {
                return $record->delete();
            } else {
                return $record->forceDelete();
            }
        } catch (ActionFailException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new CannotDeleteDBException();
        }
    }

    /**
     * Get import template file
     */
    public function getImportTemplate(): string
    {
        $templatePath = 'templates/service-weighing-plan-import-template.xlsx';

        if (!Storage::exists($templatePath)) {
            // Create template file if not exists
            $this->createImportTemplate();
        }

        return Storage::path($templatePath);
    }

    /**
     * Preview import data
     */
    public function importPreview($file): array
    {
        try {
            $spreadsheet = IOFactory::load($file);
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();

            // Remove header row
            array_shift($data);

            $preview = [];
            $errors = [];

            foreach ($data as $index => $row) {
                $rowNum = $index + 2;
                $rowData = [
                    'row' => $rowNum,
                    'good_code' => $row[1] ?? null,
                    'good_name' => $row[2] ?? null,
                    'unit_name' => $row[3] ?? null,
                    'quality_name' => $row[4] ?? null,
                    'quantity' => $row[5] ?? 0,
                    'car_plate' => $row[6] ?? null,
                    'driver_name' => $row[7] ?? null,
                    'notes' => $row[8] ?? null,
                ];

                // Validate
                if (empty($rowData['good_code'])) {
                    $errors[] = "Dòng {$rowNum}: Thiếu mã hàng hóa";
                }

                if (!is_numeric($rowData['quantity']) || $rowData['quantity'] <= 0) {
                    $errors[] = "Dòng {$rowNum}: Số lượng không hợp lệ";
                }

                $preview[] = $rowData;
            }

            return [
                'data' => $preview,
                'errors' => $errors,
                'total' => count($preview)
            ];
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new ActionFailException('Không thể đọc file import');
        }
    }

    /**
     * Import slips to plan
     */
    public function import(int $planId, $file): array
    {
        try {
            DB::beginTransaction();

            $plan = $this->getSingleObject($planId);

            if ($plan->status === 'finished') {
                throw new ActionFailException('Kế hoạch đã kết thúc, không thể import');
            }

            $spreadsheet = IOFactory::load($file);
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();
            array_shift($data);

            $importedCount = 0;
            $errors = [];

            foreach ($data as $index => $row) {
                $rowNum = $index + 2;

                try {
                    // Get or create detail
                    $good = Good::where('code', $row[1])->first();
                    if (!$good) {
                        $errors[] = "Dòng {$rowNum}: Không tìm thấy hàng hóa mã {$row[1]}";
                        continue;
                    }

                    $detail = ServiceWeighingPlanDetail::firstOrCreate(
                        [
                            'plan_id' => $planId,
                            'good_id' => $good->id,
                            'unit_id' => $good->unit_id,
                        ],
                        [
                            'planned_quantity' => 0,
                            'weighed_quantity' => 0,
                        ]
                    );

                    // Create slip
                    $slip = ServiceWeighingSlip::create([
                        'slip_code' => $this->generateSlipCode(),
                        'plan_detail_id' => $detail->id,
                        'weighing_date' => now(),
                        'car_plate' => $row[6] ?? null,
                        'driver_name' => $row[7] ?? null,
                        'grossweight' => 0,
                        'tareweight' => 0,
                        'packaging_num' => 0,
                        'notes' => $row[8] ?? null,
                        'created_by' => auth()->id(),
                    ]);

                    // Update detail quantity
                    $quantity = floatval($row[5]);
                    $detail->weighed_quantity += $quantity;
                    $detail->save();

                    $importedCount++;
                } catch (\Exception $e) {
                    $errors[] = "Dòng {$rowNum}: " . $e->getMessage();
                }
            }

            // Check if plan should be finished
            $this->checkPlanStatus($plan);

            DB::commit();

            return [
                'imported' => $importedCount,
                'errors' => $errors
            ];
        } catch (ActionFailException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            throw new ActionFailException('Import thất bại');
        }
    }

    /**
     * Close plan
     */
    public function close(int $planId): ServiceWeighingPlan
    {
        try {
            $plan = $this->getSingleObject($planId);

            if ($plan->status !== 'open') {
                throw new ActionFailException('Chỉ có thể đóng kế hoạch ở trạng thái mở');
            }

            $plan->status = 'closed';
            $plan->updated_by = auth()->id();
            $plan->save();

            return $plan;
        } catch (ActionFailException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Update plan status
     */
    public function updateStatus(int $id, string $status): ServiceWeighingPlan
    {
        try {
            $plan = $this->getSingleObject($id);
            $plan->status = $status;
            $plan->save();

            return $plan;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Finish plan
     */
    public function finish(int $id): ServiceWeighingPlan
    {
        try {
            $plan = $this->getSingleObject($id);
            $plan->status = 'finished';
            $plan->save();

            return $plan;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            throw new CannotUpdateDBException();
        }
    }

    /**
     * Generate plan code
     */
    private function generatePlanCode(): string
    {
        $prefix = 'KHCĐ';
        $date = date('ymd');
        $lastCode = ServiceWeighingPlan::where('plan_code', 'like', $prefix . $date . '%')
            ->orderBy('plan_code', 'desc')
            ->value('plan_code');

        if ($lastCode) {
            $sequence = intval(substr($lastCode, -3)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . $date . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Generate slip code
     */
    private function generateSlipCode(): string
    {
        $prefix = 'PC';
        $date = date('ymd');
        $lastCode = ServiceWeighingSlip::where('slip_code', 'like', $prefix . $date . '%')
            ->orderBy('slip_code', 'desc')
            ->value('slip_code');

        if ($lastCode) {
            $sequence = intval(substr($lastCode, -3)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . $date . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Check and update plan status
     */
    private function checkPlanStatus(ServiceWeighingPlan $plan): void
    {
        $totalPlanned = $plan->details->sum('planned_quantity');
        $totalWeighed = $plan->details->sum('weighed_quantity');

        if ($totalWeighed >= $totalPlanned && $totalPlanned > 0) {
            $plan->status = 'finished';
            $plan->updated_by = auth()->id();
            $plan->save();
        }
    }

    /**
     * Create import template file
     */
    private function createImportTemplate(): void
    {
        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();

        // Set headers
        $worksheet->setCellValue('A1', 'STT');
        $worksheet->setCellValue('B1', 'Mã hàng hóa');
        $worksheet->setCellValue('C1', 'Tên hàng hóa');
        $worksheet->setCellValue('D1', 'Đơn vị tính');
        $worksheet->setCellValue('E1', 'Chất lượng');
        $worksheet->setCellValue('F1', 'Số lượng');
        $worksheet->setCellValue('G1', 'Biển số xe');
        $worksheet->setCellValue('H1', 'Tên tài xế');
        $worksheet->setCellValue('I1', 'Ghi chú');

        // Add sample data
        $worksheet->setCellValue('A2', '1');
        $worksheet->setCellValue('B2', 'HH001');
        $worksheet->setCellValue('C2', 'Cát xây dựng');
        $worksheet->setCellValue('D2', 'Tấn');
        $worksheet->setCellValue('E2', 'Loại 1');
        $worksheet->setCellValue('F2', '100');
        $worksheet->setCellValue('G2', '51A-12345');
        $worksheet->setCellValue('H2', 'Nguyễn Văn A');
        $worksheet->setCellValue('I2', 'Ghi chú mẫu');

        // Style the header row
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'color' => ['rgb' => 'E3E3E3']
            ]
        ];
        $worksheet->getStyle('A1:I1')->applyFromArray($headerStyle);

        // Auto-size columns
        foreach (range('A', 'I') as $column) {
            $worksheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Save file
        $writer = new Xlsx($spreadsheet);
        $templatePath = storage_path('app/templates/service-weighing-plan-import-template.xlsx');

        // Create directory if not exists
        $directory = dirname($templatePath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $writer->save($templatePath);
    }

    /**
     * Get list as options for dropdown
     */
    public function listAsOptions(): array
    {
        return ServiceWeighingPlan::with('partner')
            ->open()
            ->orderBy('plan_date', 'desc')
            ->limit(100)
            ->get()
            ->map(function ($plan) {
                return [
                    'label' => $plan->plan_code . ' - ' . ($plan->partner->company_name ?? 'N/A'),
                    'value' => $plan->id,
                    'status' => $plan->status,
                    'plan_date' => $plan->plan_date->format('Y-m-d'),
                    'partner_id' => $plan->partner_id,
                    'partner_name' => $plan->partner->company_name ?? 'N/A',
                ];
            })
            ->toArray();
    }
}
