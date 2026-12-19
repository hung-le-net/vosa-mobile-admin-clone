import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/core/widgets/pagination_bar.dart';
import 'package:vosa_admin/features/reports/data/lookups_datasource.dart';
import 'package:vosa_admin/features/reports/inventory/data/inventory_datasource.dart';
import 'package:vosa_admin/features/reports/inventory/domain/inventory_models.dart';
import 'package:vosa_admin/features/reports/inventory/presentation/screens/inventory_report_screen.dart';
import 'package:vosa_admin/features/reports/weighing_slips/data/weighing_slips_datasource.dart';
import 'package:vosa_admin/features/reports/weighing_slips/domain/weighing_slip_models.dart';
import 'package:vosa_admin/features/reports/weighing_slips/presentation/screens/weighing_slips_screen.dart';
import 'package:vosa_admin/features/users/data/users_datasource.dart';
import 'package:vosa_admin/features/users/domain/user_models.dart';
import 'package:vosa_admin/features/users/presentation/screens/user_detail_screen.dart';

class _FakeInventoryDataSource implements InventoryDataSource {
  int fetchCount = 0;

  @override
  Future<InventoryReportData> fetchInventoryReport(
    InventoryFilter filter,
  ) async {
    fetchCount++;
    const raw = InventoryReportData(
      rows: [
        InventoryRow(
          warehouseName: 'Kho A',
          vesselVoyageNo: 'V.01',
          partnerId: 1,
          partnerName: 'Chủ hàng A',
          goodName: 'Lúa mì',
          goodQualityName: 'Loại 1',
          beginningBalance: 10000,
          importWeight: 5000,
          exportWeight: 0,
          adjustment: 0,
          stockTransfer: 0,
          endingBalance: 15000,
        ),
        InventoryRow(
          warehouseName: 'Kho Trống',
          vesselVoyageNo: 'V.02',
          partnerId: 2,
          partnerName: 'Chủ hàng B',
          goodName: 'Ngô hạt',
          goodQualityName: 'Loại 1',
          beginningBalance: 8000,
          importWeight: 0,
          exportWeight: 8000,
          adjustment: 0,
          stockTransfer: 0,
          endingBalance: 0,
        ),
      ],
      grandTotal: InventoryRow(
        warehouseName: 'TỔNG',
        vesselVoyageNo: '',
        partnerName: '',
        goodName: '',
        goodQualityName: '',
        beginningBalance: 18000,
        importWeight: 5000,
        exportWeight: 8000,
        adjustment: 0,
        stockTransfer: 0,
        endingBalance: 15000,
        isTotal: true,
      ),
      byWarehouseChart: [
        InventoryChartPoint(label: 'Kho A', valueKg: 15000),
        InventoryChartPoint(label: 'Kho Trống', valueKg: 0),
      ],
      byProductChart: [
        InventoryChartPoint(label: 'Lúa mì', valueKg: 15000),
        InventoryChartPoint(label: 'Ngô hạt', valueKg: 0),
      ],
    );
    return raw.applyClientFilter(filter);
  }
}

class _FakeLookupsDataSource implements LookupsDataSource {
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

class _FakeWeighingSlipsDataSource implements WeighingSlipsDataSource {
  WeighingSlipFilter? lastFilter;

  @override
  Future<WeighingSlip> fetchSlipDetail(int id) async =>
      throw UnimplementedError();

  @override
  Future<({double totalNetWeightKg, double totalDifferenceKg})?>
      fetchSummaryTotals(WeighingSlipFilter filter) async => null;

  @override
  Future<List<WeighingSlip>?> fetchAllSlips(WeighingSlipFilter filter) async =>
      null;

  @override
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = 20,
    required WeighingSlipFilter filter,
  }) async {
    lastFilter = filter;
    return const WeighingSlipsPageResult(
      items: [
        WeighingSlip(
          id: 1,
          slipNumber: 'PC-001',
          ro: 'RO-01',
          declarationNumber: 'TK-01',
          orderCode: 'LGN-2026-1005',
          vesselName: 'MV VOSA PIONEER',
          voyageNo: 'V.01',
          bargeName: 'HP-1122',
          goodName: 'Bột đá',
          carPlate: '14C-001',
          warehouseName: 'Kho A',
          ownerGoodName: 'Tập đoàn Hòa Phát',
          partnerName: 'Công ty TNHH Nông sản Quảng Ninh',
          inWeightKg: 500,
          outWeightKg: 8,
          grossWeightKg: 492,
          tareWeightKg: 40,
          packagingNum: 20,
          packagingUnitWeightKg: 2,
          netWeightKg: 452,
          deliveredKg: 445,
        ),
      ],
      page: 1,
      totalItems: 41,
      totalPages: 3,
      totalNetWeightKg: 492,
      totalDifferenceKg: 492,
    );
  }
}

