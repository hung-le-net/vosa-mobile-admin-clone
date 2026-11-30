<?php

namespace App\Http\Requests\Weighing;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WeighingCreateRequest extends BaseRequest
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
            'partner_id' => 'nullable|integer|exists:partners,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('weighings', 'name')->ignore($this->route('id')),
            ],
            'tonnage' => 'nullable|numeric|max:99999999',
            'address' => 'nullable|string|max:255|unique:weighings,address',
        ];
    }

    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'name.unique' => 'Tên trạm cân này đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}
