<?php

namespace App\Http\Requests\Location;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class LocationUpdateRequest extends BaseRequest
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
            'parent_id' =>  'nullable|integer|exists:locations,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('locations', 'name')->ignore($this->route('id')),
            ],
            'type' => 'required|string|in:port,bearth,anchor,buoy',
            'address' => 'nullable|string|max:255',
            'lat' => 'nullable|numeric',
            'long' => 'nullable|numeric',
        ];
    }

    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'name.unique' => 'Tên địa điểm này đã tồn tại, vui lòng nhập tên khác.',
            'lat.numeric' => 'Giá trị của vĩ độ phải là số.',
            'long.numeric' => 'Giá trị của kinh độ phải là số.',
        ];
    }
}