class _FakeUsersDataSource implements UsersDataSource {
  ManagedUser user = const ManagedUser(
    id: 2,
    username: 'ceo_user',
    firstName: 'CEO',
    lastName: 'User',
    roleId: 3,
    roleCode: 'ceo',
    roleName: 'Ban Giám đốc',
    isActive: true,
  );
  bool statusCalled = false;

  @override
  Future<ManagedUser> fetchUserDetail(int id) async => user;

  @override
  Future<ManagedUser> setUserStatus(
    int id,
    bool isActive, {
    ManagedUser? currentUser,
  }) async {
    statusCalled = true;
    user = user.copyWith(isActive: isActive);
    return user;
  }

  @override
  Future<ManagedUser> createUser(CreateUserInput input) async => user;

  @override
  Future<void> deleteUser(int id) async {}

  @override
  Future<PagedUsers> fetchUsers({
    required int page,
    int limit = 20,
    UserFilter filter = const UserFilter(),
  }) async =>
      PagedUsers(items: [user], page: 1, totalItems: 1, totalPages: 1);

  @override
  Future<void> resetUserPassword(int id, String newPassword) async {}

  @override
  Future<ManagedUser> updateUser(int id, UpdateUserInput input) async => user;
}

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  testWidgets(
    'InventoryScreen defaults to table view with view icon, toggles non-table panels, updates pie chart without API reload, and shows warehouse/commodity drilldown on chart tap',
    (tester) async {
      final fakeDs = _FakeInventoryDataSource();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            inventoryDataSourceProvider.overrideWithValue(fakeDs),
            lookupsDataSourceProvider.overrideWithValue(_FakeLookupsDataSource()),
          ],
          child: const MaterialApp(home: InventoryReportScreen()),
        ),
      );
      await tester.pumpAndSettle();

      expect(fakeDs.fetchCount, 1);
      // Zero-stock bucket appears initially in PieChart legend
      expect(find.text('Kho Trống'), findsOneWidget);
      // Default is table view -> PaginationBar is visible
      expect(find.byType(PaginationBar), findsOneWidget);

      // Tap warehouse slice legend -> shows commodities in Kho A
      await tester.tap(find.byKey(const ValueKey('inventory_chart_legend_0')));
      await tester.pumpAndSettle();
      expect(find.text('Hàng hóa theo kho: Kho A'), findsOneWidget);
      expect(find.text('Lúa mì'), findsWidgets);
      Navigator.of(tester.element(find.text('Hàng hóa theo kho: Kho A'))).pop();
      await tester.pumpAndSettle();

      // Switch PieChart to By Commodity and tap Lúa mì -> shows warehouses holding Lúa mì
      await tester.tap(find.text('Theo Hàng hóa'));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const ValueKey('inventory_chart_legend_0')));
      await tester.pumpAndSettle();
      expect(find.text('Kho theo hàng hóa: Lúa mì'), findsOneWidget);
      expect(find.text('Kho A'), findsWidgets);
      Navigator.of(tester.element(find.text('Kho theo hàng hóa: Lúa mì'))).pop();
      await tester.pumpAndSettle();

      // Toggle in-stock only -> zero API reloads, updates chart and rows immediately
      await tester.tap(find.text('Chỉ hàng còn tồn'));
      await tester.pumpAndSettle();

      expect(fakeDs.fetchCount, 1);
      expect(find.text('Kho Trống'), findsNothing);

      // Hide non-table components -> search input & chart disappear while table + View icon appear cleanly
      await tester.tap(find.byKey(const ValueKey('inventory_extras_toggle')));
      await tester.pumpAndSettle();
      expect(find.byKey(const ValueKey('inventory_search_input')), findsNothing);
      expect(find.byKey(const ValueKey('inventory_data_grid')), findsOneWidget);
      expect(find.byKey(const ValueKey('inventory_view_row_0')), findsOneWidget);
      final invGrid = tester.widget<DataTable>(
        find.byKey(const ValueKey('inventory_data_grid')),
      );
      expect((invGrid.columns[0].label as Text).data, 'XEM');

      // Chart toggle button is removed; non-table toggle remains
      expect(
        find.byKey(const ValueKey('inventory_chart_toggle')),
        findsNothing,
      );

      // Show non-table components again and turn off in-stock-only so export row is also present
      await tester.tap(find.byKey(const ValueKey('inventory_extras_toggle')));
      await tester.pumpAndSettle();
      expect(find.byKey(const ValueKey('inventory_search_input')), findsOneWidget);
      await tester.tap(find.text('Chỉ hàng còn tồn'));
      await tester.pumpAndSettle();

      // Switch to Card list view -> PaginationBar hides and 3 general group cards (Xuất, Nhập, Tồn) appear
      await tester.tap(find.byKey(const ValueKey('inventory_view_toggle')));
      await tester.pumpAndSettle();
      expect(find.byType(PaginationBar), findsNothing);

      final customScroll = find.byType(CustomScrollView);
      await tester.scrollUntilVisible(
        find.byKey(const ValueKey('inventory_group_export')),
        200,
        scrollable: find
            .descendant(
              of: customScroll,
              matching: find.byType(Scrollable),
            )
            .first,
      );
      expect(find.byKey(const ValueKey('inventory_group_export')), findsOneWidget);
      expect(find.byKey(const ValueKey('inventory_group_import')), findsOneWidget);
      await tester.scrollUntilVisible(
        find.byKey(const ValueKey('inventory_group_stock')),
        200,
        scrollable: find
            .descendant(
              of: customScroll,
              matching: find.byType(Scrollable),
            )
            .first,
      );
      expect(find.byKey(const ValueKey('inventory_group_stock')), findsOneWidget);

      final tile = tester.widget<ExpansionTile>(find.byType(ExpansionTile).first);
      expect(tile.shape, const Border());
      expect(tile.collapsedShape, const Border());

      // Expanding Xuất shows Ngô hạt export lot cleanly
      await tester.ensureVisible(
        find.byKey(const ValueKey('inventory_group_export')),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const ValueKey('inventory_group_export')));
      await tester.pumpAndSettle();
      expect(find.text('Xuất kỳ: 8.000 kg'), findsOneWidget);
    },
  );

  testWidgets(
    'WeighingSlipsScreen defaults to table view with View+WeighTime first, toggles non-table panels, and merges RO/Declaration/Voyage filter',
    (tester) async {
      final fakeSlips = _FakeWeighingSlipsDataSource();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            weighingSlipsDataSourceProvider.overrideWithValue(fakeSlips),
            lookupsDataSourceProvider.overrideWithValue(_FakeLookupsDataSource()),
          ],
          child: const MaterialApp(home: WeighingSlipsScreen()),
        ),
      );
      await tester.pumpAndSettle();

      // Default is table view -> PaginationBar, View icon column, and GIỜ CÂN column right after it
      expect(find.byType(PaginationBar), findsOneWidget);
      final grid = tester.widget<DataTable>(
        find.byKey(const ValueKey('weighing_slips_data_grid')),
      );
      expect((grid.columns[0].label as Text).data, 'XEM');
      expect((grid.columns[1].label as Text).data, 'GIỜ CÂN');
      expect(find.byKey(const ValueKey('weighing_view_slip_1')), findsOneWidget);

      // Hide non-table panels -> search bar hides while table + pagination remain
      await tester.tap(find.byKey(const ValueKey('weighing_extras_toggle')));
      await tester.pumpAndSettle();
      expect(find.byKey(const ValueKey('weighing_search_slip')), findsNothing);
      expect(find.byKey(const ValueKey('weighing_slips_data_grid')), findsOneWidget);

      // Show non-table panels again
      await tester.tap(find.byKey(const ValueKey('weighing_extras_toggle')));
      await tester.pumpAndSettle();
      expect(find.byKey(const ValueKey('weighing_search_slip')), findsOneWidget);

      // Toggle to Card list view -> PaginationBar hides
      await tester.tap(find.byKey(const ValueKey('weighing_view_toggle')));
      await tester.pumpAndSettle();
      expect(find.byType(PaginationBar), findsNothing);

      // Open filter sheet -> single merged field exists instead of 3 separate fields
      await tester.tap(find.byKey(const ValueKey('weighing_filter_btn')));
      await tester.pumpAndSettle();

      final refField = find.byKey(const ValueKey('weighing_filter_reference'));
      expect(refField, findsOneWidget);
      await tester.enterText(refField, 'RO-01');
      await tester.tap(find.text('Áp dụng'));
      await tester.pumpAndSettle();

      expect(fakeSlips.lastFilter?.referenceKeyword, 'RO-01');
    },
  );

  test(
    'LegacyWeighingSlipsDataSource parses ownerGood, partner, vessel-barge, and packaging accurately without fabricating null barge',
    () {
      final importSlip = LegacyWeighingSlipsDataSource.mapLegacySlip({
        'id': 32,
        'slip_number': 'PC-2026-1032',
        'packaging_num': 20,
        'packaging_weight': 2,
        'vessel': null,
        'wBarge': {'id': 2, 'name': 'HP-1122'},
        'wVesselVoyage': {
          'id': 4,
          'voyage_no': 'V.2611D',
          'vessel': {'id': 4, 'name': 'MV VOSA PIONEER'},
        },
        'ownerGood': {
          'id': 4,
          'company_name': 'Công ty CP Thức ăn Chăn nuôi C.P. Việt Nam',
        },
        'partner': {
          'id': 4,
          'company_name': 'Công ty CP Thức ăn Chăn nuôi C.P. Việt Nam',
        },
        'wTransportOrder': {
          'id': 11,
          'order_code': 'LGN-2026-1005',
          'good_direction': '1',
        },
      });

      expect(importSlip.vesselName, 'MV VOSA PIONEER');
      expect(importSlip.bargeName, 'HP-1122');
      expect(importSlip.vesselBargeDisplay, 'MV VOSA PIONEER - HP-1122');
      expect(
        importSlip.ownerGoodName,
        'Công ty CP Thức ăn Chăn nuôi C.P. Việt Nam',
      );
      expect(
        importSlip.partnerName,
        'Công ty CP Thức ăn Chăn nuôi C.P. Việt Nam',
      );
      expect(importSlip.packagingNum, 20);
      expect(importSlip.packagingUnitWeightKg, 2);

      // Export slip with distinct ownerGood vs partner and wBarge == null
      // even though wTransportOrder.wBarges has barges -> must stay null.
      final exportSlip = LegacyWeighingSlipsDataSource.mapLegacySlip({
        'id': 31,
        'slip_number': 'PC-2026-1031',
        'packaging_num': 0,
        'packaging_weight': 0,
        'vessel': null,
        'wBarge': null,
        'wVesselVoyage': {
          'id': 2,
          'voyage_no': 'V.2611B',
          'vessel': {'id': 2, 'name': 'MV OCEAN STAR'},
        },
        'ownerGood': {'id': 5, 'company_name': 'Tập đoàn Hòa Phát'},
        'partner': {
          'id': 8,
          'company_name': 'Công ty TNHH Nông sản Quảng Ninh',
        },
        'wTransportOrder': {
          'id': 6,
          'order_code': 'LGN-2026-1106',
          'good_direction': '2',
          'wBarges': [
            {'id': 1, 'name': 'QN-3218'},
          ],
        },
      });

      expect(exportSlip.direction, 2);
      expect(exportSlip.vesselName, 'MV OCEAN STAR');
      expect(exportSlip.bargeName, isNull);
      expect(exportSlip.vesselBargeDisplay, 'MV OCEAN STAR');
      expect(exportSlip.ownerGoodName, 'Tập đoàn Hòa Phát');
      expect(exportSlip.partnerName, 'Công ty TNHH Nông sản Quảng Ninh');
      expect(exportSlip.packagingNum, 0);
      expect(exportSlip.packagingUnitWeightKg, 0);
    },
  );

  testWidgets(
    'Tapping a weighing slip card opens detail sheet showing vessel-barge, cargo owner, partner, package count and package weight',
    (tester) async {
      final fakeSlips = _FakeWeighingSlipsDataSource();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            weighingSlipsDataSourceProvider.overrideWithValue(fakeSlips),
            lookupsDataSourceProvider.overrideWithValue(_FakeLookupsDataSource()),
          ],
          child: const MaterialApp(home: WeighingSlipsScreen()),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const ValueKey('weighing_view_slip_1')));
      await tester.pumpAndSettle();

      final sheetFinder = find.byType(DraggableScrollableSheet);
      expect(find.text('Tên tàu - sà lan'), findsOneWidget);
      expect(find.text('MV VOSA PIONEER - HP-1122'), findsOneWidget);
      expect(find.text('Chủ hàng'), findsOneWidget);
      expect(find.text('Tập đoàn Hòa Phát'), findsOneWidget);
      expect(find.text('Đối tác'), findsOneWidget);
      expect(find.text('Công ty TNHH Nông sản Quảng Ninh'), findsOneWidget);

      final scrollable = find.descendant(
        of: sheetFinder,
        matching: find.byType(Scrollable),
      );
      await tester.scrollUntilVisible(
        find.text('Số lượng kiện'),
        200,
        scrollable: scrollable,
      );
      await tester.pumpAndSettle();

      expect(find.text('Số lượng kiện'), findsOneWidget);
      expect(
        find.descendant(of: sheetFinder, matching: find.text('20')),
        findsOneWidget,
      );
      expect(find.text('Trọng lượng kiện'), findsOneWidget);
      expect(
        find.descendant(of: sheetFinder, matching: find.text('2 kg')),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'UserDetailScreen confirms and locks/unlocks another user account',
    (tester) async {
      final fakeUsers = _FakeUsersDataSource();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            secureStorageProvider.overrideWithValue(InMemorySecureStorageService()),
            prefsServiceProvider.overrideWithValue(InMemoryPrefsService()),
            biometricServiceProvider.overrideWithValue(
              FakeBiometricService(supported: false),
            ),
            usersDataSourceProvider.overrideWithValue(fakeUsers),
          ],
          child: const MaterialApp(home: UserDetailScreen(userId: 2)),
        ),
      );
      await tester.pumpAndSettle();

      final lockBtn = find.byKey(const ValueKey('user_toggle_lock_button'));
      await tester.scrollUntilVisible(lockBtn, 200);
      await tester.tap(lockBtn);
      await tester.pumpAndSettle();

      expect(find.text('Xác nhận khóa tài khoản ceo_user?'), findsOneWidget);

      // Confirm inside AlertDialog
      await tester.tap(find.widgetWithText(FilledButton, 'Khóa tài khoản'));
      await tester.pumpAndSettle();

      expect(fakeUsers.statusCalled, isTrue);
      expect(fakeUsers.user.isActive, isFalse);
      expect(find.text('Đã khóa'), findsOneWidget);
      expect(find.text('Mở khóa tài khoản'), findsOneWidget);
    },
  );

  testWidgets(
    'WeighingSlipsScreen keeps Total Cargo Weight and Total Variance constant across pages',
    (tester) async {
      final multiPageSlips = _MultiPageWeighingSlipsDataSource();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            weighingSlipsDataSourceProvider.overrideWithValue(multiPageSlips),
            lookupsDataSourceProvider.overrideWithValue(_FakeLookupsDataSource()),
          ],
          child: const MaterialApp(home: WeighingSlipsScreen()),
        ),
      );
      await tester.pumpAndSettle();

      // Page 1 shows grand totals (575,157 tấn & 260.396,74 kg), NOT page-1 sums (360,157 tấn).
      expect(find.text('Trang 1/3'), findsOneWidget);
      expect(find.text('41'), findsOneWidget);
      expect(find.text('575,157 tấn'), findsOneWidget);
      expect(find.text('260.396,74 kg'), findsOneWidget);
      expect(find.text('360,157 tấn'), findsNothing);
      expect(multiPageSlips.summaryCallCount, 1);

      // Navigate Next -> Page 2: totals must stay identical and NOT refetch summary.
      await tester.tap(find.byKey(const ValueKey('pagination_next')));
      await tester.pumpAndSettle();
      expect(find.text('Trang 2/3'), findsOneWidget);
      expect(find.text('PC-PAGE2'), findsWidgets);
      expect(find.text('41'), findsOneWidget);
      expect(find.text('575,157 tấn'), findsOneWidget);
      expect(find.text('260.396,74 kg'), findsOneWidget);
      expect(multiPageSlips.summaryCallCount, 1);

      // Navigate Next -> Page 3: totals must still stay identical.
      await tester.tap(find.byKey(const ValueKey('pagination_next')));
      await tester.pumpAndSettle();
      expect(find.text('Trang 3/3'), findsOneWidget);
      expect(find.text('PC-PAGE3'), findsWidgets);
      expect(find.text('41'), findsOneWidget);
      expect(find.text('575,157 tấn'), findsOneWidget);
      expect(find.text('260.396,74 kg'), findsOneWidget);
      expect(multiPageSlips.summaryCallCount, 1);

      // Filter change invalidates cache and recomputes filtered summary cleanly.
      await tester.enterText(
        find.byKey(const ValueKey('weighing_search_slip')),
        'FILTERED',
      );
      await tester.pump(const Duration(milliseconds: 500));
      await tester.pumpAndSettle();
      expect(find.text('5'), findsOneWidget);
      expect(find.text('50 tấn'), findsOneWidget);
      expect(find.text('1.200 kg'), findsOneWidget);
    },
  );

  testWidgets(
    'WeighingSlipsScreen list view groups slips into Phiếu Nhập and Phiếu Xuất cards and expands child list',
    (tester) async {
      final groupedSlips = _GroupedListWeighingSlipsDataSource();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            weighingSlipsDataSourceProvider.overrideWithValue(groupedSlips),
            lookupsDataSourceProvider.overrideWithValue(_FakeLookupsDataSource()),
          ],
          child: const MaterialApp(home: WeighingSlipsScreen()),
        ),
      );
      await tester.pumpAndSettle();

      // Switch from default table view to grouped list view
      await tester.tap(find.byKey(const ValueKey('weighing_view_toggle')));
      await tester.pumpAndSettle();

      expect(groupedSlips.fetchAllCount, 1);
      final importGroup = find.byKey(const ValueKey('weighing_group_import'));
      final exportGroup = find.byKey(const ValueKey('weighing_group_export'));
      expect(importGroup, findsOneWidget);
      expect(exportGroup, findsOneWidget);

      // Group badges, counts, and sums are shown while child cards are initially collapsed
      expect(find.text('Phiếu Nhập'), findsOneWidget);
      expect(find.text('2 phiếu'), findsOneWidget);
      expect(find.text('30.000 kg'), findsOneWidget);
      expect(find.text('Phiếu Xuất'), findsOneWidget);
      expect(find.text('1 phiếu'), findsOneWidget);
      expect(find.text('12.000 kg'), findsOneWidget);
      expect(find.text('PC-IMP-1'), findsNothing);
      expect(find.text('PC-IMP-2'), findsNothing);
      expect(find.text('PC-EXP-1'), findsNothing);

      // Expand Phiếu Nhập group -> reveals all import cards across pages
      await tester.tap(importGroup);
      await tester.pumpAndSettle();
      expect(find.text('PC-IMP-1'), findsOneWidget);
      expect(find.text('PC-IMP-2'), findsOneWidget);
      expect(find.text('PC-EXP-1'), findsNothing);

      // Tapping a child card inside expanded group opens detail sheet
      await tester.tap(find.text('PC-IMP-2'));
      await tester.pumpAndSettle();
      expect(find.text('Chi tiết phiếu cân'), findsOneWidget);
      Navigator.of(tester.element(find.text('Chi tiết phiếu cân'))).pop();
      await tester.pumpAndSettle();

      // Expand Phiếu Xuất group -> reveals export slip card loaded from later page
      await tester.tap(exportGroup);
      await tester.pumpAndSettle();
      expect(find.text('PC-EXP-1'), findsOneWidget);
    },
  );
}

