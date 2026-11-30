<?php

namespace App\Http\Requests\Warehouse;

use App\Http\Requests\BaseRequest;

class WarehouseCreateRequest extends BaseRequest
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
            'name' => 'required|string|max:255|unique:warehouses,name',
            'address' => 'required|string|max:255',
            'owner_name' => 'nullable|string|max:255',
        ];
    }
    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Tên kho là bắt buộc.',
            'name.string' => 'Tên kho phải là một chuỗi ký tự.',
            'name.max' => 'Tên kho không được vượt quá 255 ký tự.',
            'name.unique' => 'Tên kho bị trùng lặp',

            'address.required' => 'Địa chỉ kho là bắt buộc.',
            'address.string' => 'Địa chỉ kho phải là một chuỗi ký tự.',
            'address.max' => 'Địa chỉ kho không được vượt quá 255 ký tự.',

            'owner_name.string' => 'Chủ sở hữu kho phải là một chuỗi ký tự.',
            'owner_name.max' => 'Chủ sở hữu kho không được vượt quá 255 ký tự.',
        ];
    }
}
