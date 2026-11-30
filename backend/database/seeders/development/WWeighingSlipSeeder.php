<?php

namespace Database\Seeders\development;

use App\Models\Good;
use App\Models\GoodQuality;
use App\Models\GoodUnit;
use App\Models\Partner;
use App\Models\Staff;
use App\Models\Unit;
use App\Models\WBarge;
use App\Models\WTransportOrder;
use App\Models\WWeighing;
use App\Models\WWeighingSlip;
use Illuminate\Database\Seeder;

class WWeighingSlipSeeder extends Seeder
{
    public function run()
    {
        $orders = WTransportOrder::with([
            'wTransportOrderImportDetails',
            'wTransportOrderExportDetails.warehouseGood',
        ])->get()->keyBy('order_code');

        $goodUnitId = Unit::where('name', 'Tấn')->value('id') ?? Unit::value('id');
        $packagingUnitId = GoodUnit::value('id');
        $staffIds = Staff::pluck('id')->values();
        $qualities = GoodQuality::pluck('id', 'name');
        $goods = Good::pluck('id', 'name');
        $weighings = WWeighing::all();
        $bargeIds = WBarge::pluck('id')->values();
        $customerPartnerId = Partner::where('type', 'customer')->value('id');

        if ($orders->isEmpty() || !$goodUnitId || !$packagingUnitId || $staffIds->isEmpty() || $qualities->isEmpty()) {
            $this->command->warn('Required data not found for WWeighingSlipSeeder.');
            return;
        }

        // Exact slip plan matching WarehouseStatusReport & SPEC-v1.md F3.1-F4.2 math:
        // Lot 1 (Ngô Brazil, Kho Cái Lân, V.2611A, C.P.): open 850k + in 450k - out 320k = 980k
        // Lot 2 (Than cám 4A, Kho ngoại quan, V.2611B, Hòa Phát): open 1400k + in 600k - out 420k = 1580k
        // Lot 3 (Khô đậu Argentina, Kho Hòn Gai, V.2611B, Cargill): open 320k + in 150k - out 482.45k = -12.45k (NEGATIVE!)
        // Lot 4 (Lúa mì Úc, Kho Hạ Long, V.2611C, Dabaco): open 500k + in 720k - out 280k = 940k
        // Lot 5 (Khô đậu Mỹ, Kho Hải Hà, V.2611D, C.P.): open 410k + in 240k - out 180k = 470k
        // Lot 6 (Phân bón Ure, Kho Cái Lân, V.2611E, Hòa Phát): open 300k + in 0 - out 300k = 0 (ZERO STOCK!)
        // Lot 7 (Bã sắn lát, Kho Đông Triều, V.2611C, Dabaco): open 220k + in 180k - out 0 = 400k
        $slipSpecs = [
            // --- Pre-30d slips (31-40 days ago) for Opening Balances ---
            ['order' => 'LGN-2026-1001', 'good' => 'Ngô Brazil', 'quality' => 'Loại A', 'net' => 450000, 'deliv' => 450000, 'days_ago' => 35, 'hours_ago' => 4, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1001', 'good' => 'Ngô Brazil', 'quality' => 'Loại A', 'net' => 400000, 'deliv' => 399800, 'days_ago' => 34, 'hours_ago' => 2, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1002', 'good' => 'Than cám 4A', 'quality' => 'Loại A', 'net' => 700000, 'deliv' => 700000, 'days_ago' => 37, 'hours_ago' => 5, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1002', 'good' => 'Than cám 4A', 'quality' => 'Loại A', 'net' => 700000, 'deliv' => 699500, 'days_ago' => 36, 'hours_ago' => 3, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1003', 'good' => 'Khô đậu Argentina', 'quality' => 'Loại B', 'net' => 320000, 'deliv' => 320000, 'days_ago' => 32, 'hours_ago' => 4, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1004', 'good' => 'Lúa mì Úc', 'quality' => 'Loại A', 'net' => 500000, 'deliv' => 500000, 'days_ago' => 35, 'hours_ago' => 6, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1005', 'good' => 'Khô đậu Mỹ', 'quality' => 'Loại B', 'net' => 410000, 'deliv' => 409750, 'days_ago' => 33, 'hours_ago' => 3, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1007', 'good' => 'Phân bón Ure', 'quality' => 'Loại A', 'net' => 300000, 'deliv' => 300000, 'days_ago' => 39, 'hours_ago' => 2, 'mode' => 'manual', 'barge' => false],
            ['order' => 'LGN-2026-1009', 'good' => 'Bã sắn lát', 'quality' => 'Loại C', 'net' => 220000, 'deliv' => 220000, 'days_ago' => 31, 'hours_ago' => 5, 'mode' => 'automatic', 'barge' => false],

            // --- Earlier this month / 2-14 days ago ---
            ['order' => 'LGN-2026-1101', 'good' => 'Ngô Brazil', 'quality' => 'Loại A', 'net' => 150000, 'deliv' => 149850, 'days_ago' => 4, 'hours_ago' => 3, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1101', 'good' => 'Ngô Brazil', 'quality' => 'Loại A', 'net' => 150000, 'deliv' => 150050, 'days_ago' => 3, 'hours_ago' => 5, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1102', 'good' => 'Than cám 4A', 'quality' => 'Loại A', 'net' => 200000, 'deliv' => 200000, 'days_ago' => 5, 'hours_ago' => 4, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1102', 'good' => 'Than cám 4A', 'quality' => 'Loại A', 'net' => 200000, 'deliv' => 199800, 'days_ago' => 4, 'hours_ago' => 2, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1103', 'good' => 'Lúa mì Úc', 'quality' => 'Loại A', 'net' => 260000, 'deliv' => 260000, 'days_ago' => 6, 'hours_ago' => 4, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1103', 'good' => 'Lúa mì Úc', 'quality' => 'Loại A', 'net' => 260000, 'deliv' => 259700, 'days_ago' => 4, 'hours_ago' => 6, 'mode' => 'manual', 'barge' => false],
            ['order' => 'LGN-2026-1104', 'good' => 'Khô đậu Argentina', 'quality' => 'Loại B', 'net' => 160000, 'deliv' => 159900, 'days_ago' => 2, 'hours_ago' => 5, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1104', 'good' => 'Khô đậu Argentina', 'quality' => 'Loại B', 'net' => 162450, 'deliv' => 162500, 'days_ago' => 1, 'hours_ago' => 3, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1104', 'good' => 'Khô đậu Argentina', 'quality' => 'Loại B', 'net' => 160000, 'deliv' => 160120, 'days_ago' => 1, 'hours_ago' => 1, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1105', 'good' => 'Ngô Brazil', 'quality' => 'Loại A', 'net' => 160000, 'deliv' => 159850, 'days_ago' => 2, 'hours_ago' => 2, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1106', 'good' => 'Than cám 4A', 'quality' => 'Loại A', 'net' => 210000, 'deliv' => 210000, 'days_ago' => 3, 'hours_ago' => 3, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1005', 'good' => 'Khô đậu Mỹ', 'quality' => 'Loại B', 'net' => 120000, 'deliv' => 120000, 'days_ago' => 3, 'hours_ago' => 4, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1006', 'good' => 'Khô đậu Mỹ', 'quality' => 'Loại B', 'net' => 180000, 'deliv' => 179900, 'days_ago' => 8, 'hours_ago' => 2, 'mode' => 'manual', 'barge' => false],
            ['order' => 'LGN-2026-1008', 'good' => 'Phân bón Ure', 'quality' => 'Loại A', 'net' => 300000, 'deliv' => 300000, 'days_ago' => 12, 'hours_ago' => 3, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1009', 'good' => 'Bã sắn lát', 'quality' => 'Loại C', 'net' => 180000, 'deliv' => 179800, 'days_ago' => 2, 'hours_ago' => 6, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1010', 'good' => 'Lúa mì Úc', 'quality' => 'Loại A', 'net' => 280000, 'deliv' => 280100, 'days_ago' => 1, 'hours_ago' => 4, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1011', 'good' => 'Khô đậu Argentina', 'quality' => 'Loại B', 'net' => 150000, 'deliv' => 150000, 'days_ago' => 10, 'hours_ago' => 2, 'mode' => 'automatic', 'barge' => false],

            // --- Today's slips (days_ago = 0) so Dashboard "Hôm nay" shows live trucks ---
            ['order' => 'LGN-2026-1101', 'good' => 'Ngô Brazil', 'quality' => 'Loại A', 'net' => 150000, 'deliv' => 149880, 'days_ago' => 0, 'hours_ago' => 5, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1102', 'good' => 'Than cám 4A', 'quality' => 'Loại A', 'net' => 200000, 'deliv' => 200050, 'days_ago' => 0, 'hours_ago' => 4, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1103', 'good' => 'Lúa mì Úc', 'quality' => 'Loại A', 'net' => 200000, 'deliv' => 199900, 'days_ago' => 0, 'hours_ago' => 3, 'mode' => 'automatic', 'barge' => true],
            ['order' => 'LGN-2026-1105', 'good' => 'Ngô Brazil', 'quality' => 'Loại A', 'net' => 160000, 'deliv' => 159950, 'days_ago' => 0, 'hours_ago' => 2, 'mode' => 'manual', 'barge' => false],
            ['order' => 'LGN-2026-1106', 'good' => 'Than cám 4A', 'quality' => 'Loại A', 'net' => 210000, 'deliv' => 210000, 'days_ago' => 0, 'hours_ago' => 1, 'mode' => 'automatic', 'barge' => false],
            ['order' => 'LGN-2026-1005', 'good' => 'Khô đậu Mỹ', 'quality' => 'Loại B', 'net' => 120000, 'deliv' => 119920, 'days_ago' => 0, 'hours_ago' => 1, 'mode' => 'automatic', 'barge' => true],
        ];

        $drivers = ['Nguyễn Văn An', 'Trần Văn Bình', 'Lê Văn Cường', 'Phạm Minh Dũng', 'Hoàng Văn Em', 'Vũ Đức Hải'];
        $plates = ['14C-12345', '14C-23456', '15C-34567', '14C-45678', '15C-56789', '14C-67890'];

        foreach ($slipSpecs as $idx => $spec) {
            $num = $idx + 1;
            $order = $orders[$spec['order']] ?? null;
            if (!$order) {
                continue;
            }

            $net = (float) $spec['net'];
            $pkgNum = $spec['good'] === 'Than cám 4A' ? 0 : 20;
            $pkgWeight = $pkgNum > 0 ? 2.0 : 0.0;
            $pkgTare = $pkgNum * $pkgWeight;
            $tare = 14200.0 + (($idx % 5) * 350.0);
            $gross = $tare + $pkgTare + $net;
            $isImport = ((string) $order->good_direction) === '1';

            if ($spec['days_ago'] === 0) {
                $todayStart = now()->copy()->startOfDay();
                $candidateOut = now()->copy()->subMinutes(($idx % 6) + 2);
                $dateOut = $candidateOut->lt($todayStart) ? $todayStart->copy()->addSeconds(5 + $idx) : $candidateOut;
            } else {
                $dateOut = now()->subDays($spec['days_ago'])->subHours($spec['hours_ago'])->subMinutes(($idx * 7) % 45);
            }
            $dateIn = (clone $dateOut)->subMinutes(15 + ($idx % 25));

            $weighingStation = $weighings->firstWhere('warehouse_id', $order->warehouse_id) ?? $weighings->first();
            $slipNumber = 'PC-2026-' . str_pad((string) (1000 + $num), 4, '0', STR_PAD_LEFT);

            WWeighingSlip::updateOrCreate(
                ['slip_number' => $slipNumber],
                [
                    'w_transport_order_id' => $order->id,
                    'w_barge_id' => $spec['barge'] && $bargeIds->isNotEmpty()
                        ? $bargeIds[$idx % $bargeIds->count()]
                        : null,
                    'w_weighing_id' => $weighingStation?->id,
                    'ro' => 'RO-QN-' . (800 + $num),
                    'bol' => $order->bill_of_lading,
                    'weighing_date' => $dateOut,
                    'date_in' => $dateIn,
                    'date_out' => $dateOut,
                    'packaging_num' => $pkgNum,
                    'packaging_weight' => $pkgWeight,
                    'seal_number' => 'SL-' . (9000 + $num),
                    'partner_id' => $isImport ? $order->partner_id : ($customerPartnerId ?? $order->partner_id),
                    'owner_good_id' => $order->partner_id,
                    'netweight' => $net,
                    'grossweight' => $gross,
                    'tareweight' => $tare,
                    'in_weight' => $isImport ? $gross : $tare,
                    'out_weight' => $isImport ? $tare : $gross,
                    'delivered' => (float) $spec['deliv'],
                    'good_unit_id' => $goodUnitId,
                    'packaging_unit_id' => $packagingUnitId,
                    'weighing_staff_id' => $staffIds[$idx % $staffIds->count()],
                    'good_quality_id' => $qualities[$spec['quality']],
                    'good_id' => $goods[$spec['good']],
                    'warehouse_id' => $order->warehouse_id,
                    'w_vessel_voyage_id' => $order->w_vessel_voyage_id,
                    'good_direction' => (string) $order->good_direction,
                    'driver_name' => $drivers[$idx % count($drivers)],
                    'input_mode' => $spec['mode'],
                    'car_plate' => $plates[$idx % count($plates)],
                    'note' => 'Phiếu cân ' . ($isImport ? 'nhập' : 'xuất') . ' kho ' . $spec['good'],
                ]
            );
        }
    }
}
