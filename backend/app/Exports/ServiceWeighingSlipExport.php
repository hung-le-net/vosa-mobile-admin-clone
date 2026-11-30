<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ServiceWeighingSlipExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    protected $slips;

    public function __construct(Collection $slips)
    {
        $this->slips = $slips;
    }

    public function collection()
    {
        return $this->slips->map(function ($slip) {
            return [
                'ID' => $slip->id,
                'Mã phiếu' => $slip->slip_code,
                'Thời gian cân' => $slip->weighing_date->format('d/m/Y H:i'),
                'Mã kế hoạch' => $slip->planDetail->plan->plan_code ?? 'N/A',
                'Khách hàng' => $slip->planDetail->plan->partner->name ?? 'N/A',
                'Hàng hóa' => $slip->planDetail->good->name ?? 'N/A',
                'Đơn vị' => $slip->planDetail->unit->name ?? 'N/A',
                'Biển số xe' => $slip->car_plate ?? 'N/A',
                'Số mooc' => $slip->mooc_no ?? 'N/A',
                'Tên tài xế' => $slip->driver_name ?? 'N/A',
                'Trọng lượng cả (kg)' => number_format($slip->grossweight, 3),
                'Trọng lượng bì (kg)' => number_format($slip->tareweight, 3),
                'Trọng lượng (kg)' => number_format($slip->netweight, 3),
                'Số lượng bao' => $slip->packaging_num,
                'Trọng lượng bao (kg)' => number_format($slip->packaging_weight, 3),
                'Số B/L' => $slip->bol ?? 'N/A',
                'Ghi chú' => $slip->notes ?? 'N/A',
                'Người tạo' => $slip->creator->name ?? 'N/A',
                'Ngày tạo' => $slip->created_at->format('d/m/Y H:i'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Mã phiếu',
            'Thời gian cân',
            'Mã kế hoạch',
            'Khách hàng',
            'Hàng hóa',
            'Đơn vị',
            'Biển số xe',
            'Số mooc',
            'Tên tài xế',
            'Trọng lượng cả (kg)',
            'Trọng lượng bì (kg)',
            'Trọng lượng (kg)',
            'Số lượng bao',
            'Trọng lượng bao (kg)',
            'Số B/L',
            'Ghi chú',
            'Người tạo',
            'Ngày tạo',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
            'A' => ['alignment' => ['horizontal' => 'center']],
            'B' => ['alignment' => ['horizontal' => 'center']],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,
            'B' => 15,
            'C' => 20,
            'D' => 15,
            'E' => 25,
            'F' => 25,
            'G' => 10,
            'H' => 15,
            'I' => 12,
            'J' => 20,
            'K' => 18,
            'L' => 18,
            'M' => 18,
            'N' => 12,
            'O' => 18,
            'P' => 12,
            'Q' => 30,
            'R' => 20,
            'S' => 20,
        ];
    }
}
