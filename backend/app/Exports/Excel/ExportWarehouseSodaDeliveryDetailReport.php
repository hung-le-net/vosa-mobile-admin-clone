<?php

namespace App\Exports\Excel;

use App\Services\WarehouseReport\DeliveryDetailReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportWarehouseSodaDeliveryDetailReport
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

        $title = 'BÁO CÁO XUẤT HÀNG SODA';
        $sheet->setCellValue('A' . $this->rowStart, $title);
        $sheet->mergeCells('A' . $this->rowStart . ':P' . $this->rowStart);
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
            'No',
            'Số phiếu',
            'Số tham chiếu',
            'Thời gian',
            '',
            '',
            'Số xe',
            'Nhập - Xuất',
            'Chuyến tàu',
            'Đối tác',
            'Cân hàng',
            '',
            '',
            '',
            'Quy cách đóng gói',
            '',
        ];

        $colIndex = 1;
        foreach ($header as $title) {
            $sheet->setCellValue($this->getColumnLetter($colIndex) . $this->rowStart, $title);
            $colIndex++;
        }

        $sheet->mergeCells('D' . $this->rowStart . ':F' . $this->rowStart);
        $sheet->setCellValue('D' . $this->rowStart, 'Thời gian');
        $sheet->setCellValue('D' . ($this->rowStart + 1), 'Ngày');
        $sheet->setCellValue('E' . ($this->rowStart + 1), 'Giờ vào');
        $sheet->setCellValue('F' . ($this->rowStart + 1), 'Giờ ra');

        $sheet->mergeCells('K' . $this->rowStart . ':N' . $this->rowStart);
        $sheet->setCellValue('K' . $this->rowStart, 'Cân hàng');
        $sheet->setCellValue('K' . ($this->rowStart + 1), 'Cân bì + Hàng');
        $sheet->setCellValue('L' . ($this->rowStart + 1), 'Cân bì');
        $sheet->setCellValue('M' . ($this->rowStart + 1), 'TL Bao');
        $sheet->setCellValue('N' . ($this->rowStart + 1), 'TL Hàng');

        $sheet->mergeCells('O' . $this->rowStart . ':P' . $this->rowStart);
        $sheet->setCellValue('O' . $this->rowStart, 'Quy cách đóng gói');
        $sheet->setCellValue('O' . ($this->rowStart + 1), 'Loại bao');
        $sheet->setCellValue('P' . ($this->rowStart + 1), 'Số bịch');

        $sheet->getStyle('A' . $this->rowStart . ':P' . ($this->rowStart + 1))->getFont()->setBold(true);

        foreach (range('A', 'P') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $sheet->getStyle('A' . $this->rowStart . ':F' . ($this->rowStart + 1))
            ->getFont()
            ->setBold(true);
        $sheet->getStyle('A' . $this->rowStart . ':F' . ($this->rowStart + 1))
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A' . $this->rowStart . ':P' . ($this->rowStart + 1))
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
        $this->sheet->mergeCells('K' . $this->rowStart . ':P' . $this->rowStart);
        $this->sheet->setCellValue('K' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

        $this->sheet->mergeCells('K' . ($this->rowStart + 1) . ':P' . ($this->rowStart + 1));
        $this->sheet->setCellValue('K' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

        $this->sheet->mergeCells('K' . ($this->rowStart + 2) . ':P' . ($this->rowStart + 2));
        $this->sheet->setCellValue('K' . ($this->rowStart + 2), '-------------------');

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
        $this->sheet->getStyle('K' . $this->rowStart . ':P' . ($this->rowStart + 2))->applyFromArray($govStyle);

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
        $deliveryDetailReportService = new DeliveryDetailReportService();

        $this->reportData = $deliveryDetailReportService->getData($request);
        $this->sheet = $this->spreadsheet->getActiveSheet();

        $this->formatSheet();
        $this->printVietnameseGovernmentHeader();
        $this->generateHeader();
        $sheet = $this->spreadsheet->getActiveSheet();
        foreach ($this->reportData['tableDataBody'] as $data) {
            if ($data['no'] == 'TỔNG CỘNG') {
                $sheet->getStyle('A' . $this->rowStart . ':P' . $this->rowStart)->getFont()->setBold(true);
                $sheet->getStyle('A' . $this->rowStart . ':P' . $this->rowStart)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('ADD8E6');
            }
            $sheet->setCellValue('A' . $this->rowStart, isset($data['no']) ? $data['no'] : '');
            $sheet->setCellValue('B' . $this->rowStart, isset($data['slip_number']) ? $data['slip_number'] : '');
            $sheet->setCellValue('C' . $this->rowStart, isset($data['ro']) ? $data['ro'] : '');
            $sheet->setCellValue('D' . $this->rowStart, isset($data['weighing_date_formated']) ? $data['weighing_date_formated'] : '');
            $sheet->setCellValue('E' . $this->rowStart, isset($data['time_in']) ? $data['time_in'] : '');
            $sheet->setCellValue('F' . $this->rowStart, isset($data['time_out']) ? $data['time_out'] : '');
            $sheet->setCellValue('G' . $this->rowStart, isset($data['car_plate']) ? $data['car_plate'] : '');
            $sheet->setCellValue('H' . $this->rowStart, isset($data['product_path']) ? $data['product_path'] : '');
            $sheet->setCellValue('I' . $this->rowStart, isset($data['voyage_no']) ? $data['voyage_no'] : '');
            $sheet->setCellValue('J' . $this->rowStart, isset($data['customer_name']) ? $data['customer_name'] : '');
            // $sheet->setCellValue('K' . $this->rowStart, isset($data['package_type']) ? $data['package_type'] : '');
            // $sheet->setCellValue('K' . $this->rowStart, isset($data['packaging_num']) ? $data['packaging_num'] : '');

            // Format số cho các cột chứa số liệu
            $sheet->setCellValue('K' . $this->rowStart, isset($data['in_weight']) ? $data['in_weight'] : '');
            $sheet->getStyle('K' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('L' . $this->rowStart, isset($data['out_weight']) ? $data['out_weight'] : '');
            $sheet->getStyle('L' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('M' . $this->rowStart, isset($data['tareweight']) ? $data['tareweight'] : 0);
            $sheet->getStyle('M' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('N' . $this->rowStart, isset($data['netweight']) ? $data['netweight'] : 0);
            $sheet->getStyle('N' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('O' . $this->rowStart, isset($data['package_type']) ? $data['package_type'] : '');
            $sheet->getStyle('O' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('P' . $this->rowStart, isset($data['packaging_num']) ? $data['packaging_num'] : 0);
            $sheet->getStyle('P' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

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
        $prefix = 'Báo_cáo_xuất_hàng_soda';
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
