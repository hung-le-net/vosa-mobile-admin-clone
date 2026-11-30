<?php

namespace App\Http\Requests\MailTemplate;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class MailTemplateCreateRequest extends BaseRequest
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
                Rule::unique('barges', 'name')->ignore($this->route('id'))
            ],
            'identify_number' => 'required|string|max:255|unique:barges,identify_number',
            'tonnage' => 'nullable|numeric|max:999999',
            'barge_status_id' =>  'required|integer|exists:barge_statuses,id',
        ];
    }

    public function messages()
    {
        return [
            'name.unique' => 'Tên sà lan này đã tồn tại, vui lòng nhập tên khác.',
            'barge_status_id.required' => 'Trạng thái sà lan không được bỏ trống.',
            'tonnage.numeric' => 'Giá trị tải trọng phải là số.',
        ];
    }
}
