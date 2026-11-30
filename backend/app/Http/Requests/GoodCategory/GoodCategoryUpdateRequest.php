<?php

namespace App\Http\Requests\GoodCategory;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class GoodCategoryUpdateRequest extends BaseRequest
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
                Rule::unique('good_categories', 'name')->ignore($this->route('id')),
            ],
            'parent_id' => 'nullable|exists:good_categories,id',
        ];
    }

    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'name.unique' => 'Tên loại hàng hóa này đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}
