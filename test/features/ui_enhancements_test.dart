import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/features/auth/data/auth_remote_datasource.dart';
import 'package:vosa_admin/features/auth/data/auth_repository.dart';
import 'package:vosa_admin/features/auth/domain/auth_models.dart';
import 'package:vosa_admin/features/auth/presentation/providers/auth_provider.dart';
import 'package:vosa_admin/features/auth/presentation/screens/login_screen.dart';
import 'package:vosa_admin/features/dashboard/data/dashboard_datasource.dart';
import 'package:vosa_admin/features/dashboard/domain/dashboard_models.dart';
import 'package:vosa_admin/features/dashboard/presentation/screens/dashboard_screen.dart';
import 'package:vosa_admin/features/reports/data/lookups_datasource.dart';
import 'package:vosa_admin/features/reports/weighing_slips/data/weighing_slips_datasource.dart';
import 'package:vosa_admin/features/reports/weighing_slips/domain/weighing_slip_models.dart';
import 'package:vosa_admin/features/reports/weighing_slips/presentation/screens/weighing_slips_screen.dart';

class _FakeAuthRemote implements AuthRemoteDataSource {
  int loginCalls = 0;

  static const _admin = AuthUser(
    id: 1,
    username: 'admin_user',
    firstName: 'Admin',
    lastName: 'VOSA',
    roleCode: 'admin',
    roleName: 'Admin Hệ thống',
  );

  @override
  Future<(AuthTokens, AuthUser)> login({
    required String username,
    required String password,
  }) async {
    loginCalls++;
    return (const AuthTokens(accessToken: 'tok_123'), _admin);
  }

  @override
  Future<AuthUser> fetchProfile() async => _admin;

  @override
  Future<void> logout() async {}

  @override
  Future<AuthTokens> refreshToken({String? currentRefreshToken}) async =>
      const AuthTokens(accessToken: 'tok_refreshed');

  @override
  Future<void> changeOwnPassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {}

  @override
  Future<AlertPreferencesState> fetchNotificationSettings() async =>
      const AlertPreferencesState();

  @override
  Future<void> updateNotificationSettings(
    AlertPreferencesState settings,
  ) async {}
}

