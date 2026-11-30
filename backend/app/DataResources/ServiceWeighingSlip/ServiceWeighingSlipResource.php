<?php

namespace App\DataResources\ServiceWeighingSlip;

use Illuminate\Http\Resources\Json\JsonResource;

class ServiceWeighingSlipResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $data = [];

        if ($this->resource) {
            // Handle single item
            if ($this->resource instanceof \App\Models\ServiceWeighingSlip) {
                $data = [$this->transformItem($this->resource)];
            }
            // Handle collection
            else {
                foreach ($this->resource as $item) {
                    $data[] = $this->transformItem($item);
                }
            }
        }

        return [
            'message' => $data,
            'pagination' => []
        ];
    }

    /**
     * Transform single item
     */
    private function transformItem($item): array
    {
        return [
            'id' => $item->id,
            'slip_code' => $item->slip_code,
            'weighing_date' => $item->weighing_date->format('Y-m-d H:i:s'),
            'weighing_date_formatted' => $item->weighing_date->format('d/m/Y H:i'),
            'plan_detail_id' => $item->plan_detail_id,
            'plan_code' => $item->planDetail?->plan?->plan_code,
            'partner_id' => $item->planDetail?->plan?->partner_id,
            'partner_name' => $item->planDetail?->plan?->partner?->company_name,
            'good_id' => $item->planDetail?->good_id,
            'good_name' => $item->planDetail?->good?->name,
            'unit_id' => $item->planDetail?->unit_id,
            'unit_name' => $item->planDetail?->unit?->name,
            'car_plate' => $item->car_plate,
            'mooc_no' => $item->mooc_no,
            'driver_name' => $item->driver_name,
            'grossweight' => (float) $item->grossweight,
            'tareweight' => (float) $item->tareweight,
            'netweight' => (float) $item->netweight,
            'packaging_num' => $item->packaging_num,
            'packaging_weight' => (float) $item->packaging_weight,
            'transport_order_id' => $item->transport_order_id,
            'bol' => $item->bol,
            'weighing_staff_id' => $item->weighing_staff_id,
            'weighing_staff_name' => $item->weighingStaff?->name,
            'notes' => $item->notes,
            'status' => $item->planDetail?->plan?->status ?? 'open',
            'status_label' => $this->getStatusLabel($item->planDetail?->plan?->status ?? 'open'),
            'created_by' => $item->created_by,
            'created_by_name' => $item->creator?->name,
            'created_at' => $item->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $item->updated_at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Get status label
     */
    private function getStatusLabel($status): string
    {
        $labels = [
            'open' => 'Mở',
            'closed' => 'Đã đóng',
            'finished' => 'Hoàn thành',
        ];

        return $labels[$status] ?? $status;
    }
}
