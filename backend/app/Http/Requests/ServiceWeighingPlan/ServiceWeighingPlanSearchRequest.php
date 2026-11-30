<?php

namespace App\Http\Requests\ServiceWeighingPlan;

use App\Http\Requests\BaseRequest;

class ServiceWeighingPlanSearchRequest extends BaseRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = ['partner'];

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
            'plan_code' => 'nullable|string',
            'partner_id' => 'nullable|integer|exists:partners,id',
            'status' => 'nullable|in:open,closed,finished',
            'plan_date_from' => 'nullable|date',
            'plan_date_to' => 'nullable|date|after_or_equal:plan_date_from',
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Trạng thái không hợp lệ',
            'plan_date_to.after_or_equal' => 'Ngày kết thúc phải sau ngày bắt đầu',
        ];
    }
}