class _FakeDashboardDataSource implements DashboardDataSource {
  @override
  Future<DashboardData> fetchDashboard(DashboardPeriod period) async {
    return DashboardData(
      summary: const DashboardSummary(
        totalImportKg: 1000000,
        totalExportKg: 500000,
        activeImportPlans: 2,
        activeExportPlans: 2,
        activeVessels: 2,
        completedTrucksToday: 12,
      ),
      alerts: [
        OperationalAlert(
          id: 'overload_1',
          severity: AlertSeverity.high,
          type: AlertType.overload,
          title: 'Vượt tải xuất LGN-01',
          description: 'Chi tiết vượt tải 1',
          referenceCode: 'LGN-01',
          warehouseName: 'Kho Cái Lân',
          createdAt: DateTime(2026, 12, 11, 9),
        ),
        OperationalAlert(
          id: 'overload_2',
          severity: AlertSeverity.high,
          type: AlertType.overload,
          title: 'Vượt tải xuất LGN-02',
          description: 'Chi tiết vượt tải 2',
          referenceCode: 'LGN-02',
          warehouseName: 'Kho Hòn Gai',
          createdAt: DateTime(2026, 12, 11, 9, 5),
        ),
        OperationalAlert(
          id: 'overload_3',
          severity: AlertSeverity.medium,
          type: AlertType.overload,
          title: 'Cảnh báo nhẹ LGN-03',
          description: 'Vượt kế hoạch nhẹ',
          referenceCode: 'LGN-03',
          warehouseName: 'Kho Bãi Cháy',
          createdAt: DateTime(2026, 12, 11, 9, 10),
        ),
        OperationalAlert(
          id: 'neg_1',
          severity: AlertSeverity.high,
          type: AlertType.negativeStock,
          title: 'Tồn kho âm: Khô đậu',
          description: 'Tồn âm -12 tấn',
          referenceCode: 'V.01',
          warehouseName: 'Kho Hòn Gai',
          createdAt: DateTime(2026, 12, 11, 9, 15),
        ),
      ],
      activePlans: const [
        ActivePlan(
          id: 1,
          orderCode: 'LGN-IN-01',
          vesselName: 'MV PACIFIC',
          voyageNo: 'V.01',
          partnerName: 'C.P.',
          warehouseName: 'Kho A',
          direction: PlanDirection.importPlan,
          weighedKg: 450000,
          plannedKg: 600000,
        ),
        ActivePlan(
          id: 2,
          orderCode: 'LGN-IN-02',
          vesselName: 'MV OCEAN',
          voyageNo: 'V.02',
          partnerName: 'Hòa Phát',
          warehouseName: 'Kho B',
          direction: PlanDirection.importPlan,
          weighedKg: 250000,
          plannedKg: 400000,
        ),
        ActivePlan(
          id: 3,
          orderCode: 'LGN-OUT-01',
          vesselName: 'MV STAR',
          voyageNo: 'V.03',
          partnerName: 'Hòa Phát',
          warehouseName: 'Kho C',
          direction: PlanDirection.exportPlan,
          weighedKg: 480000,
          plannedKg: 400000,
        ),
      ],
    );
  }
}

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  test('Remember Me controls auto-session restore and Biometric login authenticates after logout', () async {
    final storage = InMemorySecureStorageService();
    final prefs = InMemoryPrefsService();
    final bio = FakeBiometricService(supported: true, shouldPass: true);
    final remote = _FakeAuthRemote();

    ProviderContainer makeContainer() => ProviderContainer(
          overrides: [
            secureStorageProvider.overrideWithValue(storage),
            prefsServiceProvider.overrideWithValue(prefs),
            biometricServiceProvider.overrideWithValue(bio),
            authRemoteDataSourceProvider.overrideWithValue(remote),
          ],
        );

    // Case 1: Login WITHOUT Remember Me -> next app start does NOT auto-login
    final c1 = makeContainer();
    await c1.read(authProvider.notifier).initialize();
    final ok1 = await c1.read(authProvider.notifier).login(
          username: 'admin_user',
          password: 'Password@123',
          rememberMe: false,
          enableBiometric: true,
        );
    expect(ok1, isTrue);
    expect(c1.read(authProvider).biometricEnabled, isTrue);
    expect(c1.read(authProvider).hasBiometricCredentials, isTrue);
    c1.dispose();

    final c2 = makeContainer();
    await c2.read(authProvider.notifier).initialize();
    expect(c2.read(authProvider).status, AuthStatus.unauthenticated);
    expect(c2.read(authProvider).hasBiometricCredentials, isTrue);

    // Explicit biometric login works even when unauthenticated!
    final bioOk = await c2.read(authProvider.notifier).loginWithBiometric(
          rememberMe: true,
        );
    expect(bioOk, isTrue);
    expect(c2.read(authProvider).status, AuthStatus.authenticated);
    expect(c2.read(authProvider).rememberMe, isTrue);
    c2.dispose();

    // Case 2: Restart with Remember Me == true & biometric == true -> restores to locked
    final c3 = makeContainer();
    await c3.read(authProvider.notifier).initialize();
    expect(c3.read(authProvider).status, AuthStatus.locked);

    // Explicit logout -> unauthenticated, but biometric login still works
    await c3.read(authProvider.notifier).logout();
    expect(c3.read(authProvider).status, AuthStatus.unauthenticated);
    expect(c3.read(authProvider).hasBiometricCredentials, isTrue);

    final bioAfterLogout =
        await c3.read(authProvider.notifier).loginWithBiometric();
    expect(bioAfterLogout, isTrue);
    expect(c3.read(authProvider).status, AuthStatus.authenticated);
    c3.dispose();
  });

  testWidgets('LoginScreen displays Remember Me checkbox and Biometric sign-in controls', (
    tester,
  ) async {
    final storage = InMemorySecureStorageService();
    final prefs = InMemoryPrefsService();
    final bio = FakeBiometricService(supported: true, shouldPass: true);
    final remote = _FakeAuthRemote();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          secureStorageProvider.overrideWithValue(storage),
          prefsServiceProvider.overrideWithValue(prefs),
          biometricServiceProvider.overrideWithValue(bio),
          authRemoteDataSourceProvider.overrideWithValue(remote),
        ],
        child: const MaterialApp(home: LoginScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('login_remember_me')), findsOneWidget);
    expect(find.byKey(const ValueKey('login_enable_biometric')), findsOneWidget);
    expect(find.byKey(const ValueKey('login_biometric_btn')), findsOneWidget);
    expect(find.text('Ghi nhớ đăng nhập'), findsOneWidget);
    expect(
      find.text('Đăng nhập bằng Khuôn mặt / Vân tay'),
      findsOneWidget,
    );

    // Check remember me + enable biometric and submit
    await tester.tap(find.byKey(const ValueKey('login_remember_me')));
    await tester.tap(find.byKey(const ValueKey('login_enable_biometric')));
    await tester.enterText(
      find.byKey(const ValueKey('login_username')),
      'admin_user',
    );
    await tester.enterText(
      find.byKey(const ValueKey('login_password')),
      'Password@123',
    );
    await tester.tap(find.byKey(const ValueKey('login_submit')));
    await tester.pumpAndSettle();

    expect(remote.loginCalls, 1);
    expect(await storage.readRememberMe(), isTrue);
    expect(await storage.isBiometricEnabled(), isTrue);
    expect((await storage.readBiometricCredentials())?.username, 'admin_user');
  });

  testWidgets('DashboardScreen groups operational alerts by type/severity and active plans by direction with expand arrows', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          dashboardDataSourceProvider.overrideWithValue(
            _FakeDashboardDataSource(),
          ),
        ],
        child: const MaterialApp(home: DashboardScreen()),
      ),
    );
    await tester.pumpAndSettle();

    // Scroll to alerts
    final listScrollable = find.byType(Scrollable).first;
    await tester.scrollUntilVisible(
      find.byKey(const ValueKey('alert_group_high_overload')),
      200,
      scrollable: listScrollable,
    );

    expect(
      find.byKey(const ValueKey('alert_group_high_overload')),
      findsOneWidget,
    );
    expect(
      find.byKey(const ValueKey('alert_group_medium_overload')),
      findsOneWidget,
    );
    expect(
      find.byKey(const ValueKey('alert_group_high_negativeStock')),
      findsOneWidget,
    );
    expect(find.text('2 cảnh báo'), findsOneWidget);

    // Initially collapsed -> short preview is visible, detailed descriptions are hidden
    expect(
      find.text('Vượt tải xuất LGN-01 • Vượt tải xuất LGN-02'),
      findsOneWidget,
    );
    expect(find.text('Chi tiết vượt tải 1'), findsNothing);
    expect(find.text('Chi tiết vượt tải 2'), findsNothing);

    // Tap arrow / group card -> removes short preview and reveals full list inside
    await tester.tap(find.byKey(const ValueKey('alert_group_high_overload')));
    await tester.pumpAndSettle();
    expect(
      find.text('Vượt tải xuất LGN-01 • Vượt tải xuất LGN-02'),
      findsNothing,
    );
    expect(find.text('Chi tiết vượt tải 1'), findsOneWidget);
    expect(find.text('Chi tiết vượt tải 2'), findsOneWidget);

    // Scroll to active plans grouped by direction
    await tester.scrollUntilVisible(
      find.byKey(const ValueKey('plan_group_exportPlan')),
      200,
      scrollable: listScrollable,
    );
    expect(find.byKey(const ValueKey('plan_group_importPlan')), findsOneWidget);
    expect(find.byKey(const ValueKey('plan_group_exportPlan')), findsOneWidget);
    expect(find.text('Kế hoạch Nhập'), findsOneWidget);
    expect(find.text('Kế hoạch Xuất'), findsOneWidget);
    expect(find.text('1 vượt tải'), findsOneWidget);
    expect(find.text('700.000 kg / 1.000.000 kg'), findsOneWidget);

    // Individual plans hidden until expanded
    expect(find.text('LGN-IN-01'), findsNothing);
    await tester.ensureVisible(
      find.byKey(const ValueKey('plan_group_importPlan')),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const ValueKey('plan_group_importPlan')));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.text('LGN-IN-01'));
    expect(find.text('LGN-IN-01'), findsOneWidget);
    expect(find.text('LGN-IN-02'), findsOneWidget);
    expect(
      find.text('Đã cân / Kế hoạch: 450.000 kg / 600.000 kg'),
      findsOneWidget,
    );
  });

  test(
    'LegacyLookupsDataSource loads all pages and merges unweighed plans such as testapp from options endpoints',
    () async {
      final dio = Dio(BaseOptions(baseUrl: 'https://example.com/api'));
      dio.httpClientAdapter = _MultiPagePlansAdapter(failSearch: false);
      final ds = LegacyLookupsDataSource(dio);

      final lookups = await ds.fetchAllLookups();
      expect(lookups.plans.any((p) => p.name == 'testapp'), isTrue);
      // Sorted newest first so recently created plans are at the top
      expect(lookups.plans.first.name, 'testapp');

      // Even if /w-transport-order/search returns 500, /warehouse-report/w-transport-order-options still loads testapp
      final fallbackDio = Dio(BaseOptions(baseUrl: 'https://example.com/api'));
      fallbackDio.httpClientAdapter = _MultiPagePlansAdapter(failSearch: true);
      final fallbackLookups =
          await LegacyLookupsDataSource(fallbackDio).fetchAllLookups();
      expect(fallbackLookups.plans.any((p) => p.name == 'testapp'), isTrue);
    },
  );

  testWidgets(
    'WeighingSlipsScreen filter refreshes plans lookup so newly created unweighed plan testapp appears',
    (tester) async {
      final dynamicLookups = _DynamicLookupsDataSource();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            weighingSlipsDataSourceProvider.overrideWithValue(
              _EmptyWeighingSlipsDataSource(),
            ),
            lookupsDataSourceProvider.overrideWithValue(dynamicLookups),
          ],
          child: const MaterialApp(home: WeighingSlipsScreen()),
        ),
      );
      await tester.pumpAndSettle();

      // New unweighed plan created after initial screen load
      dynamicLookups.includeTestApp = true;

      await tester.tap(find.byKey(const ValueKey('weighing_filter_btn')));
      await tester.pumpAndSettle();

      final planDropdown = find.ancestor(
        of: find.text('Kế hoạch'),
        matching: find.byType(DropdownButtonFormField<int?>),
      );
      await tester.ensureVisible(planDropdown);
      await tester.tap(planDropdown);
      await tester.pumpAndSettle();

      expect(find.text('testapp'), findsWidgets);
    },
  );
}

