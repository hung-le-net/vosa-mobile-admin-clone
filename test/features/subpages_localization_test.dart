import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/settings/app_settings_provider.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/theme/app_theme.dart';
import 'package:vosa_admin/features/account/presentation/screens/change_password_screen.dart';
import 'package:vosa_admin/features/account/presentation/screens/notification_settings_screen.dart';
import 'package:vosa_admin/features/auth/presentation/screens/login_screen.dart';

Widget _createTestApp({
  required Widget child,
  required ProviderContainer container,
}) {
  return UncontrolledProviderScope(
    container: container,
    child: Consumer(
      builder: (context, ref, _) {
        final settings = ref.watch(appSettingsProvider);
        return MaterialApp(
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: settings.isDarkMode ? ThemeMode.dark : ThemeMode.light,
          home: child,
        );
      },
    ),
  );
}

void main() {
  group('Sub-pages English Localization Tests', () {
    testWidgets('LoginScreen renders in English and supports quick language toggle', (tester) async {
      final prefs = InMemoryPrefsService(initialLanguageCode: 'en');
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);
      await container.read(appSettingsProvider.notifier).loadFromStorage();

      await tester.pumpWidget(
        _createTestApp(
          child: const LoginScreen(),
          container: container,
        ),
      );
      await tester.pumpAndSettle();

      // Check English text
      expect(find.text('Admin Login'), findsOneWidget);
      expect(find.text('Username'), findsOneWidget);
      expect(find.text('Password'), findsOneWidget);
      expect(find.text('Log In'), findsOneWidget);
      expect(find.text('EN'), findsOneWidget);

      // Tap language toggle on Login screen
      await tester.tap(find.byKey(const ValueKey('login_lang_toggle')));
      await tester.pumpAndSettle();

      // Should now be in Vietnamese
      expect(find.text('Đăng nhập Quản trị viên'), findsOneWidget);
      expect(find.text('Tên tài khoản'), findsOneWidget);
      expect(find.text('Mật khẩu'), findsOneWidget);
      expect(find.text('Đăng nhập'), findsOneWidget);
      expect(find.text('VI'), findsOneWidget);
    });

    testWidgets('ChangePasswordScreen renders checklist and labels in English', (tester) async {
      final prefs = InMemoryPrefsService(initialLanguageCode: 'en');
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);
      await container.read(appSettingsProvider.notifier).loadFromStorage();

      await tester.pumpWidget(
        _createTestApp(
          child: const ChangePasswordScreen(),
          container: container,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Change Password'), findsOneWidget);
      expect(find.text('Current Password'), findsOneWidget);
      expect(find.text('New Password'), findsOneWidget);
      expect(find.text('Confirm New Password'), findsOneWidget);
      expect(find.text('Update Password'), findsOneWidget);
      expect(find.text('At least 8 characters'), findsOneWidget);
      expect(find.text('Upper (A-Z) and lower case (a-z)'), findsOneWidget);
      expect(find.text('At least one digit (0-9)'), findsOneWidget);
      expect(find.text('Special character (!@#%...)'), findsOneWidget);
    });

    testWidgets('NotificationSettingsScreen renders switches in English', (tester) async {
      final prefs = InMemoryPrefsService(initialLanguageCode: 'en');
      final container = ProviderContainer(
        overrides: [prefsServiceProvider.overrideWithValue(prefs)],
      );
      addTearDown(container.dispose);
      await container.read(appSettingsProvider.notifier).loadFromStorage();

      await tester.pumpWidget(
        _createTestApp(
          child: const NotificationSettingsScreen(),
          container: container,
        ),
      );
      await tester.pump(const Duration(milliseconds: 150));
      await tester.pumpAndSettle();

      expect(find.text('Notification Settings'), findsOneWidget);
      expect(find.text('Overload Weighing Slip Alert'), findsOneWidget);
      expect(find.text('Plan Status Change Alert'), findsOneWidget);
      expect(find.text('Abnormal Negative Stock Alert'), findsOneWidget);
      expect(
        find.text(
          'Alerts are checked periodically and displayed directly inside the app (Android & iOS).',
        ),
        findsOneWidget,
      );
    });
  });
}
