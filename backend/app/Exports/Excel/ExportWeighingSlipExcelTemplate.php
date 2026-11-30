<?php

namespace App\Exports\Excel;

use App\Helpers\Utils\StringHelper;
use App\Models\Partner;
use App\Models\ScheduleBl;
use App\Models\TransportTruck;
use App\Models\VoyageBargeDetailCustomer;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Models\VoyageBargeDetail;
use App\Models\TransportSchedule;
use App\Models\TransportOrder;
use App\Models\VoyageBarge;
use App\DataResources\VoyageBargeDetail\VoyageBargeDetailResource;
use App\Exceptions\Business\AuthorizationIsInvalid;
use App\Helpers\Enums\ErrorCodes;

class ExportWeighingSlipExcelTemplate
{
    private $spreadsheet;

    private $transportData;

    private $goodOwnerOption;
    private $transportSchedule;

    public function __construct($transportData)
    {
        $this->transportData = $transportData;

        $this->transportSchedule = TransportSchedule::find($this->transportData->transport_schedule_id);
        $this->spreadsheet = new Spreadsheet();

        $this->createSheets();

        $this->createTransportInfoSheets();
    }

    public function createTransportInfoSheets()
    {

        // Tạo sheet thứ hai
        $newSheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($this->spreadsheet, 'Thông tin Vận Chuyển');
        $this->spreadsheet->addSheet($newSheet, 1);
        // Thiết lập dòng tiêu đề cho sheet mới
        $headers = [
            'ID',
            'Kế hoạch',
            'ID Chuyến sà lan',
        ];

        $column = 'A';
        foreach ($headers as $header) {
            $newSheet->setCellValue($column . '1', $header);
            $newSheet->getStyle($column . '1')->getFont()->setBold(true);
            $newSheet->getStyle($column . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $newSheet->getStyle($column . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9EAD3');
            $column++;
        }

        // Thêm dữ liệu mẫu cho sheet mới
        $sampleData = [
            [$this->transportSchedule->id, $this->transportSchedule->name, $this->transportData['voyage_barge_id']],
        ];

        $row = 2;
        foreach ($sampleData as $data) {
            $column = 'A';
            foreach ($data as $cellData) {
                $newSheet->setCellValue($column . $row, $cellData);
                $newSheet->getStyle($column . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $column++;
            }
            $row++;
        }

        // Thiết lập sheet đầu tiên làm sheet active
        $this->spreadsheet->setActiveSheetIndex(0);
    }

    private function createSheets()
    {
        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setTitle('DS phiếu cân');

        // Thiết lập dòng hướng dẫn
        $this->setInstructions($sheet);

        // Thiết lập dòng tiêu đề
        $this->setHeaders($sheet);

        // Thêm dữ liệu mẫu và dropdown list
        $this->populateSampleData($sheet);
        $this->addDropdowns($sheet);

        // Đặt sheet active để export
        $this->spreadsheet->setActiveSheetIndex(0);
    }

    private function setInstructions($sheet)
    {
        // Dòng hướng dẫn nhập liệu với màu nền và căn chỉnh
        $instructions = [
            'Bắt buộc (trống sẽ loại bỏ dòng)',
            '',
            'Bắt buộc',
            'Bắt buộc',
            'Bắt buộc',
            '',
            'Bắt buộc',
            'Bắt buộc',
            'Bắt buộc',
            'Bắt buộc',
            '',
        ];

        $column = 'A';
        foreach ($instructions as $instruction) {
            $sheet->setCellValue($column . '2', $instruction);
            $sheet->getStyle($column . '2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($column . '2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('f2f2f2');
            if ($instruction === 'Bắt buộc') {
                $sheet->getStyle($column . '2')->getFont()->getColor()->setRGB('FF0000');
            }
            $column++;
        }

        $secondInstructions = [
            'Số phiếu duy nhất',
            '',
            'Định dạng ngày giờ: ' . Carbon::now()->format('Y-m-d H:i:s'),
            'Định dạng ngày giờ: ' . Carbon::now()->format('Y-m-d H:i:s'),
            'Chọn biển số xe',
            'Chọn số mooc',
            'Chọn chủ hàng/hàng',
            'Chọn bên mua hàng',
            'Nhập khối lượng tổng (KG)',
            'Nhập khối lượng bì (KG)',
            '',
        ];

        $column = 'A';
        foreach ($secondInstructions as $instruction) {
            $sheet->setCellValue($column . '3', $instruction);
            $sheet->getStyle($column . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($column . '3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
            $column++;
        }
    }

    private function setHeaders($sheet)
    {
        // Dòng tiêu đề cột với màu nền và in đậm
        $headers = [
            'Số phiếu',
            'Số Lệnh',
            'Ngày giờ vào',
            'Ngày giờ ra',
            'Biển số xe',
            'Số Mooc',
            'Chủ hàng/Tên hàng',
            'Bên mua hàng',
            'KL tổng',
            'KL bì',
            'Ghi chú',
        ];

        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '1', $header);
            $sheet->getStyle($column . '1')->getFont()->setBold(true);
            $sheet->getStyle($column . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($column . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('ffae00');
            $column++;
        }
    }

    private function populateSampleData($sheet)
    {
        $sampleData = [
            [null, null, null, null, null, null, null, null, null, null, null, null],
        ];

        $row = 4;
        foreach ($sampleData as $data) {
            $column = 'A';
            foreach ($data as $cellData) {
                $sheet->getStyle($column . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->setCellValue($column . $row, $cellData);
                $column++;
            }
            $row++;
        }
    }

    private function addDropdowns($sheet)
    {
        $voyageBarge = VoyageBarge::find($this->transportData['voyage_barge_id']);
        $scheduleBlIds = $voyageBarge->scheduleBls->pluck('id')->all();
        $customerIds = VoyageBargeDetailCustomer::where('transport_schedule_id', $this->transportData['transport_schedule_id'])
            ->whereIn('schedule_bl_id', $scheduleBlIds)->pluck('partner_id')->all();
        $customers = Partner::whereIn('id', $customerIds)->pluck('company_name')->all();
        $scheduleBls = $voyageBarge->scheduleBls->map(function ($scheduleBl) {
            return $scheduleBl->bl_no . '|' . $scheduleBl->goodOwner->company_name . '|' . $scheduleBl->good->name;
        })->all();
        $owners = $voyageBarge->details->pluck('owner_good_id');
        $carPlateList = TransportTruck::where('transport_schedule_id', $this->transportData['transport_schedule_id'])
            ->whereIn('good_owner_id', $owners)
            ->where('operator_status', 1)
            ->get();
        $carPlates = $carPlateList->map(function ($carPlate) {
            return StringHelper::convertCarPlate($carPlate->car_plate);
        })->all();
        $moocs = $carPlateList->map(function ($carPlate) {
            return StringHelper::convertCarPlate($carPlate->mooc_no);
        })->all();

        $this->applyDropdown($sheet, 'E', $carPlates);
        $this->applyDropdown($sheet, 'F', $moocs);
        $this->applyDropdown($sheet, 'G', $scheduleBls);
        $this->applyDropdown($sheet, 'H', $customers);
        $this->createListSheets($carPlates, $scheduleBls, $customers, $moocs);
    }

    private function applyDropdown($sheet, $column, $options)
    {
        $dropdown = new DataValidation();
        $dropdown->setType(DataValidation::TYPE_LIST);
        $dropdown->setErrorStyle(DataValidation::STYLE_STOP); // Dừng lại nếu giá trị không hợp lệ
        $dropdown->setAllowBlank(false); // Không cho phép ô trống
        $dropdown->setShowInputMessage(true);
        $dropdown->setShowErrorMessage(true); // Hiển thị thông báo lỗi nếu nhập sai
        $dropdown->setShowDropDown(true);
        $dropdown->setFormula1('"' . implode(',', $options) . '"');

        // Áp dụng dropdown cho các hàng từ 3 đến 100 trong cột đã chọn
        for ($row = 4; $row <= 100; $row++) {
            $sheet->getCell("{$column}{$row}")->setDataValidation(clone $dropdown);
        }
    }

    public function build()
    {
        // Tự động điều chỉnh kích thước các cột
        foreach (range('A', 'M') as $columnID) {
            $this->spreadsheet->getActiveSheet()->getColumnDimension($columnID)->setAutoSize(true);
            $this->spreadsheet->getSheet(1)->getColumnDimension($columnID)->setAutoSize(true);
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
            'name' => 'DS_phieu_can_' . date('d-m-Y') . '.xlsx',
            'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
    }

    public function createListSheets($carPlates, $scheduleBls, $customers, $moocs)
    {
        $newSheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($this->spreadsheet, 'Danh mục');
        $this->spreadsheet->addSheet($newSheet, 2);
        $headers = [
            'Số xe',
            'Số mooc',
            'BL no',
            'Khách hàng',
        ];

        $column = 'A';
        foreach ($headers as $header) {
            $newSheet->setCellValue($column . '1', $header);
            $newSheet->getStyle($column . '1')->getFont()->setBold(true);
            $newSheet->getStyle($column . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $newSheet->getStyle($column . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9EAD3');
            $column++;
        }

        $row = 2;
        foreach ($carPlates as $data) {
            $column = 'A';
            $newSheet->setCellValue($column . $row, $data);
            $newSheet->getStyle($column . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $newSheet->getColumnDimension($column)->setAutoSize(true);
            $row++;
        }
        $row = 2;
        foreach ($moocs as $data) {
            $column = 'B';
            $newSheet->setCellValue($column . $row, $data);
            $newSheet->getStyle($column . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $newSheet->getColumnDimension($column)->setAutoSize(true);
            $row++;
        }
        $row = 2;
        foreach ($scheduleBls as $data) {
            $column = 'C';
            $newSheet->setCellValue($column . $row, $data);
            $newSheet->getStyle($column . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $newSheet->getColumnDimension($column)->setAutoSize(true);
            $row++;
        }
        $row = 2;
        foreach ($customers as $data) {
            $column = 'D';
            $newSheet->setCellValue($column . $row, $data);
            $newSheet->getStyle($column . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $newSheet->getColumnDimension($column)->setAutoSize(true);
            $row++;
        }

        // Thiết lập sheet đầu tiên làm sheet active
        $this->spreadsheet->setActiveSheetIndex(0);
    }
}