class _MultiPagePlansAdapter implements HttpClientAdapter {
  _MultiPagePlansAdapter({required this.failSearch});

  final bool failSearch;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.path;
    if (path == '/w-transport-order/search') {
      if (failSearch) {
        return ResponseBody.fromString(
          jsonEncode({'result': false, 'data': {'message': 'Server error'}}),
          500,
          headers: {
            Headers.contentTypeHeader: ['application/json'],
          },
        );
      }
      final bodyMap = options.data is Map ? options.data as Map : const {};
      final page = ((bodyMap['pagination'] as Map?)?['page'] as num?)?.toInt() ?? 1;
      final items = page == 1
          ? [
              {'id': 1, 'order_code': 'LGN-OLD-01'},
            ]
          : [
              {'id': 105, 'order_code': 'testapp'},
            ];
      return ResponseBody.fromString(
        jsonEncode({
          'result': true,
          'data': {
            'message': items,
            'pagination': {'page': page, 'per_page': 100, 'total_pages': 2, 'total': 105},
          },
        }),
        200,
        headers: {
          Headers.contentTypeHeader: ['application/json'],
        },
      );
    }
    if (path == '/warehouse-report/w-transport-order-options') {
      return ResponseBody.fromString(
        jsonEncode({
          'result': true,
          'data': {
            'message': [
              {'value': 1, 'label': 'LGN-OLD-01 | MV A | V.01'},
              {'value': 105, 'label': 'testapp | N/A | N/A'},
            ],
          },
        }),
        200,
        headers: {
          Headers.contentTypeHeader: ['application/json'],
        },
      );
    }
    return ResponseBody.fromString(
      jsonEncode({
        'result': true,
        'data': {
          'message': const <dynamic>[],
          'pagination': {'page': 1, 'per_page': 100, 'total_pages': 1, 'total': 0},
        },
      }),
      200,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

class _DynamicLookupsDataSource implements LookupsDataSource {
  bool includeTestApp = false;

  @override
  Future<ReportLookups> fetchAllLookups() async => ReportLookups(
        warehouses: const [],
        vessels: const [],
        voyages: const [],
        partners: const [],
        goods: const [],
        plans: [
          if (includeTestApp) const LookupOption(id: 105, name: 'testapp'),
          const LookupOption(id: 1, name: 'LGN-OLD-01'),
        ],
      );
}

class _EmptyWeighingSlipsDataSource implements WeighingSlipsDataSource {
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
  }) async =>
      const WeighingSlipsPageResult(
        items: [],
        page: 1,
        totalItems: 0,
        totalPages: 1,
        totalNetWeightKg: 0,
        totalDifferenceKg: 0,
      );
}

