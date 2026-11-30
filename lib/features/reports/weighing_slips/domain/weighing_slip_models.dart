import 'package:freezed_annotation/freezed_annotation.dart';

import '../../../../core/utils/formatters.dart';

part 'weighing_slip_models.freezed.dart';

enum SlipInputMode {
  weighed('Qua cân'),
  manual('Không qua cân');

  const SlipInputMode(this.label);
  final String label;
}

@freezed
abstract class WeighingSlipFilter with _$WeighingSlipFilter {
  const factory WeighingSlipFilter({
    @Default('') String slipNumber,
    int? planId,
    int? warehouseId,
    int? goodId,
    int? partnerId,
    int? direction, // 1 = Nhập, 2 = Xuất
    int? inputMode, // 1 = Qua cân, 2 = Không qua cân
    required DateTime startDate,
    required DateTime endDate,
  }) = _WeighingSlipFilter;

  factory WeighingSlipFilter.initial() {
    final now = DateTime.now();
    return WeighingSlipFilter(
      startDate: now.subtract(const Duration(days: 30)),
      endDate: now,
    );
  }
}

@freezed
abstract class WeighingSlip with _$WeighingSlip {
  const WeighingSlip._();

  const factory WeighingSlip({
    required int id,
    required String slipNumber,
    String? ro,
    String? bol,
    String? declarationNumber,
    String? orderCode,
    String? vesselName,
    String? voyageNo,
    String? bargeName,
    String? weighingStationName,
    String? carPlate,
    String? sealNumber,
    String? driverName,
    String? warehouseName,
    String? partnerName,
    String? goodName,
    String? goodQualityName,
    @Default(1) int direction, // 1 = Nhập, 2 = Xuất
    @Default(1) int inputMode, // 1 = Qua cân, 2 = Không qua cân
    DateTime? dateIn,
    DateTime? dateOut,
    DateTime? weighingDate,
    @Default(0) double grossWeightKg,
    @Default(0) double tareWeightKg,
    @Default(0) double packagingNum,
    @Default(0) double packagingUnitWeightKg,
    @Default(0) double netWeightKg,
    @Default(0) double deliveredKg,
    double? serverTotalWeightKg,
    double? serverPackagingTareKg,
    double? serverDifferenceKg,
  }) = _WeighingSlip;

  bool get isImport => direction == 1;
  bool get isWeighed => inputMode == 1;

  int? get handlingMinutes =>
      VosaFormatters.computeHandlingMinutes(dateIn, dateOut);

  double get totalWeightKg =>
      serverTotalWeightKg ??
      VosaFormatters.computeGrossFromTareAndLoaded(
        loadedPlusTareKg: grossWeightKg,
        tareKg: tareWeightKg,
      );

  double get packagingTareKg =>
      serverPackagingTareKg ??
      VosaFormatters.computePackagingTareKg(
        packageCount: packagingNum,
        packageUnitWeightKg: packagingUnitWeightKg,
      );

  double get differenceKg =>
      serverDifferenceKg ??
      VosaFormatters.computeDeliveryDifferenceKg(
        netWeightKg: netWeightKg,
        deliveredKg: deliveredKg,
      );
}

class WeighingSlipsPageResult {
  const WeighingSlipsPageResult({
    required this.items,
    required this.page,
    required this.totalItems,
    required this.totalPages,
    required this.totalNetWeightKg,
    required this.totalDifferenceKg,
  });

  final List<WeighingSlip> items;
  final int page;
  final int totalItems;
  final int totalPages;
  final double totalNetWeightKg;
  final double totalDifferenceKg;

  bool get hasMore => page < totalPages;
}

