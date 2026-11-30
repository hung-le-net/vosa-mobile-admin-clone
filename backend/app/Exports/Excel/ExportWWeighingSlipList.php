<?php
namespace App\Exports\Excel;

use App\Models\Good;
use App\Models\Partner;
use App\Models\Vessel;
use App\Models\Warehouse;
use App\Models\WVesselVoyage;
use Illuminate\Http\Request;
use App\Models\WWeighingSlip;
use App\Models\WTransportOrder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ExportWWeighingSlipList
{
    private $spreadsheet;
    private $sheet;
    private $tableDataHeader;
    private $tableDataBody;

    private $formatNumber = '#,##0';

    private $rowStart = 0;

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet();
    }

    private function printTitle()
    {
        $this->sheet->setCellValue('A' . $this->rowStart, 'DANH SÁCH PHIẾU CÂN');
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true);
        $this->sheet->mergeCells('A' . $this->rowStart . ':S' . $this->rowStart);
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setSize(14);
        $this->sheet->getStyle('A' . $this->rowStart . ':S' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $this->rowStart++;
        $this->rowStart++;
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
        foreach (range('A', 'K') as $column) {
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
        // set width column A 60
        $this->sheet->getColumnDimension('A')->setWidth(10);

        // Company info - Left side
        $this->sheet->mergeCells('B' . $this->rowStart . ':G' . $this->rowStart);
        $this->sheet->setCellValue('B' . $this->rowStart, 'CÔNG TY CỔ PHẦN ĐẠI LÝ HÀNG HẢI VIỆT NAM');

        $this->sheet->mergeCells('B' . ($this->rowStart + 1) . ':G' . ($this->rowStart + 1));
        $this->sheet->setCellValue('B' . ($this->rowStart + 1), 'ĐẠI LÝ HÀNG HẢI QUẢNG NINH');

        $this->sheet->mergeCells('B' . ($this->rowStart + 2) . ':G' . ($this->rowStart + 2));
        $this->sheet->setCellValue('B' . ($this->rowStart + 2), 'Số 2, đường Cái Lân, P. Bãi Cháy, TP Hạ Long, Quảng Ninh');

        // Vietnamese Government Header - Right Side
        $this->sheet->mergeCells('K' . $this->rowStart . ':S' . $this->rowStart);
        $this->sheet->setCellValue('K' . $this->rowStart, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');

        $this->sheet->mergeCells('K' . ($this->rowStart + 1) . ':S' . ($this->rowStart + 1));
        $this->sheet->setCellValue('K' . ($this->rowStart + 1), 'Độc lập - Tự do - Hạnh Phúc');

        $this->sheet->mergeCells('K' . ($this->rowStart + 2) . ':S' . ($this->rowStart + 2));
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
        $this->sheet->getStyle('B' . $this->rowStart . ':F' . ($this->rowStart + 2))->applyFromArray($companyStyle);
        $this->sheet->getStyle('K' . $this->rowStart . ':S' . ($this->rowStart + 2))->applyFromArray($govStyle);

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

    private function printTableHeaders()
    {
        $headers = [
            ['No', 'Số phiếu', 'Số Ro', 'Số tờ khai', 'Thời gian', '', 'Số xe / Số mooc', 'Hàng hoá', 'Hầm', 'Kho', 'Chuyến tàu', 'Tàu xuất', 'Sà lan', 'Chủ hàng', 'Khách hàng', 'Trọng lượng (KG)', '', '', '', '', 'Chênh lệch', '', 'Hình thức'],
            ['', '', '', '', 'Ngày vào', 'Ngày ra', '', '', '', '', '', '', '', '', '', 'Cân bì + hàng', 'Cân bì', 'Trọng lượng kiện', 'Số lượng kiện', 'TL Hàng', 'Đã giao', 'Chênh lệch', ''],
        ];

        $startRow = $this->rowStart;
        $this->sheet->fromArray($headers, null, "A{$startRow}", true);

        $mergeColumns = ['A', 'B', 'C', 'D', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'W'];
        foreach ($mergeColumns as $col) {
            $this->sheet->mergeCells("{$col}{$startRow}:{$col}" . ($startRow + 1));
        }

        $this->sheet->mergeCells("E{$startRow}:F{$startRow}"); // "Thời gian"
        $this->sheet->mergeCells("P{$startRow}:T{$startRow}"); // "Trọng lượng (KG)"
        $this->sheet->mergeCells("U{$startRow}:V{$startRow}"); // "Chênh lệch"

        $endColumn = 'W';
        $endRow = $startRow + 1;
        $styleArray = [
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],
            ],
        ];
        $this->sheet->getStyle("A{$startRow}:{$endColumn}{$endRow}")->applyFromArray($styleArray);

        foreach (range('B', $endColumn) as $columnID) {
            $this->sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $this->rowStart++;
        $this->rowStart++;

        return $this;
    }

    private function printFilterOptions()
    {
        if ($this->tableDataHeader['slip_number_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Số phiếu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['slip_number_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        if ($this->tableDataHeader['w_transport_order_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Kế hoạch:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['w_transport_order_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // vessel_name
        if ($this->tableDataHeader['vessel_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Tàu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['vessel_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // vessel_voyage_name
        if ($this->tableDataHeader['vessel_voyage_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chuyến tàu:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['vessel_voyage_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // warehouse_name
        if ($this->tableDataHeader['warehouse_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Kho:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['warehouse_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        //good_name
        if ($this->tableDataHeader['good_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Hàng hoá:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['good_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        //owner_good_name
        if ($this->tableDataHeader['owner_good_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Chủ hàng:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['owner_good_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // good_direction_name
        if ($this->tableDataHeader['good_direction_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Hướng hàng:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['good_direction_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // input_mode_name
        if ($this->tableDataHeader['input_mode_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Phương thức:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['input_mode_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // from_date_name
        if ($this->tableDataHeader['from_date_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Từ ngày:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['from_date_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // to_date_name
        if ($this->tableDataHeader['to_date_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Đến ngày:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['to_date_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        // vessel_voyage_num_name
        if ($this->tableDataHeader['vessel_voyage_num_name']) {
            $this->sheet->setCellValue('B' . $this->rowStart, 'Tàu xuất:');
            $this->sheet->setCellValue('C' . $this->rowStart, $this->tableDataHeader['vessel_voyage_num_name']);
            $this->sheet->getStyle('C' . $this->rowStart)->getFont()->setBold(true);

            $this->rowStart++;
        }

        $this->rowStart++;
        $this->rowStart++;

    }

    private function printTableData()
    {
        $stt = 1;

        // Define styles
        $parentStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                ],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF'],
            ],
        ];

        $childStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                ],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F0F0F0'],
            ],
        ];

        $numberFormat = [
            'numberFormat' => [
                'formatCode' => '#,##0',
            ],
        ];

        foreach ($this->tableDataBody as $row) {
            // Apply parent row styling
            $this->sheet->getStyle('A' . $this->rowStart . ':W' . $this->rowStart)->applyFromArray($parentStyle);

            // Căn trái cho các cột chữ
            $textColumns = ['B', 'C', 'D', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'W'];
            foreach ($textColumns as $col) {
                $this->sheet->getStyle($col . $this->rowStart)
                    ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
            }
            
            // Căn giữa cho các cột ngày tháng
            $dateColumns = ['E', 'F'];
            foreach ($dateColumns as $col) {
                $this->sheet->getStyle($col . $this->rowStart)
                    ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            }

            // Căn phải cho các cột số và áp dụng định dạng số
            $numberColumns = ['P', 'Q', 'R', 'S', 'T', 'U', 'V'];
            foreach ($numberColumns as $col) {
                $this->sheet->getStyle($col . $this->rowStart)
                    ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                $this->sheet->getStyle($col . $this->rowStart)->applyFromArray($numberFormat);
            }

            // Set values
            $this->sheet->setCellValue('A' . $this->rowStart, $stt);
            $this->sheet->setCellValue('B' . $this->rowStart, $row->slip_number);
            $this->sheet->setCellValue('C' . $this->rowStart, $row->ro);
            $this->sheet->setCellValue('D' . $this->rowStart, $row->bol);
            $this->sheet->setCellValue('E' . $this->rowStart, $row->date_in);
            $this->sheet->setCellValue('F' . $this->rowStart, $row->date_out);
            $this->sheet->setCellValue('G' . $this->rowStart, $row->car_plate);
            $this->sheet->setCellValue('H' . $this->rowStart, $row->good->name);
            $this->sheet->setCellValue('I' . $this->rowStart, $row->undergroundWarehouse?->name);
            $this->sheet->setCellValue('J' . $this->rowStart, $row->warehouse?->name);
            $this->sheet->setCellValue('K' . $this->rowStart, $row->wVesselVoyage?->voyage_no);
            $this->sheet->setCellValue('L' . $this->rowStart, $row->wTransportOrder?->vessel_voyage_num ?? '');
            $this->sheet->setCellValue('M' . $this->rowStart, $row->wBarge?->name);
            $this->sheet->setCellValue('N' . $this->rowStart, $row->ownerGood?->company_name);
            $this->sheet->setCellValue('O' . $this->rowStart, $row->partner?->company_name);
            $this->sheet->setCellValue('P' . $this->rowStart, $row->in_weight);
            $this->sheet->setCellValue('Q' . $this->rowStart, $row->out_weight);
            $this->sheet->setCellValue('R' . $this->rowStart, $row->packaging_weight);
            $this->sheet->setCellValue('S' . $this->rowStart, $row->packaging_num);
            $this->sheet->setCellValue('T' . $this->rowStart, $row->netweight);
            $this->sheet->setCellValue('U' . $this->rowStart, $row->delivered);
            $this->sheet->setCellValue('V' . $this->rowStart, $row->netweight - $row->delivered);

            // Input mode handling
            $inputModeCell = 'W' . $this->rowStart;
            switch ($row->input_mode) {
                case 'manual':
                    $this->sheet->setCellValue($inputModeCell, 'Thủ công');
                    break;
                case 'automatic':
                    $this->sheet->setCellValue($inputModeCell, 'Tư động');
                    break;
                case 'excel':
                    $this->sheet->setCellValue($inputModeCell, 'Excel');
                    break;
            }

            $this->rowStart++;
            $stt++;

            // Handle sub-slips
            if ($row->subSlips->count() > 0) {
                foreach ($row->subSlips as $subSlip) {
                    // Apply child row styling
                    $this->sheet->getStyle('A' . $this->rowStart . ':U' . $this->rowStart)->applyFromArray($childStyle);

                    // Apply same alignment and number formatting as parent rows
                    $this->sheet->getStyle('B' . $this->rowStart . ':L' . $this->rowStart)->getAlignment()
                        ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                    foreach ($numberColumns as $col) {
                        $this->sheet->getStyle($col . $this->rowStart)
                            ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                        $this->sheet->getStyle($col . $this->rowStart)->applyFromArray($numberFormat);
                    }

                    // Set values for sub-slip
                    $this->sheet->setCellValue('B' . $this->rowStart, $subSlip->slip_number);
                    $this->sheet->setCellValue('C' . $this->rowStart, $subSlip->ro);
                    $this->sheet->setCellValue('D' . $this->rowStart, $subSlip->bol);
                    $this->sheet->setCellValue('E' . $this->rowStart, $subSlip->date_in);
                    $this->sheet->setCellValue('F' . $this->rowStart, $subSlip->date_out);
                    $this->sheet->setCellValue('G' . $this->rowStart, $subSlip->car_plate);
                    $this->sheet->setCellValue('H' . $this->rowStart, $subSlip->good->name);
                    $this->sheet->setCellValue('I' . $this->rowStart, $subSlip->good->name);
                    $this->sheet->setCellValue('J' . $this->rowStart, $subSlip->warehouse?->name);
                    $this->sheet->setCellValue('K' . $this->rowStart, $subSlip->wVesselVoyage?->voyage_no);
                    $this->sheet->setCellValue('L' . $this->rowStart, $subSlip->wBarge?->name);
                    $this->sheet->setCellValue('M' . $this->rowStart, $subSlip->ownerGood?->company_name);
                    $this->sheet->setCellValue('N' . $this->rowStart, $subSlip->partner?->company_name);
                    $this->sheet->setCellValue('O' . $this->rowStart, $subSlip->in_weight);
                    $this->sheet->setCellValue('P' . $this->rowStart, $subSlip->out_weight);
                    $this->sheet->setCellValue('Q' . $this->rowStart, $subSlip->packaging_weight);
                    $this->sheet->setCellValue('R' . $this->rowStart, $subSlip->packaging_num);
                    $this->sheet->setCellValue('S' . $this->rowStart, $subSlip->netweight);
                    $this->sheet->setCellValue('T' . $this->rowStart, $subSlip->delivered);
                    $this->sheet->setCellValue('U' . $this->rowStart, $subSlip->netweight - $subSlip->delivered);

                    // Input mode handling for sub-slip
                    $inputModeCell = 'V' . $this->rowStart;
                    switch ($subSlip->input_mode) {
                        case 'manual':
                            $this->sheet->setCellValue($inputModeCell, 'Thủ công');
                            break;
                        case 'automatic':
                            $this->sheet->setCellValue($inputModeCell, 'Tư động');
                            break;
                        case 'excel':
                            $this->sheet->setCellValue($inputModeCell, 'Excel');
                            break;
                    }

                    $this->rowStart++;
                }
            }
        }
    }

    public function getData(Request $request)
    {
        // filter with request
        // slip_number,w_transport_order_id, warehouse_id, good_id, owner_good_id, good_direction, time_range, input_mode

        $query = WWeighingSlip::query();
        $query->with(['subSlips', 'good', 'ownerGood', 'warehouse', 'wVesselVoyage', 'partner']);

        $query->whereNull('parent_id');
        $query->orderBy('id', 'desc');

        $wTransportOrderName = null;
        $warehouseName = null;
        $goodName = null;
        $ownerGoodName = null;
        $goodDirectionName = null;
        $inputModeName = null;
        $slipNumberName = null;
        $fromDateName = null;
        $toDateName = null;
        $vesselName = null;
        $wVesselVoyageName = null;
        $vesselVoyageNumName = null;


        if ($request->has('slip_number')) {
            $slipNumberName = $request->get('slip_number');
            $query->where('slip_number', 'like', '%' . $request->get('slip_number') . '%');
        }
        if ($request->has('vessel_id')) {
            $vessel = Vessel::find($request->get('vessel_id'));
            $vesselName = $vessel?->name;
            $wVesselVoyageIdsOfVessel = WVesselVoyage::where('vessel_id', $request->get('vessel_id'))->pluck('id')->toArray();
            $query->whereIn('w_vessel_voyage_id', $wVesselVoyageIdsOfVessel);
        }
        if ($request->has('w_vessel_voyage_id')) {
            $wVesselVoyage = WVesselVoyage::find($request->get('w_vessel_voyage_id'));
            $wVesselVoyageName = $wVesselVoyage?->voyage_no;
            $query->where('w_vessel_voyage_id', $request->get('w_vessel_voyage_id'));
        }
        if ($request->has('w_transport_order_id')) {
            $wTransportOrderName = WTransportOrder::find($request->get('w_transport_order_id'))?->order_code;
            $query->where('w_transport_order_id', $request->get('w_transport_order_id'));
        }
        if ($request->has('warehouse_id')) {
            $warehouseName = Warehouse::find($request->get('warehouse_id'))?->name;
            $query->where('warehouse_id', $request->get('warehouse_id'));
        }
        if ($request->has('good_id')) {
            $goodName = Good::find($request->get('good_id'))?->name;
            $query->where('good_id', $request->get('good_id'));
        }
        if ($request->has('owner_good_id')) {
            $ownerGoodName = Partner::find($request->get('owner_good_id'))?->company_name;
            $query->where('owner_good_id', $request->get('owner_good_id'));
        }
        if ($request->has('good_direction')) {
            $query->where('good_direction', $request->get('good_direction'));
            if ($request->get('good_direction') == 1) {
                $goodDirectionName = "Nhập";
            } else {
                $goodDirectionName = "Xuất";
            }
        }
        if ($request->has('time_range') && $request->get('time_range')[0] != []) {
            $fromDateName = $request->get('time_range')[0];
            $toDateName = $request->get('time_range')[1];
            $query->whereBetween('date_out', [$request->get('time_range')[0], $request->get('time_range')[1]]);
        }
        if ($request->has('input_mode')) {

            $query->where('input_mode', $request->get('input_mode'));
            if ($request->get('input_mode') == 'manual') {
                $inputModeName = "Thủ công";
            } else if ($request->get('input_mode') == 'automatic') {
                $inputModeName = "Tự động";
            } else {
                $inputModeName = "Excel";
            }
        }

        if ($request->has('vessel_voyage_num') && $request->get('vessel_voyage_num') != '') {
            $vesselVoyageNumName = $request->get('vessel_voyage_num');
            $query->whereHas('wTransportOrder', function ($query) use ($request) {
                $query->where('vessel_voyage_num', 'like', '%' . $request->get('vessel_voyage_num') . '%');
            });
        }

        $data = $query->get();

        return [
            'tableDataBody' => $data,
            'tableDataHeader' => [
                'slip_number_name' => $slipNumberName,
                'w_transport_order_name' => $wTransportOrderName,
                'warehouse_name' => $warehouseName,
                'good_name' => $goodName,
                'owner_good_name' => $ownerGoodName,
                'good_direction_name' => $goodDirectionName,
                'input_mode_name' => $inputModeName,
                'from_date_name' => $fromDateName,
                'to_date_name' => $toDateName,
                'vessel_name' => $vesselName,
                'vessel_voyage_name' => $wVesselVoyageName,
                'vessel_voyage_num_name' => $vesselVoyageNumName
            ]
        ];
    }

    public function export($request)
    {
        $this->sheet = $this->spreadsheet->getActiveSheet(); // Gán sheet mặc định
        $data = $this->getData($request);
        $this->tableDataBody = $data['tableDataBody'];
        $this->tableDataHeader = $data['tableDataHeader'];

        $this->formatSheet();
        $this->printVietnameseGovernmentHeader();
        $this->printTitle();
        $this->printFilterOptions();
        $this->printTableHeaders();
        $this->printTableData();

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
        $prefix = 'DANH SÁCH PHIẾU CÂN';
        return $prefix . '.xlsx';
    }
}
