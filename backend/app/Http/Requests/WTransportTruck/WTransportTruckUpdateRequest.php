<?php

namespace App\Http\Requests\WTransportTruck;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WTransportTruckUpdateRequest extends BaseRequest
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
            'car_plate' => [
                'required',
                'string',
                'max:255',
                Rule::unique('w_transport_trucks', 'car_plate')
                    ->where(function ($query) {
                        return $query->where('mooc_no', request('mooc_no'))
                            ->where('w_transport_order_id', request('w_transport_order_id'));
                    })
                    ->ignore($this->route('id')),
            ],
            'mooc_no' => 'nullable|string|max:255',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:255',
            'driver_id' => 'nullable|string|max:255',
            'partner_id' => 'nullable|exists:partners,id',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'car_plate.unique' => 'Biển số xe và số mooc đã tồn tại trong đơn kế hoạch này.',
            'car_plate.max' => 'Biển số xe không vượt quá 255 ký tự',
            'mooc_no.max' => 'Số mooc không vượt quá 255 ký tự',
            'driver_name.max' => 'Tên tài xế không vượt quá 255 ký tự',
            'driver_id.max' => 'Số căn cước của tài xế không vượt quá 255 ký tự',
            'driver_phone.max' => 'Số điện thoại không vượt quá 255 ký tự',
        ];
    }
}
