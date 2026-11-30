<?php

namespace App\Http\Requests\WWeighingSlip;

use App\Http\Requests\BaseRequest;
use App\Models\WTransportOrder;

class WWeighingSlipCreateRequest extends BaseRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = [];

    /**
     * Cached transport order instance
     */
    protected ?WTransportOrder $transportOrder = null;

    /**
     * Get the cached transport order instance
     */
    protected function getTransportOrder(): ?WTransportOrder
    {
        if ($this->transportOrder === null) {
            $wTransportOrderId = $this->get('w_transport_order_id');
            if ($wTransportOrderId) {
                $this->transportOrder = WTransportOrder::with([
                    'wTransportOrderImportDetails',
                    'wTransportOrderExportDetails.warehouseGood',
                ])->find($wTransportOrderId);
            }
        }

        return $this->transportOrder;
    }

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
            'w_transport_order_id' => ['required', 'integer', 'exists:w_transport_orders,id'],
            'slip_number'          => ['required', 'string', 'max:255', 'unique:w_weighing_slips,slip_number'],
            'weighing_date'        => ['nullable', 'date_format:Y-m-d H:i:s'],
            'date_in'              => ['required', 'date_format:Y-m-d H:i:s'],
            'date_out'             => ['required', 'date_format:Y-m-d H:i:s', 'after_or_equal:date_in'],
            'good_id'              => ['required', 'integer', 'exists:goods,id', function ($attribute, $value, $fail) {
                $transportOrder = $this->getTransportOrder();
                if (! $transportOrder) {
                    return $fail('Yêu cầu có mã đơn vận chuyển.');
                }

                if ($transportOrder->good_direction == 1) {
                    if (! $transportOrder->wTransportOrderImportDetails()->where('good_id', $value)->exists()) {
                        return $fail('Mã hàng hóa không tồn tại trong chi tiết nhập kho.');
                    }
                } else {
                    $goodIdsAllowed = $transportOrder->wTransportOrderExportDetails
                        ->pluck('warehouseGood.good_id');

                    if (! $goodIdsAllowed->contains($value)) {
                        return $fail('Mã hàng hóa không tồn tại trong chi tiết xuất kho.');
                    }
                }
            }],
            'packaging_num'        => ['required', 'numeric'],
            'packaging_weight'     => ['required', 'numeric'],
            'in_weight'            => ['required', 'numeric'],
            'out_weight'           => ['required', 'numeric'],
            'delivered'            => ['nullable', 'numeric'],
            'partner_id'           => [
                function ($attribute, $value, $fail) {
                    $transportOrder = $this->getTransportOrder();
                    if (! $transportOrder) {
                        return;
                    }

                    if ($transportOrder->good_direction == 2 && empty($value)) {
                        return $fail('Yêu cầu có mã đối tác cho đơn vận chuyển xuất kho.');
                    }
                },
                'nullable',
                'integer',
                'exists:partners,id',
            ],
            'car_plate'            => ['nullable', 'string', 'max:255'],
            'ro'                   => [
                'nullable',
                'string',
                'max:255',
            ],
            'bol'                  => [
                'nullable',
                'string',
                'max:255',
            ],
            'w_weighing_id'        => [
                'nullable',
                'exists:w_weighings,id',
            ],
            'seal_number'          => [
                'nullable',
                'string',
                'max:255',
            ],
            'w_barge_id'           => [
                'nullable',
                'exists:w_barges,id',
            ],
            'underground_warehouse_id' => [
                'nullable',
                'exists:underground_warehouses,id',
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'w_transport_order_id.required' => 'Vui lòng nhập mã kế hoạch.',
            'w_transport_order_id.integer'  => 'Mã kế hoạch phải là số nguyên.',
            'w_transport_order_id.exists'   => 'Mã kế hoạch không tồn tại trong hệ thống.',

            'slip_number.required'          => 'Vui lòng nhập số phiếu cân.',
            'slip_number.string'            => 'Số phiếu cân phải là chuỗi ký tự.',
            'slip_number.max'               => 'Số phiếu cân không được dài quá 255 ký tự.',
            'slip_number.unique'            => 'Số phiếu cân đã tồn tại, vui lòng kiểm tra lại.',

            'weighing_date.date_format'     => 'Ngày cân không đúng định dạng, vui lòng nhập lại.',

            'date_in.required'              => 'Vui lòng nhập Ngày/giờ vào.',
            'date_in.date_format'           => 'Ngày/giờ vào không đúng định dạng, vui lòng nhập lại.',

            'date_out.required'             => 'Vui lòng nhập thời gian ra.',
            'date_out.date_format'          => 'Ngày/giờ ra không đúng định dạng, vui lòng nhập lại.',
            'date_out.after_or_equal'       => 'Ngày/giờ ra phải sau hoặc bằng Ngày/giờ vào.',

            'good_id.required'              => 'Vui lòng chọn hàng hóa.',
            'good_id.integer'               => 'ID hàng hóa phải là số nguyên.',
            'good_id.exists'                => 'Hàng hóa không tồn tại trong hệ thống.',

            'packaging_num.required'        => 'Vui lòng nhập số lượng bao bì.',
            'packaging_num.numeric'         => 'Số lượng bao bì phải là số.',

            'packaging_weight.required'     => 'Vui lòng nhập khối lượng bao bì.',
            'packaging_weight.numeric'      => 'Khối lượng bao bì phải là số.',

            'in_weight.required'            => 'Vui lòng nhập khối lượng vào.',
            'in_weight.numeric'             => 'Khối lượng vào phải là số.',

            'out_weight.required'           => 'Vui lòng nhập khối lượng ra.',
            'out_weight.numeric'            => 'Khối lượng ra phải là số.',

            'delivered.numeric'             => 'Khối lượng đã giao phải là số.',

            'partner_id.integer'            => 'ID đối tác phải là số nguyên.',
            'partner_id.exists'             => 'Đối tác không tồn tại trong hệ thống.',

            'car_plate.required'            => 'Vui lòng nhập biển số xe.',
            'car_plate.string'              => 'Biển số xe phải là chuỗi ký tự.',
            'car_plate.max'                 => 'Biển số xe không được dài quá 255 ký tự.',

            'ro.string'                     => 'Số RO phải là chuỗi ký tự.',
            'ro.max'                        => 'Số RO không được vượt quá 255 ký tự.',

            'bol.string'                    => 'Số BOL phải là chuỗi ký tự.',
            'bol.max'                       => 'Số BOL không được vượt quá 255 ký tự.',

            'w_weighing_id.exists'          => 'Cầu cân không tồn tại.',

            'seal_number.string'            => 'Số chì phải là chuỗi ký tự.',
            'seal_number.max'               => 'Số chì không được dài quá 255 ký tự.',

            'w_barge_id.exists'             => 'Sà lan không tồn tại trong hệ thống.',

            'underground_warehouse_id.exists' => 'Hầm không tồn tại trong hệ thống.',
        ];
    }

    /**
     * Bơm dữ liệu tự động trước khi Validate
     */
    protected function prepareForValidation()
    {
        if (!$this->has('slip_number') || empty($this->slip_number)) {

            // 1. Tạo tiền tố ngày (VD: 22102026)
            $datePrefix = date('dmY');

            // 2. Tìm phiếu mới nhất trong ngày
            $latestSlip = \App\Models\WWeighingSlip::where('slip_number', 'like', $datePrefix . '.%')
                ->orderBy('id', 'desc')
                ->first();

            // 3. Tăng đuôi số
            $nextSuffix = 1;
            if ($latestSlip) {
                $parts = explode('.', $latestSlip->slip_number);
                if (count($parts) == 2) {
                    $nextSuffix = (int)$parts[1] + 1;
                }
            }

            $autoSlipNumber = $datePrefix . '.' . $nextSuffix;

            // 4. Trộn số vừa sinh vào Request
            $this->merge([
                'slip_number' => $autoSlipNumber,
            ]);
        }
    }
}
