<?php

namespace App\Http\Requests\WWeighing;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WWeighingUpdateRequest extends BaseRequest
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
                Rule::unique('w_weighings', 'name')->ignore($this->route('id')),
            ],
            'tonnage' => 'nullable|numeric',
            'address' => 'nullable|string|max:255',
        ];
    }

    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'name.unique' => 'Tên cầu cân này đã tồn tại, vui lòng nhập tên khác.',
            'address.max' => 'Trường địa chỉ không được dài hơn 255 ký tự.',
        ];
    }
}
