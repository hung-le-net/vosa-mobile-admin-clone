<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class DeviceCreateRequest extends BaseRequest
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
            'name' => 'required|string|max:255',
            'sn' => [
                'required',
                'string',
                'max:255',
                Rule::unique('devices', 'sn')->ignore($this->route('id'))
            ],
            'account' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
        ];
    }

    public function messages()
    {
        return [
            'sn.unique' => 'Tên sn của thiết bị đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}