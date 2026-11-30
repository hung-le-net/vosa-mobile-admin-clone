<?php

namespace App\Exports\Excel;

use App\Services\MinningReport\BargeStatusReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportBargeStatusReport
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

        $title = 'BÁO CÁO TÌNH TRẠNG SÀ LAN';
        $sheet->setCellValue('A' . $this->rowStart, $title);
        $sheet->mergeCells('A' . $this->rowStart . ':I' . $this->rowStart);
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
            $sheet->getStyle('B' . $this->rowStart)->getFont()->setBold(true)->setSize(12);
            $this->rowStart++;
        }

        $header = [
            'Trạng thái sà lan',
            '',
            '',
            'Cảng đích',
            'Giao & Phân chia hàng tại cảng đích',
        ];

        $colIndex = 1;
        foreach ($header as $title) {
            $sheet->setCellValue($this->getColumnLetter($colIndex) . $this->rowStart, $title);
            $colIndex++;
        }

        $sheet->mergeCells('A' . $this->rowStart . ':C' . $this->rowStart);
        $sheet->setCellValue('A' . ($this->rowStart + 1), 'No');
        $sheet->setCellValue('B' . ($this->rowStart + 1), 'Sà lan');
        $sheet->setCellValue('C' . ($this->rowStart + 1), 'Tình trạng');

        $sheet->mergeCells('E' . $this->rowStart . ':I' . $this->rowStart);
        $sheet->setCellValue('E' . ($this->rowStart + 1), 'Chủ hàng');
        $sheet->setCellValue('F' . ($this->rowStart + 1), 'Lượng hàng đăng ký (MT)');
        $sheet->setCellValue('G' . ($this->rowStart + 1), 'Lượng hàng dự kiến giao theo mớn sà lan (MT)');
        $sheet->setCellValue('H' . ($this->rowStart + 1), 'Đã giao (MT)');
        $sheet->setCellValue('I' . ($this->rowStart + 1), 'Còn lại (MT)');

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

        foreach (range('A', 'I') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $this->rowStart++;
        $this->rowStart++;
    }

    public function export($request)
    {
        $bargeStatusReportService = new BargeStatusReportService();
        $transportScheduleId = $request->get('transport_schedule_uid');
        $this->reportData = $bargeStatusReportService->getData($transportScheduleId, $request);
        $this->generateHeader();
        $sheet = $this->spreadsheet->getActiveSheet();

        foreach ($this->reportData['tableDataBody'] as $data) {
            if (isset($data['barge_status_color']) && $data['barge_status_color']) {
                $sheet->getStyle('A' . $this->rowStart . ':C' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB(str_replace('#', '', $data['barge_status_color']));
            }
            if (isset($data['row_span_barge_id']) && $data['row_span_barge_id']) {
                $sheet->mergeCells('A' . $this->rowStart . ':' . 'A' . ($this->rowStart + $data['row_span_barge_id'] - 1));
            }

            if (isset($data['row_span_port_target']) && $data['row_span_port_target']) {
                $sheet->mergeCells('D' . $this->rowStart . ':' . 'D' . ($this->rowStart + $data['row_span_port_target'] - 1));
            }

            if (isset($data['is_subtotal']) && $data['is_subtotal']) {
                $sheet->mergeCells('A' . $this->rowStart . ':' . 'E' . $this->rowStart);
                $sheet->getStyle('A' . $this->rowStart . ':Q' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('BFBFBF');
            }

            if (isset($data['extract']) && !$data['extract']) {
                $sheet->mergeCells('A' . $this->rowStart . ':' . 'I' . $this->rowStart);
                $sheet->getStyle('A' . $this->rowStart . ':Q' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('FFF8C6');
            }

            $sheet->setCellValue('A' . $this->rowStart, isset($data['no']) ? $data['no'] : '');
            $sheet->setCellValue('B' . $this->rowStart, isset($data['barge_name']) ? $data['barge_name'] : '');
            $sheet->setCellValue('C' . $this->rowStart, isset($data['voyage_barge_status']) ? $data['voyage_barge_status'] : '');
            $sheet->setCellValue('D' . $this->rowStart, isset($data['port_target']) ? $data['port_target'] : '');
            $sheet->setCellValue('E' . $this->rowStart, isset($data['good_owner']) ? $data['good_owner'] : '');
            $sheet->setCellValue('F' . $this->rowStart, isset($data['reg_quantity']) ? $data['reg_quantity'] : '');
            $sheet->setCellValue('G' . $this->rowStart, isset($data['waterline_delivery_estimate_quantity']) ? $data['waterline_delivery_estimate_quantity'] : '');
            $sheet->setCellValue('H' . $this->rowStart, isset($data['receive_quantity']) ? $data['receive_quantity'] : '');
            $sheet->setCellValue('I' . $this->rowStart, isset($data['remaining_quantity']) ? $data['remaining_quantity'] : '');

            $sheet->getStyle('F' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
            $sheet->getStyle('G' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
            $sheet->getStyle('H' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');
            $sheet->getStyle('I' . $this->rowStart)->getNumberFormat()->setFormatCode('#,##0.000');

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
        $prefix = 'Báo cáo tình trạng sà lan';
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
