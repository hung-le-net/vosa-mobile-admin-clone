import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/core/notifications/in_app_notification_provider.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/settings/app_settings_provider.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/core/widgets/in_app_notification_bell.dart';
import 'package:vosa_admin/features/account/presentation/screens/notification_settings_screen.dart';
import 'package:vosa_admin/features/auth/data/auth_remote_datasource.dart';
import 'package:vosa_admin/features/auth/data/auth_repository.dart';
import 'package:vosa_admin/features/auth/domain/auth_models.dart';
import 'package:vosa_admin/features/auth/presentation/providers/auth_provider.dart';
import 'package:vosa_admin/features/dashboard/data/dashboard_datasource.dart';
import 'package:vosa_admin/features/dashboard/domain/dashboard_models.dart';
import 'package:vosa_admin/features/dashboard/presentation/screens/dashboard_screen.dart';

class _FakeAuthRemote implements AuthRemoteDataSource {
  _FakeAuthRemote(this._prefs);

  final PrefsService _prefs;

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
  }) async =>
      (const AuthTokens(accessToken: 'tok_123'), _admin);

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
  Future<AlertPreferencesState> fetchNotificationSettings() =>
      _prefs.readAlertPreferences();

  @override
  Future<void> updateNotificationSettings(AlertPreferencesState settings) =>
      _prefs.saveAlertPreferences(settings);
}

class _FakeAlertPollDataSource implements AlertPollDataSource {
  List<OperationalAlert> currentAlerts = const [];
  List<PlanStatusRecord> planRecords = const [];

  @override
  Future<AlertPollResult> pollAlerts() async {
    return AlertPollResult(
      currentAlerts: currentAlerts,
      planRecords: planRecords,
    );
  }
}

class _FakeDashboardDataSource implements DashboardDataSource {
  _FakeDashboardDataSource(this.alerts);

  final List<OperationalAlert> alerts;

  @override
  Future<DashboardData> fetchDashboard(DashboardPeriod period) async {
    return DashboardData(
      summary: const DashboardSummary(
        totalImportKg: 100000,
        totalExportKg: 50000,
        activeImportPlans: 1,
        activeExportPlans: 1,
        activeVessels: 1,
        completedTrucksToday: 5,
      ),
      activePlans: const [],
      alerts: alerts,
    );
  }
}

class _FakeAlertHttpAdapter implements HttpClientAdapter {
  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.path;
    final body = switch (path) {
      '/w-transport-order/search' when (options.data as Map)['state'] == 1 => {
          'result': true,
          'data': {
            'message': [
              {
                'id': 11,
                'order_code': 'EXP-011',
                'good_direction': 2,
                'state': 1,
                'total_weight': 100000,
                'overload_weight': 110000,
                'total_netweight': 120000,
                'warehouse': {'name': 'Kho Cái Lân'},
                'updated_at': '2026-12-11T10:00:00Z',
              },
            ],
          },
        },
      '/w-transport-order/search' => {
          'result': true,
          'data': {
            'message': [
              {
                'id': 11,
                'order_code': 'EXP-011',
                'state': 1,
                'warehouse': {'name': 'Kho Cái Lân'},
                'updated_at': '2026-12-11T10:00:00Z',
              },
              {
                'id': 12,
                'order_code': 'IMP-012',
                'state': 3,
                'warehouse': {'name': 'Kho Hòn Gai'},
                'updated_at': '2026-12-11T10:05:00Z',
              },
            ],
          },
        },
      '/warehouse-report/warehouse-status' => {
          'result': true,
          'data': {
            'message': {
              'tableDataBody': [
                {
                  'warehouse_id': 2,
                  'warehouse_name': 'Kho Hòn Gai',
                  'good_id': 5,
                  'good_name': 'Khô đậu tương',
                  'ending_balance': -2500,
                  'vessel_voyage_no': 'V.26',
                },
              ],
            },
          },
        },
      _ => {'result': true, 'data': {'message': const <dynamic>[]}},
    };

