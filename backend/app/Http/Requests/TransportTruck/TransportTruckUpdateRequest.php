<?php

namespace App\Http\Requests\TransportTruck;

use App\Http\Requests\BaseRequest;

class TransportTruckUpdateRequest extends BaseRequest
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
            'transport_order_id' => ['nullable', 'integer', 'exists:transport_orders,id'],
            'car_plate' => ['required', 'string'],
            'driver_name' => ['required', 'string'],
            'note' => ['nullable', 'string'],
        ];
    }
}
