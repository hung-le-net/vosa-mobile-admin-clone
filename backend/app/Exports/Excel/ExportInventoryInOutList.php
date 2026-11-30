<?php

namespace App\Exports\Excel;

use App\Models\Good;
use App\Models\Partner;
use App\Models\Vessel;
use App\Models\Warehouse;
use App\Models\WVesselVoyage;
use Illuminate\Http\Request;
use App\Models\WWeighingSlip;
use App\Models\WTransportOrder;
use App\Services\WWeighingSlip\IWWeighingSlipService;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ExportInventoryInOutList
{
    private $spreadsheet;
    private $sheet;
    private $tableDataHeader;
    private $tableDataBody;

    private $formatNumber = '#,##0';

    private $rowStart = 0;

    public function __construct(private IWWeighingSlipService $wWeighingSlipService)
    {
        $this->spreadsheet = new Spreadsheet();
        $this->wWeighingSlipService = $wWeighingSlipService;
    }

    private function printTitle()
    {
        $this->sheet->setCellValue('A' . $this->rowStart, 'SỔ THEO DÕI XUẤT NHẬP TỒN');
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true);
        $this->sheet->mergeCells('A' . $this->rowStart . ':L' . $this->rowStart);
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setSize(14);
        $this->sheet->getStyle('A' . $this->rowStart . ':L' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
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
        $this->sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_PORTRAIT);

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
        foreach (range('A', 'K') as $column) {
            $this->sheet->getColumnDimension($column)->setWidth(15);
        }

        // Company info - Left side
        $this->sheet->mergeCells('A' . $this->rowStart . ':D' . $this->rowStart);
        $this->sheet->setCellValue('A' . $this->rowStart, 'CỤC HẢI QUAN TỈNH QUẢNG NINH');

        $this->sheet->mergeCells('A' . ($this->rowStart + 1) . ':D' . ($this->rowStart + 1));
        $this->sheet->setCellValue('A' . ($this->rowStart + 1), 'CHI CỤC HẢI QUAN CK CẢNG HÒN GAI');

        $this->sheet->mergeCells('A' . ($this->rowStart + 2) . ':D' . ($this->rowStart + 2));
        $this->sheet->setCellValue('A' . ($this->rowStart + 2), 'Mã địa điểm 20CF20');
        $this->sheet->getStyle('A1:A2')->getFont()->setBold(true);
        $this->sheet->getStyle('A3')->getFont()->setItalic(true);
        $this->sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Vietnamese Government Header - Right Side
        $this->sheet->mergeCells('H' . $this->rowStart . ':L' . $this->rowStart);
        $this->sheet->setCellValue('H' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

        $this->sheet->mergeCells('H' . ($this->rowStart + 1) . ':L' . ($this->rowStart + 1));
        $this->sheet->setCellValue('H' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

        $this->sheet->mergeCells('H' . ($this->rowStart + 2) . ':L' . ($this->rowStart + 2));
        $this->sheet->setCellValue('H' . ($this->rowStart + 2), '-------------------');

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
        $this->sheet->getStyle('B' . $this->rowStart . ':F' . ($this->rowStart + 2))->applyFromArray($companyStyle);
        $this->sheet->getStyle('H' . $this->rowStart . ':L' . ($this->rowStart + 2))->applyFromArray($govStyle);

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
            ['STT', 'Ngày tháng năm', 'Tên công ty', 'Thông tin tờ khai', '', '', 'Hàng hóa', 'Số lượng', '', '', '', 'Ghi chú'],
            ['', '', '', 'Số tờ khai', 'Ngày tháng tờ khai', 'Loại hình', '', 'Nhập', 'Xuất', 'Hiệu chỉnh', 'Tồn', ''],
        ];

        $startRow = $this->rowStart;
        $this->sheet->fromArray($headers, null, "A{$startRow}", true);

        // Merge cells for first row
        $this->sheet->mergeCells("A{$startRow}:A" . ($startRow + 1)); // STT
        $this->sheet->mergeCells("B{$startRow}:B" . ($startRow + 1)); // Ngày tháng năm
        $this->sheet->mergeCells("C{$startRow}:C" . ($startRow + 1)); // Tên công ty
        $this->sheet->mergeCells("D{$startRow}:F{$startRow}"); // Số lượng (group)
        $this->sheet->mergeCells("G{$startRow}:G" . ($startRow + 1)); // Hàng hóa
        $this->sheet->mergeCells("H{$startRow}:K{$startRow}"); // Số lượng (group)
        $this->sheet->mergeCells("L{$startRow}:L" . ($startRow + 1)); // Ghi chú

        $endColumn = 'L';
        $endRow = $startRow + 1;
        $styleArray = [
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'B3E5FC'], // Light blue background like in the image
            ],
        ];
        $this->sheet->getStyle("A{$startRow}:{$endColumn}{$endRow}")->applyFromArray($styleArray);

        // Auto size columns
        foreach (range('A', $endColumn) as $columnID) {
            $this->sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $this->rowStart += 2; // Move to the row after headers

        return $this;
    }

    private function printTableData()
    {
        // Define styles
        $parentStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                ],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF'],
            ],
        ];

        $childStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                ],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F0F0F0'],
            ],
        ];

        $numberFormat = [
            'numberFormat' => [
                'formatCode' => '#,0',
            ],
        ];
        foreach ($this->tableDataBody as $row) {
            // Apply parent row styling
            $this->sheet->getStyle('A' . $this->rowStart . ':L' . $this->rowStart)->applyFromArray($parentStyle);

            // Center align text columns
            $this->sheet->getStyle('B' . $this->rowStart . ':B' . $this->rowStart)->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $this->sheet->getStyle('D' . $this->rowStart . ':F' . $this->rowStart)->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // Left align text columns
            $this->sheet->getStyle('C' . $this->rowStart . ':C' . $this->rowStart)->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
            $this->sheet->getStyle('G' . $this->rowStart . ':G' . $this->rowStart)->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

            $this->sheet->getStyle('H' . $this->rowStart . ':K' . $this->rowStart)->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

            // Right align number columns and apply number format
            $numberColumns = ['M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T'];
            foreach ($numberColumns as $col) {
                $this->sheet->getStyle($col . $this->rowStart)
                    ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                $this->sheet->getStyle($col . $this->rowStart)->applyFromArray($numberFormat);
            }

            // Set values
            $this->sheet->setCellValue('A' . $this->rowStart, $row['stt']);
            $this->sheet->setCellValue('B' . $this->rowStart, $row['date_out']);
            $this->sheet->setCellValue('C' . $this->rowStart, $row['owner_good']);
            $this->sheet->setCellValue('D' . $this->rowStart, $row['declaration_number']);
            $formattedDate = $row['date_declaration'] ? Carbon::parse($row['date_declaration'])->format('d/m/Y') : '';
            $this->sheet->setCellValue('E' . $this->rowStart, $formattedDate);
            $this->sheet->setCellValue('F' . $this->rowStart, $row['type_in_plan']);
            $this->sheet->setCellValue('G' . $this->rowStart, $row['good_name']);
            $formattedImportWeight = rtrim(rtrim(number_format($row['import_weight'], 3, '.', ','), '0'), '.');
            $this->sheet->setCellValue('H' . $this->rowStart, $formattedImportWeight);
            $formattedExportWeight = rtrim(rtrim(number_format($row['export_weight'], 3, '.', ','), '0'), '.');
            $this->sheet->setCellValue('I' . $this->rowStart, $formattedExportWeight);
            $this->sheet->setCellValue('J' . $this->rowStart, $row['correction']);
            $formattedInventoryWeight = rtrim(rtrim(number_format($row['inventory_weight'], 3, '.', ','), '0'), '.');
            $this->sheet->setCellValue('K' . $this->rowStart, $formattedInventoryWeight);

            $this->rowStart++;
        }
    }

    public function export($request)
    {
        $this->sheet = $this->spreadsheet->getActiveSheet(); // Gán sheet mặc định
        $data = $this->wWeighingSlipService->inventoryInOutLog($request);
        $this->tableDataBody = $data['data'];
        $this->tableDataHeader = $data['data'];

        $this->formatSheet();
        $this->printVietnameseGovernmentHeader();
        $this->printTitle();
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
        $prefix = 'SỔ THEO DÕI XUẤT NHẬP TỒN';
        return $prefix . '.xlsx';
    }
}
