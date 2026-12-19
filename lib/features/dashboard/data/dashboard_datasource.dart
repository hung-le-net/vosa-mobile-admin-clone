import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../../../core/network/shared_snapshot_cache.dart';
import '../../../core/utils/formatters.dart';
import '../domain/dashboard_models.dart';

abstract class DashboardDataSource {
  Future<DashboardData> fetchDashboard(DashboardPeriod period);
}

class LegacyDashboardDataSource implements DashboardDataSource {
  LegacyDashboardDataSource(this._dio);

  final Dio _dio;

  @override
  Future<DashboardData> fetchDashboard(DashboardPeriod period) async {
    try {
      final cache = SharedSnapshotCache.forDio(_dio);
      final range = _periodRange(period);
      final summaryFuture = cache.fetchWarehouseSummary(_dio);
      final plansFuture = cache.fetchActivePlans(_dio);
      final slipsFuture = _dio.post<dynamic>(
        '/warehouse-weighing-slip/search',
        data: {
          'pagination': {'page': 1, 'per_page': 50},
          'time_range': [
            VosaFormatters.formatApiMinute(range.$1),
            VosaFormatters.formatApiMinute(range.$2),
          ],
        },
      );

      final responses = await Future.wait([
        summaryFuture,
        plansFuture,
        slipsFuture,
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
              .map((m) => mapLegacyPlan(Map<String, dynamic>.from(m)))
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
        limit: 50,
      );
      final allSlips = <dynamic>[...slipsParsed.data];

      final trucksCount =
          slipsParsed.meta?.totalItems ?? allSlips.length;

      final uniqueVessels = plans
          .map((p) => p.vesselName)
          .where((n) => n.isNotEmpty && n != '—')
          .toSet()
          .length;

      final aggregated = _aggregateSlipsVolume(
        period: period,
        range: range,
        rawSlips: allSlips,
        plans: plans,
      );

      final summary = DashboardSummary(
        totalImportKg: aggregated.totalImportKg,
        totalExportKg: aggregated.totalExportKg,
        activeImportPlans:
            (dashMap['numberOfImportTransportOrder'] as num?)?.toInt() ?? 0,
        activeExportPlans:
            (dashMap['numberOfExportTransportOrder'] as num?)?.toInt() ?? 0,
        activeVessels: uniqueVessels,
        completedTrucksToday: trucksCount,
        plannedImportKg: _toDouble(dashMap['totalWeightImport']),
        plannedExportKg: _toDouble(dashMap['totalWeightExport']),
      );

      // Negative-stock alerts are populated asynchronously in the background by
      // InAppNotificationController so Dashboard never blocks on the heavy
      // `/warehouse-report/warehouse-status` report query.
      final alerts = synthesizeAlerts(plans, const <String, dynamic>{});
      return DashboardData(
        summary: summary,
        activePlans: plans,
        alerts: alerts,
        volumeSeries: aggregated.series,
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

  static ({
    double totalImportKg,
    double totalExportKg,
    List<DashboardVolumePoint> series,
  }) _aggregateSlipsVolume({
    required DashboardPeriod period,
    required (DateTime, DateTime) range,
    required List<dynamic> rawSlips,
    required List<ActivePlan> plans,
  }) {
    final startDay = DateTime(range.$1.year, range.$1.month, range.$1.day);
    final endDay = DateTime(range.$2.year, range.$2.month, range.$2.day);
    final dayCount = endDay.difference(startDay).inDays + 1;
    if (dayCount <= 0) {
      return (totalImportKg: 0.0, totalExportKg: 0.0, series: const []);
    }

    final buckets = <DateTime, ({double importKg, double exportKg})>{
      for (var i = 0; i < dayCount; i++)
        startDay.add(Duration(days: i)): (importKg: 0.0, exportKg: 0.0),
    };
    final planDirections = <int, PlanDirection>{
      for (final p in plans) p.id: p.direction,
    };

    var totalImport = 0.0;
    var totalExport = 0.0;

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

      if (isExport) {
        totalExport += weightKg;
        buckets[dayKey] = (
          importKg: current.importKg,
          exportKg: current.exportKg + weightKg,
        );
      } else {
        totalImport += weightKg;
        buckets[dayKey] = (
          importKg: current.importKg + weightKg,
          exportKg: current.exportKg,
        );
      }
    }

    final series = period == DashboardPeriod.today
        ? const <DashboardVolumePoint>[]
        : buckets.entries
            .map(
              (e) => DashboardVolumePoint(
                date: e.key,
                importKg: e.value.importKg,
                exportKg: e.value.exportKg,
              ),
            )
            .toList();

    return (
      totalImportKg: totalImport,
      totalExportKg: totalExport,
      series: series,
    );
  }

  static ActivePlan mapLegacyPlan(Map<String, dynamic> json) {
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
      updatedAt: VosaFormatters.tryParseDate(json['updated_at']) ??
          VosaFormatters.tryParseDate(json['created_at']),
    );
  }

  static PlanStatusRecord? mapPlanStatusRecord(Map<String, dynamic> json) {
    final id = (json['id'] as num?)?.toInt();
    final state = (json['state'] as num?)?.toInt();
    if (id == null || id <= 0 || state == null) return null;
    final warehouseMap =
        json['warehouse'] is Map ? json['warehouse'] as Map : null;
    return PlanStatusRecord(
      id: id,
      orderCode: json['order_code']?.toString() ?? '#$id',
      state: state,
      warehouseName: warehouseMap?['name']?.toString() ?? '—',
      updatedAt: VosaFormatters.tryParseDate(json['updated_at']) ??
          VosaFormatters.tryParseDate(json['created_at']),
    );
  }

  static List<OperationalAlert> synthesizeAlerts(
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
            createdAt: p.updatedAt ?? DateTime.now(),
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

final dashboardDataSourceProvider = Provider<DashboardDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return LegacyDashboardDataSource(dio);
});

