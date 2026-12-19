import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/core/security/screen_security_service.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/features/account/presentation/screens/change_password_screen.dart';
import 'package:vosa_admin/features/reports/data/lookups_datasource.dart';
import 'package:vosa_admin/features/reports/inventory/data/inventory_datasource.dart';
import 'package:vosa_admin/features/reports/inventory/domain/inventory_models.dart';
import 'package:vosa_admin/features/reports/inventory/presentation/screens/inventory_report_screen.dart';

class _ManyRowsInventoryDataSource implements InventoryDataSource {
  @override
  Future<InventoryReportData> fetchInventoryReport(InventoryFilter filter) async {
    final rows = List.generate(
      14,
      (i) => InventoryRow(
        warehouseName: 'Kho ${i + 1}',
        vesselVoyageNo: 'V-${i + 1}',
        partnerName: 'Đối tác',
        goodName: 'Hàng hóa ${i + 1}',
        goodQualityName: 'Loại A',
        beginningBalance: 1000,
        importWeight: 2000 + i * 100,
        exportWeight: 500,
        adjustment: 0,
        stockTransfer: 0,
        endingBalance: 2500 + i * 100,
      ),
    );
    return InventoryReportData(rows: rows, grandTotal: null, byWarehouseChart: [], byProductChart: []);
  }
}

class _NoopLookupsDataSource implements LookupsDataSource {
  @override
  Future<ReportLookups> fetchAllLookups() async => const ReportLookups(
        warehouses: [],
        vessels: [],
        voyages: [],
        partners: [],
        goods: [],
        plans: [],
      );
}

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  test('ScreenSecurityService protects sensitive auth/password routes only', () {
    expect(ScreenSecurityService.isSensitiveRoute('/login'), isTrue);
    expect(ScreenSecurityService.isSensitiveRoute('/lock'), isTrue);
    expect(ScreenSecurityService.isSensitiveRoute('/splash'), isTrue);
    expect(
      ScreenSecurityService.isSensitiveRoute('/account/change-password'),
      isTrue,
    );
    expect(ScreenSecurityService.isSensitiveRoute('/dashboard'), isFalse);
    expect(
      ScreenSecurityService.isSensitiveRoute('/reports/inventory'),
      isFalse,
    );
    expect(
      ScreenSecurityService.isSensitiveRoute('/reports/weighing-slips'),
      isFalse,
    );
  });

  testWidgets('ChangePasswordScreen pins submit button inside SafeArea bottom bar', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 640);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          secureStorageProvider.overrideWithValue(InMemorySecureStorageService()),
          prefsServiceProvider.overrideWithValue(InMemoryPrefsService()),
        ],
        child: const MaterialApp(home: ChangePasswordScreen()),
      ),
    );
    await tester.pumpAndSettle();

    final scaffold = tester.widget<Scaffold>(find.byType(Scaffold));
    expect(scaffold.bottomNavigationBar, isNotNull);
    expect(find.byType(FilledButton), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('Inventory group card shows initial 10 items and expands via Show more', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          inventoryDataSourceProvider.overrideWithValue(
            _ManyRowsInventoryDataSource(),
          ),
          lookupsDataSourceProvider.overrideWithValue(_NoopLookupsDataSource()),
        ],
        child: const MaterialApp(home: InventoryReportScreen()),
      ),
    );
    await tester.pumpAndSettle();

    final customScroll = find.byType(CustomScrollView);
    await tester.scrollUntilVisible(
      find.byKey(const ValueKey('inventory_group_import')),
      200,
      scrollable: find
          .descendant(of: customScroll, matching: find.byType(Scrollable))
          .first,
    );
    await tester.tap(find.byKey(const ValueKey('inventory_group_import')));
    await tester.pumpAndSettle();

    expect(find.text('Hàng hóa 1 (Loại A)'), findsOneWidget);
    expect(find.text('Hàng hóa 10 (Loại A)'), findsOneWidget);
    expect(find.text('Hàng hóa 11 (Loại A)'), findsNothing);
    expect(find.text('Xem thêm (4 dòng)'), findsOneWidget);

    await tester.tap(find.text('Xem thêm (4 dòng)'));
    await tester.pumpAndSettle();

    expect(find.text('Hàng hóa 14 (Loại A)'), findsOneWidget);
    expect(find.text('Thu gọn bớt'), findsOneWidget);
  });
}

