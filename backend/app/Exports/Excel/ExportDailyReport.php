<?php

namespace App\Exports\Excel;

use App\Models\Contract;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Models\TransportSchedule;
use App\Models\Vessel;
use App\Models\VesselVoyage;

class ExportDailyReport
{
    private $vesselVoyage;
    private $opDate;
    private $reportData;
    private $spreadsheet;
    private $rowStart = 1;

    public function __construct($vesselVoyageId, $opDate)
    {
        $this->reportData = $this->getDailyReport($vesselVoyageId, $opDate);
        $this->vesselVoyage = VesselVoyage::find($vesselVoyageId);
        $this->spreadsheet = new Spreadsheet();
        $this->opDate =  Carbon::parse($opDate)->format('d/m/Y');
        $this->createSheets();
    }

    private function getDailyReport($vesselVoyageId, $opDate)
    {
        $opDate = Carbon::parse($opDate)->format('Y-m-d');
        $reportData = [];
        if (isset($vesselVoyageId)) {
            $schedules = TransportSchedule::where('vessel_voyage_id', $vesselVoyageId)->with([
                'transportScheduleDetails.voyageBarge.barge.status',
                'transportScheduleDetails.voyageBarge.locationFrom',
                'transportScheduleDetails.voyageBarge.locationTo',
                'transportScheduleDetails.voyageBarge.goodOwner',
            ])->first();
            $voyageBarges = [];
            foreach ($schedules->transportScheduleDetails as $detail) {
                if ($detail->voyageBarge && $detail->op_date->toDateString() === $opDate) {
                    $detail->voyageBarge['discharged'] = $detail->discharged;
                    $voyageBarges[] = $detail->voyageBarge;
                }
            }
            $no = 0;
            foreach ($voyageBarges as $voyageBarge) {
                $no++;
                $reportData[] = [
                    'no' => $no,
                    'barge' =>  $voyageBarge->barge->name,
                    'barge_status' => $voyageBarge->barge->status->name,
                    'location_to' => $voyageBarge->locationTo->name,
                    'good_owner' => $voyageBarge->goodOwner->company_name,
                    'reg_quantity' => $voyageBarge->reg_quantity,
                    'delivery_quantity' => $voyageBarge->delivery_quantity,
                    'discharged' => $voyageBarge->discharged,
                    'remaining' => $voyageBarge->reg_quantity - $voyageBarge->discharged,
                ];
            }
            return  $reportData;
        }
        return [];
    }

