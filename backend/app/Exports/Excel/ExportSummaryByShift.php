<?php

namespace App\Exports\Excel;

use App\Services\MinningReport\SummaryByShiftService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportSummaryByShift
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

        $title = 'BÁO CÁO TỔNG HỢP SẢN LƯỢNG THEO CA';
        $sheet->setCellValue('A' . $this->rowStart, $title);
        $sheet->mergeCells('A' . $this->rowStart . ':H' . $this->rowStart);
        $sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $this->rowStart += 2;

        if (!empty($this->reportData['tableDataHeader'])) {
            if (!empty($this->reportData['tableDataHeader']['transportScheduleName'])) {
                $sheet->setCellValue('A' . $this->rowStart, 'Kế hoạch:');
                $sheet->setCellValue('B' . $this->rowStart, $this->reportData['tableDataHeader']['transportScheduleName']);
                $sheet->getStyle('B' . $this->rowStart)->getFont()->setBold(true);
                $this->rowStart++;
            }

            $sheet->setCellValue('A' . $this->rowStart, 'Tạo lúc:');
            $sheet->setCellValue('B' . $this->rowStart, date('d-m-Y H:i'));
            $sheet->getStyle('A' . $this->rowStart)->getFont()->setSize(12);
            $sheet->getStyle('B' . $this->rowStart)->getFont()->setBold(true);
            $this->rowStart++;
        }

        $header = [
            'No',
            'Destination port/Cảng đích',
            'Quantity to be delivered as Barge Draft Survey/Lượng hàng dự kiến giao theo mớn sà lan (MT)',
            'Delivered cargo/Hàng đã nhận (MT)',
            '',
            'Remaining/Còn lại (MT)',
        ];

        $colIndex = 1;
        foreach ($header as $title) {
            $sheet->setCellValue($this->getColumnLetter($colIndex) . $this->rowStart, $title);
            $colIndex++;
        }

        $sheet->mergeCells('D' . $this->rowStart . ':E' . $this->rowStart);
        $sheet->setCellValue('D' . ($this->rowStart + 1), 'Số chuyến');
        $sheet->setCellValue('E' . ($this->rowStart + 1), 'Lượng hàng');

        $sheet->getStyle('A' . $this->rowStart . ':F' . ($this->rowStart + 1))
            ->getFont()
            ->setBold(true);
        $sheet->getStyle('A' . $this->rowStart . ':F' . ($this->rowStart + 1))
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A' . $this->rowStart . ':F' . ($this->rowStart + 1))
            ->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('ADD8E6');

        // Thiết lập độ rộng cố định cho tất cả các cột từ A đến G
        $equalWidth = 20; // hoặc đặt độ rộng mong muốn
        foreach (range('A', 'G') as $columnID) {
            $sheet->getColumnDimension($columnID)->setWidth($equalWidth);
            $sheet->getStyle($columnID)->getAlignment()->setWrapText(true);
        }

        $this->rowStart++;
        $this->rowStart++;
    }

    public function export($request)
    {
        $summaryByShiftService = new SummaryByShiftService();
        $transportScheduleId = $request->get('transport_schedule_uid');
        $this->reportData = $summaryByShiftService->getData($transportScheduleId, $request);
        $this->generateHeader();
        $sheet = $this->spreadsheet->getActiveSheet();

        foreach ($this->reportData['tableDataBody'] as $data) {
            if (isset($data['is_good_title']) && $data['is_good_title']) {
                $sheet->mergeCells('A' . $this->rowStart . ':' . 'F' . $this->rowStart);
                $sheet->getStyle('A' . $this->rowStart . ':F' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('FFD966');
            } else if ($data['no'] == 'Total') {
                $sheet->getStyle('A' . $this->rowStart . ':F' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('ADD8E6');
            } else if (isset($data['is_subtotal']) && $data['is_subtotal']) {
                $sheet->getStyle('A' . $this->rowStart . ':F' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('DBDBDB');
            } else {
                $sheet->getStyle('A' . $this->rowStart . ':F' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('A9D08E');
            }

            $sheet->setCellValue('A' . $this->rowStart, isset($data['no']) ? $data['no'] : '');
            $sheet->setCellValue('B' . $this->rowStart, isset($data['destination_port']) ? $data['destination_port'] : '');
            $sheet->setCellValue('C' . $this->rowStart, isset($data['waterline_estimate_quantity']) ? $data['waterline_estimate_quantity'] : '');
            $sheet->setCellValue('D' . $this->rowStart, isset($data['number_of_shipment']) ? $data['number_of_shipment'] : '');
            $sheet->setCellValue('E' . $this->rowStart, isset($data['quantity']) ? $data['quantity'] : '');
            $sheet->setCellValue('F' . $this->rowStart, isset($data['remaining']) ? $data['remaining'] : '');

            $sheet->getStyle('C' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
            $sheet->getStyle('E' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
            $sheet->getStyle('F' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');

            if (isset($data['children']) && $data['children']) {
                $this->rowStart += 1;

                foreach ($data['children'] as $child) {
                    if (isset($child['row_span_waterline_estimate_quantity']) && $child['row_span_waterline_estimate_quantity']) {
                        $sheet->mergeCells('D' . $this->rowStart . ':' . 'D' . ($this->rowStart + $child['row_span_waterline_estimate_quantity'] - 1));
                    }

                    if (isset($child['bg_color']) && $child['bg_color']) {
                        $sheet->getStyle('A' . $this->rowStart . ':F' . $this->rowStart)
                            ->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setARGB(str_replace('#', '', $child['bg_color']));
                    }

                    $sheet->setCellValue('A' . $this->rowStart, isset($child['no']) ? $child['no'] : '');
                    $sheet->setCellValue('B' . $this->rowStart, isset($child['destination_port']) ? $child['destination_port'] : '');
                    $sheet->setCellValue('C' . $this->rowStart, isset($child['waterline_estimate_quantity']) ? $child['waterline_estimate_quantity'] : '');
                    $sheet->setCellValue('D' . $this->rowStart, isset($child['number_of_shipment']) ? $child['number_of_shipment'] : '');
                    $sheet->setCellValue('E' . $this->rowStart, isset($child['quantity']) ? $child['quantity'] : '');
                    $sheet->setCellValue('F' . $this->rowStart, isset($child['remaining']) ? $child['remaining'] : '');

                    $sheet->getStyle('C' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
                    $sheet->getStyle('E' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
                    $sheet->getStyle('F' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');

                    $this->rowStart++;
                    if (isset($child['children']) && $child['children']) {
                        foreach ($child['children'] as $grandChild) {
                            $sheet->setCellValue('A' . $this->rowStart, isset($grandChild['no']) ? $grandChild['no'] : '');
                            $sheet->setCellValue('B' . $this->rowStart, isset($grandChild['destination_port']) ? $grandChild['destination_port'] : '');
                            $sheet->setCellValue('C' . $this->rowStart, isset($grandChild['waterline_estimate_quantity']) ? $grandChild['waterline_estimate_quantity'] : '');
                            $sheet->setCellValue('D' . $this->rowStart, isset($grandChild['number_of_shipment']) ? $grandChild['number_of_shipment'] : '');
                            $sheet->setCellValue('E' . $this->rowStart, isset($grandChild['quantity']) ? $grandChild['quantity'] : '');
                            $sheet->setCellValue('F' . $this->rowStart, isset($grandChild['remaining']) ? $grandChild['remaining'] : '');

                            $sheet->getStyle('C' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
                            $sheet->getStyle('E' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
                            $sheet->getStyle('F' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');

                            $this->rowStart++;
                        }
                    }
                }
            } else {
                $this->rowStart++;
            }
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
        $prefix = 'BÁO CÁO TỔNG HỢP SẢN LƯỢNG THEO CA';
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
