<?php

namespace App\Repositories\ServiceWeighingPlan;

use App\Models\ServiceWeighingPlan;

class ServiceWeighingPlanRepository implements IServiceWeighingPlanRepository
{
    public function getListAsOption($request)
    {
        $query = ServiceWeighingPlan::query();
        $data = $query->with(['partner'])
            ->where('status', '!=', 'finished')
            ->orderBy('plan_date', 'desc')
            ->get();

        $options = [];

        foreach ($data as $item) {
            $options[] = [
                'label' => $item->plan_code . ' - ' . $item->partner->company_name,
                'value' => $item->id,
                'status' => $item->status,
                'plan_date' => $item->plan_date->format('d/m/Y'),
                'partner_name' => $item->partner->company_name,
            ];
        }

        return $options;
    }
}
