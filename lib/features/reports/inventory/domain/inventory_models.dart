import 'package:freezed_annotation/freezed_annotation.dart';

import '../../../../core/config/app_env.dart';

part 'inventory_models.freezed.dart';

enum InventoryChartGroupBy {
  warehouse('Theo Kho', 'warehouse'),
  product('Theo Hàng hóa', 'product');

  const InventoryChartGroupBy(this.label, this.apiValue);
  final String label;
  final String apiValue;
}

@freezed
abstract class InventoryFilter with _$InventoryFilter {
  const factory InventoryFilter({
    required DateTime startDate,
    required DateTime endDate,
    @Default('') String keyword,
    int? warehouseId,
    int? vesselId,
    int? voyageId,
    int? partnerId,
    int? goodId,
    @Default(false) bool onlyInStock,
  }) = _InventoryFilter;

  factory InventoryFilter.initial() {
    final now = DateTime.now();
    return InventoryFilter(
      startDate: now.subtract(const Duration(days: AppEnv.defaultReportDays)),
      endDate: now,
    );
  }
}

/// Subset of [InventoryFilter] sent to the backend `/warehouse-report/warehouse-status` API.
/// Client-side filters ([keyword], [partnerId], [onlyInStock]) are intentionally excluded
/// so toggling them filters in memory without triggering redundant API reloads.
class InventoryServerQuery {
  const InventoryServerQuery({
    required this.startDate,
    required this.endDate,
    this.warehouseId,
    this.vesselId,
    this.voyageId,
    this.goodId,
  });

  factory InventoryServerQuery.fromFilter(InventoryFilter filter) {
    return InventoryServerQuery(
      startDate: filter.startDate,
      endDate: filter.endDate,
      warehouseId: filter.warehouseId,
      vesselId: filter.vesselId,
      voyageId: filter.voyageId,
      goodId: filter.goodId,
    );
  }

  final DateTime startDate;
  final DateTime endDate;
  final int? warehouseId;
  final int? vesselId;
  final int? voyageId;
  final int? goodId;

  InventoryFilter toInventoryFilter() => InventoryFilter(
        startDate: startDate,
        endDate: endDate,
        warehouseId: warehouseId,
        vesselId: vesselId,
        voyageId: voyageId,
        goodId: goodId,
      );

  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      other is InventoryServerQuery &&
          startDate == other.startDate &&
          endDate == other.endDate &&
          warehouseId == other.warehouseId &&
          vesselId == other.vesselId &&
          voyageId == other.voyageId &&
          goodId == other.goodId;

  @override
  int get hashCode => Object.hash(
        startDate,
        endDate,
        warehouseId,
        vesselId,
        voyageId,
        goodId,
      );
}

@freezed
abstract class InventoryChartPoint with _$InventoryChartPoint {
  const factory InventoryChartPoint({
    required String label,
    required double valueKg,
    @Default(false) bool isOtherBucket,
  }) = _InventoryChartPoint;
}

@freezed
abstract class InventoryRow with _$InventoryRow {
  const InventoryRow._();

  const factory InventoryRow({
    required String warehouseName,
    required String vesselVoyageNo,
    int? partnerId,
    required String partnerName,
    required String goodName,
    required String goodQualityName,
    required double beginningBalance,
    required double importWeight,
    required double exportWeight,
    required double adjustment,
    required double stockTransfer,
    required double endingBalance,
    @Default(false) bool isSubtotal,
    @Default(false) bool isTotal,
  }) = _InventoryRow;

  bool get isNegative => endingBalance < 0;
}

class InventoryReportData {
  const InventoryReportData({
    required this.rows,
    required this.grandTotal,
    required this.byWarehouseChart,
    required this.byProductChart,
    this.templateCode = 'BC-VOSA-07D',
  });

  final List<InventoryRow> rows;
  final InventoryRow? grandTotal;
  final List<InventoryChartPoint> byWarehouseChart;
  final List<InventoryChartPoint> byProductChart;
  final String templateCode;

  /// Applies client-side filters ([onlyInStock], [partnerId], [keyword])
  /// and recomputes [byWarehouseChart], [byProductChart], and [grandTotal]
  /// so the pie chart and summary stay synchronized with the filtered rows.
  InventoryReportData applyClientFilter(InventoryFilter filter) {
    final kw = filter.keyword.trim().toLowerCase();
    final hasClientFilter =
        filter.onlyInStock || filter.partnerId != null || kw.isNotEmpty;
    if (!hasClientFilter) return this;

    final filteredRows = <InventoryRow>[];
    for (final row in rows) {
      if (filter.onlyInStock && row.endingBalance == 0) continue;
      if (filter.partnerId != null &&
          row.partnerId != null &&
          row.partnerId != filter.partnerId) {
        continue;
      }
      if (kw.isNotEmpty) {
        final matches = row.goodName.toLowerCase().contains(kw) ||
            row.goodQualityName.toLowerCase().contains(kw) ||
            row.warehouseName.toLowerCase().contains(kw) ||
            row.vesselVoyageNo.toLowerCase().contains(kw) ||
            row.partnerName.toLowerCase().contains(kw);
        if (!matches) continue;
      }
      filteredRows.add(row);
    }

    final warehouseSums = <String, double>{};
    final productSums = <String, double>{};
    double openingSum = 0;
    double importSum = 0;
    double exportSum = 0;
    double adjustmentSum = 0;
    double transferSum = 0;
    double endingSum = 0;

    for (final row in filteredRows) {
      warehouseSums[row.warehouseName] =
          (warehouseSums[row.warehouseName] ?? 0) + row.endingBalance;
      productSums[row.goodName] =
          (productSums[row.goodName] ?? 0) + row.endingBalance;
      openingSum += row.beginningBalance;
      importSum += row.importWeight;
      exportSum += row.exportWeight;
      adjustmentSum += row.adjustment;
      transferSum += row.stockTransfer;
      endingSum += row.endingBalance;
    }

    List<InventoryChartPoint> buildPoints(Map<String, double> sums) {
      final raw = sums.entries
          .where((e) => !filter.onlyInStock || e.value != 0)
          .map((e) => InventoryChartPoint(label: e.key, valueKg: e.value))
          .toList();
      return top5WithOther(raw);
    }

    final nextGrandTotal = grandTotal == null
        ? null
        : grandTotal!.copyWith(
            beginningBalance: openingSum,
            importWeight: importSum,
            exportWeight: exportSum,
            adjustment: adjustmentSum,
            stockTransfer: transferSum,
            endingBalance: endingSum,
          );

    return InventoryReportData(
      rows: filteredRows,
      grandTotal: nextGrandTotal,
      byWarehouseChart: buildPoints(warehouseSums),
      byProductChart: buildPoints(productSums),
      templateCode: templateCode,
    );
  }

  /// Top 5 ranked entries + "Khác" bucket per SPEC F4.1.
  static List<InventoryChartPoint> top5WithOther(
    List<InventoryChartPoint> raw,
  ) {
    final sorted = [...raw]
      ..sort((a, b) => b.valueKg.abs().compareTo(a.valueKg.abs()));
    if (sorted.length <= 5) return sorted;
    final top5 = sorted.take(5).toList();
    final otherSum = sorted.skip(5).fold<double>(0, (s, e) => s + e.valueKg);
    return [
      ...top5,
      InventoryChartPoint(
        label: 'Khác',
        valueKg: otherSum,
        isOtherBucket: true,
      ),
    ];
  }
}

