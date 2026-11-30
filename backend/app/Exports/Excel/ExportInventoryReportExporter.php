<?php

namespace App\Exports\Excel;

use App\Models\Partner;
use App\Models\Vessel;
use App\Models\Warehouse;
use App\Models\WarehouseGood;
use App\Models\WVesselVoyage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportInventoryReportExporter
{
    private $spreadsheet;
    private $sheet;
    private $reportData;
    private $tableDataHeader;

    private $formatNumber = '#,##0';

    private $rowStart = 0;

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet();
    }

    private function printTitle()
    {
        $this->sheet->setCellValue('A' . $this->rowStart, 'DANH SÁCH HÀNG TỒN KHO');
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true);
        $this->sheet->mergeCells('A' . $this->rowStart . ':J' . $this->rowStart);
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setSize(14);
        $this->sheet->getStyle('A' . $this->rowStart . ':J' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $this->rowStart++;
        $this->rowStart++;
    }

    private function formatSheet()
    {
        if (!$this->spreadsheet || !$this->sheet) {
            throw new \Exception('Spreadsheet or Sheet is not initialized.');
        }

        // Định dạng font mặc định
        $this->spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman');
        $this->spreadsheet->getDefaultStyle()->getFont()->setSize(11);

        // Đặt chiều cao mặc định cho các hàng
        $this->sheet->getDefaultRowDimension()->setRowHeight(20);

        // Đặt khổ giấy ngang
        $this->sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);

        // Đặt khổ giấy A4
        $this->sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);

        // Đảm bảo nội dung fit trong 1 trang
        $this->sheet->getPageSetup()->setFitToWidth(1);
        $this->sheet->getPageSetup()->setFitToHeight(0); // Không giới hạn số trang chiều cao

        // Đặt lề trang in
        $this->sheet->getPageMargins()->setTop(0.5);
        $this->sheet->getPageMargins()->setRight(0.5);
        $this->sheet->getPageMargins()->setLeft(0.5);
        $this->sheet->getPageMargins()->setBottom(0.5);
    }

    public function printVietnameseGovernmentHeader()
    {
        $this->sheet = $this->spreadsheet->getActiveSheet();
        $this->rowStart = 1;

        // Set columns width
        foreach (range('A', 'J') as $column) {
            $this->sheet->getColumnDimension($column)->setWidth(15);
        }

        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setName('Logo');
        $drawing->setDescription('Company Logo');
        $drawing->setPath(public_path('static/vosa-report-logo.png'));
        $drawing->setCoordinates('A' . $this->rowStart);
        $drawing->setWidth(60);
        $drawing->setHeight(60);
        $drawing->setWorksheet($this->sheet);

        // Company info - Left side
        $this->sheet->mergeCells('B' . $this->rowStart . ':E' . $this->rowStart);
        $this->sheet->setCellValue('B' . $this->rowStart, 'CÔNG TY CỔ PHẦN ĐẠI LÝ HÀNG HẢI VIỆT NAM');

        $this->sheet->mergeCells('B' . ($this->rowStart + 1) . ':E' . ($this->rowStart + 1));
        $this->sheet->setCellValue('B' . ($this->rowStart + 1), 'ĐẠI LÝ HÀNG HẢI QUẢNG NINH');

        $this->sheet->mergeCells('B' . ($this->rowStart + 2) . ':E' . ($this->rowStart + 2));
        $this->sheet->setCellValue('B' . ($this->rowStart + 2), 'Số 2, đường Cái Lân, P. Bãi Cháy, TP Hạ Long, Quảng Ninh');

        // Vietnamese Government Header - Right Side
        $this->sheet->mergeCells('F' . $this->rowStart . ':J' . $this->rowStart);
        $this->sheet->setCellValue('F' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

        $this->sheet->mergeCells('F' . ($this->rowStart + 1) . ':J' . ($this->rowStart + 1));
        $this->sheet->setCellValue('F' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

        $this->sheet->mergeCells('F' . ($this->rowStart + 2) . ':J' . ($this->rowStart + 2));
        $this->sheet->setCellValue('F' . ($this->rowStart + 2), '-------------------');

        // Style for company info
        $companyStyle = [
            'font' => [
                'size' => 11,
                'name' => 'Times New Roman',
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        // Style for government header
        $govStyle = [
            'font' => [
                'bold' => true,
                'size' => 11,
                'name' => 'Times New Roman',
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        // Apply styles
        $this->sheet->getStyle('B' . $this->rowStart . ':E' . ($this->rowStart + 2))->applyFromArray($companyStyle);
        $this->sheet->getStyle('F' . $this->rowStart . ':I' . ($this->rowStart + 2))->applyFromArray($govStyle);

        // Make company name bold
        $this->sheet->getStyle('B' . $this->rowStart)->getFont()->setBold(true);
        $this->sheet->getStyle('B' . ($this->rowStart + 1))->getFont()->setBold(true);

        // Set row heights
        $this->sheet->getRowDimension($this->rowStart)->setRowHeight(20);
        $this->sheet->getRowDimension($this->rowStart + 1)->setRowHeight(20);
        $this->sheet->getRowDimension($this->rowStart + 2)->setRowHeight(20);

        // Update rowStart for next section
        $this->rowStart += 4;

        return $this;
    }

    private function printTableHeaders()
    {
        $headers = [
            'No',
            'Kho',
            'Chuyến tàu',
            'Chủ hàng',
            'Hàng hóa',
            'ĐVT hàng hóa',
            'Chất lượng',
            'Số lượng',
            'Khối lượng',
            'ĐVT bao bì',
        ];

        foreach ($headers as $index => $header) {
            $column = chr(65 + $index); // Convert number to letter (A, B, C, etc.)
            $this->sheet->setCellValue($column . $this->rowStart, $header);
        }

        // Style for header cells
        $headerStyle = [
            'font' => [
                'name' => 'Times New Roman',
                'size' => 11,
                'bold' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => 'B8E2F2', // Light blue color
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                ],
            ],
        ];

        // Apply styles to header row
        $this->sheet->getStyle('A' . $this->rowStart . ':J' . $this->rowStart)->applyFromArray($headerStyle);

        $columnWidths = [
            'A' => 8,
            'B' => 25,
            'C' => 25,
            'D' => 20,
            'E' => 15,
            'F' => 15,
            'G' => 15,
            'H' => 15,
            'I' => 15,
            'J' => 15,
        ];

        foreach ($columnWidths as $column => $width) {
            $this->sheet->getColumnDimension($column)->setWidth($width);
        }

        // Set row height
        $this->sheet->getRowDimension($this->rowStart)->setRowHeight(30);

        $this->rowStart += 1;

        return $this;
    }

    private function printFilterOptions()
    {
        if (isset($this->tableDataHeader['good_name_search']) && strlen(trim($this->tableDataHeader['good_name_search'])) > 0) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Tên hàng hoá:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['good_name_search']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }

        if (isset($this->tableDataHeader['warehouse_name']) && strlen(trim($this->tableDataHeader['warehouse_name'])) > 0) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Kho:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['warehouse_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }

        if (isset($this->tableDataHeader['vessel_name']) && strlen(trim($this->tableDataHeader['vessel_name'])) > 0) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Tàu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['vessel_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }

        if (isset($this->tableDataHeader['w_vessel_voyage_name']) && strlen(trim($this->tableDataHeader['w_vessel_voyage_name'])) > 0) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chuyến tàu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['w_vessel_voyage_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }



        if (isset($this->tableDataHeader['vessel_voyage_no']) && strlen(trim($this->tableDataHeader['vessel_voyage_no'])) > 0) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chuyến tàu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['vessel_voyage_no']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }

        if (isset($this->tableDataHeader['partner_name']) && strlen(trim($this->tableDataHeader['partner_name'])) > 0) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chủ hàng:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['partner_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }

        if (isset($this->tableDataHeader['valid_quantity']) && $this->tableDataHeader['valid_quantity'] === true) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chỉ tìm hàng tồn:');
            $this->sheet->setCellValue('C' . $this->rowStart, 'Có áp dụng');
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }

        // Thêm khoảng trống giữa phần filter và phần tiếp theo
        $this->rowStart++;
    }

    private function printTableData()
    {
        foreach ($this->reportData as $row) {
            // border this row
            $this->sheet->getStyle('A' . $this->rowStart . ':J' . $this->rowStart)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ]);

            $this->sheet->setCellValue('A' . $this->rowStart, $row['no']);
            $this->sheet->setCellValue('B' . $this->rowStart, $row['warehouse_name']);
            $this->sheet->setCellValue('C' . $this->rowStart, $row['vessel_voyage_no']);
            $this->sheet->setCellValue('D' . $this->rowStart, $row['partner_name']);
            $this->sheet->setCellValue('E' . $this->rowStart, $row['good_name']);
            $this->sheet->setCellValue('F' . $this->rowStart, $row['good_unit_name']);
            $this->sheet->setCellValue('G' . $this->rowStart, $row['good_quality_name']);
            $this->sheet->setCellValue('H' . $this->rowStart, $row['amount']);
            $this->sheet->setCellValue('I' . $this->rowStart, $row['total_weight']);
            $this->sheet->setCellValue('J' . $this->rowStart, $row['packaging_unit_name']);

            // format col I number
            $this->sheet->getStyle('I' . $this->rowStart)->getNumberFormat()->setFormatCode($this->formatNumber);

            $this->rowStart++;
        }
    }

    public function getData($request)
    {
        $partner_id = $request->get('partner_id');
        $good_name = $request->get('good_name');
        $vessel_voyage_id = $request->get('vessel_voyage_id');
        $warehouse_id = $request->get('warehouse_id');
        $warehouseName = Warehouse::find($warehouse_id)?->name;
        $vesselVoyageNo = WVesselVoyage::find($vessel_voyage_id)?->voyage_no;
        $partnerName = Partner::find($partner_id)?->company_name;
        $valid_quantity = $request->get('valid_quantity');
        $vessel_id = $request->get('vessel_id');
        $w_vessel_voyage_id = $request->get('w_vessel_voyage_id');
        $w_vessel_voyage_ids = [];
        $vessel = null;
        $w_vessel_voyage = null;
        if ($vessel_id) {
            $vessel = Vessel::find($vessel_id);
            $w_vessel_voyage_ids = WVesselVoyage::where('vessel_id', $vessel_id)->pluck('id')->toArray();
        }

        if ($w_vessel_voyage_id) {
            $w_vessel_voyage = WVesselVoyage::find($w_vessel_voyage_id);
        }

        $warehouseGood = WarehouseGood::with('warehouse', 'wVesselVoyage', 'good', 'goodUnit', 'packagingUnit', 'partner', 'goodQuality')
            ->when($warehouse_id, function ($q) use ($warehouse_id) {
                return $q->where('warehouse_id', $warehouse_id);
            })
            ->when($w_vessel_voyage_id, function ($q) use ($w_vessel_voyage_id) {
                return $q->where('w_vessel_voyage_id', $w_vessel_voyage_id);
            })
            ->when($vessel_voyage_id, function ($q) use ($vessel_voyage_id) {
                return $q->where('w_vessel_voyage_id', $vessel_voyage_id);
            })
            ->when($vessel_id, function ($q) use ($w_vessel_voyage_ids) {
                return $q->whereIn('w_vessel_voyage_id', $w_vessel_voyage_ids);
            })
            ->when($partner_id, function ($q) use ($partner_id) {
                return $q->where('partner_id', $partner_id);
            })
            ->when($valid_quantity, function ($q) {
                return $q->where('total_weight', '>=', 0);
            })
            ->when($good_name && $good_name != '', function ($q) use ($good_name) {
                return $q->whereHas('good', function ($q) use ($good_name) {
                    return $q->where('name', 'like', '%' . $good_name . '%');
                });
            })->get();

        $finalData = collect([]);

        foreach ($warehouseGood as $item) {
            $packingType = '';

            switch ($item->packing_type) {
                case '0':
                    $packingType = 'Rời';
                    break;
                case '1':
                    $packingType = 'Kiện';
                    break;
                case '2':
                    $packingType = 'Bao';
                    break;
            }

            $finalData->push([
                'no' => $item->id,
                'warehouse_name' => $item->warehouse?->name,
                'vessel_voyage_no' => $item->wVesselVoyage->voyage_no,
                'good_name' => $item->good->name,
                'good_unit_name' => $item->goodUnit?->name,
                'packaging_unit_name' => $packingType,
                'partner_name' => $item->partner?->company_name,
                'good_quality_name' => $item->goodQuality?->name,
                'total_weight' => $item->total_weight,
                'is_total' => false,
                'is_subtotal' => false,
                'amount' => $item->amount,
            ]);
        }

        return [
            'tableDataBody' => $finalData,
            'tableDataHeader' => [
                'good_name_search' => $good_name,
                'warehouse_name' => $warehouseName,
                'vessel_voyage_no' => $vesselVoyageNo,
                'partner_name' => $partnerName,
                'valid_quantity' => $valid_quantity,
                'vessel_name' => $vessel?->name,
                'w_vessel_voyage_name' => $w_vessel_voyage?->voyage_no,
            ],
        ];
    }

    public function export($request)
    {
        $dataReport = $this->getData($request);

        // dd($dataReport);
        $this->reportData = $dataReport['tableDataBody'];
        $this->tableDataHeader = $dataReport['tableDataHeader'];
        $this->sheet = $this->spreadsheet->getActiveSheet();
        $this->formatSheet();
        $this->printVietnameseGovernmentHeader();
        $this->printTitle();
        $this->printFilterOptions();
        $this->printTableHeaders();
        $this->printTableData();

        $writer = new Xlsx($this->spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'excel');
        $writer->save($tempFile);

        $excelData = file_get_contents($tempFile);
        $base64Data = base64_encode($excelData);

        unlink($tempFile);
        $dataUrl = 'data:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet;base64,' . $base64Data;

        return [
            'data' => $dataUrl,
            'name' => $this->generateFileName(),
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }

    private function generateFileName()
    {
        $prefix = 'DANH SÁCH HÀNG TỒN KHO';
        return $prefix . '.xlsx';
    }
}
