import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_env.dart';
import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../../../core/utils/formatters.dart';
import '../domain/dashboard_models.dart';

abstract class DashboardDataSource {
  Future<DashboardData> fetchDashboard(DashboardPeriod period);
}

class MockDashboardDataSource implements DashboardDataSource {
  @override
  Future<DashboardData> fetchDashboard(DashboardPeriod period) async {
    await Future<void>.delayed(const Duration(milliseconds: 280));

    final summary = switch (period) {
      DashboardPeriod.today => const DashboardSummary(
          totalImportKg: 4825600,
          totalExportKg: 3190450,
          activeImportPlans: 4,
          activeExportPlans: 3,
          activeVessels: 3,
          completedTrucksToday: 148,
          plannedImportKg: 6500000,
          plannedExportKg: 4200000,
        ),
      DashboardPeriod.last7Days => const DashboardSummary(
          totalImportKg: 28450000,
          totalExportKg: 21340800,
          activeImportPlans: 4,
          activeExportPlans: 3,
          activeVessels: 6,
          completedTrucksToday: 964,
          plannedImportKg: 35000000,
          plannedExportKg: 26000000,
        ),
      DashboardPeriod.thisMonth => const DashboardSummary(
          totalImportKg: 94120500,
          totalExportKg: 78640200,
          activeImportPlans: 4,
          activeExportPlans: 3,
          activeVessels: 12,
          completedTrucksToday: 3420,
          plannedImportKg: 110000000,
          plannedExportKg: 92000000,
        ),
    };

    final now = DateTime.now();
    final plans = [
      ActivePlan(
        id: 101,
        orderCode: 'LGN-2026-1108',
        vesselName: 'MV PACIFIC HARMONY',
        voyageNo: 'V.2611A',
        partnerName: 'Công ty CP Thức ăn Chăn nuôi C.P.',
        warehouseName: 'Kho Cái Lân 1',
        direction: PlanDirection.exportPlan,
        weighedKg: 2145000,
        plannedKg: 2000000,
        overloadKg: 2100000,
        deviationWarningKg: 100000,
        updatedAt: now.subtract(const Duration(minutes: 6)),
      ),
      ActivePlan(
        id: 102,
        orderCode: 'LGN-2026-1112',
        vesselName: 'MV OCEAN STAR',
        voyageNo: 'V.2611B',
        partnerName: 'Tập đoàn Hòa Phát',
        warehouseName: 'Kho Cái Lân 2',
        direction: PlanDirection.importPlan,
        weighedKg: 3850000,
        plannedKg: 5000000,
        updatedAt: now.subtract(const Duration(minutes: 18)),
      ),
      ActivePlan(
        id: 103,
        orderCode: 'LGN-2026-1115',
        vesselName: 'MV GOLDEN DRAGON',
        voyageNo: 'V.2611C',
        partnerName: 'Công ty TNHH Cargill VN',
        warehouseName: 'Kho Bãi Cháy',
        direction: PlanDirection.importPlan,
        weighedKg: 1620000,
        plannedKg: 3000000,
        updatedAt: now.subtract(const Duration(minutes: 42)),
      ),
      ActivePlan(
        id: 104,
        orderCode: 'LGN-2026-1118',
        vesselName: 'MV PACIFIC HARMONY',
        voyageNo: 'V.2611A',
        partnerName: 'Công ty CP Dabaco',
        warehouseName: 'Kho Cái Lân 1',
        direction: PlanDirection.exportPlan,
        weighedKg: 1180000,
        plannedKg: 1500000,
        overloadKg: 1575000,
        deviationWarningKg: 50000,
        updatedAt: now.subtract(const Duration(hours: 2)),
      ),
    ];

    final alerts = [
      OperationalAlert(
        id: 'al_overload_101',
        severity: AlertSeverity.high,
        type: AlertType.overload,
        title: 'Xuất vượt trọng lượng cho phép (LGN-2026-1108)',
        description:
            'Đã cân 2.145 tấn / Kế hoạch 2.000 tấn (vượt ngưỡng cho phép 2.100 tấn).',
        referenceCode: 'LGN-2026-1108',
        warehouseName: 'Kho Cái Lân 1',
        createdAt: now.subtract(const Duration(minutes: 6)),
      ),
      OperationalAlert(
        id: 'al_neg_stock_1',
        severity: AlertSeverity.high,
        type: AlertType.negativeStock,
        title: 'Phát hiện tồn kho âm: Khô đậu tương Argentina',
        description:
            'Tồn cuối kỳ tại Kho Cái Lân 3 đang là -12.450 kg. Cần đối soát phiếu cân.',
        referenceCode: 'MV OCEAN STAR / V.2611B',
        warehouseName: 'Kho Cái Lân 3',
        createdAt: now.subtract(const Duration(minutes: 25)),
      ),
      OperationalAlert(
        id: 'al_warn_104',
        severity: AlertSeverity.medium,
        type: AlertType.overload,
        title: 'Gần chạm ngưỡng cảnh báo xuất (LGN-2026-1118)',
        description:
            'Sản lượng đã cân đạt 78.7% kế hoạch tại Kho Cái Lân 1.',
        referenceCode: 'LGN-2026-1118',
        warehouseName: 'Kho Cái Lân 1',
        createdAt: now.subtract(const Duration(hours: 1)),
      ),
    ];

    return DashboardData(
      summary: summary,
      activePlans: plans,
      alerts: alerts,
      volumeSeries: _buildMockSeries(period, now),
    );
  }

