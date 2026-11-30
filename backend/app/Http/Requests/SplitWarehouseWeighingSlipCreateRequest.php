<?php

namespace App\Http\Requests;

use App\Models\WWeighingSlip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SplitWarehouseWeighingSlipCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Thay đổi logic này nếu cần kiểm tra quyền của user
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sub_slips' => [
                'required',
                'array',
                'min:1',
                function ($attribute, $value, $fail) {
                    $slipNumbers = collect($value)->pluck('slip_number')->unique();
                    if ($slipNumbers->count() !== count($value)) {
                        $fail('Số phiếu con phải khác nhau.');
                    }
                },
            ],
            'sub_slips.*.slip_number' => [
                'required',
                'string',
                Rule::unique('w_weighing_slips', 'slip_number')->where(function ($query) {
                    // Loại trừ tất cả phiếu cân con (parent_id không null) và phiếu cân con của cha hiện tại (parent_id = $this->id)
                    return $query->whereNull('parent_id')->orWhere('parent_id', '!=', $this->route('id'));
                }),
            ],
            'sub_slips.*.date_in' => 'required|date',
            'sub_slips.*.date_out' => 'required|date|after_or_equal:sub_slips.*.date_in',
            'sub_slips.*.good_id' => 'nullable|integer|exists:goods,id',
            'sub_slips.*.partner_id' => 'required|integer|exists:partners,id',
            'sub_slips.*.packaging_num' => 'required|numeric|min:0',
            'sub_slips.*.packaging_weight' => 'required|numeric|min:0',
            'sub_slips.*.in_weight' => 'required|numeric|min:0',
            'sub_slips.*.out_weight' => 'required|numeric|min:0',
            'sub_slips.*.delivered' => 'nullable|numeric|min:0',
            'sub_slips.*.car_plate' => 'nullable|string',

        ];
    }

    /**
     * Add custom validation logic.
     *
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Lấy thông tin phiếu cân cha từ id trong URL
            $parentSlipId = $this->id;
            $parentSlip = WWeighingSlip::find($parentSlipId);

            if (!$parentSlip) {
                $validator->errors()->add('parent_id', 'Phiếu cân cha không tồn tại.');
                return;
            }

            // Lấy các giá trị trọng lượng của phiếu cân cha
            $parentGrossWeight = $parentSlip->grossweight;
            $parentTareWeight = $parentSlip->tareweight;
            $parentNetWeight = $parentSlip->netweight;
            $parentInWeight = $parentSlip->in_weight;
            $parentOutWeight = $parentSlip->out_weight;
            $parentPackagingNum = $parentSlip->packaging_num;
            $parentPackagingWeight = $parentSlip->packaging_weight;

            $subSlips = $this->get('sub_slips');
            $totalGrossWeight = 0;
            $totalTareWeight = 0;
            $totalNetWeight = 0;
            $totalInWeight = 0;
            $totalOutWeight = 0;
            $totalPackagingNum = 0;
            $totalPackagingWeight = 0;

            foreach ($subSlips as $subSlip) {
                // Kiểm tra sự tồn tại của các trường bắt buộc
                $inWeight = isset($subSlip['in_weight']) ? $subSlip['in_weight'] : 0;
                $outWeight = isset($subSlip['out_weight']) ? $subSlip['out_weight'] : 0;
                $packagingNum = isset($subSlip['packaging_num']) ? $subSlip['packaging_num'] : 0;
                $packagingWeight = isset($subSlip['packaging_weight']) ? $subSlip['packaging_weight'] : 0;
                $inWeight = isset($subSlip['in_weight']) ? $subSlip['in_weight'] : 0;
                $outWeight = isset($subSlip['out_weight']) ? $subSlip['out_weight'] : 0;

                $grossWeight = $inWeight - $outWeight;
                $tareWeight = $packagingNum * $packagingWeight;
                $netWeight = $grossWeight - $tareWeight;

                $totalGrossWeight += $grossWeight;
                $totalTareWeight += $tareWeight;
                $totalNetWeight += $netWeight;
                $totalInWeight += $inWeight;
                $totalOutWeight += $outWeight;
                $totalPackagingNum += $packagingNum;
                $totalPackagingWeight += $packagingWeight;
            }

            if ($totalGrossWeight != $parentGrossWeight) {
                $validator->errors()->add('sub_slips', 'Tổng grossweight của các phiếu con không khớp với phiếu cha.');
            }

            if ($totalTareWeight != $parentTareWeight) {
                $validator->errors()->add('sub_slips', 'Tổng tareweight của các phiếu con không khớp với phiếu cha.');
            }

            if ($totalNetWeight != $parentNetWeight) {
                $validator->errors()->add('sub_slips', 'Tổng netweight của các phiếu con không khớp với phiếu cha.');
            }

            if ($totalInWeight != $parentInWeight) {
                $validator->errors()->add('sub_slips', 'Tổng in_weight của các phiếu con không khớp với phiếu cha.');
            }

            if ($totalOutWeight != $parentOutWeight) {
                $validator->errors()->add('sub_slips', 'Tổng out_weight của các phiếu con không khớp với phiếu cha.');
            }

            if ($totalPackagingNum != $parentPackagingNum) {
                $validator->errors()->add('sub_slips', 'Tổng packaging_num của các phiếu con không khớp với phiếu cha.');
            }

            if ($totalPackagingWeight != $parentPackagingWeight) {
                $validator->errors()->add('sub_slips', 'Tổng packaging_weight của các phiếu con không khớp với phiếu cha.');
            }
        });
    }
}
