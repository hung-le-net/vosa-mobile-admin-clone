import 'package:freezed_annotation/freezed_annotation.dart';

part 'dashboard_models.freezed.dart';

enum DashboardPeriod {
  today('Hôm nay', 'today'),
  last7Days('7 ngày qua', '7d'),
  thisMonth('Tháng này', 'month');

  const DashboardPeriod(this.label, this.apiValue);

  final String label;
  final String apiValue;
}

enum PlanDirection {
  importPlan('Nhập'),
  exportPlan('Xuất');

  const PlanDirection(this.label);
  final String label;
}

enum AlertSeverity {
  high('Cao'),
  medium('Trung bình');

  const AlertSeverity(this.label);
  final String label;
}

enum AlertType {
  overload('Vượt tải'),
  planStatus('Trạng thái kế hoạch'),
  negativeStock('Tồn kho âm');

  const AlertType(this.label);
  final String label;
}

@freezed
abstract class DashboardSummary with _$DashboardSummary {
  const factory DashboardSummary({
    required double totalImportKg,
    required double totalExportKg,
    required int activeImportPlans,
    required int activeExportPlans,
    required int activeVessels,
    required int completedTrucksToday,
    @Default(0) double plannedImportKg,
    @Default(0) double plannedExportKg,
  }) = _DashboardSummary;

  const DashboardSummary._();

  int get totalActivePlans => activeImportPlans + activeExportPlans;
}

@freezed
abstract class ActivePlan with _$ActivePlan {
  const factory ActivePlan({
    required int id,
    required String orderCode,
    required String vesselName,
    required String voyageNo,
    required String partnerName,
    required String warehouseName,
    required PlanDirection direction,
    required double weighedKg,
    required double plannedKg,
    @Default(0) double overloadKg,
    @Default(0) double deviationWarningKg,
    DateTime? updatedAt,
  }) = _ActivePlan;

  const ActivePlan._();

  double get progressPercent =>
      plannedKg <= 0 ? 0 : (weighedKg / plannedKg) * 100.0;
}

@freezed
abstract class OperationalAlert with _$OperationalAlert {
  const factory OperationalAlert({
    required String id,
    required AlertSeverity severity,
    required AlertType type,
    required String title,
    required String description,
    required String referenceCode,
    required String warehouseName,
    DateTime? createdAt,
  }) = _OperationalAlert;
}

class DashboardVolumePoint {
  const DashboardVolumePoint({
    required this.date,
    required this.importKg,
    required this.exportKg,
  });

  final DateTime date;
  final double importKg;
  final double exportKg;

  double get importTons => importKg / 1000.0;
  double get exportTons => exportKg / 1000.0;
}

class DashboardData {
  const DashboardData({
    required this.summary,
    required this.activePlans,
    required this.alerts,
    this.volumeSeries = const [],
  });

  final DashboardSummary summary;
  final List<ActivePlan> activePlans;
  final List<OperationalAlert> alerts;
  final List<DashboardVolumePoint> volumeSeries;
}

class PlanStatusRecord {
  const PlanStatusRecord({
    required this.id,
    required this.orderCode,
    required this.state,
    this.warehouseName = '—',
    this.updatedAt,
  });

  final int id;
  final String orderCode;
  final int state;
  final String warehouseName;
  final DateTime? updatedAt;
}