  static List<DashboardVolumePoint> _buildMockSeries(
    DashboardPeriod period,
    DateTime now,
  ) {
    final today = DateTime(now.year, now.month, now.day);
    if (period == DashboardPeriod.today) return const [];

    final startDay = period == DashboardPeriod.last7Days
        ? today.subtract(const Duration(days: 6))
        : DateTime(today.year, today.month, 1);

    final totalDays = today.difference(startDay).inDays + 1;
    const importWeights = <double>[
      3250000,
      4180000,
      2890000,
      4950000,
      3740000,
      5120000,
      4320000,
    ];
    const exportWeights = <double>[
      2410000,
      3050000,
      3480000,
      2760000,
      3890000,
      3150000,
      2600800,
    ];

    return List.generate(totalDays, (i) {
      final date = startDay.add(Duration(days: i));
      return DashboardVolumePoint(
        date: date,
        importKg: importWeights[i % importWeights.length],
        exportKg: exportWeights[i % exportWeights.length],
      );
    });
  }
}

class LegacyDashboardDataSource implements DashboardDataSource {
  LegacyDashboardDataSource(this._dio);

  final Dio _dio;

  @override
  Future<DashboardData> fetchDashboard(DashboardPeriod period) async {
    try {
      final range = _periodRange(period);
      final summaryFuture = _dio.get<dynamic>('/warehouse-dashboard');
      final plansFuture = _dio.post<dynamic>(
        '/w-transport-order/search',
        data: {
          'state': 1,
          'pagination': {'page': 1, 'per_page': 50},
        },
      );
      final slipsFuture = _dio.post<dynamic>(
        '/warehouse-weighing-slip/search',
        data: {
          'pagination': {'page': 1, 'per_page': 200},
          'time_range': [
            VosaFormatters.formatApiMinute(range.$1),
            VosaFormatters.formatApiMinute(range.$2),
          ],
        },
      );
      final statusFuture = _dio.post<dynamic>(
        '/warehouse-report/warehouse-status',
        data: {
          'time_range': [
            VosaFormatters.formatApiMinute(
              DateTime.now().subtract(const Duration(days: 30)),
            ),
            VosaFormatters.formatApiMinute(DateTime.now()),
          ],
        },
      );

      final responses = await Future.wait([
        summaryFuture,
        plansFuture,
        slipsFuture,
        statusFuture,
      ]);

      final dashMap = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        responses[0].data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      ).data;

      final plans = ApiEnvelopeParser.parse<List<ActivePlan>>(
        responses[1].data,
        (payload) {
          final list = payload is List ? payload : const [];
          return list
              .whereType<Map>()
              .map((m) => _mapLegacyPlan(Map<String, dynamic>.from(m)))
              .toList();
        },
      ).data
        ..sort(
          (a, b) => (b.updatedAt ?? DateTime(2000))
              .compareTo(a.updatedAt ?? DateTime(2000)),
        );

      final slipsParsed = ApiEnvelopeParser.parse<List<dynamic>>(
        responses[2].data,
        (payload) => payload is List ? payload : const [],
        limit: 200,
      );
      final allSlips = <dynamic>[...slipsParsed.data];
      final totalPages = slipsParsed.meta?.totalPages ?? 1;
      if (period != DashboardPeriod.today && totalPages > 1) {
        final maxExtraPage = totalPages > 5 ? 5 : totalPages;
        final extraResponses = await Future.wait(
          List.generate(
            maxExtraPage - 1,
            (index) => _dio.post<dynamic>(
              '/warehouse-weighing-slip/search',
              data: {
                'pagination': {'page': index + 2, 'per_page': 200},
                'time_range': [
                  VosaFormatters.formatApiMinute(range.$1),
                  VosaFormatters.formatApiMinute(range.$2),
                ],
              },
            ),
          ),
        );
        for (final extraRes in extraResponses) {
          final parsedPage = ApiEnvelopeParser.parse<List<dynamic>>(
            extraRes.data,
            (payload) => payload is List ? payload : const [],
            currentPage: 2,
            limit: 200,
          );
          allSlips.addAll(parsedPage.data);
        }
      }

      final trucksCount =
          slipsParsed.meta?.totalItems ?? allSlips.length;

      final statusMap = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        responses[3].data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      ).data;

