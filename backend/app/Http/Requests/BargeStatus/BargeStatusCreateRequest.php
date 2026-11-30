<?php

namespace App\Http\Requests\BargeStatus;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class BargeStatusCreateRequest extends BaseRequest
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
                'max:255',
                Rule::unique('barge_statuses', 'name')->ignore($this->route('id'))
            ],
        ];
    }

    public function messages()
    {
        return [
            'name.unique' => 'Tên trạng thái này đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}
