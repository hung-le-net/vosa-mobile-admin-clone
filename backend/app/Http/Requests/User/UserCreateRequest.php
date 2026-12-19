<?php

namespace App\Http\Requests\User;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class UserCreateRequest extends BaseRequest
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
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($this->route('id')),
            ],
            'password' => 'required|string|min:8|max:255',
            'email' => 'string|email|max:255',
            'role_id' => 'nullable|integer|exists:roles,id',
            'staff_id' => 'nullable|integer|exists:staffs,id',
            'fname' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'phone' => 'string|max:255',
            'address' => 'string|max:255',
            'birthday' => 'string|max:255',
            'gender' => 'string|max:255',
            'avatar' => 'string|max:255',
        ];
    }

    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'username.unique' => 'Tài khoản (dùng để đăng nhập) này đã tồn tại, vui lòng nhập tên khác.',
        ];
    }
}