    private function createSheets()
    {
        $reportData = $this->reportData;
        $this->rowStart = 1;
        $sheet = $this->spreadsheet->createSheet();
        $sheet->setTitle('Báo cáo ngày');
        $sheet->setCellValue('A' . $this->rowStart, "Báo cáo ngày \nChuyến tàu số: " . $this->vesselVoyage->voyage_no . "\nNgày " . $this->opDate);
        $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setWrapText(true);
        $sheet->getStyle('A' . $this->rowStart)->getFont()->setSize(16);
        $sheet->mergeCells('A' . $this->rowStart . ':I' . $this->rowStart);
        $sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true);
        $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension($this->rowStart)->setRowHeight(80);
        $sheet->mergeCells('A' . $this->rowStart . ':I' . $this->rowStart);
        $this->populateSheet($sheet, $reportData);
        $this->spreadsheet->removeSheetByIndex(0);
        $this->spreadsheet->setActiveSheetIndex(0);
    }

    private function populateSheet($sheet, $reportData)
    {
        $this->renderMergedCells($sheet, $this->rowStart);
        $totalRegQuantity = 0;
        $totalDeliveryQuantity = 0;
        $totalDischarged = 0;
        foreach ($reportData as $bargeStatus) {
            $totalRegQuantity = $totalRegQuantity + $bargeStatus['reg_quantity'];
            $totalDeliveryQuantity = $totalDeliveryQuantity + $bargeStatus['delivery_quantity'];
            $totalDischarged = $totalDischarged +  $bargeStatus['discharged'];
            $this->rowStart++;
            $sheet->fromArray(array_values($bargeStatus), null, 'A' . $this->rowStart);
            $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('G' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('H' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('I' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('J' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('K' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('L' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $this->rowStart++;
        $sheet->mergeCells('A' . $this->rowStart . ':E' . $this->rowStart);
        $sheet->setCellValue('A' . $this->rowStart, 'Summary / Tổng số');

        $sheet->getStyle('A' . $this->rowStart . ':' . 'I' . $this->rowStart)->getFill()->setFillType(Fill::FILL_SOLID);
        $sheet->getStyle('A' . $this->rowStart . ':' . 'I' . $this->rowStart)->getFill()->getStartColor()->setARGB('bababa');
        $sheet->getStyle('A' . $this->rowStart . ':' . 'I' . $this->rowStart)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle('A' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->setCellValue('F' . $this->rowStart, $totalRegQuantity);
        $sheet->setCellValue('G' . $this->rowStart, $totalDeliveryQuantity);
        $sheet->setCellValue('H' . $this->rowStart, $totalDischarged);
        $sheet->setCellValue('I' . $this->rowStart, $totalDeliveryQuantity - $totalDischarged);
    }
    private function renderMergedCells($sheet, $row)
    {
        $this->rowStart++;
        $sheet->mergeCells('A' . $this->rowStart . ':C' . $this->rowStart);
        $sheet->setCellValue('A' . $this->rowStart, 'Tình trạng sà lan');
        $sheet->setCellValue('D' . $this->rowStart, "Destination Port\nCảng đích");
        $sheet->getStyle('D' . $this->rowStart)->getAlignment()->setWrapText(true);
        $sheet->mergeCells('E' . $this->rowStart . ':I' . $this->rowStart);
        $sheet->setCellValue('E' . $this->rowStart, "Delivery at Destination Port\nGiao & Phân chia hàng tại cảng đích");
        $sheet->getRowDimension($this->rowStart)->setRowHeight(40);
        $sheet->getStyle('E' . $this->rowStart)->getAlignment()->setWrapText(true);
        $this->rowStart++;
        $sheet->setCellValue('A' . $this->rowStart, 'No');
        $sheet->setCellValue('B' . $this->rowStart, 'Barge / Sà lan');
        $sheet->setCellValue('C' . $this->rowStart, 'Status / Tình trạng');
        $sheet->setCellValue('E' . $this->rowStart, 'Receivers / Chủ hàng');
        $sheet->setCellValue('F' . $this->rowStart, "Registration\nquantity / Lượng hàng\nđăng ký (MT)");
        $sheet->getStyle('F' . $this->rowStart)->getAlignment()->setWrapText(true);
        $sheet->setCellValue('G' . $this->rowStart, "Quantity to be\ndelivered as Barge\nDraft Survey\nLượng hàng dự kiến\ngiao theo mớn sà lan\n(MT)");
        $sheet->getStyle('G' . $this->rowStart)->getAlignment()->setWrapText(true);
        $sheet->setCellValue('H' . $this->rowStart, 'Discharged / Đã giao (MT)');
        $sheet->setCellValue('I' . $this->rowStart, 'Remaining / Còn lại (MT)');
        $headerRangeFirstRow = 'A' . ($this->rowStart - 1) . ':I' . ($this->rowStart - 1);
        $headerRangeSecondRow = 'A' . $this->rowStart . ':I' . $this->rowStart;
        $sheet->getStyle($headerRangeFirstRow)->getFont()->setBold(true);
        $sheet->getStyle($headerRangeSecondRow)->getFont()->setBold(true);
        $sheet->getStyle($headerRangeFirstRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($headerRangeSecondRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($headerRangeFirstRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($headerRangeSecondRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->mergeCells('D' . ($this->rowStart - 1) . ':D' . $this->rowStart);
        $sheet->getStyle('A2:I2')->getFill()->setFillType(Fill::FILL_SOLID);
        $sheet->getStyle('A2:I2')->getFill()->getStartColor()->setARGB('4db368');
        $sheet->getStyle('A2:I2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A3:I3')->getFill()->setFillType(Fill::FILL_SOLID);
        $sheet->getStyle('A3:I3')->getFill()->getStartColor()->setARGB('4db368');
        $sheet->getStyle('A3:I3')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }
    private function autoSizeAllColumns($sheet)
    {
        foreach (range('A', 'L') as $columnID) {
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
        $prefix = 'Báo_cáo_ngày_khai_thác_chuyến_tàu_' . $this->vesselVoyage->voyage_no;
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