class _GroupedListWeighingSlipsDataSource implements WeighingSlipsDataSource {
  int fetchAllCount = 0;

  static const _allItems = [
    WeighingSlip(
      id: 101,
      slipNumber: 'PC-IMP-1',
      direction: 1,
      goodName: 'Ngô hạt',
      carPlate: '14C-101',
      warehouseName: 'Kho A',
      netWeightKg: 10000,
      deliveredKg: 9800,
    ),
    WeighingSlip(
      id: 102,
      slipNumber: 'PC-IMP-2',
      direction: 1,
      goodName: 'Lúa mì',
      carPlate: '14C-102',
      warehouseName: 'Kho B',
      netWeightKg: 20000,
      deliveredKg: 19700,
    ),
    WeighingSlip(
      id: 103,
      slipNumber: 'PC-EXP-1',
      direction: 2,
      goodName: 'Viên nén gỗ',
      carPlate: '14C-103',
      warehouseName: 'Kho C',
      netWeightKg: 12000,
      deliveredKg: 12000,
    ),
  ];

  @override
  Future<WeighingSlip> fetchSlipDetail(int id) async =>
      throw UnimplementedError();

  @override
  Future<({double totalNetWeightKg, double totalDifferenceKg})?>
      fetchSummaryTotals(WeighingSlipFilter filter) async =>
          (totalNetWeightKg: 42000.0, totalDifferenceKg: 500.0);

