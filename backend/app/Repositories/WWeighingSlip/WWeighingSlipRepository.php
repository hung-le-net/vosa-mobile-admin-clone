<?php

namespace App\Repositories\WWeighingSlip;

use App\Models\WWeighingSlip;
use App\Repositories\BaseRepository;
use Carbon\Carbon;
use DateTime;

class WWeighingSlipRepository extends BaseRepository implements IWWeighingSlipRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return WWeighingSlip::class;
    }

    public function searchVesselId($query, $vesselId)
    {
        return $query->whereHas('wTransportOrder', function ($query) use ($vesselId) {
            $query->whereHas('wVesselVoyage', function ($query) use ($vesselId) {
                $query->where('vessel_id', $vesselId);
            });
        });
    }

    public function searchWVesselVoyageId($query, $wVesselVoyageId)
    {
        return $query->whereHas('wTransportOrder', function ($query) use ($wVesselVoyageId) {
            $query->where('w_vessel_voyage_id', $wVesselVoyageId);
        });
    }

    public function inventoryInOutLog($request)
    {
        $startDate = Carbon::createFromFormat('Y-m-d', $request->time_range[0])->startOfDay();
        $endDate = Carbon::createFromFormat('Y-m-d', $request->time_range[1])->endOfDay();
        $goodIdFromRequest = $request->get('good_id') ?? null;
        $partnerIdFromRequest = $request->get('partner_id') ?? null;
        $vesselIdFromRequest = $request->get('vessel_id') ?? null;
        $stt = 0;

        // Get all weighing slips for this good and partner
        $query = WWeighingSlip::select([
            'w_transport_order_id',
            'good_id',
            'owner_good_id',
            'netweight',
            'date_out',
            'good_direction'
        ])
            ->with([
                'good:id,name',
                'wTransportOrder:id,good_direction,declaration_number,date_declaration,type_in_plan,vessel_id,w_vessel_voyage_id',
                'wTransportOrder.vessel:id,name',
                'wTransportOrder.wVesselVoyage:id,voyage_no',
                'ownerGood:id,company_name',
            ])
            ->when($goodIdFromRequest, function ($query) use ($goodIdFromRequest) {
                $query->where('good_id', $goodIdFromRequest);
            })
            ->when($partnerIdFromRequest, function ($query) use ($partnerIdFromRequest) {
                $query->where('owner_good_id', $partnerIdFromRequest);
            });

        // Store vessel-related slips separately
        $vesselRelatedSlips = [];
        $otherSlips = [];

        if ($vesselIdFromRequest) {
            // Get all slips related to the vessel
            $vesselSlips = clone $query;
            $vesselSlips = $vesselSlips->where(function ($q) use ($vesselIdFromRequest) {
                $q->whereHas('wTransportOrder.vessel', function ($sub) use ($vesselIdFromRequest) {
                    $sub->where('name', $vesselIdFromRequest);
                })->orWhereHas('wTransportOrder.wVesselVoyage', function ($sub) use ($vesselIdFromRequest) {
                    $sub->where('voyage_no', $vesselIdFromRequest);
                });
            })->get();

            $vesselRelatedSlips = $vesselSlips->all();

            // Get other slips needed for inventory calculation but not related to this vessel
            $allSlips = $query->get();
            $otherSlips = $allSlips->filter(function ($slip) use ($vesselRelatedSlips) {
                $found = false;
                foreach ($vesselRelatedSlips as $vesselSlip) {
                    if ($slip->id == $vesselSlip->id) {
                        $found = true;
                        break;
                    }
                }
                return !$found;
            })->all();
        } else {
            // If no vessel filter, get all slips
            $otherSlips = $query->get()->all();
        }

        // Combine all slips
        $allWWeighingSlips = array_merge($vesselRelatedSlips, $otherSlips);

        // Separate transactions before start date and within date range
        $beforeStartDate = [];
        $withinDateRange = [];
        $vesselSlipGroups = [];

        foreach ($allWWeighingSlips as $slip) {
            $slipDate = Carbon::parse($slip->date_out);
            $key = $slip->good_id . '_' . $slip->owner_good_id;

            // Check if this is a vessel-related slip
            $isVesselRelated = false;
            foreach ($vesselRelatedSlips as $vesselSlip) {
                if ($slip->id == $vesselSlip->id) {
                    $isVesselRelated = true;

                    // Store vessel slips by group for later use
                    if (!isset($vesselSlipGroups[$key])) {
                        $vesselSlipGroups[$key] = [
                            'good_id' => $slip->good_id,
                            'owner_good_id' => $slip->owner_good_id,
                            'good_name' => $slip->good->name ?? null,
                            'owner_good' => $slip->ownerGood->company_name ?? null,
                        ];
                    }
                    break;
                }
            }

            if ($slipDate->lt($startDate)) {
                $beforeStartDate[] = $slip;
            } elseif ($slipDate->lte($endDate)) {
                $withinDateRange[] = $slip;
            }
        }

        // Group beforeStartDate by good_id and owner_good_id
        $beforeStartDateGroups = [];
        foreach ($beforeStartDate as $slip) {
            $key = $slip->good_id . '_' . $slip->owner_good_id;
            if (!isset($beforeStartDateGroups[$key])) {
                $beforeStartDateGroups[$key] = [];
            }
            $beforeStartDateGroups[$key][] = $slip;
        }

        // Calculate initial inventory by group
        $initialInventories = [];
        foreach ($beforeStartDateGroups as $key => $slips) {
            list($goodId, $ownerId) = explode('_', $key);

            $initialInventory = 0;
            $goodName = null;
            $ownerGood = null;

            foreach ($slips as $slip) {
                if ($slip->good_direction == 1) {
                    $initialInventory += $slip->netweight;
                } elseif ($slip->good_direction == 2) {
                    $initialInventory -= $slip->netweight;
                }

                if ($goodName === null) {
                    $goodName = $slip->good->name ?? null;
                    $ownerGood = $slip->ownerGood->company_name ?? null;
                }
            }

            $initialInventories[$key] = [
                'inventory' => $initialInventory,
                'good_id' => $goodId,
                'owner_good_id' => $ownerId,
                'good_name' => $goodName,
                'owner_good' => $ownerGood
            ];
        }

        // Group withinDateRange by date, good_id, and owner_good_id
        $transactionsByGroup = [];
        foreach ($withinDateRange as $slip) {
            $dateString = Carbon::parse($slip->date_out)->toDateString();
            $groupKey = $slip->good_id . '_' . $slip->owner_good_id;
            $dateGroupKey = $dateString . '_' . $groupKey;

            if (!isset($transactionsByGroup[$groupKey])) {
                $transactionsByGroup[$groupKey] = [
                    'good_id' => $slip->good_id,
                    'owner_good_id' => $slip->owner_good_id,
                    'good_name' => $slip->good->name ?? null,
                    'owner_good' => $slip->ownerGood->company_name ?? null,
                    'dates' => []
                ];
            }

            if (!isset($transactionsByGroup[$groupKey]['dates'][$dateString])) {
                $transactionsByGroup[$groupKey]['dates'][$dateString] = [
                    'import_weight' => 0,
                    'export_weight' => 0,
                    'declaration_number' => $slip->wTransportOrder->declaration_number ?? null,
                    'date_declaration' => $slip->wTransportOrder->date_declaration ?? null,
                    'type_in_plan' => $slip->wTransportOrder->type_in_plan ?? null,
                ];
            }

            if ($slip->good_direction == 1) {
                $transactionsByGroup[$groupKey]['dates'][$dateString]['import_weight'] += $slip->netweight;
            } elseif ($slip->good_direction == 2) {
                $transactionsByGroup[$groupKey]['dates'][$dateString]['export_weight'] += $slip->netweight;
            }
        }

        // Generate complete result for each group
        $result = [];

        // First process vessel-related groups
        if ($vesselIdFromRequest) {
            foreach ($vesselSlipGroups as $groupKey => $groupData) {
                // Make sure this group is in transactionsByGroup or has initial inventory
                if (!isset($transactionsByGroup[$groupKey])) {
                    $transactionsByGroup[$groupKey] = [
                        'good_id' => $groupData['good_id'],
                        'owner_good_id' => $groupData['owner_good_id'],
                        'good_name' => $groupData['good_name'],
                        'owner_good' => $groupData['owner_good'],
                        'dates' => []
                    ];
                }
            }
        }

        // Now process all groups
        foreach ($transactionsByGroup as $groupKey => $groupData) {
            $goodId = $groupData['good_id'];
            $ownerId = $groupData['owner_good_id'];
            $goodName = $groupData['good_name'];
            $ownerGood = $groupData['owner_good'];

            // Skip groups not related to vessel if vessel filter is applied
            if ($vesselIdFromRequest && !isset($vesselSlipGroups[$groupKey])) {
                continue;
            }

            // Get initial inventory for this group
            $initialInventory = 0;
            if (isset($initialInventories[$groupKey])) {
                $initialInventory = $initialInventories[$groupKey]['inventory'];
            }

            // Generate date range
            $dateRange = [];
            $currentDate = $startDate->copy();

            while ($currentDate->lte($endDate)) {
                $dateString = $currentDate->toDateString();
                $dateRange[] = $dateString;
                $currentDate->addDay();
            }

            // Calculate daily inventory
            $runningInventory = $initialInventory;

            // For vessel-related groups, always show inventory for each day in the range
            if (isset($vesselSlipGroups[$groupKey]) || $initialInventory != 0 || !empty($groupData['dates'])) {
                foreach ($dateRange as $date) {
                    $dailyImport = 0;
                    $dailyExport = 0;
                    $declarationNumber = null;
                    $dateDeclaration = null;
                    $typeInPlan = null;

                    // If we have transactions for this date
                    if (isset($groupData['dates'][$date])) {
                        $dailyImport = $groupData['dates'][$date]['import_weight'];
                        $dailyExport = $groupData['dates'][$date]['export_weight'];
                        $declarationNumber = $groupData['dates'][$date]['declaration_number'];
                        $dateDeclaration = $groupData['dates'][$date]['date_declaration'];
                        $typeInPlan = $groupData['dates'][$date]['type_in_plan'];
                    }

                    // Previous day's inventory plus today's transactions
                    $dailyInventory = $runningInventory + $dailyImport - $dailyExport;

                    // Always add to result for vessel-related groups or if there's activity
                    $shouldAdd = isset($vesselSlipGroups[$groupKey]) ||
                        $dailyImport > 0 ||
                        $dailyExport > 0 ||
                        $dailyInventory != 0;

                    if ($shouldAdd) {
                        // Format date as d/m/Y
                        $formattedDate = Carbon::parse($date)->format('d/m/Y');

                        $result[] = [
                            'date_out' => $formattedDate,
                            'owner_good' => $ownerGood,
                            'owner_good_id' => $ownerId,
                            'declaration_number' => $declarationNumber,
                            'date_declaration' => $dateDeclaration,
                            'type_in_plan' => $typeInPlan,
                            'good_name' => $goodName,
                            'good_id' => $goodId,
                            'import_weight' => $dailyImport,
                            'export_weight' => $dailyExport,
                            'correction' => 0,
                            'inventory_weight' => $dailyInventory
                        ];
                    }

                    // Update running inventory for next day
                    $runningInventory = $dailyInventory;
                }
            }
        }

        // Sort result by date
        usort($result, function ($a, $b) {
            $dateA = DateTime::createFromFormat('d/m/Y', $a['date_out']);
            $dateB = DateTime::createFromFormat('d/m/Y', $b['date_out']);
            $dateComparison = $dateA <=> $dateB;
            if ($dateComparison === 0) {
                if ($a['good_id'] === $b['good_id']) {
                    return $a['owner_good_id'] - $b['owner_good_id'];
                }
                return $a['good_id'] - $b['good_id'];
            }
            return $dateComparison;
        });

        foreach ($result as $index => $item) {
            $result[$index]['stt'] = $index + 1;
        }
        $value = [
            'data' => $result,
            'filterOptions' => [
                'good_id' => $goodIdFromRequest,
                'partner_id' => $partnerIdFromRequest,
                'time_range' => $request->time_range,
                'vessel_id' => $vesselIdFromRequest,
            ]
        ];

        return $value;
    }

    /**
     * Custom rounding function
     * If decimal part >= 0.5, round up by adding 1
     * If decimal part < 0.5, round down by truncating decimal part
     *
     * @param float $value
     * @return int
     */
    private function customRound($value)
    {
        $integerPart = floor($value);
        $decimalPart = $value - $integerPart;

        if ($decimalPart >= 0.5) {
            return $integerPart + 1;
        } else {
            return $integerPart;
        }
    }
}
