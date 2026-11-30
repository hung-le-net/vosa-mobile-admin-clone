<?php

namespace App\Http\Requests\WTransportTruck;

use Illuminate\Foundation\Http\FormRequest;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ReadDataFromExcelRequest extends FormRequest
{
    private $requiredHeaders = [
        'STT',
        'Biển số xe (bắt buộc)',
        'Số mooc',
        'Tên tài xế',
        'Số căn cước',
        'Số điện thoại',
        'Số lượt lấy (dữ liệu số)',
        'Khối lượng đăng ký (dữ liệu số)',
        'Đối tác',
        'Ghi chú'
    ];

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:10240',
                function ($attribute, $value, $fail) {
                    if (!$this->validateExcelFormat($value)) {
                        $fail('File Excel không đúng định dạng mẫu.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Vui lòng chọn file để import',
            'file.file' => 'Dữ liệu upload phải là file',
            'file.mimes' => 'File phải có định dạng Excel (xlsx, xls)',
            'file.max' => 'File không được vượt quá 10MB',
        ];
    }

    /**
     * Chuẩn hóa text từ Excel
     */
    private function normalizeText($text): string
    {
        if (empty($text)) {
            return '';
        }

        // Chuyển đổi xuống dòng thành khoảng trắng
        $text = str_replace(["\r\n", "\r", "\n"], ' ', $text);

        // Loại bỏ khoảng trắng thừa
        $text = preg_replace('/\s+/', ' ', $text);

        // Trim khoảng trắng ở đầu và cuối
        return trim($text);
    }

    private function headerMatches($header1, $header2): bool
    {
        return $this->normalizeText($header1) === $this->normalizeText($header2);
    }

    protected function validateExcelFormat($file): bool
    {
        try {
            $spreadsheet = IOFactory::load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();

            // Đọc header row
            $headers = [];
            $highestColumn = $worksheet->getHighestColumn();
            for ($col = 'A'; $col <= $highestColumn; $col++) {
                $cellValue = trim($worksheet->getCell($col . '1')->getValue() ?? '');
                if (!empty($cellValue)) {
                    $headers[] = $this->normalizeText($cellValue); // Chuyển đổi text
                }
            }


            // Validate main headers
            foreach ($this->requiredHeaders as $header) {
                if (!in_array($this->normalizeText($header), $headers)) {
                    return false;
                }
            }

            return true;

        } catch (\Exception $e) {
            return false;
        }
    }
}