  @override
  Future<List<WeighingSlip>?> fetchAllSlips(WeighingSlipFilter filter) async {
    fetchAllCount++;
    return _allItems;
  }

  @override
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = 20,
    required WeighingSlipFilter filter,
  }) async {
    return WeighingSlipsPageResult(
      items: page == 1 ? [_allItems[0]] : [_allItems[1], _allItems[2]],
      page: page,
      totalItems: 3,
      totalPages: 2,
      totalNetWeightKg: 42000,
      totalDifferenceKg: 500,
      hasAggregateTotals: true,
    );
  }
}

class _MultiPageWeighingSlipsDataSource implements WeighingSlipsDataSource {
  int summaryCallCount = 0;

  @override
  Future<WeighingSlip> fetchSlipDetail(int id) async =>
      throw UnimplementedError();

  @override
  Future<List<WeighingSlip>?> fetchAllSlips(WeighingSlipFilter filter) async =>
      null;

  @override
  Future<({double totalNetWeightKg, double totalDifferenceKg})?>
      fetchSummaryTotals(WeighingSlipFilter filter) async {
    summaryCallCount++;
    if (filter.slipNumber.trim().isNotEmpty) {
      return (totalNetWeightKg: 50000.0, totalDifferenceKg: 1200.0);
    }
    return (totalNetWeightKg: 575157.0, totalDifferenceKg: 260396.74);
  }

