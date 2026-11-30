<?php

namespace App\Http\Requests\UndergroundWarehouse;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class UndergroundWarehouseUpdateRequest extends BaseRequest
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
                Rule::unique('underground_warehouses', 'name')->ignore($this->route('id')),
            ],
        ];
    }


    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'name.unique' => 'Tên hầm đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}
