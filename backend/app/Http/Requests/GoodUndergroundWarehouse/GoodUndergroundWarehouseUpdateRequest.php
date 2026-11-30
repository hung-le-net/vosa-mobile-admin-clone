<?php

namespace App\Http\Requests\GoodUndergroundWarehouse;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class GoodUndergroundWarehouseUpdateRequest extends BaseRequest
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
            'underground_warehouse_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:underground_warehouses,id',
                Rule::unique('goods_underground_warehouses')
                    ->where(function ($query) {
                        return $query->where('good_id', $this->good_id);
                    })
                    ->whereNull('deleted_at')
                    ->ignore($this->route('id')),
            ],
            'good_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:goods,id',
            ],
            'quantity' => [
                'required',
                'numeric',
                'min:0',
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
            'underground_warehouse_id.unique' => 'Hàng hóa này đã tồn tại trong kho ngầm này.',
            'underground_warehouse_id.required' => 'Hầm không được để trống.',
            'good_id.required' => 'Hàng hóa không được để trống.',
            'quantity.required' => 'Khối lượng không được để trống.',
        ];
    }
}