  @override
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = 20,
    required WeighingSlipFilter filter,
  }) async {
    if (filter.slipNumber.trim().isNotEmpty) {
      return const WeighingSlipsPageResult(
        items: [
          WeighingSlip(
            id: 99,
            slipNumber: 'PC-FILTERED',
            netWeightKg: 50000,
            deliveredKg: 48800,
          ),
        ],
        page: 1,
        totalItems: 5,
        totalPages: 1,
        totalNetWeightKg: 50000,
        totalDifferenceKg: 1200,
        hasAggregateTotals: true,
      );
    }

    return switch (page) {
      1 => const WeighingSlipsPageResult(
          items: [
            WeighingSlip(
              id: 1,
              slipNumber: 'PC-PAGE1',
              netWeightKg: 360157,
              deliveredKg: 110260.26,
            ),
          ],
          page: 1,
          totalItems: 41,
          totalPages: 3,
          totalNetWeightKg: 360157,
          totalDifferenceKg: 249896.74,
        ),
      2 => const WeighingSlipsPageResult(
          items: [
            WeighingSlip(
              id: 2,
              slipNumber: 'PC-PAGE2',
              netWeightKg: 200000,
              deliveredKg: 190000,
            ),
          ],
          page: 2,
          totalItems: 41,
          totalPages: 3,
          totalNetWeightKg: 200000,
          totalDifferenceKg: 10000,
        ),
      _ => const WeighingSlipsPageResult(
          items: [
            WeighingSlip(
              id: 3,
              slipNumber: 'PC-PAGE3',
              netWeightKg: 15000,
              deliveredKg: 14500,
            ),
          ],
          page: 3,
          totalItems: 41,
          totalPages: 3,
          totalNetWeightKg: 15000,
          totalDifferenceKg: 500,
        ),
    };
  }
}