      final uniqueVessels = plans
          .map((p) => p.vesselName)
          .where((n) => n.isNotEmpty && n != '—')
          .toSet()
          .length;

      final summary = DashboardSummary(
        totalImportKg: _toDouble(dashMap['totalImportedNetWeight']),
        totalExportKg: _toDouble(dashMap['totalExportedNetWeight']),
        activeImportPlans:
            (dashMap['numberOfImportTransportOrder'] as num?)?.toInt() ?? 0,
        activeExportPlans:
            (dashMap['numberOfExportTransportOrder'] as num?)?.toInt() ?? 0,
        activeVessels: uniqueVessels,
        completedTrucksToday: trucksCount,
        plannedImportKg: _toDouble(dashMap['totalWeightImport']),
        plannedExportKg: _toDouble(dashMap['totalWeightExport']),
      );

      final alerts = _synthesizeAlerts(plans, statusMap);
      final volumeSeries = _buildDailyVolumeSeries(
        period: period,
        range: range,
        rawSlips: allSlips,
        plans: plans,
      );
      return DashboardData(
        summary: summary,
        activePlans: plans,
        alerts: alerts,
        volumeSeries: volumeSeries,
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static (DateTime, DateTime) _periodRange(DashboardPeriod period) {
    final now = DateTime.now();
    final startOfToday = DateTime(now.year, now.month, now.day);
    return switch (period) {
      DashboardPeriod.today => (startOfToday, now),
      DashboardPeriod.last7Days => (
          startOfToday.subtract(const Duration(days: 6)),
          now,
        ),
      DashboardPeriod.thisMonth => (
          DateTime(now.year, now.month, 1),
          now,
        ),
    };
  }

  static List<DashboardVolumePoint> _buildDailyVolumeSeries({
    required DashboardPeriod period,
    required (DateTime, DateTime) range,
    required List<dynamic> rawSlips,
    required List<ActivePlan> plans,
  }) {
    if (period == DashboardPeriod.today) return const [];

    final startDay = DateTime(range.$1.year, range.$1.month, range.$1.day);
    final endDay = DateTime(range.$2.year, range.$2.month, range.$2.day);
    final dayCount = endDay.difference(startDay).inDays + 1;
    if (dayCount <= 0) return const [];

    final buckets = <DateTime, ({double importKg, double exportKg})>{
      for (var i = 0; i < dayCount; i++)
        startDay.add(Duration(days: i)): (importKg: 0.0, exportKg: 0.0),
    };
    final planDirections = <int, PlanDirection>{
      for (final p in plans) p.id: p.direction,
    };

    for (final item in rawSlips.whereType<Map>()) {
      final slip = Map<String, dynamic>.from(item);
      final rawDate = VosaFormatters.tryParseDate(slip['weighing_date']) ??
          VosaFormatters.tryParseDate(slip['date_out']) ??
          VosaFormatters.tryParseDate(slip['date_in']);
      if (rawDate == null) continue;

      final local = rawDate.toLocal();
      final dayKey = DateTime(local.year, local.month, local.day);
      final current = buckets[dayKey];
      if (current == null) continue;

      final weightKg = _toDouble(slip['netweight']);
      if (weightKg <= 0) continue;

      final order = slip['wTransportOrder'] is Map
          ? slip['wTransportOrder'] as Map
          : null;
      final dirStr =
          (order?['good_direction'] ?? slip['good_direction'])?.toString().trim();
      final orderId = (slip['w_transport_order_id'] as num?)?.toInt();
      final isExport = dirStr != null && dirStr.isNotEmpty
          ? dirStr == '2'
          : (orderId != null && planDirections[orderId] == PlanDirection.exportPlan);

      buckets[dayKey] = isExport
          ? (importKg: current.importKg, exportKg: current.exportKg + weightKg)
          : (importKg: current.importKg + weightKg, exportKg: current.exportKg);
    }

    return buckets.entries
        .map(
          (e) => DashboardVolumePoint(
            date: e.key,
            importKg: e.value.importKg,
            exportKg: e.value.exportKg,
          ),
        )
        .toList();
  }

  static ActivePlan _mapLegacyPlan(Map<String, dynamic> json) {
    final vesselMap = json['vessel'] is Map ? json['vessel'] as Map : null;
    final wVoyageMap =
        json['wVesselVoyage'] is Map ? json['wVesselVoyage'] as Map : null;
    final partnerMap = json['partner'] is Map ? json['partner'] as Map : null;
    final warehouseMap =
        json['warehouse'] is Map ? json['warehouse'] as Map : null;
    final dir = json['good_direction']?.toString() == '2'
        ? PlanDirection.exportPlan
        : PlanDirection.importPlan;

    return ActivePlan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      orderCode: json['order_code']?.toString() ?? '—',
      vesselName: vesselMap?['name']?.toString() ?? '—',
      voyageNo: json['vessel_voyage_num']?.toString() ??
          wVoyageMap?['voyage_no']?.toString() ??
          '—',
      partnerName: partnerMap?['company_name']?.toString() ??
          partnerMap?['name']?.toString() ??
          '—',
      warehouseName: warehouseMap?['name']?.toString() ?? '—',
      direction: dir,
      weighedKg: _toDouble(json['total_netweight']),
      plannedKg: _toDouble(json['total_weight']),
      overloadKg: _toDouble(json['overload_weight']),
      deviationWarningKg: _toDouble(json['deviation_warning_weight']),
      updatedAt: VosaFormatters.tryParseDate(json['updated_at']),
    );
  }

