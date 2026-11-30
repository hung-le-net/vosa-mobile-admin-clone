<?php

namespace App\Exports\Excel;

use App\Services\WarehouseReport\WTransportTruckReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportWarehouseTransportTruckReport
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
        $this->spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman');
    }

    private function getColumnLetter($columnNumber)
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnNumber);
    }

    private function generateHeader()
    {
        $sheet = $this->spreadsheet->getActiveSheet();

        $title = 'TỔNG HỢP XE NHẬP KHO THEO TÀU';
        $sheet->setCellValue('A' . $this->rowStart, $title);
        $sheet->mergeCells('A' . $this->rowStart . ':J' . $this->rowStart);
        $sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $this->rowStart += 2;

        if (!empty($this->reportData['tableDataHeader'])) {
            if (!empty($this->reportData['tableDataHeader']['transportScheduleName'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Kế hoạch:');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['transportScheduleName']);
                $this->rowStart++;
            }

            $sheet->setCellValue('A' . $this->rowStart, 'Tạo lúc:');
            $sheet->setCellValue('B' . $this->rowStart, date('d-m-Y H:i'));
            $sheet->getStyle('A' . $this->rowStart)->getFont()->setSize(12);
            $this->rowStart++;

            if (!empty($this->reportData['tableDataHeader']['report_template_no'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Mẫu báo cáo: ');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['report_template_no']);
                $sheet->getStyle('B' . $this->rowStart)->getFont()->setBold(true);
                $this->rowStart++;
            }

            if (
                !empty($this->reportData['tableDataHeader']['timeFilterStart']) &&
                !empty($this->reportData['tableDataHeader']['timeFilterEnd'])
            ) {
                $sheet->setCellValue('A' . $this->rowStart, 'Thời gian lọc: ');
                $sheet->setCellValue(
                    'B' . $this->rowStart,
                    $this->reportData['tableDataHeader']['timeFilterStart'] . ' đến ' .
                    $this->reportData['tableDataHeader']['timeFilterEnd']
                );
                $this->rowStart++;
            }

            if (!empty($this->reportData['tableDataHeader']['voyageNo'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Chuyến tàu: ');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['voyageNo']);
                $sheet->getStyle('B' . $this->rowStart)->getFont()->setBold(true);
                $this->rowStart++;
            }

            if (!empty($this->reportData['tableDataHeader']['goodName'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Hàng hóa: ');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['goodName']);
                $this->rowStart++;
            }

            if (!empty($this->reportData['tableDataHeader']['customerName'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Chủ hàng: ');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['customerName']);
                $this->rowStart++;
            }
        }

        $this->rowStart++;

        $header = [
            'Phương tiện',
            '',
            'Số liệu cân (kg)',
            '',
            'Chênh lệch cân (kg)',
            '',
            '',
            'Thời gian làm hàng (phút)',
            '',
            '',
        ];

        $colIndex = 1;
        foreach ($header as $title) {
            $sheet->setCellValue($this->getColumnLetter($colIndex) . $this->rowStart, $title);
            $colIndex++;
        }

        $sheet->mergeCells('A' . $this->rowStart . ':B' . $this->rowStart);
        $sheet->setCellValue('A' . $this->rowStart, 'Phương tiện');
        $sheet->setCellValue('A' . ($this->rowStart + 1), 'Biển xe');
        $sheet->setCellValue('B' . ($this->rowStart + 1), 'Lượt');

        $sheet->mergeCells('C' . $this->rowStart . ':D' . $this->rowStart);
        $sheet->setCellValue('C' . $this->rowStart, 'Số liệu cân (kg)');
        $sheet->setCellValue('C' . ($this->rowStart + 1), 'Kho');
        $sheet->setCellValue('D' . ($this->rowStart + 1), 'Cảng');

        $sheet->mergeCells('E' . $this->rowStart . ':G' . $this->rowStart);
        $sheet->setCellValue('E' . $this->rowStart, 'Chênh lệch cân (kg)');
        $sheet->setCellValue('E' . ($this->rowStart + 1), 'Tổng');
        $sheet->setCellValue('F' . ($this->rowStart + 1), 'Max');
        $sheet->setCellValue('G' . ($this->rowStart + 1), 'Min');

        $sheet->mergeCells('H' . $this->rowStart . ':J' . $this->rowStart);
        $sheet->setCellValue('H' . $this->rowStart, 'Thời gian làm hàng (phút)');
        $sheet->setCellValue('H' . ($this->rowStart + 1), 'Trung bình');
        $sheet->setCellValue('I' . ($this->rowStart + 1), 'Nhanh nhất');
        $sheet->setCellValue('J' . ($this->rowStart + 1), 'Chậm nhất');

        $sheet->getStyle('A' . $this->rowStart . ':J' . ($this->rowStart + 1))->getFont()->setBold(true);

        foreach (range('A', 'J') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $sheet->getStyle('A' . $this->rowStart . ':J' . ($this->rowStart + 1))
            ->getFont()
            ->setBold(true);
        $sheet->getStyle('A' . $this->rowStart . ':J' . ($this->rowStart + 1))
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A' . $this->rowStart . ':J' . ($this->rowStart + 1))
            ->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('ADD8E6');

        $this->rowStart += 2;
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
        $this->sheet->mergeCells('B' . $this->rowStart . ':F' . $this->rowStart);
        $this->sheet->setCellValue('B' . $this->rowStart, 'CÔNG TY CỔ PHẦN ĐẠI LÝ HÀNG HẢI VIỆT NAM');

        $this->sheet->mergeCells('B' . ($this->rowStart + 1) . ':F' . ($this->rowStart + 1));
        $this->sheet->setCellValue('B' . ($this->rowStart + 1), 'ĐẠI LÝ HÀNG HẢI QUẢNG NINH');

        $this->sheet->mergeCells('B' . ($this->rowStart + 2) . ':F' . ($this->rowStart + 2));
        $this->sheet->setCellValue('B' . ($this->rowStart + 2), 'Số 2, đường Cái Lân, P. Bãi Cháy, TP Hạ Long, Quảng Ninh');

        // Vietnamese Government Header - Right Side
        $this->sheet->mergeCells('G' . $this->rowStart . ':J' . $this->rowStart);
        $this->sheet->setCellValue('G' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

        $this->sheet->mergeCells('G' . ($this->rowStart + 1) . ':J' . ($this->rowStart + 1));
        $this->sheet->setCellValue('G' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

        $this->sheet->mergeCells('G' . ($this->rowStart + 2) . ':J' . ($this->rowStart + 2));
        $this->sheet->setCellValue('G' . ($this->rowStart + 2), '-------------------');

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

    public function export($request)
    {
        $wTransportTruckReportService = new WTransportTruckReportService();

        $this->reportData = $wTransportTruckReportService->getData($request);
        $this->sheet = $this->spreadsheet->getActiveSheet();

        $this->formatSheet();
        $this->printVietnameseGovernmentHeader();
        $this->generateHeader();
        $sheet = $this->spreadsheet->getActiveSheet();
        foreach ($this->reportData['tableDataBody'] as $data) {
            if ($data['car_plate'] == 'TỔNG CỘNG') {
                $sheet->getStyle('A' . $this->rowStart . ':J' . $this->rowStart)->getFont()->setBold(true);
                $sheet->getStyle('A' . $this->rowStart . ':J' . $this->rowStart)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('ADD8E6');
            }
            $sheet->setCellValue('A' . $this->rowStart, isset($data['car_plate']) ? $data['car_plate'] : '');
            $sheet->setCellValue('B' . $this->rowStart, isset($data['total_pciked_up_count']) ? $data['total_pciked_up_count'] : '');
            $sheet->setCellValue('C' . $this->rowStart, isset($data['total_picked_up_quantity_warehouse']) ? $data['total_picked_up_quantity_warehouse'] : '');
            $sheet->getStyle('C' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->setCellValue('D' . $this->rowStart, isset($data['total_picked_up_quantity_port']) ? $data['total_picked_up_quantity_port'] : '');
            $sheet->getStyle('D' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->setCellValue('E' . $this->rowStart, isset($data['total_weight_diff']) ? $data['total_weight_diff'] : '');
            $sheet->getStyle('E' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->setCellValue('F' . $this->rowStart, isset($data['max_weight_diff']) ? $data['max_weight_diff'] : '');
            $sheet->setCellValue('G' . $this->rowStart, isset($data['min_weight_diff']) ? $data['min_weight_diff'] : '');
            $sheet->setCellValue('H' . $this->rowStart, isset($data['average_time']) ? $data['average_time'] : '');
            $sheet->setCellValue('I' . $this->rowStart, isset($data['shortest_time']) ? $data['shortest_time'] : '');
            $sheet->setCellValue('J' . $this->rowStart, isset($data['longest_time']) ? $data['longest_time'] : '');
            $this->rowStart++;
        }

        $fileName = $this->generateFileName();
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
        $prefix = 'Tổng_hợp_xe_nhập_kho_theo_tàu';
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
