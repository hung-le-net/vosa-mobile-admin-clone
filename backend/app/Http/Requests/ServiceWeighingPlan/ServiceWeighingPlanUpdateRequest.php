<?php

namespace App\Http\Requests\ServiceWeighingPlan;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class ServiceWeighingPlanUpdateRequest extends BaseRequest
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
        $id = $this->route('id');
        
        return [
            'plan_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('service_weighing_plans', 'plan_code')->whereNull('deleted_at')->ignore($id)
            ],
            'plan_date' => 'required|date',
            'partner_id' => 'required|exists:partners,id',
            'bill_of_lading' => 'nullable|string|max:100',
            'reference_code' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'plan_code.unique' => 'Mã kế hoạch đã tồn tại, vui lòng nhập mã khác!',
            'plan_date.required' => 'Ngày kế hoạch là bắt buộc',
            'partner_id.required' => 'Khách hàng là bắt buộc',
            'partner_id.exists' => 'Khách hàng không tồn tại',
        ];
    }
}
