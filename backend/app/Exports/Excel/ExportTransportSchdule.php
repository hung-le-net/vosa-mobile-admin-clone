<?php

namespace App\Exports\Excel;

use App\Models\TransportSchedule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportTransportSchdule
{
    private $spreadsheet;
    private $transportSchedule;
    private $locations;
    private $rowStart = 1;
    private $numberFormat = '#,##0.000';

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet();
    }

    private function generateHeader()
    {
        $sheet = $this->spreadsheet->getActiveSheet();
        $title = 'Kế hoạch nhận của tàu: ' . $this->transportSchedule->vesselVoyage->vessel->name;

        $sheet->setCellValue('A' . $this->rowStart, $title);
        $sheet->mergeCells('A' . $this->rowStart . ':F' . $this->rowStart);

        $this->rowStart++;
        $this->rowStart++;

        $dataTableTitle = collect([
            'STT',
            'BL NO',
            'CHỦ HÀNG',
            'LOẠI HÀNG',
            'SỐ LƯỢNG ĐĂNG KÝ',
            'LƯỢNG DỠ NGOÀI NEO',
            'HÀNG % VÀO KHO CẢNG',
        ]);

        $schdulePorts = $this->transportSchedule->schedulePorts;
        $this->locations = $schdulePorts->pluck('location')->sortBy('id')->unique();

        $locationNames = $this->locations->map(function ($location) {
            return $location->name;
        });

        $dataTableTitle->push(...$locationNames);
        $dataTableTitle->push('GHI CHÚ');

        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($dataTableTitle->toArray()));

        $sheet->fromArray($dataTableTitle->toArray(), null, 'A' . $this->rowStart, true);
        $sheet->getStyle('A' . $this->rowStart . ':' . $lastColumn . $this->rowStart)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => '000000'],
                ],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFFF00'],
            ],
        ]);

        for ($col = 'A'; $col <= $lastColumn; $col++) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->rowStart++;
    }

    private function getData()
    {
        $scheduleBls = $this->transportSchedule->scheduleBls;
        $schedulePorts = $this->transportSchedule->schedulePorts;
        $locationKeys = $this->locations->pluck('id')->toArray();

        $dataByGood = $scheduleBls->groupBy('good_id')->map(function ($goodGroup) {
            return $goodGroup->map(function ($scheduleBl) {
                return [
                    'stt' => null,
                    'id' => $scheduleBl->id,
                    'bl_no' => $scheduleBl->bl_no,
                    'owner_name' => $scheduleBl->goodOwner->company_name,
                    'good_name' => $scheduleBl->good->name,
                    'reg_quantity' => $scheduleBl->reg_quantity,
                    'unloading_qty' => $scheduleBl->unloading_quantity,
                    'warehouse_quantity' => $scheduleBl->warehouse_quantity,
                    'is_subtotal' => false,
                    'is_total' => false,
                ];
            });
        });

        $dataByGood = $dataByGood->map(function ($list) use ($schedulePorts, $locationKeys) {
            $list = collect($list);
            $stt = 1;

            $processedList = $list->map(function ($value) use (&$stt, $schedulePorts, $locationKeys) {
                if (!$value['is_subtotal']) {
                    $value['stt'] = $stt++;
                    foreach ($locationKeys as $locationId) {
                        $value[$locationId] = $schedulePorts
                            ->where('location_id', $locationId)
                            ->where('schedule_bl_id', $value['id'])
                            ->sum('reg_quantity');
                    }
                }
                return $value;
            });

            $subtotal = [
                'stt' => null,
                'id' => null,
                'bl_no' => null,
                'owner_name' => null,
                'good_name' => null,
                'title' => 'Tổng ' . $list[0]['good_name'],
                'reg_quantity' => $processedList->sum('reg_quantity'),
                'unloading_qty' => $processedList->sum('unloading_qty'),
                'warehouse_quantity' => $processedList->sum('warehouse_quantity'),
                'is_subtotal' => true,
                'is_total' => false,
            ];

            foreach ($locationKeys as $locationId) {
                $subtotal[$locationId] = $processedList->sum(function ($item) use ($locationId) {
                    return $item[$locationId] ?? 0;
                });
            }

            return $processedList->push($subtotal);
        });

        $total = [
            'stt' => null,
            'id' => null,
            'bl_no' => null,
            'owner_name' => null,
            'good_name' => null,
            'title' => 'Tổng',
            'reg_quantity' => 0,
            'unloading_qty' => 0,
            'warehouse_quantity' => 0,
            'is_subtotal' => false,
            'is_total' => true,
        ];

        $allSub = $dataByGood->flatten(1)->filter(function ($item) {
            return $item['is_subtotal'] === true;
        });

        foreach ($locationKeys as $locationId) {
            $total[$locationId] = $allSub->sum(function ($item) use ($locationId) {
                return $item[$locationId] ?? 0;
            });
            $total['reg_quantity'] = $allSub->sum('reg_quantity');
            $total['unloading_qty'] = $allSub->sum('unloading_qty');
            $total['warehouse_quantity'] = $allSub->sum('warehouse_quantity');
        }

        $dataByGood = $dataByGood->flatten(1);

        $dataByGood->push($total);

        return $dataByGood;
    }

    private function generateBody()
    {
        $data = $this->getData();
        $sheet = $this->spreadsheet->getActiveSheet();

        foreach ($data as $item) {
            if ($item['is_subtotal'] === false && $item['is_total'] === false) {
                $array = $item;
                unset($array['is_subtotal']);
                unset($array['id']);
                unset($array['is_total']);
                $sheet->fromArray($array, null, 'A' . $this->rowStart, false);
                $sheet->getStyle('A' . $this->rowStart . ':' . $sheet->getHighestColumn() . $this->rowStart)
                    ->applyFromArray([
                        'font' => [
                            'bold' => false,
                            'size' => 11,
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['argb' => '000000'],
                            ],
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'ffffff'],
                        ],
                    ]);

                $lastColumn = $sheet->getHighestColumn();
                $lastColumnBeforeHighest = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                    \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($lastColumn) - 1
                );
                $sheet->getStyle('E' . $this->rowStart . ':' . $lastColumnBeforeHighest . $this->rowStart)
                    ->getNumberFormat()
                    ->setFormatCode($this->numberFormat);

                $this->rowStart++;
            } else if ($item['is_subtotal'] === true) {
                $array = $item;
                unset($array['is_subtotal']);
                unset($array['id']);
                unset($array['stt']);
                unset($array['is_total']);
                unset($array['bl_no']);
                unset($array['owner_name']);
                unset($array['good_name']);
                unset($array['title']);

                $sheet->setCellValue('A' . $this->rowStart, $item['title']);
                $sheet->mergeCells('A' . $this->rowStart . ':' . 'D' . $this->rowStart);
                $sheet->getStyle('A' . $this->rowStart)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 12,
                    ],
                ]);

                $sheet->getStyle('A' . $this->rowStart . ':' . 'D' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('FFFF00');

                $sheet->getStyle('A' . $this->rowStart . ':' . 'D' . $this->rowStart)
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                $sheet->fromArray($array, null, 'E' . $this->rowStart, false);

                $lastColumn = $sheet->getHighestColumn();
                $sheet->getStyle('E' . $this->rowStart . ':' . $lastColumn . $this->rowStart)
                    ->getNumberFormat()
                    ->setFormatCode($this->numberFormat);

                $sheet->getStyle('E' . $this->rowStart . ':' . $lastColumn . $this->rowStart)
                    ->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 11,
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['argb' => '000000'],
                            ],
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FFFF00'],
                        ],
                    ]);

                $this->rowStart++;
            } else if ($item['is_total'] === true) {
                $array = $item;
                unset($array['is_subtotal']);
                unset($array['id']);
                unset($array['stt']);
                unset($array['is_total']);
                unset($array['bl_no']);
                unset($array['owner_name']);
                unset($array['good_name']);
                unset($array['title']);

                $sheet->setCellValue('A' . $this->rowStart, $item['title']);
                $sheet->mergeCells('A' . $this->rowStart . ':' . 'D' . $this->rowStart);
                $sheet->getStyle('A' . $this->rowStart)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 12,
                    ],
                ]);

                $sheet->getStyle('A' . $this->rowStart . ':' . 'D' . $this->rowStart)
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('ADD8E6');

                $sheet->getStyle('A' . $this->rowStart . ':' . 'D' . $this->rowStart)
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                $sheet->fromArray($array, null, 'E' . $this->rowStart, false);

                $lastColumn = $sheet->getHighestColumn();
                $sheet->getStyle('E' . $this->rowStart . ':' . $lastColumn . $this->rowStart)
                    ->getNumberFormat()
                    ->setFormatCode($this->numberFormat);

                $sheet->getStyle('E' . $this->rowStart . ':' . $lastColumn . $this->rowStart)
                    ->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 11,
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['argb' => '000000'],
                            ],
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'ADD8E6'],
                        ],
                    ]);

                $this->rowStart++;

            }
        }
    }

    public function export($transportScheduleId)
    {
        $this->transportSchedule = TransportSchedule::with(['vesselVoyage', 'schedulePorts', 'scheduleBls', 'schedulePorts.location'])
            ->find($transportScheduleId);

        $this->generateHeader();
        $this->generateBody();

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
        $prefix = 'Kế hoạch: ' . $this->transportSchedule->name;
        $date = date('d-m-Y');
        return $prefix . '_' . $date . '.xlsx';
    }
}
