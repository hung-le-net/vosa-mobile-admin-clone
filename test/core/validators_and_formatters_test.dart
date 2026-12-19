import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/core/utils/formatters.dart';
import 'package:vosa_admin/core/utils/validators.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  group('VosaValidators', () {
    test('validates username rules (4-30 chars, no spaces/accents)', () {
      expect(VosaValidators.username('ab'), isNotNull);
      expect(VosaValidators.username('user name'), isNotNull);
      expect(VosaValidators.username('nguyễn_văn'), isNotNull);
      expect(VosaValidators.username('admin_qn.01'), isNull);
    });

    test('enforces synchronized 8-char minimum on login and strong passwords', () {
      expect(VosaValidators.loginPassword('1234567'), isNotNull);
      expect(VosaValidators.loginPassword('12345678'), isNull);
      expect(VosaValidators.strongPassword('short1!'), isNotNull);
      expect(VosaValidators.strongPassword('lowercase1!'), isNotNull);
      expect(VosaValidators.strongPassword('UPPERCASE1!'), isNotNull);
      expect(VosaValidators.strongPassword('NoDigits!!'), isNotNull);
      expect(VosaValidators.strongPassword('NoSpecial123'), isNotNull);
      expect(VosaValidators.strongPassword(r'Vosa@2026'), isNull);
    });

    test('validates 180-day report date range limit', () {
      final end = DateTime(2026, 11, 20);
      final okStart = end.subtract(const Duration(days: 30));
      final tooLongStart = end.subtract(const Duration(days: 181));

      expect(VosaValidators.validateReportRange(okStart, end), isNull);
      expect(VosaValidators.validateReportRange(tooLongStart, end), isNotNull);
      expect(
        VosaValidators.validateReportRange(end, okStart),
        isNotNull,
      );
    });
  });

  group('VosaFormatters & VOSA Formulas', () {
    test('computes VOSA plan progress and weighing slip formulas accurately', () {
      expect(VosaFormatters.computePlanProgressPercent(1500, 2000), 75.0);
      expect(VosaFormatters.computePlanProgressPercent(500, 0), 0.0);

      final total = VosaFormatters.computeGrossFromTareAndLoaded(
        loadedPlusTareKg: 42500,
        tareKg: 14200,
      );
      expect(total, 28300);

      final pkgTare = VosaFormatters.computePackagingTareKg(
        packageCount: 20,
        packageUnitWeightKg: 2,
      );
      expect(pkgTare, 40);

      final net = VosaFormatters.computeNetWeightKg(
        totalWeightKg: total,
        packagingTareKg: pkgTare,
      );
      expect(net, 28260);

      final diff = VosaFormatters.computeDeliveryDifferenceKg(
        netWeightKg: net,
        deliveredKg: 28080,
      );
      expect(diff, 180);
    });

    test('computes handling duration in minutes', () {
      final dateIn = DateTime(2026, 11, 20, 8, 15);
      final dateOut = DateTime(2026, 11, 20, 8, 42);
      expect(VosaFormatters.computeHandlingMinutes(dateIn, dateOut), 27);
      expect(VosaFormatters.formatDurationMinutes(75), '1 giờ 15 phút');
    });

    test('formats legacy Carbon minute datetime string', () {
      final dt = DateTime(2026, 11, 20, 9, 5);
      expect(VosaFormatters.formatApiMinute(dt), '2026-11-20 09:05');
    });

    test('uses unified vi_VN dot-thousands and comma-decimals across weights, percentages, and chart axis', () {
      expect(VosaFormatters.formatKg(645046), '645.046 kg');
      expect(VosaFormatters.formatKg(249896.74), '249.896,74 kg');
      expect(VosaFormatters.formatTonsFromKg(360157, withUnit: true), '360,157 tấn');
      expect(VosaFormatters.formatPercent(902.1), '902,1%');
      expect(VosaFormatters.formatPercent(32488.5), '32.488,5%');
      expect(VosaFormatters.formatPercent(75, decimals: 0), '75%');
      expect(VosaFormatters.formatCompactTonsAxis(1500), '1,5k');
      expect(VosaFormatters.formatCompactTonsAxis(2.5), '2,5');
    });
  });
}

