<?php

namespace App\Exports\Excel;

use App\Models\Contract;
use App\Models\Location;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Models\TransportSchedule;
use App\Models\Vessel;
use App\Models\VesselVoyage;

class ExportScheduleMakePlanReport
{
    private $transportSchedule;
    private $reportData;
    private $spreadsheet;
    private $rowStart = 1;

    public function __construct($transportScheduleId)
    {
        $this->transportSchedule = TransportSchedule::with(['vesselVoyage', 'schedulePort', 'scheduleBl'])
            ->find($transportScheduleId);

        // Nếu không tìm thấy, gán null
        if (!$this->transportSchedule) {
            $this->transportSchedule = null;
        }
        $this->spreadsheet = new Spreadsheet();
        $this->createSheets();
    }

    private function createSheets()
    {
        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setTitle('Lập kế hoạch lịch trình');

        // Thiết lập tiêu đề
        $this->setHeader($sheet);

        // Đặt sheet active để export
        $this->spreadsheet->setActiveSheetIndex(0);
    }

    private function setHeader($sheet)
    {
        $this->rowStart = 1;

        $sheet->setCellValue('A' . $this->rowStart, 'STT');
        $sheet->setCellValue('B' . $this->rowStart, 'BL NO');
        $sheet->setCellValue('C' . $this->rowStart, 'Chủ hàng');
        $sheet->setCellValue('D' . $this->rowStart, 'Loại hàng');
        $sheet->setCellValue('E' . $this->rowStart, 'Khối lượng');
        $sheet->setCellValue('F' . $this->rowStart, 'Lượng dỡ ngoài neo');

        $locations = Location::where('default', false)->get();
        $col = 'G';

        foreach ($locations as $location) {
            $sheet->setCellValue($col . $this->rowStart, $location->name);
            $col++;
        }

        $sheet->setCellValue($col . $this->rowStart, 'Sà lan - Ghi chú');

        $sheet->getStyle('A' . $this->rowStart . ':' . $col . $this->rowStart)
            ->getFont()->setBold(true);
        $sheet->getStyle('A' . $this->rowStart . ':' . $col . $this->rowStart)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A' . $this->rowStart . ':' . $col . $this->rowStart)
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $this->rowStart++;
        $this->populateData($sheet, $this->rowStart++);
    }

    private function populateData($sheet, $row)
    {
        if (!$this->transportSchedule) {
            return;
        }
        $this->rowStart = $row;
        $sheet->setCellValue('A' . $this->rowStart, 1); // STT
        $sheet->setCellValue('B' . $this->rowStart, $this->transportSchedule->name); // Tên lịch trình
        $sheet->setCellValue('C' . $this->rowStart, $this->transportSchedule->vesselVoyage->name ?? ''); // Chuyến tàu
        $sheet->setCellValue('D' . $this->rowStart, $this->transportSchedule->date_start); // Ngày bắt đầu
        $sheet->setCellValue('E' . $this->rowStart, $this->transportSchedule->date_end); // Ngày kết thúc
        $sheet->setCellValue('F' . $this->rowStart, $this->transportSchedule->total_production); // Số lượng sản xuất
        $sheet->setCellValue('G' . $this->rowStart, $this->transportSchedule->total_production_actual); // Số lượng thực tế

        $this->rowStart++;
    }

    private function autoSizeAllColumns($sheet)
    {
        foreach (range('A', 'Q') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    }

    public function  build()
    {
        foreach ($this->spreadsheet->getAllSheets() as $sheet) {
            $this->autoSizeAllColumns($sheet);
        }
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
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
    }

    private function generateFileName()
    {
        // $voyageNo = $this->vesselVoyage->voyage_no;
        $voyageNo = 1;
        $prefix = 'Lập_kế_hoạch_lịch_trình_' . $voyageNo;
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
