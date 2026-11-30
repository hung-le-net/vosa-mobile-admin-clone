<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function downloadTemplate(Request $request)
    {
        $templateType = $request->get('templateType');

        // Đường dẫn file trong thư mục public
        $filePath = public_path('template/excel/' . $templateType . '.xlsx');

        // Kiểm tra file có tồn tại
        if (!file_exists($filePath)) {
            return response()->json(['message' => 'File không tồn tại'], 404);
        }

        // Đọc file nội dung
        $fileContent = file_get_contents($filePath);

        // Trả về response dạng stream
        return response($fileContent, 200)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', 'attachment; filename="Mẫu Import phiếu cân - Kho.xlsx"');
    }
}
