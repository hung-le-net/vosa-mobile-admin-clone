import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/config/app_env.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/network/shared_snapshot_cache.dart';
import '../../../../core/utils/formatters.dart';
import '../domain/inventory_models.dart';

abstract class InventoryDataSource {
  Future<InventoryReportData> fetchInventoryReport(InventoryFilter filter);
}

class LegacyInventoryDataSource implements InventoryDataSource {
  LegacyInventoryDataSource(this._dio);

  final Dio _dio;

  static bool _isDefault7DayUnfiltered(InventoryFilter filter) {
    if (filter.warehouseId != null ||
        filter.goodId != null ||
        filter.vesselId != null ||
        filter.voyageId != null) {
      return false;
    }
    final now = DateTime.now();
    final expectedStart =
        now.subtract(const Duration(days: AppEnv.defaultReportDays));
    return filter.endDate.difference(now).abs().inMinutes <= 5 &&
        filter.startDate.difference(expectedStart).abs().inMinutes <= 5;
  }

  @override
  Future<InventoryReportData> fetchInventoryReport(
    InventoryFilter filter,
  ) async {
    try {
      final res = _isDefault7DayUnfiltered(filter)
          ? await SharedSnapshotCache.forDio(_dio).fetchWarehouseStatus7d(_dio)
          : await _dio.post<dynamic>(
              '/warehouse-report/warehouse-status',
              data: {
                'time_range': [
                  VosaFormatters.formatApiMinute(filter.startDate),
                  VosaFormatters.formatApiMinute(filter.endDate),
                ],
                if (filter.warehouseId != null)
                  'warehouse_id': filter.warehouseId,
                if (filter.goodId != null) 'good_id': filter.goodId,
                if (filter.vesselId != null) 'vessel_id': filter.vesselId,
                if (filter.voyageId != null)
                  'w_vessel_voyage_id': filter.voyageId,
              },
            );

      final map = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      ).data;

      final bodyRaw = map['tableDataBody'] is List
          ? map['tableDataBody'] as List
          : const [];

      InventoryRow? totalRow;
      final regularRows = <InventoryRow>[];

      for (final item in bodyRaw.whereType<Map>()) {
        final j = Map<String, dynamic>.from(item);
        final isTotal = j['is_total'] == true;
        final isSubtotal = j['is_subtotal'] == true;
        final row = InventoryRow(
          warehouseName: j['warehouse_name']?.toString() ??
              (isTotal ? j['no']?.toString() ?? 'TỔNG' : '—'),
          vesselVoyageNo: j['vessel_voyage_no']?.toString() ?? '—',
          partnerId: (j['partner_id'] as num?)?.toInt(),
          partnerName: j['partner_name']?.toString() ?? '—',
          goodName: j['good_name']?.toString() ?? '—',
          goodQualityName: j['good_quality_name']?.toString() ?? '—',
          beginningBalance: _toDouble(j['beginning_balance']),
          importWeight: _toDouble(j['import_total_weight']),
          exportWeight: _toDouble(j['export_total_weight']),
          adjustment: _toDouble(j['adjustment']),
          stockTransfer: _toDouble(j['stock_transfer']),
          endingBalance: _toDouble(j['ending_balance']),
          isSubtotal: isSubtotal,
          isTotal: isTotal,
        );
        if (isTotal) {
          totalRow = row;
        } else if (!isSubtotal) {
          regularRows.add(row);
        }
      }

      List<InventoryChartPoint> parseChart(dynamic raw) {
        if (raw is! List) return const [];
        return InventoryReportData.top5WithOther(
          raw.whereType<Map>().map((m) {
            final fullName = m['name']?.toString() ?? '';
            final sepIdx = fullName.lastIndexOf(' - ');
            final cleanLabel =
                sepIdx > 0 ? fullName.substring(0, sepIdx) : fullName;
            return InventoryChartPoint(
              label: cleanLabel,
              valueKg: _toDouble(m['value']),
            );
          }).toList(),
        );
      }

      final raw = InventoryReportData(
        rows: regularRows,
        grandTotal: totalRow,
        byWarehouseChart: parseChart(map['echartsDataByWarehouse']),
        byProductChart: parseChart(map['echartsDataByGood']),
      );
      return raw.applyClientFilter(filter);
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '') ?? 0.0;
}

final inventoryDataSourceProvider = Provider<InventoryDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return LegacyInventoryDataSource(dio);
});

