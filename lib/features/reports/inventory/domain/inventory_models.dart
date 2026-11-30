import 'package:freezed_annotation/freezed_annotation.dart';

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
      startDate: now.subtract(const Duration(days: 30)),
      endDate: now,
    );
  }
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

