<?php

namespace App\Http\Requests\WTransportOrder;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WTransportOrderUpdateRequest extends BaseRequest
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
            'order_code' => [
                'string',
                Rule::unique('w_transport_orders', 'order_code')->whereNull('deleted_at')->ignore($this->route('id')),
            ],
            'ids_w_barge' => 'array',
            'ids_w_barge.*' => 'integer',
        ];
    }

    public function messages(): array
    {
        return [
            'order_code.unique' => 'Mã lệnh giao nhận đã tồn tại, vui lòng nhập mã khác!'
        ];
    }
}
