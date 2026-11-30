<?php

namespace App\Http\Requests\Partner;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class PartnerCreateRequest extends BaseRequest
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
            'image' => 'nullable|string|max:255',
            'company_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('partners', 'company_name')
                    ->where(function ($query) {
                        $query->where('type', $this->input('type'));
                    })
                    ->ignore($this->route('id')),
            ],
            'company_id' => 'nullable|string|max:255',
            'company_phone' => 'nullable|string|max:20',
            'company_address' => 'nullable|string|max:255',
            'ceo_fname' => 'nullable|string|max:255',
            'ceo_lname' => 'nullable|string|max:255',
            'ceo_phone' => 'nullable|string|max:20',
            'ceo_email' => 'nullable|email|max:255',
            'contact_fname' => 'nullable|string|max:255',
            'contact_lname' => 'nullable|string|max:255',
            'contact_position' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email|max:255',
            'type' => 'required|string|max:255|in:customer,operator,ship_owner,good_owner,not_specs,end_customer',
            'parent_id' => 'nullable|exists:partners,id',
        ];
    }

    /**
     * Validation messages
     * @return string[]
     */
    public function messages()
    {
        return [
            'company_name.unique' => 'Tên công ty này đã tồn tại theo phân loại khách hàng, vui lòng nhập tên khác.',
        ];
    }
}
