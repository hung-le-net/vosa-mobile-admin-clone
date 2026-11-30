<?php

namespace App\Exports\Excel;

use App\Services\WarehouseReport\VesselTransactionReport;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportWarehouseVesselTransaction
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
        $this->sheet->setCellValue('A' . $this->rowStart, 'BÁO CÁO XUẤT NHẬP TỒN THEO TÀU');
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
        $this->sheet->getPageSetup()->setFitToWidth(1); // Co dãn để vừa 1 trang ngang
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

        // Add company logo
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
        $this->sheet->mergeCells('F' . $this->rowStart . ':I' . $this->rowStart);
        $this->sheet->setCellValue('F' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

        $this->sheet->mergeCells('F' . ($this->rowStart + 1) . ':I' . ($this->rowStart + 1));
        $this->sheet->setCellValue('F' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

        $this->sheet->mergeCells('F' . ($this->rowStart + 2) . ':I' . ($this->rowStart + 2));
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
        $this->sheet->getStyle('B' . $this->rowStart . ':F' . ($this->rowStart + 2))->applyFromArray($companyStyle);
        $this->sheet->getStyle('G' . $this->rowStart . ':I' . ($this->rowStart + 2))->applyFromArray($govStyle);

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
        $this->sheet->setCellValue('A' . $this->rowStart, 'No');
        $this->sheet->setCellValue('B' . $this->rowStart, 'Chuyến tàu');
        $this->sheet->setCellValue('C' . $this->rowStart, 'Loại hàng - Chất lượng');
        $this->sheet->setCellValue('D' . $this->rowStart, 'Kho');

        $this->sheet->mergeCells('E' . $this->rowStart . ':I' . $this->rowStart);
        $this->sheet->setCellValue('E' . $this->rowStart, 'Xuất nhập tồn trong kỳ (kg)');

        // Merge cells for individual columns
        $this->sheet->mergeCells('A' . $this->rowStart . ':A' . ($this->rowStart + 1));
        $this->sheet->mergeCells('B' . $this->rowStart . ':B' . ($this->rowStart + 1));
        $this->sheet->mergeCells('C' . $this->rowStart . ':C' . ($this->rowStart + 1));
        $this->sheet->mergeCells('D' . $this->rowStart . ':D' . ($this->rowStart + 1));

        // Subheaders for "Xuất nhập tồn trong kỳ (kg)"
        $this->rowStart++;
        $headers = [
            '', // A
            '', // B
            '', // C
            '', // D
            'Đầu kỳ', // E
            'Nhập', // F
            'Xuất', // G
            // 'Hiệu chỉnh', // H
            'Chuyển kho', // H
            'Cuối kỳ', // I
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
                    'rgb' => 'B8E2F2', // Light blue color from image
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

        // Apply styles to both header rows
        $this->sheet->getStyle('A' . ($this->rowStart - 1) . ':I' . $this->rowStart)->applyFromArray($headerStyle);

        // Set column widths
        $columnWidths = [
            'A' => 8, // No
            'B' => 25, // Chuyến tàu
            'C' => 25, // Loại hàng - Chất lượng
            'D' => 20, // Kho
            'E' => 15, // Đầu kỳ
            'F' => 15, // Nhập
            'G' => 15, // Xuất
            // 'H' => 15, // Hiệu chỉnh
            'H' => 15, // Chuyển kho
            'I' => 15, // Cuối kỳ
        ];

        foreach ($columnWidths as $column => $width) {
            $this->sheet->getColumnDimension($column)->setWidth($width);
        }

        // Set row height
        $this->sheet->getRowDimension($this->rowStart - 1)->setRowHeight(30);
        $this->sheet->getRowDimension($this->rowStart)->setRowHeight(30);

        $this->rowStart += 1;

        return $this;
    }

    private function printFilterOptions()
    {
        $this->sheet->setCellValue('B' . $this->rowStart, 'Mẫu báo cáo:');
        $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['report_template_no']);
        // bold c
        $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

        $this->rowStart++;

        $this->sheet->setCellValue('B' . $this->rowStart, 'Từ ngày:');
        $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['start_date']);
        $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

        $this->rowStart++;

        $this->sheet->setCellValue('B' . $this->rowStart, 'Đến ngày:');
        $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['end_date']);
        $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

        $this->rowStart++;

        if (!empty($this->tableDataHeader['vessel_name'])) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Tàu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['vessel_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);
        } else {
            $this->sheet->getRowDimension($this->rowStart)->setVisible(false);
        }

        $this->rowStart++;

        if ($this->tableDataHeader['vessel_voyage_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chuyến tàu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['vessel_voyage_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        if ($this->tableDataHeader['partner_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chủ hàng:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['partner_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        if ($this->tableDataHeader['good_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Loại hàng:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['good_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        if ($this->tableDataHeader['warehouse_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Kho:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['warehouse_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        $this->sheet->setCellValue('B' . $this->rowStart, 'Tạo lúc:');
        $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['reported_at']);
        $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

        $this->rowStart++;
        $this->rowStart++;
    }

    private function printTableData()
    {
        foreach ($this->reportData as $row) {
            // border this row
            $this->sheet->getStyle('A' . $this->rowStart . ':I' . $this->rowStart)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ]);

            if ($row['is_total'] == true) {
                // Merge A:D để hiển thị "Tổng"
                $this->sheet->mergeCells('A' . $this->rowStart . ':D' . $this->rowStart);

                // Set giá trị "Tổng" và làm bold cả dòng A:J
                $this->sheet->setCellValue('A' . $this->rowStart, $row['no']);
                $this->sheet->getStyle('A' . $this->rowStart . ':I' . $this->rowStart)->getFont()->setBold(true);

                // Ghi giá trị tổng vào các cột còn lại
                $this->sheet->setCellValue('E' . $this->rowStart, $row['beginning_balance']);
                $this->sheet->setCellValue('F' . $this->rowStart, $row['import_total_weight']);
                $this->sheet->setCellValue('G' . $this->rowStart, $row['export_total_weight']);
                $this->sheet->setCellValue('H' . $this->rowStart, $row['stock_transfer']);
                $this->sheet->setCellValue('I' . $this->rowStart, $row['ending_balance']);
                // format number
                $this->sheet->getStyle('E' . $this->rowStart . ':I' . $this->rowStart)->getNumberFormat()->setFormatCode($this->formatNumber);
                // style color same header
                $totalStyle = [
                    'font' => [
                        'name' => 'Times New Roman',
                        'size' => 11,
                        'bold' => true,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => [
                            'rgb' => 'B8E2F2', // Light blue color from image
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

                $this->sheet->getStyle('A' . $this->rowStart . ':I' . $this->rowStart)->applyFromArray($totalStyle);
            } else {
                // Hiển thị dữ liệu thông thường
                $this->sheet->setCellValue('A' . $this->rowStart, $row['no']);
                $this->sheet->setCellValue('B' . $this->rowStart, $row['vessel_voyage_no']);
                $this->sheet->setCellValue('C' . $this->rowStart, $row['good_name'] . ' - ' . $row['good_quality_name']);
                $this->sheet->setCellValue('D' . $this->rowStart, $row['warehouse_name']);
                $this->sheet->setCellValue('E' . $this->rowStart, $row['beginning_balance']);
                $this->sheet->setCellValue('F' . $this->rowStart, $row['import_total_weight']);
                $this->sheet->setCellValue('G' . $this->rowStart, $row['export_total_weight']);
                $this->sheet->setCellValue('H' . $this->rowStart, $row['stock_transfer']);
                $this->sheet->setCellValue('I' . $this->rowStart, $row['ending_balance']);
                $this->sheet->getStyle('E' . $this->rowStart . ':I' . $this->rowStart)->getNumberFormat()->setFormatCode($this->formatNumber);
            }

            // Tăng chỉ số dòng sau mỗi lần thêm
            $this->rowStart++;
        }
    }

    public function export($request)
    {
        $warehouseVesselTransactionService = new VesselTransactionReport();
        $dataReport = $warehouseVesselTransactionService->getData($request);
        $this->reportData = $dataReport['tableDataBody'];
        $this->tableDataHeader = $dataReport['tableDataHeader'];
        $this->sheet = $this->spreadsheet->getActiveSheet(); // Gán sheet mặc định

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
        $prefix = 'BÁO CÁO XUẤT NHẬP TỒN THEO TÀU';
        return $prefix . '.xlsx';
    }
}
