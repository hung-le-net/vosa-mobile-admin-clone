<?php

namespace App\Exports\Excel;

use App\Repositories\WTransportOrder\WTransportOrderRepository;
use App\Services\WarehouseReport\DeliveryDetailReportService;
use App\Services\WTransportOrder\WTransportOrderService;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportImportExportWweightingSlip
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

        $title = 'BÁO CÁO THEO KẾ HOẠCH NHẬP XUẤT';
        $sheet->setCellValue('A' . $this->rowStart, $title);
        $sheet->mergeCells('A' . $this->rowStart . ':G' . $this->rowStart);
        $sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $this->rowStart += 2; // Thêm dòng trống

        $headerRow = $this->rowStart;

        // Nội dung header cho từng cột, mỗi phần tử là mảng 3 dòng
        $headers = [
            'A' => ["Mã lệnh giao", "Số tham chiếu", "Hướng hàng"],
            'B' => ["Chuyến tàu", "Sà lan", ""],
            'C' => ["Nơi khai thác", "Hàng hóa", ""],
            'D' => ["Chủ hàng/Đại diện chủ hàng", "Bến nhận/Đối tác/Đơn vị vận tải", ""],
            'E' => ["Quy cách đóng gói-(Hình thức kiểm đếm)", "InputRequired", "Định danh hàng hóa"],
            'F' => ["Vận đơn", "Khối lượng(Tấn)", ""],
            'G' => ["Dịch vụ", "Khối lượng - Đã giao = Còn lại(Tấn)", ""],
        ];

        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $col) {
            // Không merge, chỉ ghi nội dung nhiều dòng vào 1 ô
            $value = implode("\n", array_filter($headers[$col]));
            $sheet->setCellValue($col . $headerRow, $value);
            $sheet->getStyle($col . $headerRow)->getAlignment()->setWrapText(true);
            $sheet->getStyle($col . $headerRow)->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        }

        $headerRange = 'A' . $headerRow . ':G' . $headerRow;

        // Set font bold
        $sheet->getStyle($headerRange)->getFont()->setBold(true);

        // Set background color
        $sheet->getStyle($headerRange)
            ->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('ADD8E6');

        // Apply borders
        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(30);
        $sheet->getColumnDimension('E')->setWidth(45);
        $sheet->getColumnDimension('F')->setWidth(20);
        $sheet->getColumnDimension('G')->setWidth(35);

        // Set row height cho đúng 1 dòng header (cao để đủ chứa 3 dòng text)
        $sheet->getRowDimension($headerRow)->setRowHeight(60);

        // Chỉ tăng rowStart lên 1 dòng để dòng tiếp theo là dữ liệu
        $this->rowStart = $headerRow + 1;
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
        foreach (range('A', 'G') as $column) {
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
        $this->sheet->mergeCells('B' . $this->rowStart . ':D' . $this->rowStart);
        $this->sheet->setCellValue('B' . $this->rowStart, 'CÔNG TY CỔ PHẦN ĐẠI LÝ HÀNG HẢI VIỆT NAM');

        $this->sheet->mergeCells('B' . ($this->rowStart + 1) . ':D' . ($this->rowStart + 1));
        $this->sheet->setCellValue('B' . ($this->rowStart + 1), 'ĐẠI LÝ HÀNG HẢI QUẢNG NINH');

        $this->sheet->mergeCells('B' . ($this->rowStart + 2) . ':D' . ($this->rowStart + 2));
        $this->sheet->setCellValue('B' . ($this->rowStart + 2), 'Số 2, đường Cái Lân, P. Bãi Cháy, TP Hạ Long, Quảng Ninh');

        // Vietnamese Government Header - Right Side
        $this->sheet->mergeCells('E' . $this->rowStart . ':G' . $this->rowStart);
        $this->sheet->setCellValue('E' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

        $this->sheet->mergeCells('E' . ($this->rowStart + 1) . ':G' . ($this->rowStart + 1));
        $this->sheet->setCellValue('E' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

        $this->sheet->mergeCells('E' . ($this->rowStart + 2) . ':G' . ($this->rowStart + 2));
        $this->sheet->setCellValue('E' . ($this->rowStart + 2), '-------------------');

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
        $this->sheet->getStyle('B' . $this->rowStart . ':D' . ($this->rowStart + 2))->applyFromArray($companyStyle);
        $this->sheet->getStyle('E' . $this->rowStart . ':G' . ($this->rowStart + 2))->applyFromArray($govStyle);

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
        $wTransportOrderRepository = new WTransportOrderRepository();

        // Get the data using the repository
        // Format the data to match the new structure
        $this->reportData = $wTransportOrderRepository->reportImportExportWweightingSlip($request);
        // dd($this->reportData);
        // Transform the data to match the format in the screenshot
        // This is where you would map your existing data to the new format

        $this->sheet = $this->spreadsheet->getActiveSheet();

        $this->formatSheet();
        $this->printVietnameseGovernmentHeader();
        $this->generateHeader();

        // Add data to the sheet
        foreach ($this->reportData as $index => $item) {
            // Log::info($item);
            switch ($item['packing_type']) {
                case '0':
                    $packingTypeText = 'Rời';
                    break;
                case '1':
                    $packingTypeText = 'Kiện';
                    break;
                case '2':
                    $packingTypeText = 'Bao';
                    break;
                default:
                    $packingTypeText = '';
                    break;
            }

            switch ($item['counting_type']) {
                case '0':
                    $countingTypeText = 'qua cân';
                    break;
                case '1':
                    $countingTypeText = 'không qua cân';
                    break;
                default:
                    $countingTypeText = '';
                    break;
            }

            $noteGood = ($item['warehouse']['name'] ?? '') . '.' . ($item['partner']['company_name'] ?? '') . '.' . ($item['detail']['good_quality']['name'] ?? '');

            // $item['packing_type']
            $sheet = $this->spreadsheet->getActiveSheet();

            // A: order_id + direction (xuống dòng)
            $sheet->setCellValue('A' . $this->rowStart, $item['order_code'] . "\n" . $item['reference_code'] . "\n" . ($item['good_direction'] === '1' ? 'Nhập hàng' : 'Xuất hàng'));
            $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setWrapText(true);

            // B: vessel (không cần xuống dòng)
            $bargeNames = [];

            if (!empty($item['weighing_slips'])) {
                foreach ($item['weighing_slips'] as $slip) {
                    if (!empty($slip['barge']['name'])) {
                        $bargeNames[] = $slip['barge']['name'];
                    }
                }
                // Loại bỏ trùng
                $bargeNames = array_unique($bargeNames);
            }

            // Ghép lại bằng dấu '-'
            $bargeNamesStr = implode('-', $bargeNames);

            // Dòng trên: tên tàu hoặc số chuyến
            if ($item['good_direction'] === '1') {
                $mainContent = $item['vessel_voyage']['voyage_no'] ?? '';
            } else {
                $mainContent = $item['vessel_voyage_num'] ?? $item['vessel_voyage']['voyage_no'] ?? '';
            }

            // Gộp lại nội dung có xuống dòng
            $fullContent = $mainContent;
            if ($bargeNamesStr) {
                $fullContent .= "\n" . $bargeNamesStr;
            }

            // Ghi vào ô, cho phép xuống dòng
            $sheet->setCellValue('B' . $this->rowStart, $fullContent);
            $sheet->getStyle('B' . $this->rowStart)->getAlignment()->setWrapText(true);

            // C: location + cargo
            $sheet->setCellValue('C' . $this->rowStart, $item['warehouse']['name'] ?? '' . "\n" . $item['good']['name'] ?? '');
            $sheet->getStyle('C' . $this->rowStart)->getAlignment()->setWrapText(true);

            // D: customer
            $sheet->setCellValue('D' . $this->rowStart, $item['partner']['company_name'] ?? '');

            // E: packaging + cargo_id
            $sheet->setCellValue('E' . $this->rowStart, $packingTypeText . '- (' . $countingTypeText . ')'  .  "\n" . $noteGood);
            $sheet->getStyle('E' . $this->rowStart)->getAlignment()->setWrapText(true);

            // F column: Format total_weight
            $sheet->setCellValue(
                'F' . $this->rowStart,
                isset($item['total_weight'])
                    ? rtrim(rtrim(number_format((float)$item['total_weight'] / 1000, 3, '.', ','), '0'), '.')
                    : ''
            );
            // $sheet->getStyle('F' . $this->rowStart)->getAlignment()->setWrapText(true);
            $sheet->getStyle('F' . $this->rowStart)
                ->getAlignment()
                ->setWrapText(true)
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

            // Tính total
            $totalWeight = (float)($item['detail']['total_weight'] ?? 0) / 1000;
            $netWeight = array_sum(array_column($item['weighing_slips'] ?? [], 'netweight')) / 1000;
            $total = $totalWeight - $netWeight;

            // Format số theo yêu cầu: có dấu phẩy ngăn cách, tối đa 3 số sau dấu thập phân, không hiển thị .000
            $formatNumber = function ($number) {
                return rtrim(rtrim(number_format($number, 3, '.', ','), '0'), '.');
            };

            $formattedTotalWeight = $formatNumber($totalWeight);
            $formattedNetWeight = $formatNumber($netWeight);
            $formattedTotal = $formatNumber($total);

            // G column: Format and display calculation with thousands separator
            $goodDirectionText = ($item['good_direction'] === '1') ? 'Nhập hàng' : 'Xuất hàng';

            $sheet->setCellValue(
                'G' . $this->rowStart,
                $goodDirectionText . "\n" . "{$formattedTotalWeight} - {$formattedNetWeight} = {$formattedTotal}"
            );

            $sheet->getStyle('G' . $this->rowStart)->getAlignment()->setWrapText(true);
            $sheet->getStyle('G' . $this->rowStart)
                ->getAlignment()
                ->setWrapText(true)
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

            // Auto row height to fit content with newlines
            $sheet->getRowDimension($this->rowStart)->setRowHeight(-1);

            // Fill color based on direction
            $fillColor = ($item['good_direction'] == '1') ? 'FFFFFF' : 'F8F8F8';

            $sheet->getStyle('A' . $this->rowStart . ':G' . $this->rowStart)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB($fillColor);

            // Add borders for the row
            $sheet->getStyle('A' . $this->rowStart . ':G' . $this->rowStart)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            // Move to next row (only 1 row per entry now)
            $this->rowStart += 1;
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
        $prefix = 'Báo_cáo_kế_hoạch_nhập_xuất';
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
