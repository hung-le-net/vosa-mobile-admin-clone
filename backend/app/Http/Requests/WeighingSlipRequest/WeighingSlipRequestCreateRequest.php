<?php

namespace App\Http\Requests\WeighingSlipRequest;

use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class WeighingSlipRequestCreateRequest extends BaseRequest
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
            'request_type' => [
                'required',
                Rule::in(['1', '2']),
            ],
            'weighing_slip_id' => 'required|integer|exists:w_weighing_slips,id',
            'request_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'status' => [
                'nullable',
                Rule::in(['0', '1', '2']),
            ],

            // Validation for splits (for request_type = 2)
            'splits' => 'required_if:request_type,2|array|min:1',
            'splits.*.slip_number' => 'required_with:splits|string',
            'splits.*.date_in' => 'required_with:splits|date',
            'splits.*.date_out' => 'required_with:splits|date|after_or_equal:splits.*.date_in',
            'splits.*.good_id' => 'nullable|integer|exists:goods,id',
            'splits.*.partner_id' => 'required_with:splits|integer|exists:partners,id',
            'splits.*.packaging_num' => 'required_with:splits|numeric|min:0',
            'splits.*.packaging_weight' => 'required_with:splits|numeric|min:0',
            'splits.*.in_weight' => 'required_with:splits|numeric|min:0',
            'splits.*.out_weight' => 'required_with:splits|numeric|min:0',
            'splits.*.delivered' => 'nullable|numeric|min:0',
            'splits.*.car_plate' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'request_type.required' => 'Loại yêu cầu là bắt buộc',
            'request_type.in' => 'Loại yêu cầu không hợp lệ',
            'weighing_slip_id.required' => 'ID phiếu cân là bắt buộc',
            'weighing_slip_id.exists' => 'Phiếu cân không tồn tại',
            'splits.required_if' => 'Chi tiết tách phiếu là bắt buộc khi loại yêu cầu là tách phiếu cân',
            'splits.min' => 'Phải có ít nhất 1 phiếu con',
        ];
    }
}
