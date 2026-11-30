<?php

namespace App\Http\Requests\WWeighingSlip;

use App\Http\Requests\BaseRequest;
use App\Models\WTransportOrder;

class WWeighingSlipUpdateRequest extends BaseRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = [];

    protected ?WTransportOrder $transportOrder = null;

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
            'w_transport_order_id' => [
                'required',
                'integer',
                'exists:w_transport_orders,id',
            ],
            'slip_number'          => [
                'required',
                'string',
                'max:255',
                'unique:w_weighing_slips,slip_number,' . $this->id,
            ],
            'weighing_date'        => [
                'nullable',
                'date_format:Y-m-d H:i:s',
            ],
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
            'date_in'              => [
                'required',
                'date_format:Y-m-d H:i:s',
            ],
            'date_out'             => [
                'required',
                'date_format:Y-m-d H:i:s',
                'after_or_equal:date_in',
            ],
            'good_id'              => [
                'required',
                'integer',
                'exists:goods,id',
                function ($attribute, $value, $fail) {
                    $transportOrder = $this->getTransportOrder();
                    if (! $transportOrder) {
                        return $fail('Mã kế hoạch vận chuyển là bắt buộc.');
                    }

                    if ($transportOrder->good_direction == 1) {
                        if (! $transportOrder->wTransportOrderImportDetails()->where('good_id', $value)->exists()) {
                            return $fail('Hàng hóa không có trong danh sách chi tiết nhập.');
                        }
                    } else {
                        $goodIdsAllowed = $transportOrder->wTransportOrderExportDetails
                            ->pluck('warehouseGood.good_id');

                        if (! $goodIdsAllowed->contains($value)) {
                            return $fail('Hàng hóa không có trong danh sách chi tiết xuất.');
                        }
                    }
                },
            ],
            'packaging_num'        => [
                'required',
                'numeric',
            ],
            'packaging_weight'     => [
                'required',
                'numeric',
            ],
            'in_weight'            => [
                'required',
                'numeric',
            ],
            'out_weight'           => [
                'required',
                'numeric',
            ],
            'delivered'            => [
                'nullable',
                'numeric',
            ],
            'partner_id'           => [
                function ($attribute, $value, $fail) {
                    $transportOrder = $this->getTransportOrder();
                    if (! $transportOrder) {
                        return;
                    }

                    if ($transportOrder->good_direction == 2 && empty($value)) {
                        return $fail('Đối với kế hoạch xuất, ID đối tác là bắt buộc.');
                    }
                },
                'nullable',
                'integer',
                'exists:partners,id',
            ],
            'car_plate'            => [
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
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'w_transport_order_id.required' => 'Vui lòng nhập mã kế hoạch vận chuyển.',
            'w_transport_order_id.integer'  => 'Mã kế hoạch vận chuyển phải là số nguyên.',
            'w_transport_order_id.exists'   => 'Mã kế hoạch vận chuyển không tồn tại.',

            'slip_number.required'          => 'Vui lòng nhập số phiếu cân.',
            'slip_number.string'            => 'Số phiếu cân phải là chuỗi ký tự.',
            'slip_number.max'               => 'Số phiếu cân không được vượt quá 255 ký tự.',
            'slip_number.unique'            => 'Số phiếu cân đã tồn tại.',

            'weighing_date.date_format'     => 'Ngày cân không đúng định dạng.',

            'date_in.required'              => 'Vui lòng nhập thời gian vào.',
            'date_in.date_format'           => 'Thời gian vào không đúng định dạng.',

            'date_out.required'             => 'Vui lòng nhập thời gian ra.',
            'date_out.date_format'          => 'Thời gian ra không đúng định dạng.',
            'date_out.after_or_equal'       => 'Thời gian ra phải sau hoặc bằng thời gian vào.',

            'good_id.required'              => 'Vui lòng chọn hàng hóa.',
            'good_id.integer'               => 'ID hàng hóa phải là số nguyên.',
            'good_id.exists'                => 'ID hàng hóa không tồn tại.',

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
            'partner_id.exists'             => 'ID đối tác không tồn tại.',

            'car_plate.required'            => 'Vui lòng nhập biển số xe.',
            'car_plate.string'              => 'Biển số xe phải là chuỗi ký tự.',
            'car_plate.max'                 => 'Biển số xe không được vượt quá 255 ký tự.',

            'ro.string'                     => 'Số RO phải là chuỗi ký tự.',
            'ro.max'                        => 'Số RO không được vượt quá 255 ký tự.',

            'bol.string'                    => 'Số BOL phải là chuỗi ký tự.',
            'bol.max'                       => 'Số BOL không được vượt quá 255 ký tự.',

            'w_weighing_id.exists'          => 'Cầu cân không tồn tại.',

            'seal_number.string'            => 'Số chì phải là chuỗi ký tự.',
            'seal_number.max'               => 'Số chì không được dài quá 255 ký tự.',

            'w_barge_id.exists'             => 'Sà lan không tồn tại trong hệ thống.',
        ];
    }
}
