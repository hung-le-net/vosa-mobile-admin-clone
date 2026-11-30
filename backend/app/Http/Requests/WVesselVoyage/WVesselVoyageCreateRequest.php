<?php

namespace App\Http\Requests\WVesselVoyage;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WVesselVoyageCreateRequest extends BaseRequest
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
            'voyage_no' => 'max:255|required|unique:w_vessel_voyages,voyage_no',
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
            'voyage_no.max' => 'Số hiệu chuyến tàu không vượt quá 255 ký tự',
            'voyage_no.unique' => 'Số hiệu chuyến tàu đã tồn tại',
        ];
    }
}
