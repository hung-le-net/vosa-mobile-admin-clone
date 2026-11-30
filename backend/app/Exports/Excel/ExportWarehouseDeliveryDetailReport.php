<?php

namespace App\Exports\Excel;

use App\Services\WarehouseReport\DeliveryDetailReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportWarehouseDeliveryDetailReport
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

    private function generateHeader($hasGoodDirection2 = true, $hasVesselVoyageNum = false)
    {
        $sheet = $this->spreadsheet->getActiveSheet();
        $title = 'BÁO CÁO CHI TIẾT GIAO NHẬN';
        // Tính toán cột cuối cùng dựa trên các điều kiện
        $totalColumns = 10; // Số cột cơ bản
        if ($hasGoodDirection2) $totalColumns++;
        if ($this->reportData['ifShowDiffirence']) $totalColumns += 2;
        $mergeEnd = $this->getColumnLetter($totalColumns);
        $sheet->mergeCells('A' . $this->rowStart . ':' . $mergeEnd . $this->rowStart);
        $sheet->setCellValue('A' . $this->rowStart, $title);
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

            if (!empty($this->reportData['tableDataHeader']['vesselVoyageNum'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Tàu xuất: ');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['vesselVoyageNum']);
                $this->rowStart++;
            }
        }

        $this->rowStart++;

        // Header dòng 1
        $header = [
            'No',
            'Số phiếu',
            'Ngày',
            'Giờ vào',
            'Giờ ra',
            'Số xe - số mooc',
            'Nhập - Xuất - Hàng hóa',
            'Kho / Vận Đơn',
        ];
        // Chỉ thêm cột "Chuyến tàu - Hầm - Sà lan" khi không có vessel_voyage_num
        if (!$hasVesselVoyageNum) {
            $header[] = 'Chuyến tàu - Hầm - Sà lan';
        }
        if ($hasGoodDirection2) {
            $header[] = 'Tàu xuất';
        }
        $header = array_merge($header, [
            'Chủ hàng',
            'Đối tác',
            'Cân bì + Hàng',
            'Cân bì',
            'TL Bao',
            'TL Hàng',
        ]);
        if ($this->reportData['ifShowDiffirence']) {
            $header[] = 'KL Giao';
            $header[] = 'Chênh lệch';
        }
        // In header dòng 1
        $colIndex = 1;
        foreach ($header as $title) {
            $colLetter = $this->getColumnLetter($colIndex);
            $sheet->setCellValue($colLetter . $this->rowStart, $title);
            // Set width phù hợp cho từng cột
            switch ($title) {
                case 'No':
                    $sheet->getColumnDimension($colLetter)->setWidth(8);
                    break;
                case 'Số phiếu':
                    $sheet->getColumnDimension($colLetter)->setWidth(16);
                    break;
                case 'Ngày':
                    $sheet->getColumnDimension($colLetter)->setWidth(13);
                    break;
                case 'Giờ vào':
                case 'Giờ ra':
                    $sheet->getColumnDimension($colLetter)->setWidth(11);
                    break;
                case 'Số xe - số mooc':
                    $sheet->getColumnDimension($colLetter)->setWidth(16);
                    break;
                case 'Nhập - Xuất - Hàng hóa':
                    $sheet->getColumnDimension($colLetter)->setWidth(19);
                    break;
                case 'Kho / Vận Đơn':
                    $sheet->getColumnDimension($colLetter)->setWidth(14);
                    break;
                case 'Chuyến tàu - Hầm - Sà lan':
                    $sheet->getColumnDimension($colLetter)->setWidth(19);
                    break;
                case 'Tàu xuất':
                    $sheet->getColumnDimension($colLetter)->setWidth(14);
                    break;
                case 'Chủ hàng':
                    $sheet->getColumnDimension($colLetter)->setWidth(14);
                    break;
                case 'Đối tác':
                    $sheet->getColumnDimension($colLetter)->setWidth(14);
                    break;
                case 'Cân bì + Hàng':
                case 'Cân bì':
                case 'TL Bao':
                case 'TL Hàng':
                case 'KL Giao':
                case 'Chênh lệch':
                    $sheet->getColumnDimension($colLetter)->setWidth(12);
                    break;
                default:
                    $sheet->getColumnDimension($colLetter)->setAutoSize(true);
                    break;
            }
            $colIndex++;
        }
        // Style header
        $endCol = $this->getColumnLetter(count($header));
        $sheet->getStyle('A' . $this->rowStart . ':' . $endCol . $this->rowStart)
            ->getFont()->setBold(true);
        $sheet->getStyle('A' . $this->rowStart . ':' . $endCol . $this->rowStart)
            ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A' . $this->rowStart . ':' . $endCol . $this->rowStart)
            ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('ADD8E6');
        // Merge nhóm thời gian
        $sheet->mergeCells('C' . $this->rowStart . ':E' . $this->rowStart);
        $sheet->setCellValue('C' . $this->rowStart, 'Thời gian');
        $sheet->setCellValue('C' . ($this->rowStart + 1), 'Ngày');
        $sheet->setCellValue('D' . ($this->rowStart + 1), 'Giờ vào');
        $sheet->setCellValue('E' . ($this->rowStart + 1), 'Giờ ra');
        // Merge nhóm Cân hàng
        $startCol = 9; // Cột bắt đầu của nhóm cân hàng
        if (!$hasVesselVoyageNum) $startCol++;
        if ($hasGoodDirection2) $startCol++;
        $startCanHang = $this->getColumnLetter($startCol);
        $endCanHang = $this->getColumnLetter($startCol + 3);
        $sheet->mergeCells($startCanHang . $this->rowStart . ':' . $endCanHang . $this->rowStart);
        $sheet->setCellValue($startCanHang . $this->rowStart, 'Cân hàng');
        $sheet->setCellValue($startCanHang . ($this->rowStart + 1), 'Cân bì + Hàng');
        $sheet->setCellValue($this->getColumnLetter($startCol + 1) . ($this->rowStart + 1), 'Cân bì');
        $sheet->setCellValue($this->getColumnLetter($startCol + 2) . ($this->rowStart + 1), 'TL Bao');
        $sheet->setCellValue($this->getColumnLetter($startCol + 3) . ($this->rowStart + 1), 'TL Hàng');
        if ($this->reportData['ifShowDiffirence']) {
            $startDiff = $this->getColumnLetter($startCol + 4);
            $sheet->setCellValue($startDiff . ($this->rowStart + 1), 'KL Giao');
            $sheet->setCellValue($this->getColumnLetter($startCol + 5) . ($this->rowStart + 1), 'Chênh lệch');
        }
        // Bôi màu, căn giữa, in đậm dòng header (dòng hiện tại và dòng tiếp theo)
        $sheet->getStyle('A' . $this->rowStart . ':' . $endCol . ($this->rowStart + 1))
            ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('ADD8E6');
        $sheet->getStyle('A' . ($this->rowStart + 1) . ':' . $endCol . ($this->rowStart + 1))
            ->getFont()->setBold(true);
        $sheet->getStyle('A' . ($this->rowStart + 1) . ':' . $endCol . ($this->rowStart + 1))
            ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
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

        if ($this->reportData['ifShowDiffirence']) {
            // Vietnamese Government Header - Right Side
            $this->sheet->mergeCells('L' . $this->rowStart . ':Q' . $this->rowStart);
            $this->sheet->setCellValue('L' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

            $this->sheet->mergeCells('L' . ($this->rowStart + 1) . ':Q' . ($this->rowStart + 1));
            $this->sheet->setCellValue('L' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

            $this->sheet->mergeCells('L' . ($this->rowStart + 2) . ':Q' . ($this->rowStart + 2));
            $this->sheet->setCellValue('L' . ($this->rowStart + 2), '-------------------');
        } else {
            // Vietnamese Government Header - Right Side
            $this->sheet->mergeCells('J' . $this->rowStart . ':O' . $this->rowStart);
            $this->sheet->setCellValue('J' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

            $this->sheet->mergeCells('J' . ($this->rowStart + 1) . ':O' . ($this->rowStart + 1));
            $this->sheet->setCellValue('J' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

            $this->sheet->mergeCells('J' . ($this->rowStart + 2) . ':O' . ($this->rowStart + 2));
            $this->sheet->setCellValue('J' . ($this->rowStart + 2), '-------------------');
        }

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
        $this->sheet->getStyle('L' . $this->rowStart . ':Q' . ($this->rowStart + 2))->applyFromArray($govStyle);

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
        // Kiểm tra có good_direction === '2' không
        $hasGoodDirection2 = collect($this->reportData['tableDataBody'])->contains(function ($row) {
            return isset($row['good_direction']) && $row['good_direction'] == '2';
        });
        // Kiểm tra có vessel_voyage_num trong request không
        $hasVesselVoyageNum = !empty($request->get('vessel_voyage_num'));
        $this->formatSheet();
        $this->printVietnameseGovernmentHeader();
        $this->generateHeader($hasGoodDirection2, $hasVesselVoyageNum);
        $sheet = $this->spreadsheet->getActiveSheet();
        foreach ($this->reportData['tableDataBody'] as $data) {
            $col = 1;
            $isTotalRow = (isset($data['no']) && $data['no'] === 'TỔNG CỘNG');
            $rowIdx = $this->rowStart;
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['no']) ? $data['no'] : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['slip_number']) ? $data['slip_number'] : '');
            $sheet->getStyle($this->getColumnLetter($col - 1) . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['weighing_date_formated']) ? $data['weighing_date_formated'] : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['time_in']) ? $data['time_in'] : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['time_out']) ? $data['time_out'] : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['car_plate']) ? $data['car_plate'] : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['product_path']) ? ($data['product_path'] . ' - ' . ($data['good']['name'] ?? '')) : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['warehouse_bl']) ? $data['warehouse_bl'] : '');
            // Chỉ thêm cột "Chuyến tàu - Hầm - Sà lan" khi không có vessel_voyage_num
            if (!$hasVesselVoyageNum) {
                $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['voyage_no']) ? ($data['voyage_no'] . ' - ' . ($data['underground_warehouse']['name'] ?? '') . ' - ' . ($data['WBarge']['name'] ?? '')) : '');
            }
            if ($hasGoodDirection2) {
                $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['vessel_voyage_num']) ? $data['vessel_voyage_num'] : '');
            }
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['owner_good_name']) ? $data['owner_good_name'] : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['customer_name']) ? $data['customer_name'] : '');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['in_weight']) ? $data['in_weight'] : '');
            $sheet->getStyle($this->getColumnLetter($col - 1) . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['out_weight']) ? $data['out_weight'] : '');
            $sheet->getStyle($this->getColumnLetter($col - 1) . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['tareweight']) ? $data['tareweight'] : 0);
            $sheet->getStyle($this->getColumnLetter($col - 1) . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['netweight']) ? $data['netweight'] : 0);
            $sheet->getStyle($this->getColumnLetter($col - 1) . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
            if ($this->reportData['ifShowDiffirence']) {
                $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['delivered']) ? $data['delivered'] : 0);
                $sheet->getStyle($this->getColumnLetter($col - 1) . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->setCellValue($this->getColumnLetter($col++) . $rowIdx, isset($data['different_weight']) ? $data['different_weight'] : 0);
                $sheet->getStyle($this->getColumnLetter($col - 1) . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
            }
            // Bôi màu dòng tổng cộng
            if ($isTotalRow) {
                $sheet->getStyle('A' . $rowIdx . ':' . $this->getColumnLetter($col - 1) . $rowIdx)
                    ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('ADD8E6');
                $sheet->getStyle('A' . $rowIdx . ':' . $this->getColumnLetter($col - 1) . $rowIdx)
                    ->getFont()->setBold(true);
            }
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
        $prefix = 'Báo_cáo_chi_tiết_giao_nhận';
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
