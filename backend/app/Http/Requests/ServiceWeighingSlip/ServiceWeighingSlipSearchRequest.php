<?php

namespace App\Http\Requests\ServiceWeighingSlip;

use Illuminate\Foundation\Http\FormRequest;

class ServiceWeighingSlipSearchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'slip_code' => 'sometimes|string|max:50|nullable',
            'good_name' => 'sometimes|string|max:255|nullable',
            'partner_id' => 'sometimes|integer|exists:partners,id|nullable',
            'plan_id' => 'sometimes|integer|exists:service_weighing_plans,id|nullable',
            'date_from' => 'sometimes|date|nullable',
            'date_to' => 'sometimes|date|after_or_equal:date_from|nullable',
            'status' => 'sometimes|string|in:draft,confirmed,completed,cancelled|nullable',
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'pageSize' => 'sometimes|integer|min:1|max:100',
        ];
    }
}
