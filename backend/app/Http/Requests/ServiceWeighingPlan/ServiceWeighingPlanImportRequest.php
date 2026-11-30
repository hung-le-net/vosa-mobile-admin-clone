<?php

namespace App\Http\Requests\ServiceWeighingPlan;

use App\Http\Requests\BaseRequest;

class ServiceWeighingPlanImportRequest extends BaseRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = [];

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:xlsx,xls|max:10240', // Max 10MB
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Vui lòng chọn file import',
            'file.file' => 'File không hợp lệ',
            'file.mimes' => 'File phải có định dạng Excel (.xlsx, .xls)',
            'file.max' => 'Dung lượng file không vượt quá 10MB',
        ];
    }
}
