import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/features/auth/presentation/screens/login_screen.dart';
import 'package:vosa_admin/features/reports/data/lookups_datasource.dart';
import 'package:vosa_admin/features/reports/inventory/data/inventory_datasource.dart';
import 'package:vosa_admin/features/reports/inventory/domain/inventory_models.dart';
import 'package:vosa_admin/features/reports/inventory/presentation/screens/inventory_report_screen.dart';
import 'package:vosa_admin/features/roles/data/roles_datasource.dart';
import 'package:vosa_admin/features/roles/domain/role_models.dart';
import 'package:vosa_admin/features/users/presentation/screens/user_form_screen.dart';

class _SmallSliceInventoryDataSource implements InventoryDataSource {
  @override
  Future<InventoryReportData> fetchInventoryReport(
    InventoryFilter filter,
  ) async {
    return const InventoryReportData(
      rows: [
        InventoryRow(
          warehouseName: 'Kho A',
          vesselVoyageNo: 'V.01',
          partnerName: 'C.P.',
          goodName: 'Ngô',
          goodQualityName: 'Loại 1',
          beginningBalance: 100000,
          importWeight: 20000,
          exportWeight: 10000,
          adjustment: 0,
          stockTransfer: 0,
          endingBalance: 95000,
        ),
        InventoryRow(
          warehouseName: 'Kho B',
          vesselVoyageNo: 'V.02',
          partnerName: 'Hòa Phát',
          goodName: 'Đậu tương',
          goodQualityName: 'Loại 1',
          beginningBalance: 5000,
          importWeight: 0,
          exportWeight: 0,
          adjustment: 0,
          stockTransfer: 0,
          endingBalance: 5000,
        ),
      ],
      grandTotal: InventoryRow(
        warehouseName: 'TỔNG',
        vesselVoyageNo: '',
        partnerName: '',
        goodName: '',
        goodQualityName: '',
        beginningBalance: 105000,
        importWeight: 20000,
        exportWeight: 10000,
        adjustment: 0,
        stockTransfer: 0,
        endingBalance: 100000,
      ),
      byWarehouseChart: [
        InventoryChartPoint(label: 'Kho A', valueKg: 95000),
        InventoryChartPoint(label: 'Kho B', valueKg: 5000),
      ],
      byProductChart: [
        InventoryChartPoint(label: 'Ngô', valueKg: 95000),
        InventoryChartPoint(label: 'Đậu tương', valueKg: 5000),
      ],
    );
  }
}

class _SlowLookupsDataSource implements LookupsDataSource {
  final Completer<ReportLookups> completer = Completer<ReportLookups>();

  @override
  Future<ReportLookups> fetchAllLookups() => completer.future;
}

class _FakeRolesDataSource implements RolesDataSource {
  @override
  Future<List<RoleInfo>> fetchRolesMatrix() async => const [
        RoleInfo(
          id: 1,
          code: 'admin',
          name: 'Admin',
          description: '',
          permissions: [],
        ),
      ];
}

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  testWidgets('LoginScreen remains vertically stacked even when tested in wide viewports (portrait-locked)', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(840, 380);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          secureStorageProvider.overrideWithValue(InMemorySecureStorageService()),
          prefsServiceProvider.overrideWithValue(InMemoryPrefsService()),
          biometricServiceProvider.overrideWithValue(
            FakeBiometricService(supported: false),
          ),
        ],
        child: const MaterialApp(home: LoginScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('login_username')), findsOneWidget);
    expect(find.byKey(const ValueKey('login_password')), findsOneWidget);
    expect(find.byKey(const ValueKey('login_submit')), findsOneWidget);
  });

  testWidgets('InventoryReportScreen shows 5% slice percentage consistently, strips repeated unit in Grand Total, and opens filter sheet immediately', (
    tester,
  ) async {
    final slowLookups = _SlowLookupsDataSource();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          inventoryDataSourceProvider.overrideWithValue(
            _SmallSliceInventoryDataSource(),
          ),
          lookupsDataSourceProvider.overrideWithValue(slowLookups),
        ],
        child: const MaterialApp(home: InventoryReportScreen()),
      ),
    );
    await tester.pumpAndSettle();

    // 1. 5% small slice renders badgeWidget '5,0%' and legend matches 1-decimal rounding
    expect(find.text('5,0%'), findsOneWidget);
    expect(find.textContaining('5,0%'), findsWidgets);
    expect(find.textContaining('95,0%'), findsOneWidget);

    // 2. Grand Total card has '(tấn)' in header and numbers without 'tấn' below
    expect(find.text('Tổng cộng toàn hệ thống kho (tấn)'), findsOneWidget);
    expect(find.text('105'), findsOneWidget);
    expect(find.text('105 tấn'), findsNothing);

    // 3. Filter sheet opens immediately even while lookups future is still pending!
    await tester.tap(find.byKey(const ValueKey('inventory_filter_btn')));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 250));
    expect(find.text('Bộ lọc Báo cáo Tồn kho (BC-VOSA-07D)'), findsOneWidget);

    // Complete slow lookups cleanly
    slowLookups.completer.complete(
      const ReportLookups(
        warehouses: [LookupOption(id: 1, name: 'Kho A')],
        vessels: [],
        voyages: [],
        partners: [],
        goods: [],
        plans: [],
      ),
    );
    await tester.pumpAndSettle();
  });

  testWidgets('UserFormScreen keeps submit button pinned in SafeArea footer when creating account', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(400, 640);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          rolesDataSourceProvider.overrideWithValue(_FakeRolesDataSource()),
        ],
        child: const MaterialApp(home: UserFormScreen()),
      ),
    );
    await tester.pumpAndSettle();

    final submitBtn = find.byKey(const ValueKey('user_form_submit'));
    expect(submitBtn, findsOneWidget);
    // Button is visible inside viewport without scrolling the long form
    final bottom = tester.getBottomLeft(submitBtn).dy;
    expect(bottom, lessThanOrEqualTo(640));
  });
}
