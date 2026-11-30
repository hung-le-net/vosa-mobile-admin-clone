<?php

namespace App\Http\Requests\WTransportTruck;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WTransportTruckCreateRequest extends BaseRequest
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
                Rule::unique('w_transport_trucks')->where(function ($query) {
                    return $query->where('mooc_no', request('mooc_no'))
                        ->where('w_transport_order_id', request('w_transport_order_id'));
                }),
            ],
            'mooc_no' => 'nullable|string|max:255',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:255',
            'driver_id' => 'nullable|string|max:255',
            'pickup_count' => 'nullable|integer|min:0|max:2147483647',
            'reg_quantity' => 'nullable|numeric|min:0',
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
            'car_plate.unique' => 'Biển số xe và số mooc đã tồn tại trong kế hoạch này.',
            'car_plate.max' => 'Biển số xe không vượt quá 255 ký tự',
            'mooc_no.max' => 'Số mooc không vượt quá 255 ký tự',
            'driver_name.max' => 'Tên tài xế không vượt quá 255 ký tự',
            'driver_id.max' => 'Số căn cước của tài xế không vượt quá 255 ký tự',
            'driver_phone.max' => 'Số điện thoại không vượt quá 255 ký tự',
            'pickup_count.max' => 'Số lần lấy hàng không được vượt quá 2147483647',
            'pickup_count.integer' => 'Số lần lấy hàng phải là số nguyên',
            'pickup_count.min' => 'Số lần lấy hàng không được nhỏ hơn 0',
            'reg_quantity.max' => 'Khối lượng đăng ký không được được vượt quá 99999999999',
            'reg_quantity.min' => 'Khối lượng đăng ký không được nhỏ hơn 0',
            'car_plate.required' => 'Biển số xe là bắt buộc',
            'reg_quantity.required' => 'Khối lượng đăng ký là bắt buộc',
            'partner_id.exists' => 'Đối tác không tồn tại',
        ];
    }
}
