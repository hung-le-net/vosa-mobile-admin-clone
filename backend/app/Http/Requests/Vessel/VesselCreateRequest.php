<?php

namespace App\Http\Requests\Vessel;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class VesselCreateRequest extends BaseRequest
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
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('vessels', 'name')->ignore($this->route('id')),
            ],
            'tonnage' => 'nullable|numeric',
        ];
    }

    public function messages()
    {
        return [
            'name.max' => 'Tên tàuuu không được lớn hơn 100 kí tự.',
            'name.unique' => 'Tên tàu này đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}
