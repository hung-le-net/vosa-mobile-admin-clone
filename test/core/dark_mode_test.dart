import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:vosa_admin/core/notifications/push_notification_service.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/settings/app_settings_provider.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/core/theme/app_theme.dart';
import 'package:vosa_admin/features/account/presentation/screens/account_screen.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  group('Dark Mode - Unit Tests', () {
    test('AppTheme.light and AppTheme.dark expose correct brightness and surface colors', () {
      final light = AppTheme.light;
      final dark = AppTheme.dark;

      expect(light.brightness, Brightness.light);
      expect(light.scaffoldBackgroundColor, VosaColors.surface);
      expect(light.cardTheme.color, VosaColors.card);

      expect(dark.brightness, Brightness.dark);
      expect(dark.scaffoldBackgroundColor, VosaColors.darkSurface);
      expect(dark.cardTheme.color, VosaColors.darkCard);
    });

    test('SharedPrefsService reads, saves, and preserves dark mode on clearNonEssential', () async {
      SharedPreferences.setMockInitialValues({});
      final service = SharedPrefsService();

      expect(await service.readDarkMode(), isFalse);

      await service.saveDarkMode(true);
      expect(await service.readDarkMode(), isTrue);

      await service.clearNonEssential();
      expect(await service.readDarkMode(), isTrue);

      await service.saveDarkMode(false);
      expect(await service.readDarkMode(), isFalse);
    });

    test('AppSettingsNotifier toggles and persists dark mode state', () async {
      final prefs = InMemoryPrefsService();
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);

      final initial = container.read(appSettingsProvider);
      expect(initial.isDarkMode, isFalse);
      expect(initial.themeMode, ThemeMode.light);

      await container.read(appSettingsProvider.notifier).setDarkMode(true);
      expect(container.read(appSettingsProvider).isDarkMode, isTrue);
      expect(container.read(appSettingsProvider).themeMode, ThemeMode.dark);
      expect(await prefs.readDarkMode(), isTrue);

      await container.read(appSettingsProvider.notifier).toggleDarkMode();
      expect(container.read(appSettingsProvider).isDarkMode, isFalse);
      expect(container.read(appSettingsProvider).themeMode, ThemeMode.light);
      expect(await prefs.readDarkMode(), isFalse);
    });

    test('AppSettingsNotifier restores saved dark mode from storage', () async {
      final prefs = InMemoryPrefsService(initialDarkMode: true);
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);

      container.read(appSettingsProvider);
      await container.read(appSettingsProvider.notifier).loadFromStorage();

      expect(container.read(appSettingsProvider).isDarkMode, isTrue);
      expect(container.read(appSettingsProvider).themeMode, ThemeMode.dark);
    });
  });

  group('Dark Mode - AccountScreen Widget Tests', () {
    testWidgets('Toggling dark mode switch in Account tab updates provider and theme', (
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
          child: Consumer(
            builder: (context, ref, _) {
              final settings = ref.watch(appSettingsProvider);
              return MaterialApp(
                theme: AppTheme.light,
                darkTheme: AppTheme.dark,
                themeMode: settings.themeMode,
                home: const AccountScreen(),
              );
            },
          ),
        ),
      );
      await tester.pump(const Duration(milliseconds: 350));
      await tester.pumpAndSettle();

      final switchFinder = find.byKey(
        const ValueKey('account_dark_mode_switch'),
      );
      await tester.scrollUntilVisible(switchFinder, 150);
      expect(switchFinder, findsOneWidget);
      expect(container.read(appSettingsProvider).isDarkMode, isFalse);

      await tester.tap(switchFinder);
      await tester.pumpAndSettle();

      expect(container.read(appSettingsProvider).isDarkMode, isTrue);
      expect(container.read(appSettingsProvider).themeMode, ThemeMode.dark);
      expect(await prefs.readDarkMode(), isTrue);

      await tester.tap(switchFinder);
      await tester.pumpAndSettle();

      expect(container.read(appSettingsProvider).isDarkMode, isFalse);
      expect(await prefs.readDarkMode(), isFalse);
      container.dispose();
    });
  });
}

