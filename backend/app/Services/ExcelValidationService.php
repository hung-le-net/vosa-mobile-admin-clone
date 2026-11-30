<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;

class ExcelValidationService
{
    private $requiredHeaders = [
        'STT',
        'Số phiếu',
        'Thời gian',
        'Số xe - Số mooc',
        'Hàng hóa',
        'Hàng hóa',
        'KHO - Vận đơn',
        'Chuyến tàu - Hãm Sà lan',
        'Chủ hàng Đại diện',
        'Đối tác ĐVVT',
        'Cân hàng (Kg)',
    ];

    private $subHeaders = [
        'Thời gian' => ['Ngày', 'Giờ vào', 'Giờ ra'],
        'Cân hàng (Kg)' => ['Cân bị + hàng', 'Cân bị', 'TL bao', 'SL kiện', 'KL Giao'],
    ];

    public function validateExcel(UploadedFile $file)
    {
        try {
            // Đọc dòng đầu tiên của file Excel
            $headers = Excel::toArray([], $file)[0][0] ?? [];
            $subHeaderRow = Excel::toArray([], $file)[0][1] ?? [];

            // Kiểm tra xem có đủ cột không
            $missingHeaders = $this->validateMainHeaders($headers);
            if (!empty($missingHeaders)) {
                return [
                    'success' => false,
                    'message' => 'Thiếu các cột bắt buộc',
                    'missing' => $missingHeaders,
                ];
            }

            // Kiểm tra các sub-header
            $missingSubHeaders = $this->validateSubHeaders($headers, $subHeaderRow);
            if (!empty($missingSubHeaders)) {
                return [
                    'success' => false,
                    'message' => 'Thiếu các cột con',
                    'missing' => $missingSubHeaders,
                ];
            }

            return [
                'success' => true,
                'message' => 'File hợp lệ',
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Lỗi khi đọc file: ' . $e->getMessage(),
            ];
        }
    }

    private function validateMainHeaders($headers)
    {
        $missingHeaders = [];
        foreach ($this->requiredHeaders as $required) {
            if (!$this->headerExists($required, $headers)) {
                $missingHeaders[] = $required;
            }
        }
        return $missingHeaders;
    }

    private function validateSubHeaders($headers, $subHeaderRow)
    {
        $missingSubHeaders = [];
        foreach ($this->subHeaders as $mainHeader => $subHeaders) {
            $mainHeaderIndex = $this->findHeaderIndex($mainHeader, $headers);
            if ($mainHeaderIndex !== false) {
                foreach ($subHeaders as $subHeader) {
                    if (!$this->headerExists($subHeader, $subHeaderRow)) {
                        $missingSubHeaders[] = "$mainHeader > $subHeader";
                    }
                }
            }
        }
        return $missingSubHeaders;
    }

    private function headerExists($needle, $headers)
    {
        foreach ($headers as $header) {
            if (trim($header) === trim($needle)) {
                return true;
            }
        }
        return false;
    }

    private function findHeaderIndex($needle, $headers)
    {
        foreach ($headers as $index => $header) {
            if (trim($header) === trim($needle)) {
                return $index;
            }
        }
        return false;
    }
}
