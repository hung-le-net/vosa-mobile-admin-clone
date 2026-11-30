<?php

namespace App\Services\ServiceWeighingSlip;

use App\Models\ServiceWeighingSlip;
use App\Services\ServiceWeighingSlip\IServiceWeighingSlipService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ServiceWeighingSlipService implements IServiceWeighingSlipService
{
    /**
     * Search service weighing slips
     * @param array $filters
     * @return array
     */
    public function search(array $filters): array
    {
        $query = ServiceWeighingSlip::with([
            'planDetail.plan.partner',
            'planDetail.good',
            'planDetail.unit',
            'weighingStaff',
            'creator',
            'plan',
            'plan.partner'
        ]);

        // Apply filters
        if (!empty($filters['slip_code'])) {
            $query->where('slip_code', 'like', '%' . $filters['slip_code'] . '%');
        }

        if (!empty($filters['partner_id'])) {
            $query->whereHas('planDetail.plan', function (Builder $q) use ($filters) {
                $q->where('partner_id', $filters['partner_id']);
            });
        }

        if (!empty($filters['plan_id'])) {
            $query->whereHas('planDetail.plan', function (Builder $q) use ($filters) {
                $q->where('id', $filters['plan_id']);
            });
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('weighing_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('weighing_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['good_name'])) {
            $query->whereHas('planDetail.good', function (Builder $q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['good_name'] . '%');
            });
        }

        // Pagination
        $perPage = $filters['per_page'] ?? $filters['pageSize'] ?? 20;
        $page = $filters['page'] ?? 1;

        $total = $query->count();
        $slips = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'data' => $slips,
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($total / $perPage),
            ]
        ];
    }

    /**
     * Get service weighing slip by id
     * @param int $id
     * @return ServiceWeighingSlip|null
     */
    public function getById(int $id): ?ServiceWeighingSlip
    {
        return ServiceWeighingSlip::with([
            'planDetail.plan.partner',
            'planDetail.good',
            'planDetail.unit',
            'weighingStaff',
            'creator'
        ])->find($id);
    }

    /**
     * Delete service weighing slip
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $slip = $this->getById($id);

        if (!$slip) {
            return false;
        }

        // Update weighed_quantity in plan detail
        if ($slip->planDetail) {
            $newWeighedQuantity = max(0, $slip->planDetail->weighed_quantity - $slip->netweight);
            $slip->planDetail->weighed_quantity = $newWeighedQuantity;
            $slip->planDetail->save();
        }

        return $slip->delete();
    }

    /**
     * Export service weighing slips to Excel
     * @param array $filters
     * @return string
     */
    public function export(array $filters): string
    {
        $query = ServiceWeighingSlip::with([
            'planDetail.plan.partner',
            'planDetail.good',
            'planDetail.unit',
            'weighingStaff',
            'creator'
        ]);

        // Apply same filters as search
        if (!empty($filters['slip_code'])) {
            $query->where('slip_code', 'like', '%' . $filters['slip_code'] . '%');
        }

        if (!empty($filters['partner_id'])) {
            $query->whereHas('planDetail.plan', function (Builder $q) use ($filters) {
                $q->where('partner_id', $filters['partner_id']);
            });
        }

        if (!empty($filters['plan_id'])) {
            $query->whereHas('planDetail.plan', function (Builder $q) use ($filters) {
                $q->where('id', $filters['plan_id']);
            });
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('weighing_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('weighing_date', '<=', $filters['date_to']);
        }

        $slips = $query->orderBy('id', 'desc')->get();

        // Create spreadsheet using PhpSpreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers
        $headers = [
            'Mã phiếu cân',
            'Thời gian cân',
            'Mã kế hoạch',
            'Khách hàng',
            'Hàng hóa',
            'Trọng lượng cả',
            'Trọng lượng bì',
            'Trọng lượng',
            'Số lượng bao',
            'Trọng lượng bao',
            'Biển số xe',
            'Số B/L',
            'Ghi chú',
        ];

        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '1', $header);
            $column++;
        }

        // Style header row
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'E3E3E3']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER
            ]
        ];
        $sheet->getStyle('A1:M1')->applyFromArray($headerStyle);

        // Set column widths
        $columnWidths = [
            'A' => 18,
            'B' => 20,
            'C' => 15,
            'D' => 25,
            'E' => 25,
            'F' => 15,
            'G' => 15,
            'H' => 15,
            'I' => 12,
            'J' => 15,
            'K' => 15,
            'L' => 15,
            'M' => 30,
        ];
        foreach ($columnWidths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Add data rows
        $row = 2;
        foreach ($slips as $slip) {
            $sheet->setCellValue('A' . $row, $slip->slip_code);
            $sheet->setCellValue('B' . $row, $slip->weighing_date->format('d/m/Y H:i'));
            $sheet->setCellValue('C' . $row, $slip->planDetail->plan->plan_code ?? 'N/A');
            $sheet->setCellValue('D' . $row, $slip->planDetail->plan->partner->company_name ?? 'N/A');
            $sheet->setCellValue('E' . $row, $slip->planDetail->good->name ?? 'N/A');
            $sheet->setCellValue('F' . $row, number_format($slip->grossweight, 3));
            $sheet->setCellValue('G' . $row, number_format($slip->tareweight, 3));
            $sheet->setCellValue('H' . $row, number_format($slip->netweight, 3));
            $sheet->setCellValue('I' . $row, $slip->packaging_num);
            $sheet->setCellValue('J' . $row, number_format($slip->packaging_weight, 3));
            $sheet->setCellValue('K' . $row, $slip->car_plate ?? 'N/A');
            $sheet->setCellValue('L' . $row, $slip->bol ?? 'N/A');
            $sheet->setCellValue('M' . $row, $slip->notes ?? 'N/A');
            $row++;
        }

        // Save file
        $fileName = 'service-weighing-slips-' . date('Y-m-d-H-i-s') . '.xlsx';
        $filePath = storage_path('app/exports/' . $fileName);

        // Ensure directory exists
        $directory = dirname($filePath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        return $filePath;
    }

    /**
     * Get list as options for dropdown
     * @return array
     */
    public function listAsOptions(): array
    {
        return ServiceWeighingSlip::with(['planDetail.plan.partner', 'planDetail.good'])
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get()
            ->map(function ($slip) {
                return [
                    'label' => $slip->slip_code . ' - ' . ($slip->planDetail?->good?->name ?? 'N/A'),
                    'value' => $slip->id,
                    'plan_code' => $slip->planDetail?->plan?->plan_code,
                    'partner_name' => $slip->planDetail?->plan?->partner?->name,
                    'weighing_date' => $slip->weighing_date->format('Y-m-d'),
                ];
            })
            ->toArray();
    }

    /**
     * Export Excel template for import
     * @return string
     */
    public function exportExcelTemplate(): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();

        // Set headers
        $headers = [
            'A' => 'Mã phiếu cân (*)',
            'B' => 'Tên hàng hóa (*)',
            'C' => 'Chất lượng hàng',
            'D' => 'Thời gian cân',
            'E' => 'Biển số xe',
            'F' => 'Số mooc',
            'G' => 'Tên tài xế',
            'H' => 'Trọng lượng cả (kg)',
            'I' => 'Trọng lượng bì (kg)',
            'J' => 'Số lượng bao',
            'K' => 'Trọng lượng bao bì (kg)',
            'L' => 'Mã lệnh giao nhận',
            'M' => 'Số B/L',
            'N' => 'Ghi chú',
        ];

        foreach ($headers as $col => $value) {
            $worksheet->setCellValue($col . '1', $value);
        }

        // Add sample data
        $worksheet->setCellValue('A2', 'PCD-2024-001');
        $worksheet->setCellValue('B2', 'Cát');
        $worksheet->setCellValue('C2', 'Tốt');
        $worksheet->setCellValue('D2', now()->format('Y-m-d H:i:s'));
        $worksheet->setCellValue('E2', '51A-12345');
        $worksheet->setCellValue('F2', 'R12345');
        $worksheet->setCellValue('G2', 'Nguyễn Văn A');
        $worksheet->setCellValue('H2', '50000');
        $worksheet->setCellValue('I2', '20000');
        $worksheet->setCellValue('J2', '100');
        $worksheet->setCellValue('K2', '500');
        $worksheet->setCellValue('L2', 'LGN-2024-001');
        $worksheet->setCellValue('M2', 'BL001');
        $worksheet->setCellValue('N2', 'Ghi chú mẫu');

        // Style the header row
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'color' => ['rgb' => 'E3E3E3']
            ]
        ];
        $worksheet->getStyle('A1:M1')->applyFromArray($headerStyle);

        // Auto-size columns
        foreach (range('A', 'M') as $column) {
            $worksheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Save file
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $templatePath = storage_path('app/templates/service-weighing-slips-template.xlsx');

        // Create directory if not exists
        $directory = dirname($templatePath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $writer->save($templatePath);

        return $templatePath;
    }

    /**
     * Read data from Excel file (for preview)
     * @param mixed $file
     * @return array
     */
    public function readExcelData($file): array
    {
        try {
            $spreadsheet = IOFactory::load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();

            // Skip header row
            array_shift($data);

            $result = [];
            foreach ($data as $row) {
                if (empty($row[0])) continue; // Skip empty rows

                $result[] = [
                    'row_id' => uniqid(),
                    'slip_code' => $row[0] ?? null,
                    'good_name' => $row[1] ?? null,
                    'good_quality_name' => $row[2] ?? null,
                    'weighing_date' => $row[3] ?? null,
                    'car_plate' => $row[4] ?? null,
                    'mooc_no' => $row[5] ?? null,
                    'driver_name' => $row[6] ?? null,
                    'grossweight' => is_numeric($row[7]) ? (float) $row[7] : null,
                    'tareweight' => is_numeric($row[8]) ? (float) $row[8] : null,
                    'packaging_num' => is_numeric($row[9]) ? (int) $row[9] : null,
                    'packaging_weight' => is_numeric($row[10]) ? (float) $row[10] : null,
                    'transport_order_id' => $row[11] ?? null,
                    'bol' => $row[12] ?? null,
                    'notes' => $row[13] ?? null,
                ];
            }

            return $result;
        } catch (\Exception $e) {
            throw new \Exception('Cannot read Excel file: ' . $e->getMessage());
        }
    }

    /**
     * Validate import data
     * @param int $planId
     * @param array $data
     * @return array
     */
    public function validateImportData(int $planId, array $data): array
    {
        $validatedData = [];
        $allValid = true;

        // Get plan
        $plan = \App\Models\ServiceWeighingPlan::find($planId);
        if (!$plan) {
            throw new \Exception('Kế hoạch không tồn tại');
        }

        foreach ($data as $index => $item) {
            $errors = [];
            $status = 'valid';

            // Basic validation
            if (empty($item['slip_code'])) {
                $errors[] = 'Mã phiếu cân không được để trống';
            } elseif (ServiceWeighingSlip::where('slip_code', $item['slip_code'])->exists()) {
                $errors[] = 'Mã phiếu cân đã tồn tại';
            }

            // Validate good exists
            if (empty($item['good_name'])) {
                $errors[] = 'Tên hàng hóa không được để trống';
            } elseif (!\App\Models\Good::where('name', $item['good_name'])->exists()) {
                $errors[] = 'Hàng hóa không tồn tại';
            }

            // Validate good + good_quality must exist in plan detail
            $good = \App\Models\Good::where('name', $item['good_name'])->first();
            if ($good) {
                // Check if this good + quality combination exists in plan detail
                $planDetail = null;
                if (!empty($item['good_quality_name'])) {
                    // Find good quality
                    $goodQuality = \App\Models\GoodQuality::where('name', $item['good_quality_name'])->first();
                    if ($goodQuality) {
                        $planDetail = \App\Models\ServiceWeighingPlanDetail::where('plan_id', $planId)
                            ->where('good_id', $good->id)
                            ->where('good_quality_id', $goodQuality->id)
                            ->first();
                        if (!$planDetail) {
                            $errors[] = 'Hàng hóa + Chất lượng không tồn tại trong kế hoạch';
                        }
                    } else {
                        $errors[] = 'Chất lượng hàng không tồn tại';
                    }
                } else {
                    // If no quality specified, check if good exists in plan detail
                    $planDetail = \App\Models\ServiceWeighingPlanDetail::where('plan_id', $planId)
                        ->where('good_id', $good->id)
                        ->first();
                    if (!$planDetail) {
                        $errors[] = 'Hàng hóa không tồn tại trong kế hoạch';
                    }
                }
            }

            // Advanced validation
            // Không cần kiểm tra plan_code vì đã chọn kế hoạch ở modal

            // grossweight, tareweight, netweight, packaging_weight must be positive numbers

            if (!empty($item['grossweight']) && !is_numeric($item['grossweight'])) {
                $errors[] = 'Trọng lượng cả phải là số';
            }

            if (!empty($item['tareweight']) && !is_numeric($item['tareweight'])) {
                $errors[] = 'Trọng lượng bì phải là số';
            }

            if (!empty($item['netweight']) && !is_numeric($item['netweight'])) {
                $errors[] = 'Trọng lượng phải là số';
            }

            if (!empty($item['packaging_weight']) && !is_numeric($item['packaging_weight'])) {
                $errors[] = 'Trọng lượng bao phải là số';
            }

            if (!empty($item['packaging_weight']) && $item['packaging_weight'] < 0) {
                $errors[] = 'Trọng lượng bao không được âm';
            }

            if (!empty($item['packaging_num']) && $item['packaging_num'] < 0) {
                $errors[] = 'Số lượng bao không được âm';
            }

            if (!empty($item['grossweight']) && $item['grossweight'] <= 0) {
                $errors[] = 'Trọng lượng cả phải lớn hơn 0';
            }

            if (!empty($item['tareweight']) && $item['tareweight'] < 0) {
                $errors[] = 'Trọng lượng bì không được âm';
            }


            if (!empty($errors)) {
                $status = 'invalid';
                $allValid = false;
            }

            $validatedData[] = [
                ...$item,
                'status' => $status,
                'reasons' => $errors,
            ];
        }

        return [
            'success' => $allValid,
            'validatedData' => $validatedData,
        ];
    }

    /**
     * Import validated data
     * @param int $planId
     * @param array $data
     * @return int
     */
    public function importValidatedData(int $planId, array $data): int
    {
        DB::beginTransaction();

        try {
            $importedCount = 0;

            foreach ($data as $item) {
                // Only import valid items
                if ($item['status'] !== 'valid') {
                    continue;
                }

                // Find plan
                $plan = \App\Models\ServiceWeighingPlan::find($planId);

                // Find good
                $good = \App\Models\Good::where('name', $item['good_name'])->first();

                // Find plan detail by plan_id and good_id
                $planDetail = \App\Models\ServiceWeighingPlanDetail::where('plan_id', $planId)
                    ->where('good_id', $good->id)
                    ->first();

                // Calculate netweight for plan detail update
                $grossweight = $item['grossweight'] ?? 0;
                $tareweight = $item['tareweight'] ?? 0;
                $packagingNum = $item['packaging_num'] ?? 0;
                $packagingWeight = $item['packaging_weight'] ?? 0;

                // Create slip (netweight is generated column)
                $slip = ServiceWeighingSlip::create([
                    'slip_code' => $item['slip_code'],
                    'plan_detail_id' => $planDetail->id,
                    'weighing_date' => !empty($item['weighing_date']) ? \Carbon\Carbon::parse($item['weighing_date']) : now(),
                    'car_plate' => $item['car_plate'] ?? null,
                    'mooc_no' => $item['mooc_no'] ?? null,
                    'driver_name' => $item['driver_name'] ?? null,
                    'grossweight' => $grossweight,
                    'tareweight' => $tareweight,
                    'packaging_num' => $packagingNum,
                    'packaging_weight' => $packagingWeight,
                    'transport_order_id' => $item['transport_order_id'] ?? null,
                    'bol' => $item['bol'] ?? null,
                    'notes' => $item['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                // Refresh to get generated netweight from database
                $slip->refresh();

                // Update weighed quantity in plan detail using calculated netweight
                $planDetail->weighed_quantity += $slip->netweight;
                $planDetail->save();

                $importedCount++;
            }

            DB::commit();

            return $importedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Import failed: ' . $e->getMessage());
        }
    }
}