  static List<OperationalAlert> _synthesizeAlerts(
    List<ActivePlan> plans,
    Map<String, dynamic> statusMap,
  ) {
    final alerts = <OperationalAlert>[];
    for (final p in plans) {
      if (p.direction != PlanDirection.exportPlan) continue;
      final exceedsOverload = p.overloadKg > 0 && p.weighedKg > p.overloadKg;
      final exceedsWarning = p.deviationWarningKg > 0 &&
          p.weighedKg > (p.plannedKg + p.deviationWarningKg);
      final exceedsPlanned = p.plannedKg > 0 && p.weighedKg > p.plannedKg;
      if (exceedsOverload || exceedsWarning || exceedsPlanned) {
        alerts.add(
          OperationalAlert(
            id: 'overload_${p.id}',
            severity: exceedsOverload || exceedsWarning
                ? AlertSeverity.high
                : AlertSeverity.medium,
            type: AlertType.overload,
            title: 'Cảnh báo vượt tải kế hoạch xuất (${p.orderCode})',
            description:
                'Đã cân ${VosaFormatters.formatKg(p.weighedKg)} / Kế hoạch ${VosaFormatters.formatKg(p.plannedKg)}.',
            referenceCode: p.orderCode,
            warehouseName: p.warehouseName,
            createdAt: p.updatedAt,
          ),
        );
      }
    }

    final rows = statusMap['tableDataBody'] is List
        ? statusMap['tableDataBody'] as List
        : const [];
    for (final item in rows.whereType<Map>()) {
      if (item['is_total'] == true || item['is_subtotal'] == true) continue;
      final ending = _toDouble(item['ending_balance']);
      if (ending < 0) {
        alerts.add(
          OperationalAlert(
            id: 'neg_${item['warehouse_id']}_${item['good_id']}',
            severity: AlertSeverity.high,
            type: AlertType.negativeStock,
            title: 'Tồn kho âm: ${item['good_name'] ?? 'Hàng hóa'}',
            description:
                'Tồn cuối kỳ tại ${item['warehouse_name'] ?? 'Kho'} là ${VosaFormatters.formatKg(ending)}.',
            referenceCode: item['vessel_voyage_no']?.toString() ?? '—',
            warehouseName: item['warehouse_name']?.toString() ?? '—',
            createdAt: DateTime.now(),
          ),
        );
      }
    }
    return alerts;
  }

