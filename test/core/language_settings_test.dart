import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:vosa_admin/core/l10n/app_strings.dart';
import 'package:vosa_admin/core/notifications/push_notification_service.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/settings/app_settings_provider.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/features/account/presentation/screens/account_screen.dart';
import 'package:vosa_admin/features/dashboard/presentation/screens/dashboard_screen.dart';
import 'package:vosa_admin/features/reports/inventory/presentation/screens/inventory_report_screen.dart';
import 'package:vosa_admin/features/reports/weighing_slips/presentation/screens/weighing_slips_screen.dart';
import 'package:vosa_admin/features/users/presentation/screens/users_list_screen.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  group('Language (Vietnamese / English) - Unit Tests', () {
    test('AppLanguage.fromCode parses vi/en and exposes matching Locale', () {
      expect(AppLanguage.fromCode('vi'), AppLanguage.vi);
      expect(AppLanguage.fromCode('en'), AppLanguage.en);
      expect(AppLanguage.fromCode('EN'), AppLanguage.en);
      expect(AppLanguage.fromCode(null), AppLanguage.vi);
      expect(AppLanguage.fromCode('unknown'), AppLanguage.vi);

      expect(AppLanguage.vi.locale, const Locale('vi', 'VN'));
      expect(AppLanguage.en.locale, const Locale('en', 'US'));
    });

    test('AppStrings provides accurate Vietnamese and English labels across all 5 tabs', () {
      final vi = AppStrings.of(AppLanguage.vi);
      final en = AppStrings.of(AppLanguage.en);

      // Account tab
      expect(vi.accountTitle, 'Tài khoản & Cài đặt');
      expect(en.accountTitle, 'Account & Settings');
      expect(vi.personalInfo, 'Thông tin cá nhân');
      expect(en.personalInfo, 'Personal Information');

      // Dashboard tab
      expect(vi.dashboardTitle, 'Tổng quan khai thác');
      expect(en.dashboardTitle, 'Operations Overview');
      expect(vi.kpiImportVolume, 'Sản lượng Nhập kho');
      expect(en.kpiImportVolume, 'Import Volume');

      // Inventory tab
      expect(vi.inventoryTitle, 'Báo cáo tồn kho');
      expect(en.inventoryTitle, 'Inventory Report');
      expect(vi.negativeStockBadge, 'TỒN ÂM');
      expect(en.negativeStockBadge, 'NEGATIVE');

      // Weighing slips tab
      expect(vi.weighingSlipsTitle, 'Thống kê phiếu cân');
      expect(en.weighingSlipsTitle, 'Weighing Slips Statistics');

      // Users & RBAC tab
      expect(vi.usersTitle, 'Người dùng & Phân quyền');
      expect(en.usersTitle, 'Users & Permissions');
    });

    test('SharedPrefsService reads, saves, and preserves language code', () async {
      SharedPreferences.setMockInitialValues({});
      final service = SharedPrefsService();

      expect(await service.readLanguageCode(), 'vi');

      await service.saveLanguageCode('en');
      expect(await service.readLanguageCode(), 'en');

      await service.clearNonEssential();
      expect(await service.readLanguageCode(), 'en');

      await service.saveLanguageCode('vi');
      expect(await service.readLanguageCode(), 'vi');
    });

    test('AppSettingsNotifier switches language and persists code to storage', () async {
      final prefs = InMemoryPrefsService();
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);

      expect(container.read(appSettingsProvider).language, AppLanguage.vi);
      expect(
        container.read(appSettingsProvider).locale,
        const Locale('vi', 'VN'),
      );

      await container
          .read(appSettingsProvider.notifier)
          .setLanguage(AppLanguage.en);
      expect(container.read(appSettingsProvider).language, AppLanguage.en);
      expect(
        container.read(appSettingsProvider).locale,
        const Locale('en', 'US'),
      );
      expect(await prefs.readLanguageCode(), 'en');

      await container
          .read(appSettingsProvider.notifier)
          .setLanguage(AppLanguage.vi);
      expect(container.read(appSettingsProvider).language, AppLanguage.vi);
      expect(await prefs.readLanguageCode(), 'vi');
    });

    test('AppSettingsNotifier restores saved English language from storage', () async {
      final prefs = InMemoryPrefsService(initialLanguageCode: 'en');
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);

      container.read(appSettingsProvider);
      await container.read(appSettingsProvider.notifier).loadFromStorage();

      expect(container.read(appSettingsProvider).language, AppLanguage.en);
      expect(
        container.read(appSettingsProvider).locale,
        const Locale('en', 'US'),
      );
    });
  });

  group('Language - Multi-tab Widget Tests', () {
    testWidgets('Switching language between Vietnamese and English updates Account tab UI', (
      tester,
    ) async {
      final storage = InMemorySecureStorageService();
      await storage.writeAccessToken('mock_admin_token');
      final prefs = InMemoryPrefsService();
      final container = ProviderContainer(
        overrides: [
          secureStorageProvider.overrideWithValue(storage),
          prefsServiceProvider.overrideWithValue(prefs),
          biometricServiceProvider.overrideWithValue(
            FakeBiometricService(supported: false),
          ),
          pushNotificationServiceProvider.overrideWithValue(
            NoopPushNotificationService(),
          ),
        ],
      );
      addTearDown(container.dispose);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: AccountScreen()),
        ),
      );
      await tester.pump(const Duration(milliseconds: 350));
      await tester.pumpAndSettle();

      expect(find.text('Tài khoản & Cài đặt'), findsOneWidget);
      expect(find.text('Thông tin cá nhân'), findsOneWidget);

      final langSelector = find.byKey(
        const ValueKey('account_language_selector'),
      );
      await tester.scrollUntilVisible(langSelector, 150);
      await tester.ensureVisible(langSelector);
      await tester.pumpAndSettle();
      expect(langSelector, findsOneWidget);

      // Switch to English
      await tester.tap(find.text('English'));
      await tester.pumpAndSettle();

      expect(container.read(appSettingsProvider).language, AppLanguage.en);
      expect(await prefs.readLanguageCode(), 'en');
      expect(find.text('Account & Settings'), findsOneWidget);
      expect(find.text('Dark Mode'), findsOneWidget);
      expect(find.text('Display Language'), findsOneWidget);
      expect(find.text('Biometric Unlock'), findsOneWidget);

      // Switch back to Vietnamese
      await tester.tap(find.text('Tiếng Việt'));
      await tester.pumpAndSettle();

      expect(container.read(appSettingsProvider).language, AppLanguage.vi);
      expect(await prefs.readLanguageCode(), 'vi');
      expect(find.text('Tài khoản & Cài đặt'), findsOneWidget);
      expect(find.text('Chế độ tối (Dark Mode)'), findsOneWidget);
      expect(find.text('Ngôn ngữ hiển thị'), findsOneWidget);
      container.dispose();
    });

    testWidgets('English language translates Dashboard, Inventory, Weighing Slips, and Users tabs', (
      tester,
    ) async {
      final prefs = InMemoryPrefsService(initialLanguageCode: 'en');
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);
      await container.read(appSettingsProvider.notifier).setLanguage(AppLanguage.en);

      // 1. Dashboard tab in English
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: DashboardScreen()),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Operations Overview'), findsOneWidget);
      expect(find.text('Import Volume'), findsOneWidget);
      expect(find.text('Read-Only'), findsOneWidget);

      // 2. Inventory tab in English
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: InventoryReportScreen()),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Inventory Report'), findsOneWidget);
      expect(find.text('In-stock only'), findsOneWidget);

      // 3. Weighing Slips tab in English
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: WeighingSlipsScreen()),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Weighing Slips Statistics'), findsOneWidget);
      expect(find.text('Total Slips'), findsOneWidget);

      // 4. Users tab in English
      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: const MaterialApp(home: UsersListScreen()),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Users & Permissions'), findsOneWidget);
      expect(find.text('Permissions Matrix'), findsOneWidget);
      expect(find.text('Create User'), findsOneWidget);
    });
  });
}
