<?php

namespace App\Http\Requests\ServiceWeighingSlip;

use Illuminate\Foundation\Http\FormRequest;

class ServiceWeighingSlipDeleteRequest extends FormRequest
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
            // No rules needed for delete, just authorization
        ];
    }
}
