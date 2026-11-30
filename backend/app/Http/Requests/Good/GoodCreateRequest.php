<?php

namespace App\Http\Requests\Good;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class GoodCreateRequest extends BaseRequest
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('goods', 'name')->ignore($this->route('id')),
            ],
            'category_id' => 'required|exists:good_categories,id',
            'unit_id' => 'required|exists:units,id',
            // 'image' => 'nullable',
            // 'description' => 'required|string',
            'unit_ids' => 'array|nullable',
            'unit_ids.*' => 'exists:units,id',
        ];
    }

    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'name.unique' => 'Tên hàng hoá này đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}