    return ResponseBody.fromString(
      jsonEncode(body),
      200,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  group('Plan status change detector', () {
    test('seeds baseline without alerts and emits alerts on Open/Completed transitions', () {
      final seeded = InAppNotificationController.detectPlanStatusChanges(
        previousSnapshot: null,
        records: [
          PlanStatusRecord(
            id: 1,
            orderCode: 'KH-01',
            state: 1,
            warehouseName: 'Kho A',
            updatedAt: DateTime(2026, 12, 11, 8, 0),
          ),
          PlanStatusRecord(
            id: 2,
            orderCode: 'KH-02',
            state: 2,
            warehouseName: 'Kho B',
            updatedAt: DateTime(2026, 12, 11, 8, 0),
          ),
        ],
      );

      expect(seeded.newAlerts, isEmpty);
      expect(seeded.nextSnapshot, {1: 1, 2: 2});

      final second = InAppNotificationController.detectPlanStatusChanges(
        previousSnapshot: seeded.nextSnapshot,
        records: [
          PlanStatusRecord(
            id: 1,
            orderCode: 'KH-01',
            state: 3, // Completed
            warehouseName: 'Kho A',
            updatedAt: DateTime(2026, 12, 11, 8, 2),
          ),
          PlanStatusRecord(
            id: 2,
            orderCode: 'KH-02',
            state: 1, // Re-opened
            warehouseName: 'Kho B',
            updatedAt: DateTime(2026, 12, 11, 8, 2),
          ),
          PlanStatusRecord(
            id: 3,
            orderCode: 'KH-03',
            state: 1, // Newly opened
            warehouseName: 'Kho C',
            updatedAt: DateTime(2026, 12, 11, 8, 2),
          ),
          PlanStatusRecord(
            id: 4,
            orderCode: 'KH-04',
            state: 2, // Closed (ignored per setting description)
            warehouseName: 'Kho D',
            updatedAt: DateTime(2026, 12, 11, 8, 2),
          ),
        ],
        lastCheckedAt: DateTime(2026, 12, 11, 8, 0),
      );

      expect(second.newAlerts, hasLength(3));
      expect(second.newAlerts.every((a) => a.type == AlertType.planStatus), isTrue);
      expect(second.newAlerts[0].title, contains('Kết thúc'));
      expect(second.newAlerts[0].title, contains('KH-01'));
      expect(second.newAlerts[1].title, contains('Mở'));
      expect(second.newAlerts[1].title, contains('KH-02'));
      expect(second.newAlerts[2].title, contains('KH-03'));
      expect(second.nextSnapshot, {1: 3, 2: 1, 3: 1, 4: 2});

      final enAlerts = InAppNotificationController.detectPlanStatusChanges(
        previousSnapshot: const {1: 1},
        records: [
          PlanStatusRecord(
            id: 1,
            orderCode: 'KH-01',
            state: 3,
            warehouseName: 'Kho A',
            updatedAt: DateTime(2026, 12, 11, 8, 2),
          ),
        ],
        language: AppLanguage.en,
      ).newAlerts;
      expect(enAlerts.single.title, 'Plan Completed (KH-01)');
    });
  });

  group('LegacyAlertPollDataSource', () {
    test('parses overload, negative stock, and plan status records from API payloads', () async {
      final dio = Dio(BaseOptions(baseUrl: 'https://example.com/api'));
      dio.httpClientAdapter = _FakeAlertHttpAdapter();
      final ds = LegacyAlertPollDataSource(dio);

      final result = await ds.pollAlerts();

      expect(
        result.currentAlerts.any((a) => a.type == AlertType.overload && a.referenceCode == 'EXP-011'),
        isTrue,
      );
      expect(
        result.currentAlerts.any((a) => a.type == AlertType.negativeStock && a.warehouseName == 'Kho Hòn Gai'),
        isTrue,
      );
      expect(result.planRecords, hasLength(2));
      expect(result.planRecords.map((r) => r.state).toList(), [1, 3]);
    });
  });

  group('InAppNotificationController & AlertPreferences', () {
    test('filters alerts by settings, tracks unread count, emits banner once per new alert, and resets on logout', () async {
      final prefs = InMemoryPrefsService();
      final storage = InMemorySecureStorageService();
      final pollDs = _FakeAlertPollDataSource();
      pollDs.currentAlerts = [
        OperationalAlert(
          id: 'overload_1',
          severity: AlertSeverity.high,
          type: AlertType.overload,
          title: 'Vượt tải 1',
          description: 'Chi tiết 1',
          referenceCode: 'EXP-01',
          warehouseName: 'Kho A',
          createdAt: DateTime(2026, 12, 11, 9, 0),
        ),
        OperationalAlert(
          id: 'neg_1',
          severity: AlertSeverity.high,
          type: AlertType.negativeStock,
          title: 'Tồn âm 1',
          description: 'Chi tiết tồn âm',
          referenceCode: 'V.01',
          warehouseName: 'Kho B',
          createdAt: DateTime(2026, 12, 11, 9, 1),
        ),
      ];
      pollDs.planRecords = [
        PlanStatusRecord(
          id: 10,
          orderCode: 'KH-10',
          state: 1,
          warehouseName: 'Kho A',
          updatedAt: DateTime(2026, 12, 11, 9, 0),
        ),
      ];

      final container = ProviderContainer(
        overrides: [
          prefsServiceProvider.overrideWithValue(prefs),
          secureStorageProvider.overrideWithValue(storage),
          biometricServiceProvider.overrideWithValue(
            FakeBiometricService(supported: false),
          ),
          authRemoteDataSourceProvider.overrideWithValue(_FakeAuthRemote(prefs)),
          alertPollDataSourceProvider.overrideWithValue(pollDs),
          alertPollIntervalProvider.overrideWithValue(const Duration(hours: 1)),
        ],
      );
      addTearDown(container.dispose);

      await container.read(authProvider.notifier).initialize();
      container.read(inAppNotificationProvider);
      final loggedIn = await container.read(authProvider.notifier).login(
            username: 'admin_user',
            password: 'Password@123',
          );
      expect(loggedIn, isTrue);

      await Future<void>.delayed(const Duration(milliseconds: 50));

      var notifState = container.read(inAppNotificationProvider);
      expect(notifState.alerts, hasLength(2));
      expect(notifState.unreadCount, 2);
      // Initial baseline poll does not interrupt startup with banners
      expect(notifState.incomingAlert, isNull);

      // Next poll detects a plan status change AND a new overload alert
      pollDs.planRecords = [
        PlanStatusRecord(
          id: 10,
          orderCode: 'KH-10',
          state: 3,
          warehouseName: 'Kho A',
          updatedAt: DateTime(2026, 12, 11, 9, 2),
        ),
      ];
      await container.read(inAppNotificationProvider.notifier).pollNow();

      notifState = container.read(inAppNotificationProvider);
      expect(notifState.alerts, hasLength(3));
      expect(notifState.unreadCount, 3);
      expect(notifState.incomingAlert?.type, AlertType.planStatus);
      expect(notifState.incomingSequence, 1);

      // Re-polling without new alerts does NOT trigger duplicate banner
      container.read(inAppNotificationProvider.notifier).dismissBanner();
      await container.read(inAppNotificationProvider.notifier).pollNow();
      expect(container.read(inAppNotificationProvider).incomingAlert, isNull);
      expect(container.read(inAppNotificationProvider).incomingSequence, 1);

      // Toggling negativeStockAlert OFF filters it out immediately
      await container.read(alertPreferencesProvider.notifier).update(
            const AlertPreferencesState(
              overloadAlert: true,
              planStatusAlert: true,
              negativeStockAlert: false,
            ),
          );
      notifState = container.read(inAppNotificationProvider);
      expect(notifState.alerts.any((a) => a.type == AlertType.negativeStock), isFalse);
      expect(notifState.alerts, hasLength(2));
      expect(notifState.unreadCount, 2);

      // Marking one read & marking all read updates count and persists
      await container.read(inAppNotificationProvider.notifier).markAsRead('overload_1');
      expect(container.read(inAppNotificationProvider).unreadCount, 1);
      await container.read(inAppNotificationProvider.notifier).markAllAsRead();
      expect(container.read(inAppNotificationProvider).unreadCount, 0);
      expect((await prefs.readReadAlertIds()).contains('overload_1'), isTrue);

      // Logout clears alerts & read history
      await container.read(authProvider.notifier).logout();
      expect(container.read(inAppNotificationProvider).alerts, isEmpty);
      expect(container.read(inAppNotificationProvider).unreadCount, 0);
    });
  });

  group('In-App Notification UI Widget Tests', () {
    testWidgets('NotificationSettingsScreen toggles immediately filter Dashboard alerts and Bell badge', (
      tester,
    ) async {
      final prefs = InMemoryPrefsService();
      final storage = InMemorySecureStorageService();
      final fakeAlerts = [
        OperationalAlert(
          id: 'overload_1',
          severity: AlertSeverity.high,
          type: AlertType.overload,
          title: 'Vượt tải EXP-01',
          description: 'Chi tiết vượt tải',
          referenceCode: 'EXP-01',
          warehouseName: 'Kho A',
          createdAt: DateTime(2026, 12, 11, 9, 0),
        ),
        OperationalAlert(
          id: 'neg_1',
          severity: AlertSeverity.high,
          type: AlertType.negativeStock,
          title: 'Tồn kho âm: Ngô',
          description: 'Chi tiết tồn âm',
          referenceCode: 'V.02',
          warehouseName: 'Kho B',
          createdAt: DateTime(2026, 12, 11, 9, 5),
        ),
      ];

      final container = ProviderContainer(
        overrides: [
          prefsServiceProvider.overrideWithValue(prefs),
          secureStorageProvider.overrideWithValue(storage),
          biometricServiceProvider.overrideWithValue(
            FakeBiometricService(supported: false),
          ),
          authRemoteDataSourceProvider.overrideWithValue(_FakeAuthRemote(prefs)),
          dashboardDataSourceProvider.overrideWithValue(
            _FakeDashboardDataSource(fakeAlerts),
          ),
        ],
      );
      addTearDown(container.dispose);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: DashboardScreen()),
        ),
      );
      await tester.pumpAndSettle();

      // Bell badge shows 2 unread alerts
      expect(find.byKey(const ValueKey('in_app_notification_bell')), findsOneWidget);
      expect(find.text('2'), findsWidgets);

      // Open bell bottom sheet
      await tester.tap(find.byKey(const ValueKey('in_app_notification_bell')));
      await tester.pumpAndSettle();
      expect(find.text('Thông báo vận hành'), findsOneWidget);
      expect(
        find.descendant(
          of: find.byKey(const ValueKey('notif_item_overload_1')),
          matching: find.text('Vượt tải EXP-01'),
        ),
        findsOneWidget,
      );
      expect(
        find.descendant(
          of: find.byKey(const ValueKey('notif_item_neg_1')),
          matching: find.text('Tồn kho âm: Ngô'),
        ),
        findsOneWidget,
      );

      // Mark all read inside sheet -> badge becomes 0
      await tester.tap(find.byKey(const ValueKey('notif_sheet_mark_all_read')));
      await tester.pumpAndSettle();
      expect(container.read(inAppNotificationProvider).unreadCount, 0);

      // Close sheet
      Navigator.of(tester.element(find.text('Thông báo vận hành'))).pop();
      await tester.pumpAndSettle();

      // Switch to NotificationSettingsScreen and disable Negative Stock alert
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: NotificationSettingsScreen()),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const ValueKey('notif_switch_negative_stock')));
      await tester.pumpAndSettle();

      // Return to DashboardScreen -> negative stock alert is filtered out
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: DashboardScreen()),
        ),
      );
      await tester.pumpAndSettle();

      expect(
        find.byKey(const ValueKey('alert_group_high_overload')),
        findsOneWidget,
      );
      expect(
        find.byKey(const ValueKey('alert_group_high_negativeStock')),
        findsNothing,
      );
      expect(
        container
            .read(inAppNotificationProvider)
            .alerts
            .any((a) => a.type == AlertType.negativeStock),
        isFalse,
      );
    });

    testWidgets('InAppAlertBannerOverlay shows floating banner for newly polled alerts and dismisses cleanly', (
      tester,
    ) async {
      final prefs = InMemoryPrefsService();
      final storage = InMemorySecureStorageService();
      final pollDs = _FakeAlertPollDataSource();
      pollDs.planRecords = [
        PlanStatusRecord(
          id: 50,
          orderCode: 'KH-50',
          state: 1,
          warehouseName: 'Kho Cái Lân',
          updatedAt: DateTime(2026, 12, 11, 10, 0),
        ),
      ];

      final container = ProviderContainer(
        overrides: [
          prefsServiceProvider.overrideWithValue(prefs),
          secureStorageProvider.overrideWithValue(storage),
          biometricServiceProvider.overrideWithValue(
            FakeBiometricService(supported: false),
          ),
          authRemoteDataSourceProvider.overrideWithValue(_FakeAuthRemote(prefs)),
          alertPollDataSourceProvider.overrideWithValue(pollDs),
          alertPollIntervalProvider.overrideWithValue(const Duration(hours: 1)),
        ],
      );
      addTearDown(container.dispose);

      await container.read(authProvider.notifier).initialize();
      await container.read(authProvider.notifier).login(
            username: 'admin_user',
            password: 'Password@123',
          );

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(
            home: Scaffold(
              body: InAppAlertBannerOverlay(
                child: Center(child: Text('Body')),
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Simulate plan completion on next poll
      pollDs.planRecords = [
        PlanStatusRecord(
          id: 50,
          orderCode: 'KH-50',
          state: 3,
          warehouseName: 'Kho Cái Lân',
          updatedAt: DateTime(2026, 12, 11, 10, 5),
        ),
      ];
      await container.read(inAppNotificationProvider.notifier).pollNow();
      await tester.pump();

      expect(find.text('Kế hoạch đã Kết thúc (KH-50)'), findsOneWidget);
      expect(find.byKey(const ValueKey('in_app_banner_close_btn')), findsOneWidget);

      await tester.tap(find.byKey(const ValueKey('in_app_banner_close_btn')));
      await tester.pump();

      expect(find.text('Kế hoạch đã Kết thúc (KH-50)'), findsNothing);

      // Tear down widget tree and container timers before Flutter test invariant check.
      await tester.pumpWidget(const SizedBox.shrink());
      await container.read(authProvider.notifier).logout();
      container.dispose();
    });
  });
}
