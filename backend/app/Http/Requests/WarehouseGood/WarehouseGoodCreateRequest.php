<?php

namespace App\Http\Requests\WarehouseGood;

use App\Http\Requests\BaseRequest;

class WarehouseGoodCreateRequest extends BaseRequest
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
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            // 'vessel_voyage_id' => ['required', 'integer', 'exists:vessel_voyages,id'],
            'w_vessel_voyage_id' => ['required', 'integer', 'exists:w_vessel_voyages,id'],
            'good_id' => ['required', 'integer', 'exists:goods,id'],
            'good_unit_id' => ['required', 'integer', 'exists:units,id'],
            'packaging_unit_id' => ['required', 'integer', 'exists:units,id'],
            'partner_id' => ['required', 'integer', 'exists:partners,id'],
            'total_weight' => ['nullable', 'numeric'],
        ];
    }
}
