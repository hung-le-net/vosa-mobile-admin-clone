<?php

namespace App\Exports\Excel;

use App\Services\MinningReport\DeliveryDetailReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportDeliveryDetailReport
{
    private $reportData;
    private $spreadsheet;
    private $rowStart = 1;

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

        $title = 'BÁO CÁO CHI TIẾT GIAO NHẬN';
        $sheet->setCellValue('A' . $this->rowStart, $title);
        $sheet->mergeCells('A' . $this->rowStart . ':Q' . $this->rowStart);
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

            if (!empty($this->reportData['tableDataHeader']['voyageBargeName'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Chuyến sà lan: ');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['voyageBargeName']);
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
            'Thời gian',
            '',
            '',
            'Số xe',
            'Nhập - Xuất',
            'Kho / Vận Đơn',
            'Chuyến tàu/Sà lan',
            'Chủ hàng/Đại diện',
            'Đối tác/ĐVVT',
            'Cân hàng',
            '',
            '',
            '',
            'Chênh lệch',
            '',
        ];

        $colIndex = 1;
        foreach ($header as $title) {
            $sheet->setCellValue($this->getColumnLetter($colIndex) . $this->rowStart, $title);
            $colIndex++;
        }

        $sheet->mergeCells('C' . $this->rowStart . ':E' . $this->rowStart);
        $sheet->setCellValue('C' . $this->rowStart, 'Thời gian');
        $sheet->setCellValue('C' . ($this->rowStart + 1), 'Ngày');
        $sheet->setCellValue('D' . ($this->rowStart + 1), 'Giờ vào');
        $sheet->setCellValue('E' . ($this->rowStart + 1), 'Giờ ra');

        $sheet->mergeCells('L' . $this->rowStart . ':O' . $this->rowStart);
        $sheet->setCellValue('L' . $this->rowStart, 'Cân hàng');
        $sheet->setCellValue('L' . ($this->rowStart + 1), 'Cân bì + Hàng');
        $sheet->setCellValue('M' . ($this->rowStart + 1), 'Cân bì');
        $sheet->setCellValue('N' . ($this->rowStart + 1), 'TL Bao');
        $sheet->setCellValue('O' . ($this->rowStart + 1), 'TL Hàng');

        $sheet->mergeCells('P' . $this->rowStart . ':Q' . $this->rowStart);
        $sheet->setCellValue('P' . $this->rowStart, 'Chênh lệch');
        $sheet->setCellValue('P' . ($this->rowStart + 1), 'KL Giao');
        $sheet->setCellValue('Q' . ($this->rowStart + 1), 'Chênh lệch');

        $sheet->getStyle('A' . $this->rowStart . ':Q' . ($this->rowStart + 1))->getFont()->setBold(true);

        $sheet->getStyle('A' . $this->rowStart . ':Q' . ($this->rowStart + 1))
            ->getFont()
            ->setBold(true);
        $sheet->getStyle('A' . $this->rowStart . ':Q' . ($this->rowStart + 1))
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A' . $this->rowStart . ':Q' . ($this->rowStart + 1))
            ->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('ADD8E6');

        foreach (range('A', 'Q') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $this->rowStart += 2;
    }

    public function export($request)
    {
        $deliveryDetailReportService = new DeliveryDetailReportService();
        $this->reportData = $deliveryDetailReportService->getData($request);
        $this->generateHeader();
        $sheet = $this->spreadsheet->getActiveSheet();
        foreach ($this->reportData['tableDataBody'] as $data) {
            if (isset($data['is_subtotal']) && $data['is_subtotal']) {
                $sheet->getStyle('A' . $this->rowStart . ':Q' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('ADD8E6');
            }
            $sheet->setCellValue('A' . $this->rowStart, isset($data['no']) ? $data['no'] : '');
            $sheet->setCellValue('B' . $this->rowStart, isset($data['slip_number']) ? $data['slip_number'] : '');
            $sheet->setCellValue('C' . $this->rowStart, isset($data['weighing_date_formated']) ? $data['weighing_date_formated'] : '');
            $sheet->setCellValue('D' . $this->rowStart, isset($data['time_in']) ? $data['time_in'] : '');
            $sheet->setCellValue('E' . $this->rowStart, isset($data['time_out']) ? $data['time_out'] : '');
            $sheet->setCellValue('F' . $this->rowStart, isset($data['car_plate']) ? $data['car_plate'] : '');
            $sheet->setCellValue('G' . $this->rowStart, isset($data['product_path']) ? $data['product_path'] : '');
            $sheet->setCellValue('H' . $this->rowStart, isset($data['warehouse_bl']) ? $data['warehouse_bl'] : '');
            $sheet->setCellValue('I' . $this->rowStart, isset($data['vessel_barge']) ? $data['vessel_barge'] : '');
            $sheet->setCellValue('J' . $this->rowStart, isset($data['customer_name']) ? $data['customer_name'] : '');
            $sheet->setCellValue('K' . $this->rowStart, isset($data['partner_name']) ? $data['partner_name'] : '');

            // Format số cho các cột chứa số liệu
            $sheet->setCellValue('L' . $this->rowStart, isset($data['in_weight']) ? $data['in_weight'] : '');
            $sheet->getStyle('L' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('M' . $this->rowStart, isset($data['out_weight']) ? $data['out_weight'] : '');
            $sheet->getStyle('M' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('N' . $this->rowStart, isset($data['tareweight']) ? $data['tareweight'] : 0);
            $sheet->getStyle('N' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('O' . $this->rowStart, isset($data['netweight']) ? $data['netweight'] : 0);
            $sheet->getStyle('O' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('P' . $this->rowStart, 0);
            $sheet->getStyle('P' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

            $sheet->setCellValue('Q' . $this->rowStart, 0);
            $sheet->getStyle('Q' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0');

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
