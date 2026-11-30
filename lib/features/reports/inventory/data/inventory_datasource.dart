import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/config/app_env.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/utils/formatters.dart';
import '../domain/inventory_models.dart';

abstract class InventoryDataSource {
  Future<InventoryReportData> fetchInventoryReport(InventoryFilter filter);
}

class MockInventoryDataSource implements InventoryDataSource {
  static const List<InventoryRow> _rows = [
    InventoryRow(
      warehouseName: 'Kho Cái Lân 1',
      vesselVoyageNo: 'MV PACIFIC HARMONY / V.2611A',
      partnerName: 'Công ty CP Thức ăn Chăn nuôi C.P.',
      goodName: 'Ngô hạt Nam Mỹ',
      goodQualityName: 'Loại 1',
      beginningBalance: 1250000,
      importWeight: 850000,
      exportWeight: 620000,
      adjustment: 0,
      stockTransfer: 0,
      endingBalance: 1480000,
    ),
    InventoryRow(
      warehouseName: 'Kho Cái Lân 2',
      vesselVoyageNo: 'MV OCEAN STAR / V.2611B',
      partnerName: 'Tập đoàn Hòa Phát',
      goodName: 'Than cám 4A',
      goodQualityName: 'Tiêu chuẩn',
      beginningBalance: 2400000,
      importWeight: 1200000,
      exportWeight: 950000,
      adjustment: -5000,
      stockTransfer: 0,
      endingBalance: 2645000,
    ),
    InventoryRow(
      warehouseName: 'Kho Cái Lân 3',
      vesselVoyageNo: 'MV OCEAN STAR / V.2611B',
      partnerName: 'Công ty TNHH Cargill VN',
      goodName: 'Khô đậu tương Argentina',
      goodQualityName: 'Độ đạm 46%',
      beginningBalance: 320000,
      importWeight: 150000,
      exportWeight: 482450,
      adjustment: 0,
      stockTransfer: 0,
      endingBalance: -12450,
    ),
    InventoryRow(
      warehouseName: 'Kho Bãi Cháy',
      vesselVoyageNo: 'MV GOLDEN DRAGON / V.2611C',
      partnerName: 'Công ty CP Dabaco',
      goodName: 'Lúa mì Úc',
      goodQualityName: 'Loại A',
      beginningBalance: 800000,
      importWeight: 950000,
      exportWeight: 420000,
      adjustment: 0,
      stockTransfer: 100000,
      endingBalance: 1430000,
    ),
    InventoryRow(
      warehouseName: 'Kho Cái Lân 1',
      vesselVoyageNo: 'MV GOLDEN DRAGON / V.2611C',
      partnerName: 'Công ty CP Thức ăn Chăn nuôi C.P.',
      goodName: 'Bã sắn lát',
      goodQualityName: 'Thô',
      beginningBalance: 410000,
      importWeight: 180000,
      exportWeight: 210000,
      adjustment: 0,
      stockTransfer: 0,
      endingBalance: 380000,
    ),
    InventoryRow(
      warehouseName: 'Kho Cái Lân 2',
      vesselVoyageNo: 'MV PACIFIC HARMONY / V.2611A',
      partnerName: 'Tập đoàn Hòa Phát',
      goodName: 'Phân bón Ure',
      goodQualityName: 'Hạt đục',
      beginningBalance: 500000,
      importWeight: 0,
      exportWeight: 500000,
      adjustment: 0,
      stockTransfer: 0,
      endingBalance: 0,
    ),
  ];

  @override
  Future<InventoryReportData> fetchInventoryReport(
    InventoryFilter filter,
  ) async {
    await Future<void>.delayed(const Duration(milliseconds: 260));
    final filtered = _rows.where((r) {
      if (filter.onlyInStock && r.endingBalance == 0) return false;
      return true;
    }).toList();

    final grandTotal = InventoryRow(
      warehouseName: 'TỔNG LƯỢNG HÀNG TẤT CẢ CÁC KHO',
      vesselVoyageNo: '',
      partnerName: '',
      goodName: '',
      goodQualityName: '',
      beginningBalance:
          filtered.fold<double>(0, (s, e) => s + e.beginningBalance),
      importWeight: filtered.fold<double>(0, (s, e) => s + e.importWeight),
      exportWeight: filtered.fold<double>(0, (s, e) => s + e.exportWeight),
      adjustment: filtered.fold<double>(0, (s, e) => s + e.adjustment),
      stockTransfer: filtered.fold<double>(0, (s, e) => s + e.stockTransfer),
      endingBalance: filtered.fold<double>(0, (s, e) => s + e.endingBalance),
      isTotal: true,
    );

    final byWarehouseMap = <String, double>{};
    final byProductMap = <String, double>{};
    for (final r in filtered) {
      byWarehouseMap[r.warehouseName] =
          (byWarehouseMap[r.warehouseName] ?? 0) + r.endingBalance;
      byProductMap[r.goodName] =
          (byProductMap[r.goodName] ?? 0) + r.endingBalance;
    }

    return InventoryReportData(
      rows: filtered,
      grandTotal: grandTotal,
      byWarehouseChart: InventoryReportData.top5WithOther(
        byWarehouseMap.entries
            .map((e) => InventoryChartPoint(label: e.key, valueKg: e.value))
            .toList(),
      ),
      byProductChart: InventoryReportData.top5WithOther(
        byProductMap.entries
            .map((e) => InventoryChartPoint(label: e.key, valueKg: e.value))
            .toList(),
      ),
    );
  }
}

