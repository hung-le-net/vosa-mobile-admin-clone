<?php

namespace App\Http\Requests\VoyageBargeDetailCustomer;

use App\Http\Requests\BaseRequest;

class VoyageBargeDetailCustomerRegistrationSearchRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'partner_id' => 'sometimes|integer|exists:partners,id',
            'good_id' => 'sometimes|integer|exists:goods,id',
            'reg_quantity_min' => 'sometimes|numeric|min:0',
            'reg_quantity_max' => 'sometimes|numeric|min:0',
            'created_date' => 'sometimes|array',
            'created_date.*' => 'date',
            'sort' => 'sometimes|string',
            'page' => 'sometimes|integer|min:1',
            'pageSize' => 'sometimes|integer|min:1|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'partner_id.exists' => 'Chủ hàng không tồn tại',
            'good_id.exists' => 'Hàng hóa không tồn tại',
            'reg_quantity_min.min' => 'Số lượng đăng ký tối thiểu phải lớn hơn hoặc bằng 0',
            'reg_quantity_max.min' => 'Số lượng đăng ký tối đa phải lớn hơn hoặc bằng 0',
            'created_date.*.date' => 'Ngày tạo không hợp lệ',
            'page.min' => 'Trang phải lớn hơn hoặc bằng 1',
            'pageSize.min' => 'Số lượng mỗi trang phải lớn hơn hoặc bằng 1',
            'pageSize.max' => 'Số lượng mỗi trang không được vượt quá 100',
        ];
    }
}
