<?php

namespace App\Services\WWeighingSlip;

use App\Services\IService;
use Illuminate\Http\Request;

interface IWWeighingSlipService extends IService
{
    public function importWeighingSlip($data, $wTransportOrderId);

    public function validateImportWeighingSlip($data, $wTransportOrderId);

    public function readDataFromExcelFile($file);

    public function createSubSlips($request, $id);

    /**
     * Delete all sub slips of a weighing slip
     *
     * @param int $id
     * @return bool
     */
    public function deleteAllSubSlips(int $id): bool;

    /**
     * Cancel split weighing slip and update request status
     *
     * @param int $id
     * @return bool
     */
    public function cancelSplitWeighingSlip(int $id): bool;

    public function inventoryInOutLog(Request $request): array;

    /**
     * Compute aggregate netweight and delivery difference across all matching search results.
     *
     * @param array $rawConditions
     * @param bool $onlyTrashed
     * @return array{total_net_weight_kg: float, total_difference_kg: float}
     */
    public function summarizeSearch(array $rawConditions, bool $onlyTrashed = false): array;
}
