<?php
namespace App\Exports\Excel;

use App\Services\WarehouseReport\WarehouseReportByItemType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportWarehouseReportByItemType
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
    }

    private function printTitle()
    {
        $this->sheet->setCellValue('A' . $this->rowStart, 'BÁO CÁO KHO THEO LOẠI HÀNG');
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setBold(true);
        $this->sheet->mergeCells('A' . $this->rowStart . ':E' . $this->rowStart);
        $this->sheet->getStyle('A' . $this->rowStart)->getFont()->setSize(14);
        $this->sheet->getStyle('A' . $this->rowStart . ':E' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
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
        $this->spreadsheet->getActiveSheet()->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $this->spreadsheet->getActiveSheet()->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);

        // Đặt margin
        $this->spreadsheet->getActiveSheet()->getPageMargins()->setTop(0.5);
        $this->spreadsheet->getActiveSheet()->getPageMargins()->setRight(0.5);
        $this->spreadsheet->getActiveSheet()->getPageMargins()->setLeft(0.5);
        $this->spreadsheet->getActiveSheet()->getPageMargins()->setBottom(0.5);

        // Đặt chiều rộng cột
        $this->sheet->getColumnDimension('A')->setWidth(30); // STT
        $this->sheet->getColumnDimension('B')->setWidth(40); // Loại hàng
        $this->sheet->getColumnDimension('C')->setWidth(20); // Nhập khẩu
        $this->sheet->getColumnDimension('D')->setWidth(20); // Xuất khẩu
        $this->sheet->getColumnDimension('E')->setWidth(20); // Tổng
    }

    private function printHeader()
    {
        // Headers
        $this->sheet->setCellValue('A' . $this->rowStart, 'STT');
        $this->sheet->setCellValue('B' . $this->rowStart, 'Loại hàng');
        $this->sheet->setCellValue('C' . $this->rowStart, 'Nhập khẩu (Kg)');
        $this->sheet->setCellValue('D' . $this->rowStart, 'Xuất khẩu (Kg)');
        $this->sheet->setCellValue('E' . $this->rowStart, 'Tổng (Kg)');

        // Style cho header
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '000000'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'ADD8E6'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                ],
            ],
        ];

        $this->sheet->getStyle('A' . $this->rowStart . ':E' . $this->rowStart)->applyFromArray($headerStyle);
        $this->rowStart++;
    }

    private function printData()
    {
        if (empty($this->reportData)) {
            $this->sheet->setCellValue('A' . $this->rowStart, 'Không có dữ liệu');
            $this->sheet->mergeCells('A' . $this->rowStart . ':E' . $this->rowStart);
            $this->sheet->getStyle('A' . $this->rowStart . ':E' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->rowStart++;
            return;
        }

        $index = 1;
        foreach ($this->reportData as $item) {
            $this->sheet->setCellValue('A' . $this->rowStart, $index);
            $this->sheet->setCellValue('B' . $this->rowStart, $item['good_name'] ?? '');
            $this->sheet->setCellValue('C' . $this->rowStart, $item['import_weight'] ?? 0);
            $this->sheet->setCellValue('D' . $this->rowStart, $item['export_weight'] ?? 0);
            $this->sheet->setCellValue('E' . $this->rowStart, $item['total_weight'] ?? 0);

            // Format số cho cột C, D, E
            $this->sheet->getStyle('C' . $this->rowStart)->getNumberFormat()->setFormatCode($this->formatNumber);
            $this->sheet->getStyle('D' . $this->rowStart)->getNumberFormat()->setFormatCode($this->formatNumber);
            $this->sheet->getStyle('E' . $this->rowStart)->getNumberFormat()->setFormatCode($this->formatNumber);

            // Style cho data rows
            $dataStyle = [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ];

            $this->sheet->getStyle('A' . $this->rowStart . ':E' . $this->rowStart)->applyFromArray($dataStyle);
            
            // Căn lề trái cho cột tên hàng
            $this->sheet->getStyle('B' . $this->rowStart)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            
            $this->rowStart++;
            $index++;
        }
    }

    private function printFooter()
    {
        $this->rowStart++;
        $this->rowStart++;

        // Thông tin báo cáo
        if ($this->tableDataHeader) {
            if (!empty($this->tableDataHeader['timeFilterStart']) && !empty($this->tableDataHeader['timeFilterEnd'])) {
                $this->sheet->setCellValue('A' . $this->rowStart, 'Thời gian: ' . $this->tableDataHeader['timeFilterStart'] . ' - ' . $this->tableDataHeader['timeFilterEnd']);
                $this->sheet->mergeCells('A' . $this->rowStart . ':E' . $this->rowStart);
                $this->rowStart++;
            }

            if (!empty($this->tableDataHeader['warehouseName'])) {
                $this->sheet->setCellValue('A' . $this->rowStart, 'Kho: ' . $this->tableDataHeader['warehouseName']);
                $this->sheet->mergeCells('A' . $this->rowStart . ':E' . $this->rowStart);
                $this->rowStart++;
            }

            if (!empty($this->tableDataHeader['timeReport'])) {
                $this->sheet->setCellValue('A' . $this->rowStart, 'Tạo lúc: ' . $this->tableDataHeader['timeReport']);
                $this->sheet->mergeCells('A' . $this->rowStart . ':E' . $this->rowStart);
                $this->rowStart++;
            }
        }
    }

    public function export($request)
    {
        try {
            $this->sheet = $this->spreadsheet->getActiveSheet();
            $this->rowStart = 1;

            // Lấy dữ liệu
            $warehouseReportByItemType = new WarehouseReportByItemType();
            $result = $warehouseReportByItemType->getData($request);
            $this->reportData = $result['item_stats'];

            // Lấy thông tin header
            $this->tableDataHeader = [
                'timeFilterStart' => $request->get('time_range')[0] ?? '',
                'timeFilterEnd' => $request->get('time_range')[1] ?? '',
                'warehouseName' => $this->getWarehouseName($request->get('warehouse_id')),
                'timeReport' => now()->format('d/m/Y H:i:s'),
            ];

            // Format sheet
            $this->formatSheet();

            // Print các phần
            $this->printTitle();
            $this->printHeader();
            $this->printData();
            $this->printFooter();

            // Tạo file và trả về response
            $writer = new Xlsx($this->spreadsheet);
            $fileName = 'Bao_cao_kho_theo_loai_hang_' . date('d_m_Y_H_i_s') . '.xlsx';
            
            $filePath = storage_path('app/public/' . $fileName);
            $writer->save($filePath);

            return [
                'data' => url('storage/' . $fileName),
                'name' => $fileName
            ];

        } catch (\Exception $e) {
            throw new \Exception('Lỗi khi xuất file Excel: ' . $e->getMessage());
        }
    }

    private function getWarehouseName($warehouseId)
    {
        if (!$warehouseId) return '';
        $warehouse = \App\Models\Warehouse::find($warehouseId);
        return $warehouse ? $warehouse->name : '';
    }
}