  static double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '') ?? 0.0;
}

class SpecDashboardDataSource implements DashboardDataSource {
  SpecDashboardDataSource(this._dio);

  final Dio _dio;

  @override
  Future<DashboardData> fetchDashboard(DashboardPeriod period) async {
    try {
      final results = await Future.wait([
        _dio.get<dynamic>(
          '/dashboard/summary',
          queryParameters: {'period': period.apiValue},
        ),
        _dio.get<dynamic>('/dashboard/active-plans'),
        _dio.get<dynamic>('/dashboard/alerts'),
      ]);

      final sumJson = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        results[0].data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      ).data;

      final summary = DashboardSummary(
        totalImportKg: _toDouble(sumJson['total_import_kg']),
        totalExportKg: _toDouble(sumJson['total_export_kg']),
        activeImportPlans: (sumJson['active_import_plans'] as num?)?.toInt() ?? 0,
        activeExportPlans: (sumJson['active_export_plans'] as num?)?.toInt() ?? 0,
        activeVessels: (sumJson['active_vessels'] as num?)?.toInt() ?? 0,
        completedTrucksToday:
            (sumJson['completed_trucks_today'] as num?)?.toInt() ?? 0,
        plannedImportKg: _toDouble(sumJson['planned_import_kg']),
        plannedExportKg: _toDouble(sumJson['planned_export_kg']),
      );

      final plans = ApiEnvelopeParser.parse<List<ActivePlan>>(
        results[1].data,
        (payload) => (payload as List).whereType<Map>().map((raw) {
          final j = Map<String, dynamic>.from(raw);
          return ActivePlan(
            id: (j['id'] as num?)?.toInt() ?? 0,
            orderCode: j['order_code']?.toString() ?? '',
            vesselName: j['vessel_name']?.toString() ?? '',
            voyageNo: j['voyage_no']?.toString() ?? '',
            partnerName: j['partner_name']?.toString() ?? '',
            warehouseName: j['warehouse_name']?.toString() ?? '',
            direction: j['direction']?.toString().toUpperCase() == 'EXPORT'
                ? PlanDirection.exportPlan
                : PlanDirection.importPlan,
            weighedKg: _toDouble(j['weighed_kg']),
            plannedKg: _toDouble(j['planned_kg']),
            updatedAt: VosaFormatters.tryParseDate(j['updated_at']),
          );
        }).toList(),
      ).data;

      final alerts = ApiEnvelopeParser.parse<List<OperationalAlert>>(
        results[2].data,
        (payload) => (payload as List).whereType<Map>().map((raw) {
          final j = Map<String, dynamic>.from(raw);
          return OperationalAlert(
            id: j['id']?.toString() ?? '',
            severity: j['severity']?.toString().toUpperCase() == 'HIGH'
                ? AlertSeverity.high
                : AlertSeverity.medium,
            type: j['type']?.toString().toUpperCase() == 'NEGATIVE_STOCK'
                ? AlertType.negativeStock
                : AlertType.overload,
            title: j['title']?.toString() ?? '',
            description: j['description']?.toString() ?? '',
            referenceCode: j['reference_code']?.toString() ?? '',
            warehouseName: j['warehouse_name']?.toString() ?? '',
            createdAt: VosaFormatters.tryParseDate(j['created_at']),
          );
        }).toList(),
      ).data;

      return DashboardData(summary: summary, activePlans: plans, alerts: alerts);
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '') ?? 0.0;
}

final dashboardDataSourceProvider = Provider<DashboardDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return switch (AppEnv.apiMode) {
    ApiMode.mock => MockDashboardDataSource(),
    ApiMode.legacy => LegacyDashboardDataSource(dio),
    ApiMode.spec => SpecDashboardDataSource(dio),
  };
});

