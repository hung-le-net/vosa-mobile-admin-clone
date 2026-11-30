import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/features/dashboard/presentation/screens/dashboard_screen.dart';
import 'package:vosa_admin/features/reports/inventory/presentation/screens/inventory_report_screen.dart';
import 'package:vosa_admin/features/reports/weighing_slips/presentation/screens/weighing_slips_screen.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  testWidgets('DashboardScreen is strictly read-only (no CUD buttons)', (
    tester,
  ) async {
    await tester.pumpWidget(
      const ProviderScope(
        child: MaterialApp(home: DashboardScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Tổng quan khai thác'), findsOneWidget);
    expect(find.text('Sản lượng Nhập kho'), findsOneWidget);
    expect(find.text('Tàu & Lượt xe'), findsOneWidget);
    await tester.scrollUntilVisible(
      find.text('Cảnh báo vận hành'),
      200,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('Cảnh báo vận hành'), findsOneWidget);
    expect(find.byType(FloatingActionButton), findsNothing);
    expect(find.byIcon(Icons.edit), findsNothing);
    expect(find.byIcon(Icons.delete), findsNothing);
    expect(find.byIcon(Icons.add), findsNothing);
  });

  testWidgets('DashboardScreen renders Grouped BarChart for Last 7 Days and LineChart for This Month', (
    tester,
  ) async {
    await tester.pumpWidget(
      const ProviderScope(
        child: MaterialApp(home: DashboardScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('dashboard_volume_chart_card')), findsNothing);

    await tester.tap(find.text('7 ngày qua'));
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('dashboard_volume_chart_card')), findsOneWidget);
    expect(find.text('Sản lượng 7 ngày qua'), findsOneWidget);
    expect(find.byType(BarChart), findsOneWidget);
    expect(find.byType(LineChart), findsNothing);

    await tester.tap(find.text('Tháng này'));
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('dashboard_volume_chart_card')), findsOneWidget);
    expect(find.text('Sản lượng trong tháng'), findsOneWidget);
    expect(find.byType(LineChart), findsOneWidget);
    expect(find.byType(BarChart), findsNothing);
  });

  testWidgets('InventoryReportScreen highlights negative stock and toggles chart view', (
    tester,
  ) async {
    await tester.pumpWidget(
      const ProviderScope(
        child: MaterialApp(home: InventoryReportScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Báo cáo tồn kho'), findsOneWidget);
    expect(find.byType(FloatingActionButton), findsNothing);

    await tester.tap(find.text('Theo Hàng hóa'));
    await tester.pumpAndSettle();
    expect(find.text('Theo Hàng hóa'), findsOneWidget);

    await tester.scrollUntilVisible(find.text('TỒN ÂM'), 250);
    expect(find.text('TỒN ÂM'), findsOneWidget);
  });

  testWidgets('WeighingSlipsScreen opens read-only detail sheet on tap', (
    tester,
  ) async {
    await tester.pumpWidget(
      const ProviderScope(
        child: MaterialApp(home: WeighingSlipsScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Thống kê phiếu cân'), findsOneWidget);
    expect(find.byType(FloatingActionButton), findsNothing);

    await tester.tap(find.text('PC-2026-1041'));
    await tester.pumpAndSettle();

    expect(find.text('Chi tiết phiếu cân PC-2026-1041'), findsOneWidget);
    expect(find.text('Thông tin hành trình'), findsOneWidget);
    expect(find.text('Thời gian làm hàng'), findsOneWidget);

    await tester.drag(
      find.text('Thông tin hành trình'),
      const Offset(0, -350),
    );
    await tester.pumpAndSettle();
    expect(find.text('Thông tin trọng lượng (Chuẩn VOSA)'), findsOneWidget);
  });
}

