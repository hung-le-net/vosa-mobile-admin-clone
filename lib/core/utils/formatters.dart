import 'package:intl/intl.dart';

class VosaFormatters {
  VosaFormatters._();

  static final NumberFormat _weightFormat = NumberFormat('#,##0.###', 'vi_VN');
  static final NumberFormat _intFormat = NumberFormat('#,##0', 'vi_VN');
  static final NumberFormat _percentFormat = NumberFormat('#,##0.0', 'vi_VN');
  static final NumberFormat _compactDecimalFormat =
      NumberFormat('#,##0.#', 'vi_VN');
  static final DateFormat _displayDateTime = DateFormat('dd/MM/yyyy HH:mm');
  static final DateFormat _displayDate = DateFormat('dd/MM/yyyy');
  static final DateFormat _apiMinuteDateTime = DateFormat('yyyy-MM-dd HH:mm');
  static final DateFormat _apiDateOnly = DateFormat('yyyy-MM-dd');

  static String formatKg(num? value, {bool withUnit = true, String unit = 'kg'}) {
    final v = value ?? 0;
    final formatted = _weightFormat.format(v);
    return withUnit ? '$formatted $unit' : formatted;
  }

  static String formatTonsFromKg(num? kg, {bool withUnit = true, String unit = 'tấn'}) {
    final tons = (kg ?? 0) / 1000.0;
    final formatted = _weightFormat.format(tons);
    return withUnit ? '$formatted $unit' : formatted;
  }

  static String formatInt(num? value) => _intFormat.format(value ?? 0);

  static String formatPercent(num value, {int decimals = 1}) => decimals == 0
      ? '${_intFormat.format(value.round())}%'
      : '${_percentFormat.format(value)}%';

  static String formatCompactTonsAxis(double tons) {
    if (tons == 0) return '0';
    if (tons >= 1000) {
      final k = tons / 1000.0;
      return k % 1 == 0
          ? '${_intFormat.format(k.toInt())}k'
          : '${_compactDecimalFormat.format(k)}k';
    }
    if (tons >= 10 || tons % 1 == 0) return _intFormat.format(tons.round());
    return _compactDecimalFormat.format(tons);
  }

  static String formatDateTime(DateTime? dt) =>
      dt == null ? '—' : _displayDateTime.format(dt.toLocal());

  static String formatDate(DateTime? dt) =>
      dt == null ? '—' : _displayDate.format(dt.toLocal());

  static String formatApiMinute(DateTime dt) => _apiMinuteDateTime.format(dt);

  static String formatApiDate(DateTime dt) => _apiDateOnly.format(dt);

  static DateTime? tryParseDate(dynamic raw) {
    if (raw == null) return null;
    if (raw is DateTime) return raw;
    final s = raw.toString().trim();
    if (s.isEmpty) return null;
    return DateTime.tryParse(s) ?? _tryParseLegacyFormat(s);
  }

  static DateTime? _tryParseLegacyFormat(String s) {
    try {
      return _apiMinuteDateTime.parse(s);
    } catch (_) {
      return null;
    }
  }

  /// VOSA Spec F4.2: Handling duration in minutes = date_out - date_in.
  static int? computeHandlingMinutes(DateTime? dateIn, DateTime? dateOut) {
    if (dateIn == null || dateOut == null) return null;
    final diff = dateOut.difference(dateIn).inMinutes;
    return diff < 0 ? 0 : diff;
  }

  static String formatDurationMinutes(
    int? minutes, {
    String minutesUnit = 'phút',
    String hoursUnit = 'giờ',
  }) {
    if (minutes == null) return '—';
    if (minutes < 60) return '$minutes $minutesUnit';
    final hours = minutes ~/ 60;
    final rem = minutes % 60;
    return rem == 0
        ? '$hours $hoursUnit'
        : '$hours $hoursUnit $rem $minutesUnit';
  }

  /// VOSA Spec F3.2: Progress (%) = (totalWeighedKg / totalPlannedKg) * 100
  static double computePlanProgressPercent(num weighedKg, num plannedKg) {
    if (plannedKg <= 0) return 0;
    return (weighedKg / plannedKg) * 100.0;
  }

  /// VOSA Spec F4.2 weight formulas (used only if server omits derived values).
  static double computeGrossFromTareAndLoaded({
    required double loadedPlusTareKg,
    required double tareKg,
  }) => loadedPlusTareKg - tareKg;

  static double computePackagingTareKg({
    required double packageCount,
    required double packageUnitWeightKg,
  }) => packageCount * packageUnitWeightKg;

  static double computeNetWeightKg({
    required double totalWeightKg,
    required double packagingTareKg,
  }) => totalWeightKg - packagingTareKg;

  static double computeDeliveryDifferenceKg({
    required double netWeightKg,
    required double deliveredKg,
  }) => netWeightKg - deliveredKg;
}