class LegacyInventoryDataSource implements InventoryDataSource {
  LegacyInventoryDataSource(this._dio);

  final Dio _dio;

  @override
  Future<InventoryReportData> fetchInventoryReport(
    InventoryFilter filter,
  ) async {
    try {
      final res = await _dio.post<dynamic>(
        '/warehouse-report/warehouse-status',
        data: {
          'time_range': [
            VosaFormatters.formatApiMinute(filter.startDate),
            VosaFormatters.formatApiMinute(filter.endDate),
          ],
          if (filter.warehouseId != null) 'warehouse_id': filter.warehouseId,
          if (filter.goodId != null) 'good_id': filter.goodId,
          if (filter.vesselId != null) 'vessel_id': filter.vesselId,
          if (filter.voyageId != null) 'w_vessel_voyage_id': filter.voyageId,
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
          if (filter.onlyInStock && row.endingBalance == 0) continue;
          if (filter.partnerId != null &&
              (j['partner_id'] as num?)?.toInt() != filter.partnerId) {
            continue;
          }
          regularRows.add(row);
        }
      }

      List<InventoryChartPoint> parseChart(dynamic raw) {
        if (raw is! List) return const [];
        return InventoryReportData.top5WithOther(
          raw.whereType<Map>().map((m) {
            final fullName = m['name']?.toString() ?? '';
            final cleanLabel =
                fullName.contains(' - ') ? fullName.split(' - ').first : fullName;
            return InventoryChartPoint(
              label: cleanLabel,
              valueKg: _toDouble(m['value']),
            );
          }).toList(),
        );
      }

      return InventoryReportData(
        rows: regularRows,
        grandTotal: totalRow,
        byWarehouseChart: parseChart(map['echartsDataByWarehouse']),
        byProductChart: parseChart(map['echartsDataByGood']),
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '') ?? 0.0;
}

class SpecInventoryDataSource implements InventoryDataSource {
  SpecInventoryDataSource(this._dio);

  final Dio _dio;

  @override
  Future<InventoryReportData> fetchInventoryReport(
    InventoryFilter filter,
  ) async {
    try {
      final query = {
        'from': VosaFormatters.formatApiDate(filter.startDate),
        'to': VosaFormatters.formatApiDate(filter.endDate),
        if (filter.warehouseId != null) 'warehouse_id': filter.warehouseId,
        if (filter.vesselId != null) 'vessel_id': filter.vesselId,
        if (filter.voyageId != null) 'voyage_id': filter.voyageId,
        if (filter.partnerId != null) 'partner_id': filter.partnerId,
        if (filter.goodId != null) 'good_id': filter.goodId,
        'only_in_stock': filter.onlyInStock,
      };

      final responses = await Future.wait([
        _dio.get<dynamic>('/reports/inventory', queryParameters: query),
        _dio.get<dynamic>(
          '/reports/inventory/chart',
          queryParameters: {...query, 'groupBy': 'warehouse'},
        ),
        _dio.get<dynamic>(
          '/reports/inventory/chart',
          queryParameters: {...query, 'groupBy': 'product'},
        ),
      ]);

      final rows = ApiEnvelopeParser.parse<List<InventoryRow>>(
        responses[0].data,
        (payload) => (payload as List).whereType<Map>().map((raw) {
          final j = Map<String, dynamic>.from(raw);
          return InventoryRow(
            warehouseName: j['warehouse_name']?.toString() ?? '—',
            vesselVoyageNo: j['voyage_no']?.toString() ?? '—',
            partnerName: j['partner_name']?.toString() ?? '—',
            goodName: j['good_name']?.toString() ?? '—',
            goodQualityName: j['quality_name']?.toString() ?? '—',
            beginningBalance: _toDouble(j['beginning_balance']),
            importWeight: _toDouble(j['import_weight']),
            exportWeight: _toDouble(j['export_weight']),
            adjustment: _toDouble(j['adjustment']),
            stockTransfer: _toDouble(j['stock_transfer']),
            endingBalance: _toDouble(j['ending_balance']),
          );
        }).toList(),
      ).data;

      List<InventoryChartPoint> parseSpecChart(dynamic raw) {
        return ApiEnvelopeParser.parse<List<InventoryChartPoint>>(
          raw,
          (payload) => InventoryReportData.top5WithOther(
            (payload as List).whereType<Map>().map((m) {
              return InventoryChartPoint(
                label: m['label']?.toString() ?? '',
                valueKg: _toDouble(m['value']),
              );
            }).toList(),
          ),
        ).data;
      }

      return InventoryReportData(
        rows: rows,
        grandTotal: null,
        byWarehouseChart: parseSpecChart(responses[1].data),
        byProductChart: parseSpecChart(responses[2].data),
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '') ?? 0.0;
}

final inventoryDataSourceProvider = Provider<InventoryDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return switch (AppEnv.apiMode) {
    ApiMode.mock => MockInventoryDataSource(),
    ApiMode.legacy => LegacyInventoryDataSource(dio),
    ApiMode.spec => SpecInventoryDataSource(dio),
  };
});

