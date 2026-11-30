<?php

namespace App\Http\Requests\WVesselVoyage;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WVesselVoyageUpdateRequest extends BaseRequest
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
        return ['voyage_no' => [
            'required',
            'string',
            'max:255',
            Rule::unique('w_vessel_voyages', 'voyage_no')
                ->ignore($this->route('id')),
        ],];
    }

    public function messages()
    {
        return [
            'voyage_no.unique' => 'Số hiệu chuyến tàu đã tại, không thể trùng lặp',
            'voyage_no.max' => 'Số hiệu chuyến tàu không vượt quá 255 ký tự',
        ];
    }
}
